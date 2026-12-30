{{-- Penanda tanggal: Hari ini, Kemarin, atau tanggalnya. Variabel: $tanggal (Carbon) --}}
<div class="label-tanggal">
    <span>
        @if ($tanggal->isToday())
            Hari ini
        @elseif ($tanggal->isYesterday())
            Kemarin
        @else
            {{ $tanggal->translatedFormat('l, d F Y') }}
        @endif
    </span>
</div>
