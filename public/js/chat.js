/* Chat driver <-> konsumen. Pesan baru diperiksa tiap 3 detik. */
(function () {
    const daftar = document.getElementById('daftar-chat');
    if (!daftar) return;

    const urlAmbil = daftar.dataset.ambil;
    const urlKirim = daftar.dataset.kirim;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const mengetik = document.getElementById('sedang-mengetik');
    let terakhir = parseInt(daftar.dataset.terakhir, 10) || 0;

    // Scroll di dalam kotak chat (bukan seluruh halaman)
    const turunKeBawah = () => daftar.scrollTo({ top: daftar.scrollHeight, behavior: 'smooth' });

    function tampilkan(p) {
        if (daftar.querySelector('[data-id="' + p.id + '"]')) return; // sudah ada
        const div = document.createElement('div');
        div.className = 'gelembung ' + (p.saya ? 'saya' : 'dia');
        div.dataset.id = p.id;

        const isi = document.createElement('div');
        isi.className = 'teks-chat';
        isi.textContent = p.isi; // textContent: aman dari kode berbahaya
        div.appendChild(isi);

        const waktu = document.createElement('div');
        waktu.className = 'waktu';
        waktu.textContent = p.jam;
        if (p.saya) {
            const centang = document.createElement('span');
            centang.className = 'tanda-baca' + (p.dibaca ? ' dibaca' : '');
            centang.textContent = '✓✓';
            waktu.appendChild(centang);
        }
        div.appendChild(waktu);

        daftar.insertBefore(div, mengetik);
        terakhir = Math.max(terakhir, p.id);
    }

    async function ambilPesanBaru() {
        try {
            const res = await fetch(urlAmbil + '?setelah=' + terakhir, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            data.pesan.forEach(tampilkan);
            data.dibaca.forEach(function (id) {
                const c = daftar.querySelector('[data-id="' + id + '"] .tanda-baca');
                if (c) c.classList.add('dibaca');
            });
            mengetik.hidden = !data.sedangMengetik;
            if (data.pesan.length || data.sedangMengetik) turunKeBawah();
        } catch (e) { /* koneksi putus sebentar, coba lagi nanti */ }
    }

    async function kirim(isi) {
        isi = isi.trim();
        if (!isi) return;
        const res = await fetch(urlKirim, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ isi: isi }),
        });
        if (res.ok) {
            const data = await res.json();
            tampilkan(data.pesan);
            turunKeBawah();
            setTimeout(ambilPesanBaru, 800);
        } else {
            alert('Pesan gagal dikirim. Coba lagi.');
        }
    }

    const form = document.getElementById('form-chat');
    if (form) {
        const input = document.getElementById('isi-chat');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            kirim(input.value);
            input.value = '';
            input.focus();
        });
        document.querySelectorAll('.pesan-cepat .chip').forEach(function (chip) {
            chip.addEventListener('click', function () { kirim(chip.dataset.isi); });
        });
    }

    turunKeBawah();
    setInterval(ambilPesanBaru, 3000);
})();
