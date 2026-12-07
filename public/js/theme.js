/* Dipasang di <head> sebelum halaman tampil supaya tema tidak berkedip. */
(function () {
    var tema = 'light';
    try { tema = localStorage.getItem('tema') || 'light'; } catch (e) {}
    if (tema === 'dark') document.documentElement.classList.add('dark');
})();
