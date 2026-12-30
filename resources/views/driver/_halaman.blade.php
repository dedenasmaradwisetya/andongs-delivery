{{-- Navigasi halaman (sebelumnya / berikutnya). Variabel: $data (paginator) --}}
@if ($data->hasPages())
    <div class="halaman-nav">
        @if ($data->onFirstPage())
            <span class="tombol abu kecil" style="opacity: .5">← Sebelumnya</span>
        @else
            <a href="{{ $data->previousPageUrl() }}" class="tombol abu kecil">← Sebelumnya</a>
        @endif

        <small>Hal. {{ $data->currentPage() }} / {{ $data->lastPage() }}</small>

        @if ($data->hasMorePages())
            <a href="{{ $data->nextPageUrl() }}" class="tombol abu kecil">Berikutnya →</a>
        @else
            <span class="tombol abu kecil" style="opacity: .5">Berikutnya →</span>
        @endif
    </div>
@endif
