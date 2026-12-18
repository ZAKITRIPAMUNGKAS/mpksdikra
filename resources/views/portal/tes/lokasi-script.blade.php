<script>
    function lokasiPosttest(umurMaksimum = 0) {
        return new Promise((resolve, reject) => {
            if (!window.isSecureContext || !navigator.geolocation) {
                reject(new Error('GPS memerlukan browser yang mendukung lokasi dan koneksi HTTPS.'));
                return;
            }

            navigator.geolocation.getCurrentPosition(({coords}) => resolve({
                lintang: coords.latitude,
                bujur: coords.longitude,
                akurasi: coords.accuracy,
            }), error => reject(new Error(error.code === 1
                ? 'Izinkan akses lokasi di pengaturan browser, lalu coba lagi.'
                : 'Lokasi belum terbaca. Aktifkan GPS, dekati area terbuka, lalu coba lagi.')),
            {enableHighAccuracy: true, timeout: 10000, maximumAge: umurMaksimum});
        });
    }
</script>
