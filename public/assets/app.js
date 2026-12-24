// Semua interaksi di sini hanya mempermudah. Pemeriksaan sebenarnya tetap dilakukan di server.
const satu = (s, akar = document) => akar.querySelector(s);
const semua = (s, akar = document) => [...akar.querySelectorAll(s)];

// ---- Alat bantu animasi. Kalau pengguna memilih "kurangi gerakan", isinya langsung tampil ----
const pelan = matchMedia('(prefers-reduced-motion: reduce)').matches;
const HALUS = 'cubic-bezier(.16, 1, .3, 1)';
const gerak = (el, bingkai, atur) => (pelan ? null : el.animate(bingkai, { easing: HALUS, fill: 'backwards', ...atur }));
const saatTerlihat = (el, lakukan, bagian = 0.3) => {
  const mata = new IntersectionObserver((isi) => { if (isi.some((i) => i.isIntersecting)) { mata.disconnect(); lakukan(); } }, { threshold: bagian, rootMargin: '0px 0px -12% 0px' }); // tepi bawah layar tidak dihitung, supaya animasinya tidak terlewat
  mata.observe(el);
};

// ---- Menu di layar kecil ----
semua('[data-menu]').forEach((tombol) => {
  const menu = document.getElementById(tombol.dataset.menu);
  tombol.addEventListener('click', () => {
    const buka = tombol.getAttribute('aria-expanded') !== 'true';
    tombol.setAttribute('aria-expanded', buka);
    menu.classList.toggle('hidden', !buka);
    menu.classList.toggle('flex', buka);
  });
});

// ---- Pesan: bisa ditutup, pesan sukses hilang sendiri ----
semua('[data-pesan]').forEach((pesan) => {
  satu('button', pesan).addEventListener('click', () => pesan.remove());
  if (pesan.dataset.pesan === 'sukses') setTimeout(() => pesan.remove(), 7000);
});

// ---- Konfirmasi sebelum aksi penting ----
const kotak = document.getElementById('konfirmasi');
document.addEventListener('click', (ev) => {
  const tombol = ev.target.closest('[data-konfirmasi]');
  if (!tombol || !kotak) return;
  ev.preventDefault();
  satu('#konfirmasi-isi').textContent = tombol.dataset.konfirmasi;
  kotak.returnValue = '';
  kotak.onclose = () => { if (kotak.returnValue === 'ya') tombol.form.requestSubmit(tombol); }; // requestSubmit tidak memicu klik, jadi tidak bertanya dua kali
  kotak.showModal();
});

// ---- Hero: lensa yang mengikuti kursor ----
semua('[data-senter]').forEach((hero) => {
  const POSISI = [0.85, 0.7]; // sama dengan object-position di CSS
  const RANSEL = [842 / 1024, 512 / 683];
  const foto = satu('.hero-foto', hero);
  const temuan = satu('[data-temuan]', hero);
  const petunjuk = satu('[data-petunjuk]', hero);
  let kini = null, tuju = null, jalan = false;
  let mulai = 0, dipegang = false; // mulai > 0: lensa sedang menyapu sendiri. dipegang: pengunjung sudah menggerakkannya

  // Letak ransel di layar, setelah foto dipotong oleh object-fit: cover
  const letakRansel = () => {
    const w = hero.clientWidth, h = hero.clientHeight;
    const skala = Math.max(w / (foto.naturalWidth || 1024), h / (foto.naturalHeight || 683));
    const lebar = (foto.naturalWidth || 1024) * skala, tinggi = (foto.naturalHeight || 683) * skala;
    return [(w - lebar) * POSISI[0] + lebar * RANSEL[0], (h - tinggi) * POSISI[1] + tinggi * RANSEL[1]];
  };
  // Jalur sapuan pembuka berbentuk angka 8, di bagian foto yang tidak tertutup tulisan
  const jalur = (t) => {
    const w = hero.clientWidth, h = hero.clientHeight, lebar = w >= 1024, sudut = t * 2 * Math.PI;
    return lebar ? [w * (0.74 + 0.16 * Math.sin(sudut)), h * (0.36 + 0.17 * Math.sin(2 * sudut))] : [w * (0.5 + 0.28 * Math.sin(sudut)), 80 + 8 * Math.sin(2 * sudut)];
  };
  const gambar = (kiniMs) => {
    if (mulai) {
      const t = Math.min(1, Math.max(0, (kiniMs - mulai) / 3600));
      tuju = jalur(t * t * (3 - 2 * t));
      if (t === 1) mulai = 0;
    }
    const laju = pelan ? 1 : 0.18;
    kini = kini.map((v, i) => v + (tuju[i] - v) * laju);
    hero.style.setProperty('--x', kini[0] + 'px');
    hero.style.setProperty('--y', kini[1] + 'px');
    const [rx, ry] = letakRansel();
    if (dipegang && temuan.hidden && Math.hypot(kini[0] - rx, kini[1] - ry) < 45) {
      temuan.hidden = false;
      temuan.style.left = Math.min(rx - 80, hero.clientWidth - temuan.offsetWidth - 16) + 'px';
      temuan.style.top = ry - 110 + 'px';
      petunjuk.textContent = 'Kamu menemukannya. Pemilik barang hilang juga berharap begitu.';
    }
    jalan = mulai > 0 || Math.hypot(tuju[0] - kini[0], tuju[1] - kini[1]) > 0.5;
    if (jalan) requestAnimationFrame(gambar);
  };
  const nyalakan = (letak) => {
    if (kini) return;
    kini = letak;
    hero.style.setProperty('--r', (innerWidth < 640 ? 64 : 105) + 'px');
    hero.dataset.hidup = '';
  };
  const arahkan = (ev) => {
    const k = hero.getBoundingClientRect();
    tuju = [ev.clientX - k.left, ev.clientY - k.top];
    mulai = 0;
    dipegang = true;
    nyalakan([...tuju]);
    if (!jalan) { jalan = true; requestAnimationFrame(gambar); }
  };
  hero.addEventListener('pointermove', arahkan);
  hero.addEventListener('pointerdown', arahkan);
  // Sapuan pembuka dimulai setelah fotonya ada, supaya lensa tidak menerangi latar kosong
  const sapu = () => setTimeout(() => {
    if (kini) return;
    nyalakan(jalur(0));
    tuju = [...kini];
    if (!pelan) mulai = performance.now();
    jalan = true;
    requestAnimationFrame(gambar);
  }, pelan ? 0 : 2100); // setelah cahaya pembuka lewat
  const nyala = () => {
    if (performance.now() < 4000) hero.dataset.nyala = ''; // lewat dari itu tirai cadangan di CSS sudah terbuka sendiri
    sapu();
  };
  if (foto.complete) nyala(); else ['load', 'error'].forEach((k) => foto.addEventListener(k, nyala, { once: true }));
});

// ---- Cahaya yang mengikuti kursor (kategori dan ajakan di bawah) ----
semua('[data-cahaya]').forEach((wadah) => {
  const sasaran = wadah.matches('.cahaya') ? [wadah] : semua('.cahaya', wadah);
  wadah.addEventListener('pointermove', (ev) => {
    if (ev.pointerType !== 'mouse') return;
    wadah.dataset.hidup = '';
    sasaran.forEach((s) => {
      const k = s.getBoundingClientRect();
      s.style.setProperty('--mx', ev.clientX - k.left + 'px');
      s.style.setProperty('--my', ev.clientY - k.top + 'px');
    });
  });
  wadah.addEventListener('pointerleave', () => { delete wadah.dataset.hidup; });
});

// ---- Foto menyala bergiliran saat pertama terlihat ----
const siapkanGelombang = (akar = document) => {
  if (pelan) return;
  semua('[data-gelombang]', akar).forEach((wadah) => {
    wadah.dataset.gelombang = 'siap';
    saatTerlihat(wadah, () => {
      wadah.dataset.gelombang = '';
      semua('img', wadah).forEach((foto, i) => gerak(foto, { filter: ['brightness(.3) saturate(.3)', 'none'] }, { duration: 800, delay: Math.min(i, 8) * 80, easing: 'ease-out' }));
    }, 0.15);
  });
};
siapkanGelombang();

// ---- Filter status dan nomor halaman: ganti daftar tanpa memuat ulang halaman ----
const daftar = document.getElementById('barang');
if (daftar && window.fetch) {
  let tampil = location.pathname + location.search, permintaan = 0;
  // Kartu yang tetap ada bergeser dari tempat lamanya, kartu baru muncul perlahan.
  // Tidak memakai startViewTransition karena browser menolak klik selama animasinya berjalan
  const letakKartu = () => new Map(semua('.kartu', daftar).map((k) => [k.href, k.getBoundingClientRect()]));
  const geserKartu = (lama) => semua('.kartu', daftar).forEach((k) => {
    const dari = lama.get(k.href), kini = k.getBoundingClientRect();
    if (dari) gerak(k, { transform: [`translate(${dari.left - kini.left}px, ${dari.top - kini.top}px)`, 'none'] }, { duration: 450 });
    else gerak(k, { opacity: [0, 1], transform: ['scale(.94)', 'none'] }, { duration: 350, delay: 80 });
  });
  daftar.addEventListener('click', async (ev) => {
    const pil = ev.target.closest('a.pil');
    if (!pil || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return;
    ev.preventDefault();
    const alamat = pil.href, nomor = ++permintaan;
    daftar.setAttribute('aria-busy', 'true');
    try {
      const balasan = await fetch(alamat);
      if (!balasan.ok) throw new Error(balasan.status);
      const baru = new DOMParser().parseFromString(await balasan.text(), 'text/html').getElementById('barang');
      if (nomor !== permintaan) return; // sudah ada klik yang lebih baru
      const pasang = () => {
        // Tombol status tidak diganti, hanya ditandai ulang. Kalau diganti, klik yang sedang berjalan bisa hilang
        semua('[data-isi]', daftar).forEach((lama, i) => lama.replaceChildren(...semua('[data-isi]', baru)[i].childNodes));
        const pilBaru = semua('nav[data-status] a.pil', baru);
        semua('nav[data-status] a.pil', daftar).forEach((p, i) => (pilBaru[i].hasAttribute('aria-current') ? p.setAttribute('aria-current', 'true') : p.removeAttribute('aria-current')));
        daftar.removeAttribute('aria-busy');
        if (!daftar.contains(document.activeElement)) semua('a.pil', daftar).find((p) => p.href === alamat)?.focus({ preventScroll: true });
      };
      history.pushState(null, '', alamat);
      tampil = location.pathname + location.search;
      const lama = letakKartu();
      pasang();
      geserKartu(lama);
    } catch { if (nomor === permintaan) location.href = alamat; }
  });
  window.addEventListener('popstate', () => { if (location.pathname + location.search !== tampil) location.reload(); });
}

// ---- Contoh pencocokan label (skor Jaccard, sama seperti di app/cocok.php) ----
semua('[data-cocok]').forEach((contoh) => {
  const angka = satu('[data-angka]', contoh), batang = satu('[data-batang]', contoh);
  const panel = () => semua('[data-panel]:not([hidden])', contoh);
  let skor = 0, tampil = 0, hitungan = 0;
  // Angka besar berjalan ke nilai barunya. Pembaca layar hanya mendengar nilai akhir dari <output>
  const jalankanAngka = () => {
    cancelAnimationFrame(hitungan);
    batang.style.width = skor + '%';
    const dari = tampil, awal = performance.now();
    const langkah = (ms) => {
      const t = pelan ? 1 : Math.min(1, Math.max(0, (ms - awal) / 500));
      tampil = Math.round(dari + (skor - dari) * (1 - (1 - t) ** 3));
      angka.textContent = tampil + '%';
      if (t < 1) hitungan = requestAnimationFrame(langkah);
    };
    langkah(awal);
  };
  const hitung = () => {
    const nyala = panel().map((p) => semua('[aria-pressed="true"]', p));
    const [a, b] = nyala.map((n) => new Set(n.map((t) => t.textContent)));
    const sama = [...a].filter((l) => b.has(l)), total = new Set([...a, ...b]).size;
    semua('.label-foto', contoh).forEach((t) => t.toggleAttribute('data-sama', sama.includes(t.textContent)));
    skor = total ? Math.round((sama.length / total) * 100) : 0;
    satu('[data-skor]', contoh).textContent = skor + '%';
    satu('[data-hitung]', contoh).textContent = `${sama.length} label sama dari ${total} label berbeda`;
    satu('[data-arti]', contoh).textContent = skor ? 'Muncul di \u201cMungkin cocok\u201d.' : 'Tidak muncul di \u201cMungkin cocok\u201d.';
    return sama;
  };
  // Garis menyapu foto dari atas ke bawah, lalu labelnya keluar satu per satu
  const pindai = (daftarPanel) => {
    contoh.dataset.cocok = '';
    daftarPanel.forEach((p) => {
      gerak(satu('.gelap', p), { opacity: [1, 1], clipPath: ['inset(0 0 0 0)', 'inset(100% 0 0 0)'] }, { duration: 900, easing: 'ease-in-out' });
      gerak(satu('.garis-pindai', p), [{ transform: 'translateY(-100%)', opacity: 1 }, { transform: 'none', opacity: 1, offset: 0.9 }, { transform: 'none', opacity: 0 }], { duration: 1000, easing: 'ease-in-out' });
      semua('.label-foto', p).forEach((l, i) => gerak(l, { opacity: [0, 1], transform: ['translateY(-12px) scale(.8)', 'none'] }, { duration: 400, delay: 450 + i * 110 }));
    });
    setTimeout(jalankanAngka, pelan ? 0 : 800);
  };
  contoh.addEventListener('click', (ev) => {
    const label = ev.target.closest('.label-foto');
    if (!label) return;
    label.setAttribute('aria-pressed', label.getAttribute('aria-pressed') !== 'true');
    // Label yang baru saja cocok berdenyut di kedua foto
    if (hitung().includes(label.textContent)) semua('[data-sama]', contoh).filter((l) => l.textContent === label.textContent).forEach((l) => gerak(l, { transform: ['scale(1)', 'scale(1.14)', 'none'] }, { duration: 350 }));
    jalankanAngka();
  });
  contoh.addEventListener('change', (ev) => {
    semua('[data-panel]', contoh).forEach((p) => { if (p.dataset.panel !== 'hilang') p.hidden = p.dataset.panel !== ev.target.value; });
    hitung();
    pindai(panel().slice(1));
  });
  const ulang = satu('[data-pindai]', contoh);
  ulang.hidden = false;
  ulang.addEventListener('click', () => { tampil = 0; angka.textContent = '0%'; batang.style.width = '0'; pindai(panel()); });
  hitung();
  if (pelan) { jalankanAngka(); return; }
  contoh.dataset.cocok = 'siap';
  angka.textContent = '0%';
  batang.style.width = '0';
  saatTerlihat(satu('[data-panel]', contoh), () => pindai(panel()), 0.5);
});

// ---- Contoh pemeriksaan klaim: pengunjung menjadi admin ----
semua('[data-sidang]').forEach((contoh) => {
  const kartu = semua('li', contoh), akhir = satu('[data-akhir]', contoh), cap = satu('[data-cap]', contoh);
  const lanjut = satu('[data-lanjut]', contoh), putus = semua('[data-putus]', contoh), kabar = satu('[data-kabar]', contoh);
  const banyak = kartu.length - 1;
  let ke = 0, tepat = 0;
  const pilihan = { setuju: 'Disetujui', tolak: 'Ditolak' };
  const buka = (nomor, fokus) => {
    ke = nomor;
    kartu.forEach((k, i) => { k.toggleAttribute('data-kini', i === ke); });
    cap.hidden = true;
    putus.forEach((t) => { t.hidden = ke === banyak; });
    lanjut.hidden = ke !== banyak;
    satu('h3', contoh).textContent = ke === banyak ? 'Hasil' : `Jawaban pengklaim ${ke + 1} dari ${banyak}`;
    if (ke === banyak) {
      satu('[data-jumlah]', contoh).textContent = tepat === banyak ? 'Semua keputusanmu tepat.' : `${tepat} dari ${banyak} keputusanmu tepat.`;
      lanjut.textContent = 'Ulangi';
    }
    if (!fokus) return;
    kabar.textContent = satu('p', kartu[ke]).textContent;
    (ke === banyak ? lanjut : putus[0]).focus({ preventScroll: true });
    gerak(kartu[ke], { opacity: [0, 1], transform: ['translateX(40px)', 'none'] }, { duration: 400 });
  };
  putus.forEach((tombol) => tombol.addEventListener('click', () => {
    const kini = kartu[ke], jawab = tombol.dataset.putus, benar = jawab === kini.dataset.benar;
    if (benar) tepat += 1;
    kini.dataset.putusKu = jawab;
    const nilai = satu('[data-nilai]', kini);
    nilai.textContent = benar ? 'Tepat.' : `Kurang tepat, seharusnya ${kini.dataset.benar === 'setuju' ? 'disetujui' : 'ditolak'}.`;
    nilai.className = benar ? 'text-green-800' : 'text-red-700';
    kabar.textContent = satu('[data-alasan]', kini).textContent;
    cap.dataset.cap = jawab;
    cap.textContent = pilihan[jawab];
    cap.hidden = false;
    gerak(cap, { opacity: [0, 1], scale: ['2.2', '1'] }, { duration: 260, easing: 'cubic-bezier(.5, 0, .9, .6)' });
    gerak(satu('[data-alasan]', kini), { opacity: [0, 1], transform: ['translateY(8px)', 'none'] }, { duration: 350, delay: 180 });
    putus.forEach((t) => { t.hidden = true; });
    lanjut.hidden = false;
    lanjut.textContent = ke === banyak - 1 ? 'Lihat hasil' : 'Klaim berikutnya';
    lanjut.focus({ preventScroll: true });
  }));
  lanjut.addEventListener('click', () => {
    if (ke === banyak) { tepat = 0; kartu.forEach((k) => { delete k.dataset.putusKu; }); buka(0, true); } else buka(ke + 1, true);
  });
  akhir.hidden = false;
  satu('[data-aksi]', contoh).hidden = false;
  contoh.dataset.main = '';
  buka(0, false);
});

// ---- Ajakan terakhir: nama barang berganti satu putaran, lalu berhenti ----
semua('[data-putar]').forEach((kata) => {
  if (pelan) return;
  saatTerlihat(kata, async () => {
    for (const isi of kata.dataset.putar.split(',')) {
      await new Promise((r) => setTimeout(r, 900));
      await gerak(kata, { opacity: [1, 0], transform: ['none', 'translateY(-.5em)'] }, { duration: 160, easing: 'ease-in' }).finished;
      kata.textContent = isi;
      gerak(kata, { opacity: [0, 1], transform: ['translateY(.5em)', 'none'] }, { duration: 350 });
    }
  }, 0.6);
});

// ---- Rak loker di atas footer: seret dengan mouse atau usap di layar sentuh ----
semua('.loker').forEach((rak) => {
  let seret = null, laju = 0, luncur = 0;
  const tengah = () => { rak.scrollLeft = (rak.scrollWidth - rak.clientWidth) / 2; };
  rak.dataset.siap = '';
  const gambar = satu('img', rak);
  if (gambar.complete) tengah(); else gambar.addEventListener('load', tengah, { once: true });
  // Layar sentuh sudah punya geser bawaan, jadi seret hanya untuk mouse
  rak.addEventListener('pointerdown', (ev) => {
    if (ev.pointerType !== 'mouse' || ev.button) return;
    cancelAnimationFrame(luncur);
    rak.setPointerCapture(ev.pointerId);
    seret = { x: ev.clientX, waktu: ev.timeStamp };
    laju = 0;
  });
  rak.addEventListener('pointermove', (ev) => {
    if (!seret) return;
    const jarak = seret.x - ev.clientX, lama = Math.max(1, ev.timeStamp - seret.waktu);
    rak.scrollLeft += jarak;
    laju = laju * 0.6 + (jarak / lama) * 0.4;
    seret = { x: ev.clientX, waktu: ev.timeStamp };
  });
  const lepas = (ev) => {
    if (!seret) return;
    if (pelan || ev.timeStamp - seret.waktu > 80) laju = 0; // sudah berhenti sebelum dilepas
    seret = null;
    let akhir = performance.now();
    const jalan = (ms) => {
      const dt = Math.min(40, Math.max(0, ms - akhir));
      akhir = ms;
      rak.scrollLeft += laju * dt;
      laju *= 0.995 ** dt;
      if (Math.abs(laju) > 0.03) luncur = requestAnimationFrame(jalan);
    };
    luncur = requestAnimationFrame(jalan);
  };
  rak.addEventListener('pointerup', lepas);
  rak.addEventListener('pointercancel', lepas);
});

// ---- Password: tombol lihat, Caps Lock, dan kekuatan ----
semua('[data-lihat]').forEach((tombol) => {
  const kolom = document.getElementById(tombol.dataset.lihat);
  const caps = satu('[data-caps]');
  tombol.addEventListener('click', () => {
    const lihat = kolom.type === 'password';
    kolom.type = lihat ? 'text' : 'password';
    tombol.setAttribute('aria-pressed', lihat);
    tombol.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Tampilkan password');
  });
  kolom.addEventListener('keyup', (ev) => { caps.hidden = !ev.getModifierState?.('CapsLock'); });
  kolom.form.addEventListener('submit', () => { kolom.type = 'password'; }); // supaya browser tidak menyimpannya sebagai teks biasa
});
semua('[data-kuat]').forEach((kolom) => {
  const teks = document.getElementById(kolom.dataset.kuat), batang = semua('.kuat');
  kolom.addEventListener('input', () => {
    const p = kolom.value, jenis = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((r) => r.test(p)).length;
    const nilai = p.length < 8 ? (p ? 1 : 0) : p.length >= 14 || (p.length >= 10 && jenis >= 3) ? 3 : 2;
    batang.forEach((b, i) => { if (i < nilai) b.dataset.nyala = nilai; else delete b.dataset.nyala; });
    teks.textContent = p.length < 8 ? `Minimal 8 karakter.${p ? ` Kurang ${8 - p.length} lagi.` : ''}` : nilai === 3 ? 'Password kuat.' : 'Cukup. Lebih panjang lebih aman.';
  });
});

// ---- Form laporan ----
const berubah = (el) => el.dispatchEvent(new Event('input', { bubbles: true }));
semua('[data-tanggal]').forEach((tombol) => tombol.addEventListener('click', () => {
  const kolom = document.getElementById('tanggal');
  kolom.value = tombol.dataset.tanggal;
  berubah(kolom);
}));
semua('[data-hitung][maxlength]').forEach((kolom) => {
  const teks = document.getElementById(kolom.dataset.hitung);
  kolom.addEventListener('input', () => { teks.textContent = `${kolom.value.length}/${kolom.maxLength}`; });
});
semua('input[data-preview]').forEach((input) => {
  const gambar = [document.getElementById(input.dataset.preview), satu('[data-kartu-foto]')];
  const error = document.getElementById(input.dataset.error);
  const zona = input.closest('[data-zona]');
  let alamat = '';
  input.addEventListener('change', () => {
    const file = input.files[0];
    let masalah = '';
    if (file && !['image/jpeg', 'image/png'].includes(file.type)) masalah = 'Foto harus JPG atau PNG.';
    else if (file && file.size > 5 * 1024 * 1024) masalah = 'Ukuran foto melebihi 5 MB.';
    if (alamat) URL.revokeObjectURL(alamat);
    if (masalah) input.value = '';
    error.textContent = masalah;
    error.hidden = !masalah;
    alamat = file && !masalah ? URL.createObjectURL(file) : '';
    gambar.forEach((g) => { g.hidden = !alamat; if (alamat) g.src = alamat; else g.removeAttribute('src'); });
  });
  const atas = (nyala) => (ev) => { ev.preventDefault(); zona.toggleAttribute('data-atas', nyala); };
  zona.addEventListener('dragover', atas(true));
  zona.addEventListener('dragleave', atas(false));
  zona.addEventListener('drop', (ev) => {
    atas(false)(ev);
    if (!ev.dataTransfer.files.length) return;
    const satuFile = new DataTransfer();
    satuFile.items.add(ev.dataTransfer.files[0]);
    input.files = satuFile.files;
    input.dispatchEvent(new Event('change'));
  });
});
semua('[data-lapor]').forEach((halaman) => {
  const form = satu('form', halaman), awal = {};
  semua('[data-salin]', halaman).forEach((t) => { awal[t.dataset.salin] = t.textContent; });
  const segarkan = () => {
    semua('[data-salin]', halaman).forEach((t) => {
      let isi = form.elements[t.dataset.salin].value.trim();
      if (isi && t.dataset.salin === 'tanggal') isi = new Date(isi + 'T00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
      t.textContent = isi || awal[t.dataset.salin];
    });
    semua('[data-kartu]', halaman).forEach((b) => { b.hidden = b.dataset.kartu !== form.elements.jenis.value; });
  };
  form.addEventListener('input', segarkan);
  segarkan();
});
// Upload butuh beberapa detik: cegah laporan terkirim dua kali
document.addEventListener('submit', (ev) => {
  const tombol = satu('[data-tunggu]', ev.target);
  if (tombol) { tombol.disabled = true; tombol.textContent = tombol.dataset.tunggu; }
});
window.addEventListener('pageshow', (ev) => { if (ev.persisted) location.reload(); });

// ---- Halaman detail ----
semua('[data-perbesar]').forEach((tombol) => {
  const besar = document.getElementById('foto-besar');
  tombol.addEventListener('click', () => {
    const foto = satu('img', tombol).cloneNode();
    foto.className = 'max-h-[92vh] max-w-full rounded-2xl';
    besar.replaceChildren(foto);
    besar.showModal();
  });
  besar.addEventListener('click', () => besar.close());
});
semua('[data-salin-tautan]').forEach((tombol) => tombol.addEventListener('click', () => {
  // navigator.clipboard hanya ada di HTTPS, sedangkan situs ini memakai HTTP
  const kolom = document.createElement('textarea');
  kolom.value = location.href;
  document.body.append(kolom);
  kolom.select();
  const ok = document.execCommand('copy');
  kolom.remove();
  const teks = satu('span', tombol);
  teks.textContent = ok ? 'Tautan disalin' : 'Salin dari kolom alamat';
  setTimeout(() => { teks.textContent = 'Salin tautan'; }, 2500);
}));

// ---- Admin: filter tabel ----
semua('[data-filter]').forEach((kolom) => {
  const baris = semua('tr', document.getElementById(kolom.dataset.filter)), kosong = satu('[data-filter-kosong]');
  kolom.addEventListener('input', () => {
    const kata = kolom.value.trim().toLowerCase();
    baris.forEach((b) => { b.hidden = !b.dataset.teks.includes(kata); });
    kosong.hidden = !kata || baris.some((b) => !b.hidden);
  });
  // Klik status di grafik: isi kolom filter, lalu tunjukkan tabelnya
  semua('[data-isi-filter]').forEach((tombol) => tombol.addEventListener('click', () => {
    kolom.value = tombol.dataset.isiFilter;
    kolom.dispatchEvent(new Event('input'));
    document.getElementById('semua-laporan').scrollIntoView();
    kolom.focus({ preventScroll: true });
  }));
});

// ---- Admin: angka tiap hari di grafik, lewat kursor, sentuhan, atau panah keyboard ----
semua('[data-grafik]').forEach((grafik) => {
  const hari = semua('[data-hari]', grafik), kotakAngka = satu('[data-petunjuk-grafik]', grafik);
  let kini = -1;
  const pilih = (i) => {
    if (i === kini) return;
    hari[kini]?.removeAttribute('data-pilih');
    kini = i;
    kotakAngka.hidden = i < 0;
    if (i < 0) return;
    const d = hari[i].dataset, judul = document.createElement('p');
    hari[i].setAttribute('data-pilih', '');
    judul.textContent = d.hari;
    kotakAngka.replaceChildren(judul, ...[['ditemukan', 'Ditemukan'], ['hilang', 'Hilang']].map(([k, nama]) => {
      const baris = document.createElement('p'), garis = document.createElement('i'), angka = document.createElement('b');
      garis.dataset.warna = k;
      angka.textContent = d[k];
      baris.append(garis, angka, ` ${nama}`);
      return baris;
    }));
    const slot = grafik.clientWidth / hari.length, kanan = (i + 1) * slot + 4; // di samping balok, supaya baloknya tidak tertutup
    kotakAngka.style.left = `${i < hari.length / 2 ? kanan : i * slot - 4 - kotakAngka.offsetWidth}px`;
  };
  const dariKursor = (ev) => { const r = grafik.getBoundingClientRect(); pilih(Math.min(hari.length - 1, Math.max(0, Math.floor(((ev.clientX - r.left) / r.width) * hari.length)))); };
  grafik.addEventListener('pointermove', dariKursor);
  grafik.addEventListener('pointerdown', dariKursor);
  grafik.addEventListener('pointerleave', (ev) => { if (ev.pointerType === 'mouse') pilih(-1); });
  grafik.addEventListener('blur', () => pilih(-1));
  grafik.addEventListener('keydown', (ev) => {
    const arah = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
    if (ev.key === 'Escape') pilih(-1);
    if (!arah) return;
    ev.preventDefault();
    pilih(kini < 0 ? hari.length - 1 : Math.min(hari.length - 1, Math.max(0, kini + arah)));
  });
});
