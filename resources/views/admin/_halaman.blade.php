{{-- Nomor halaman sederhana. Variabel: $data (hasil paginate) --}}
@if ($data->hasPages())
    <div class="halaman-nomor">
        <nav aria-label="Halaman">
            @if (! $data->onFirstPage()) <a href="{{ $data->previousPageUrl() }}">‹ Sebelumnya</a> @endif
            <span class="aktif-hal">{{ $data->currentPage() }} / {{ $data->lastPage() }}</span>
            @if ($data->hasMorePages()) <a href="{{ $data->nextPageUrl() }}">Berikutnya ›</a> @endif
        </nav>
    </div>
@endif
<p class="kecil-pudar" style="text-align:center">Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data</p>
