{{--
    Logo restoran. Pakai $nama (nama pendek restoran).
    Cari berkas di public/img/resto/ dengan nama slug, mulai dari nama lengkap lalu dikurangi kata
    terakhir, mis. "McDonald's Subang" -> mcdonalds-subang.png, lalu mcdonalds.png.
    Format: png, jpg, jpeg, webp, svg. Kalau tidak ada, tampil huruf pertama seperti biasa.
--}}
@php
    $slug = \Illuminate\Support\Str::slug(str_replace(["'", '’'], '', $nama));
    $kata = explode('-', $slug);
    $logoUrl = null;
    while ($kata && ! $logoUrl) {
        $dasar = implode('-', $kata);
        foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
            if (is_file(public_path("img/resto/{$dasar}.{$ext}"))) {
                $logoUrl = asset("img/resto/{$dasar}.{$ext}");
                break;
            }
        }
        array_pop($kata);
    }
@endphp
@if ($logoUrl)
    <span class="logo-resto logo-gambar"><img src="{{ $logoUrl }}" alt="Logo {{ $nama }}" loading="lazy"></span>
@else
    <span class="logo-resto">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
@endif
