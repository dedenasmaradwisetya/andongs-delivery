{{-- Foto profil bulat, atau inisial nama kalau belum ada foto. Variabel: $user, $ukuran (opsional) --}}
@php($ukuran = $ukuran ?? 48)
@if ($user->urlFoto())
    <img src="{{ $user->urlFoto() }}" alt="Foto {{ $user->name }}" class="avatar foto-perbesar"
         style="width: {{ $ukuran }}px; height: {{ $ukuran }}px" data-judul="{{ $user->name }}">
@else
    <span class="avatar avatar-inisial" style="width: {{ $ukuran }}px; height: {{ $ukuran }}px; font-size: {{ round($ukuran * 0.38) }}px">
        {{ $user->inisial() }}
    </span>
@endif
