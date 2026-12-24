// Konfirmasi sebelum aksi penting
document.addEventListener('click', (ev) => {
  const tombol = ev.target.closest('[data-konfirmasi]');
  if (tombol && !confirm(tombol.dataset.konfirmasi)) ev.preventDefault();
});

// Preview foto. Pemeriksaan sebenarnya tetap dilakukan di server.
document.querySelectorAll('input[data-preview]').forEach((input) => {
  const gambar = document.getElementById(input.dataset.preview);
  const error = document.getElementById(input.dataset.error);
  input.addEventListener('change', () => {
    const file = input.files[0];
    let masalah = '';
    if (file && !['image/jpeg', 'image/png'].includes(file.type)) masalah = 'Foto harus JPG atau PNG.';
    else if (file && file.size > 5 * 1024 * 1024) masalah = 'Ukuran foto melebihi 5 MB.';
    if (gambar.src) URL.revokeObjectURL(gambar.src);
    if (masalah) input.value = '';
    error.textContent = masalah;
    error.hidden = !masalah;
    gambar.hidden = !file || !!masalah;
    if (!gambar.hidden) gambar.src = URL.createObjectURL(file);
  });
});

// Upload butuh beberapa detik: cegah laporan terkirim dua kali
document.addEventListener('submit', (ev) => {
  const tombol = ev.target.querySelector('[data-tunggu]');
  if (tombol) { tombol.disabled = true; tombol.textContent = tombol.dataset.tunggu; }
});
window.addEventListener('pageshow', (ev) => { if (ev.persisted) location.reload(); });
