/*
 * Halaman nota: tombol [data-print] membuka dialog cetak browser.
 * ?print=1 di URL langsung membuka dialog cetak saat halaman selesai dimuat.
 */
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

if (new URLSearchParams(window.location.search).get('print') === '1') {
    window.addEventListener('load', () => setTimeout(() => window.print(), 300));
}
