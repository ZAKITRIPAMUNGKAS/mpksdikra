<script>
    function petaLokasiTes(wajibPretest, wajibPosttest, wajibAfektif) {
        let peta;
        let penanda;
        let lingkaran;

        return {
            wajibPretest,
            wajibPosttest,
            wajibAfektif,
            get wajibGps() { return this.wajibPretest || this.wajibPosttest || this.wajibAfektif; },
            init() {
                this.$watch('wajibGps', aktif => { if (aktif) this.tampilkanPeta(); });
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
                            this.$refs.posttest_lintang.value = latlng.lat.toFixed(7);
                            this.$refs.posttest_bujur.value = window.L.Util.formatNum(peta.wrapLatLng(latlng).lng, 7);
                            this.perbaruiTitik();
                        });
                    }

                    peta.invalidateSize();
                    this.perbaruiTitik(true);
                });
            },
            perbaruiTitik(pusatkan = false) {
                if (!peta) return;
                penanda?.remove();
                lingkaran?.remove();

                const lintang = this.$refs.posttest_lintang.valueAsNumber;
                const bujur = this.$refs.posttest_bujur.valueAsNumber;
                const radius = this.$refs.posttest_radius_meter.valueAsNumber;
                if (!Number.isFinite(lintang) || !Number.isFinite(bujur) || Math.abs(lintang) > 90 || Math.abs(bujur) > 180) return;

                const titik = [lintang, bujur];
                penanda = window.L.circleMarker(titik, {radius: 6, color: '#0369a1', fillOpacity: 1, interactive: false}).addTo(peta);
                if (radius >= 25 && radius <= 10000) {
                    lingkaran = window.L.circle(titik, {radius, color: '#0369a1', fillOpacity: 0.12, interactive: false}).addTo(peta);
                }
                if (pusatkan) {
                    if (lingkaran) peta.fitBounds(lingkaran.getBounds(), {padding: [20, 20], maxZoom: 17});
                    else peta.setView(titik, 16);
                }
            },
        };
    }
</script>
