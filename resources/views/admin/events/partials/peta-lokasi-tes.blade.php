<script>
    function petaLokasiTes(wajibPretest, wajibPosttest, wajibAfektif, lintangAwal = '', bujurAwal = '', radiusAwal = 150) {
        let peta;
        let penanda;
        let lingkaran;

        return {
            wajibPretest,
            wajibPosttest,
            wajibAfektif,
            lintang: lintangAwal === null ? '' : String(lintangAwal),
            bujur: bujurAwal === null ? '' : String(bujurAwal),
            radius: Number(radiusAwal) >= 25 ? Number(radiusAwal) : 150,
            sedangCariLokasi: false,
            pesanLokasi: '',
            get wajibGps() { return this.wajibPretest || this.wajibPosttest || this.wajibAfektif; },
            get adaTitik() {
                const lat = parseFloat(this.lintang);
                const lng = parseFloat(this.bujur);
                return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
            },
            init() {
                this.$watch('wajibGps', aktif => { if (aktif) this.tampilkanPeta(); });
                this.$watch('radius', () => this.perbaruiTitik(false));
                if (this.wajibGps) this.tampilkanPeta();
            },
            destroy() { peta?.remove(); },
            tampilkanPeta() {
                this.$nextTick(() => {
                    if (!this.wajibGps || !window.L) return;

                    if (!peta) {
                        peta = window.L.map(this.$refs.petaTes).setView([-7.5964, 110.9515], 13);
                        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                        }).addTo(peta);
                        peta.on('click', ({latlng}) => {
                            this.setTitik(latlng.lat, peta.wrapLatLng(latlng).lng, false);
                        });
                    }

                    peta.invalidateSize();
                    this.perbaruiTitik(true);
                });
            },
            setTitik(lat, lng, pusatkan = false) {
                this.lintang = Number(lat).toFixed(7);
                this.bujur = Number(lng).toFixed(7);
                this.pesanLokasi = '';
                this.perbaruiTitik(pusatkan);
            },
            gunakanLokasiSaya() {
                if (!navigator.geolocation) {
                    this.pesanLokasi = 'Browser tidak mendukung pengambilan lokasi GPS.';
                    return;
                }
                this.sedangCariLokasi = true;
                this.pesanLokasi = '';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.sedangCariLokasi = false;
                        this.setTitik(pos.coords.latitude, pos.coords.longitude, true);
                    },
                    () => {
                        this.sedangCariLokasi = false;
                        this.pesanLokasi = 'Gagal mengambil lokasi saat ini. Pastikan izin lokasi aktif atau klik langsung di peta.';
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            },
            perbaruiTitik(pusatkan = false) {
                if (!peta || !this.adaTitik) return;
                penanda?.remove();
                lingkaran?.remove();

                const lat = parseFloat(this.lintang);
                const lng = parseFloat(this.bujur);
                const r = Number(this.radius);
                const titik = [lat, lng];

                try {
                    penanda = window.L.marker(titik, { draggable: true }).addTo(peta);
                    penanda.on('dragend', () => {
                        const pos = penanda.getLatLng();
                        this.setTitik(pos.lat, peta.wrapLatLng(pos).lng, false);
                    });
                } catch (e) {
                    penanda = window.L.circleMarker(titik, { radius: 7, color: '#0369a1', fillOpacity: 1, interactive: false }).addTo(peta);
                }

                if (r >= 25 && r <= 10000) {
                    lingkaran = window.L.circle(titik, { radius: r, color: '#0369a1', fillOpacity: 0.12, interactive: false }).addTo(peta);
                }
                if (pusatkan) {
                    if (lingkaran) peta.fitBounds(lingkaran.getBounds(), { padding: [24, 24], maxZoom: 17 });
                    else peta.setView(titik, 16);
                }
            },
        };
    }
</script>
