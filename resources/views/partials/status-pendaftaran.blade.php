<style>
        .tp-kartu { text-align: center; }
        .tp-ikon { width: 92px; height: 92px; margin: 4px auto 10px; border-radius: 50%; display: grid; place-items: center; font-size: 46px; position: relative; }
        .tp-kartu.tp-tunggu .tp-ikon { background: var(--oranye-muda); }
        .tp-kartu.tp-ok .tp-ikon { background: var(--hijau-muda); }
        .tp-kartu.tp-tolak .tp-ikon { background: var(--merah-muda); }
        .tp-kartu.tp-tunggu .tp-ikon::after { content: ""; position: absolute; inset: -6px; border-radius: 50%; border: 3px solid var(--oranye); opacity: .5; animation: tp-denyut 1.8s ease-out infinite; }
        .tp-kartu.tp-tunggu .tp-ikon span { display: inline-block; animation: tp-putar 3.2s ease-in-out infinite; }
        @keyframes tp-denyut { 0% { transform: scale(.9); opacity: .6; } 100% { transform: scale(1.25); opacity: 0; } }
        @keyframes tp-putar { 0%, 40% { transform: rotate(0); } 50%, 90% { transform: rotate(180deg); } 100% { transform: rotate(180deg); } }
        @media (prefers-reduced-motion: reduce) { .tp-ikon::after, .tp-ikon span { animation: none !important; } }
        .tp-lencana { display: inline-block; padding: 6px 14px; border-radius: 999px; font-weight: 800; font-size: 14px; letter-spacing: .4px; }
        .tp-kartu.tp-tunggu .tp-lencana { background: var(--oranye-muda); color: #b25e00; }
        .tp-kartu.tp-ok .tp-lencana { background: var(--hijau-muda); color: var(--hijau-tua); }
        .tp-kartu.tp-tolak .tp-lencana { background: var(--merah-muda); color: #b3262d; }
        .tp-tahap { list-style: none; margin: 18px 0 8px; padding: 0; text-align: left; }
        .tp-tahap li { display: flex; gap: 12px; align-items: flex-start; padding: 0 0 16px; position: relative; }
        .tp-tahap li:not(:last-child)::before { content: ""; position: absolute; left: 15px; top: 32px; bottom: 0; width: 2px; background: var(--garis); }
        .tp-tahap .tp-titik { flex: 0 0 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; font-size: 15px; font-weight: 800; background: var(--abu); color: var(--teks-pudar); }
        .tp-tahap li.tp-selesai .tp-titik { background: var(--hijau); color: #fff; }
        .tp-tahap li.tp-jalan .tp-titik { background: var(--oranye); color: #fff; box-shadow: 0 0 0 5px var(--oranye-muda); }
        .tp-tahap li.tp-gagal .tp-titik { background: var(--merah); color: #fff; }
        .tp-tahap b { display: block; }
        .tp-tahap small { color: var(--teks-pudar); }
        .tp-ringkas { background: var(--abu); border-radius: 12px; padding: 10px 14px; text-align: left; font-size: 15px; margin: 6px 0 14px; }
        .tp-ringkas div { display: flex; justify-content: space-between; gap: 12px; padding: 3px 0; }
        .tp-ringkas span { color: var(--teks-pudar); }
            .tp-alasan { background: var(--merah-muda); border-radius: 12px; padding: 10px 14px; margin: 14px 0 4px; text-align: left; }
        .tp-alasan small { color: #b3262d; font-weight: 700; }
        .tp-alasan p { margin: 4px 0 0; }
    </style>
