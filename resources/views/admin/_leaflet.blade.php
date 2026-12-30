{{-- Leaflet + batas Kabupaten Subang untuk peta di halaman admin --}}
@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    @endpush
    @push('script')
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script src="{{ route('wilayah.batas') }}"></script>
        <script>
            // Peta dasar admin: peta jalan OSM + garis biru Kabupaten Subang + gerakan touchpad
            window.petaAdmin = function (el, pusat, zoom) {
                const peta = L.map(el, { zoomControl: true, maxZoom: 18 }).setView(pusat, zoom || 13);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(peta);
                // Kalau admin memakai area khusus, batas Kabupaten Subang tetap tampak sebagai garis abu-abu putus-putus
                if (window.WILAYAH_KUSTOM && Array.isArray(window.BATAS_KABUPATEN)) {
                    L.polygon(window.BATAS_KABUPATEN.map((t) => [t[1], t[0]]), { color: '#8a94a6', weight: 1.5, dashArray: '5 6', fill: false, interactive: false }).addTo(peta);
                }
                if (Array.isArray(window.BATAS_SUBANG)) {
                    L.polygon(window.BATAS_SUBANG.map((t) => [t[1], t[0]]), { color: '#2f6fed', weight: 2.5, fill: false, interactive: false }).addTo(peta);
                }
                // Usap 2 jari = geser, cubit / Ctrl + scroll = zoom
                peta.scrollWheelZoom.disable();
                let z = 0;
                el.addEventListener('wheel', function (e) {
                    e.preventDefault();
                    const k = e.deltaMode === 1 ? 16 : 1;
                    if (e.ctrlKey) {
                        z += e.deltaY * k;
                        if (Math.abs(z) >= 40) { peta.setZoomAround(peta.mouseEventToContainerPoint(e), peta.getZoom() + (z > 0 ? -1 : 1)); z = 0; }
                        return;
                    }
                    peta.panBy([e.deltaX * k, e.deltaY * k], { animate: false });
                }, { passive: false });
                return peta;
            };
            window.pinAdmin = function (isi, warna) {
                return L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 15],
                    html: '<div style="width:30px;height:30px;border-radius:50%;background:' + warna + ';border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;font-size:15px">' + isi + '</div>' });
            };
        </script>
    @endpush
@endonce
