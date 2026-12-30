{{-- Tombol Chat di dalam aplikasi. Nomor HP pemesan tidak ditampilkan ke driver. Variabel: $order --}}
@php($belumDibaca = $order->jumlahChatBelumDibaca())
<div class="aksi-kontak">
    @if ($order->bisaChat() || $order->pesanChat()->exists())
        <a href="{{ route('driver.chat', $order) }}" class="tombol kecil">
            💬 Chat
            @if ($belumDibaca)
                <span class="badge-chat">{{ $belumDibaca }}</span>
            @endif
        </a>
    @endif
</div>
