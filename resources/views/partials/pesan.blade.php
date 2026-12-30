{{-- Pesan sukses / gagal setelah suatu aksi --}}
@if (session('sukses'))
    <div class="pesan sukses">✅ {{ session('sukses') }}</div>
@endif

@if (session('gagal'))
    <div class="pesan gagal">⚠️ {{ session('gagal') }}</div>
@endif
