{{-- Peta navigasi driver. Variabel: $peta (array dari controller) --}}
<div class="kartu kartu-peta">
    <div id="peta" class="peta {{ $peta['mode'] === 'aktif' ? 'peta-besar' : '' }}" data-peta='@json($peta)'></div>
    <div class="peta-bawah">
        <div id="peta-info" class="peta-info">Memuat peta&hellip;</div>
        @if ($peta['mode'] === 'aktif' && $peta['order'])
            <a id="tombol-gmaps" href="#" target="_blank" rel="noopener" class="tombol garis kecil">
                🗺️ Buka di Google Maps
            </a>
        @endif
    </div>
</div>

@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    @endpush
    @push('script')
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script src="{{ route('wilayah.batas') }}"></script>
        <script src="{{ asset('js/peta-driver.js') }}?v={{ filemtime(public_path('js/peta-driver.js')) }}"></script>
    @endpush
@endonce
