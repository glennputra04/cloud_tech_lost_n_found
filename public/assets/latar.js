// Latar bagian bawah beranda: barang hilang melayang pelan di belakang isi halaman.
// Barang yang diklik berarti ketemu: cincin dan centang muncul, barangnya hilang, lalu barang lain masuk dari tepi.
(() => {
  const kanvas = [...document.querySelectorAll('canvas[data-latar]')];
  if (!kanvas.length) return;
  const pelan = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Gambar tiap barang di kotak 64 x 64: [bentuk, warna isi, warna garis, tebal garis]
  const BARANG = {
    kunci: [['M20 14a13 13 0 1 0 0 26 13 13 0 0 0 0-26Zm-3 8a5 5 0 1 1 0 10 5 5 0 0 1 0-10ZM31 23h29v7h-4v7h-6v-7h-5v5h-5v-5h-9Z', '#fbbf24']],
    payung: [['M32 30v22a5 5 0 0 0 10 0', null, '#94a3b8', 3.5], ['M32 7C17 7 6 18 4 33c4-4 10-4 14 0 4-4 10-4 14 0 4-4 10-4 14 0 4-4 10-4 14 0C58 18 47 7 32 7Z', '#f43f5e'], ['M32 7c-8 6-13 15-14 26M32 7c8 6 13 15 14 26M32 3v4', null, '#9f1239', 2]],
    dompet: [['M13 15h36a7 7 0 0 1 7 7v26a7 7 0 0 1-7 7H13a6 6 0 0 1-6-6V21a6 6 0 0 1 6-6Z', '#b45309'], ['M9 23h45', null, '#7c2d12', 2], ['M43 31h15v11H43a5.500 5.500 0 0 1 0-11Z', '#7c2d12'], ['M44 34.500a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z', '#fbbf24']],
    hp: [['M22 5h20a6 6 0 0 1 6 6v42a6 6 0 0 1-6 6H22a6 6 0 0 1-6-6V11a6 6 0 0 1 6-6Z', '#a5b4fc'], ['M20 13h24v36H20Z', '#4338ca'], ['M20 13h24L20 40Z', '#6366f1'], ['M29 54h6', null, '#4338ca', 2.5]],
    headphone: [['M11 40v-6a21 21 0 0 1 42 0v6', null, '#94a3b8', 5], ['M10 35h5a4 4 0 0 1 4 4v13a4 4 0 0 1-4 4h-3a6 6 0 0 1-6-6V39a4 4 0 0 1 4-4ZM49 35h5a4 4 0 0 1 4 4v11a6 6 0 0 1-6 6h-3a4 4 0 0 1-4-4V39a4 4 0 0 1 4-4Z', '#ef4444']],
    kacamata: [['M17 24a12 12 0 1 0 0 24 12 12 0 0 0 0-24ZM47 24a12 12 0 1 0 0 24 12 12 0 0 0 0-24Z', '#bae6fd99', '#0ea5e9', 4], ['M29 34c2-3 4-3 6 0M5 34l3-13M59 34l-3-13', null, '#0ea5e9', 4]],
    botol: [['M25 4h14v9H25Z', '#0f766e'], ['M26 13h12c0 6 7 7 7 15v26a6 6 0 0 1-6 6H25a6 6 0 0 1-6-6V28c0-8 7-9 7-15Z', '#2dd4bf'], ['M19 34h26v12H19Z', '#ccfbf1']],
    buku: [['M14 6h34a4 4 0 0 1 4 4v44a4 4 0 0 1-4 4H16a6 6 0 0 1-6-6V10a4 4 0 0 1 4-4Z', '#16a34a'], ['M16 48h36v6H16a3 3 0 0 1 0-6Z', '#f0fdf4'], ['M21 17h21M21 25h13', null, '#dcfce7', 3]],
    kartu: [['M24 14 32 2l8 12', null, '#6366f1', 3], ['M10 14h44a4 4 0 0 1 4 4v34a4 4 0 0 1-4 4H10a4 4 0 0 1-4-4V18a4 4 0 0 1 4-4Z', '#e0e7ff'], ['M6 18a4 4 0 0 1 4-4h44a4 4 0 0 1 4 4v5H6Z', '#6366f1'], ['M13 30h13v17H13Z', '#818cf8'], ['M32 33h19M32 40h19M32 47h11', null, '#818cf8', 2.500]],
  };
  const nama = Object.keys(BARANG);
  // Setiap barang digambar sekali saja, lalu hanya ditempel. Jauh lebih ringan daripada menggambar ulang tiap bingkai
  const cap = Object.fromEntries(nama.map((n) => {
    const c = document.createElement('canvas'), g = c.getContext('2d');
    c.width = c.height = 192;
    g.scale(3, 3);
    g.lineCap = g.lineJoin = 'round';
    BARANG[n].forEach(([bentuk, isi, garis, tebal]) => {
      const p = new Path2D(bentuk);
      if (isi) { g.fillStyle = isi; g.fill(p, 'evenodd'); }
      if (garis) { g.strokeStyle = garis; g.lineWidth = tebal; g.stroke(p); }
    });
    return [n, c];
  }));

  const acak = (a, b) => a + Math.random() * (b - a);

  class Latar {
    constructor(c) {
      this.c = c;
      this.g = c.getContext('2d');
      this.wadah = c.parentElement;
      this.barang = [];
      this.cincin = [];
      this.disentuh = null;
      this.tampak = false;
      this.umur = 0;
      this.ukur();
      new ResizeObserver(() => { this.ukur(); if (!jalan) this.gambar(); }).observe(this.wadah);
      new IntersectionObserver(([i]) => { this.tampak = i.isIntersecting; bangunkan(); }).observe(this.wadah);
      if (pelan) return;
      this.wadah.addEventListener('pointermove', (ev) => {
        this.disentuh = ev.pointerType === 'mouse' ? this.cari(ev) : null;
        this.wadah.style.cursor = this.disentuh ? 'pointer' : '';
      });
      this.wadah.addEventListener('pointerleave', () => { this.disentuh = null; });
      this.wadah.addEventListener('click', (ev) => {
        const b = this.cari(ev);
        if (!b) return;
        b.ketemu = 0;
        this.cincin.push({ x: b.x, y: b.y, r: Math.max(26, b.u * 0.75), t: 0 });
        this.disentuh = null;
        this.wadah.style.cursor = '';
      });
    }
    // Barang di bawah kursor. Tombol, tautan, dan kartu di atasnya tetap didahulukan
    cari(ev) {
      if (ev.target.closest('a, button, input, label, select, img, [data-sidang]')) return null;
      const k = this.c.getBoundingClientRect(), x = ev.clientX - k.left, y = ev.clientY - k.top;
      return this.barang.find((b) => b.ketemu === null && Math.hypot(b.x - x, b.y - y) < Math.max(24, b.u * 0.6)) || null;
    }
    ukur() {
      const w = this.wadah.clientWidth, h = this.wadah.clientHeight, padat = Math.min(devicePixelRatio || 1, 1.5);
      if (w === this.w && h === this.h) return;
      const sx = w / (this.w || w), sy = h / (this.h || h);
      this.w = w; this.h = h;
      this.c.width = w * padat; this.c.height = h * padat;
      this.g.setTransform(padat, 0, 0, padat, 0, 0);
      this.barang.forEach((b) => { b.x *= sx; b.y *= sy; });
      const banyak = Math.round(Math.min(20, Math.max(8, (w * h) / 75000))), mulai = Math.floor(acak(0, nama.length));
      while (this.barang.length < banyak) {
        const dekat = acak(0.55, 1);
        this.barang.push({ n: nama[(mulai + this.barang.length) % nama.length], x: acak(0, w), y: acak(0, h), arah: acak(0, 2 * Math.PI), laju: 1, dekat, u: 66 * dekat * (w < 640 ? 0.75 : 1), fase: acak(0, 6), terang: 0, ketemu: null });
      }
      this.barang.length = banyak;
    }
    maju(dt) {
      this.umur += dt;
      for (const b of this.barang) {
        // ketemu: detik sejak diklik. Setelah beberapa saat, tempatnya diisi barang lain dari tepi kiri atau kanan
        if (b.ketemu !== null) {
          b.ketemu += dt;
          if (b.ketemu < 6) continue;
          const kiri = Math.random() < 0.5;
          Object.assign(b, { n: nama[Math.floor(acak(0, nama.length))], x: kiri ? -b.u : this.w + b.u, y: acak(0, this.h), arah: kiri ? 0 : Math.PI, laju: 1, terang: 0, ketemu: null });
        }
        const kena = b === this.disentuh;
        // Barang yang disentuh kursor melambat dan membesar, supaya mudah diklik
        b.laju += ((kena ? 0.1 : 1) - b.laju) * Math.min(1, dt * 6);
        b.terang += ((kena ? 1 : 0) - b.terang) * Math.min(1, dt * 6);
        b.arah += Math.sin(this.umur * 0.5 + b.fase * 3) * 0.6 * dt;
        b.x += Math.cos(b.arah) * 26 * b.dekat * b.laju * dt;
        b.y += (Math.sin(b.arah) * 16 * b.dekat + Math.sin(this.umur * 1.1 + b.fase) * 6) * b.laju * dt;
        // Keluar dari satu sisi, masuk lagi dari sisi lain
        if (b.x < -b.u) b.x = this.w + b.u; else if (b.x > this.w + b.u) b.x = -b.u;
        if (b.y < -b.u) b.y = this.h + b.u; else if (b.y > this.h + b.u) b.y = -b.u;
      }
      this.cincin = this.cincin.filter((c) => (c.t += dt / 1.8) < 1);
    }
    // Di belakang tulisan dibuat samar supaya tetap terbaca, di pinggir layar lebih jelas
    pekat(b) {
      const luar = Math.max(0, Math.min(1, (Math.abs(b.x - this.w / 2) - Math.min(576, this.w / 2 - 16)) / 50));
      return 0.28 + luar * 0.4 + b.terang * 0.3;
    }
    gambar() {
      const g = this.g, muncul = pelan ? 1 : Math.min(1, this.umur / 1.2);
      g.clearRect(0, 0, this.w, this.h);
      for (const b of this.barang) {
        const sisa = b.ketemu === null ? 1 : Math.max(0, 1 - b.ketemu / 0.3); // mengecil sampai hilang
        if (!sisa) continue;
        const u = b.u * (1 + 0.18 * b.terang) * sisa;
        g.save();
        g.globalAlpha = this.pekat(b) * muncul;
        g.translate(b.x, b.y);
        g.rotate(Math.sin(this.umur * 0.9 + b.fase) * 0.28 + (1 - sisa) * 2.5);
        g.drawImage(cap[b.n], -u / 2, -u / 2, u, u);
        g.restore();
      }
      g.lineCap = g.lineJoin = 'round';
      for (const { x, y, r, t } of this.cincin) {
        const buka = 1 - (1 - Math.min(1, t * 2)) ** 3, isi = r * 0.6 * Math.max(0, 1 - (1 - Math.min(1, Math.max(0, t - 0.08) * 4)) ** 3);
        g.globalAlpha = Math.min(1, (1 - t) * 2.5);
        g.strokeStyle = '#fbbf24'; g.lineWidth = 3;
        g.beginPath(); g.arc(x, y, r * (0.6 + 0.5 * buka), 0, 2 * Math.PI); g.stroke();
        g.fillStyle = '#fbbf24';
        g.beginPath(); g.arc(x, y, isi, 0, 2 * Math.PI); g.fill();
        g.strokeStyle = '#1e1b4b'; g.lineWidth = Math.max(0.1, isi * 0.2);
        g.beginPath(); g.moveTo(x - isi * 0.42, y + isi * 0.02); g.lineTo(x - isi * 0.1, y + isi * 0.34); g.lineTo(x + isi * 0.45, y - isi * 0.32); g.stroke();
      }
      g.globalAlpha = 1;
    }
  }

  let jalan = false, akhir = 0;
  const latar = [];
  const putar = (ms) => {
    const nyala = latar.filter((l) => l.tampak);
    jalan = nyala.length > 0;
    if (!jalan) return;
    const dt = Math.min(0.05, Math.max(0, (ms - akhir) / 1000)); // kalau tab sempat ditinggal, jangan melompat
    akhir = ms;
    nyala.forEach((l) => { l.maju(dt); l.gambar(); });
    requestAnimationFrame(putar);
  };
  const bangunkan = () => {
    if (pelan) { latar.forEach((l) => l.gambar()); return; }
    if (!jalan) { jalan = true; akhir = performance.now(); requestAnimationFrame(putar); }
  };
  kanvas.forEach((c) => latar.push(new Latar(c)));
})();
