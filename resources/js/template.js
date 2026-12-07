/*
 * Perilaku template TailwindAdmin (dari tem_tailwind/js/app.js):
 * tema gelap/terang, menu kiri di layar kecil, submenu, dropdown,
 * bayangan menu atas saat scroll, dan pencarian menu.
 */
export function initTemplate() {
    const html = document.documentElement;

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const gelap = html.classList.toggle('dark');
            try { localStorage.setItem('tema', gelap ? 'dark' : 'light'); } catch (e) { /* abaikan */ }
            document.dispatchEvent(new CustomEvent('theme-changed'));
        });
    });

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const bukaSidebar = () => { sidebar?.classList.remove('-translate-x-full'); overlay?.classList.remove('hidden'); };
    const tutupSidebar = () => { sidebar?.classList.add('-translate-x-full'); overlay?.classList.add('hidden'); };
    document.querySelectorAll('[data-sidebar-open]').forEach((b) => b.addEventListener('click', bukaSidebar));
    document.querySelectorAll('[data-sidebar-close]').forEach((b) => b.addEventListener('click', tutupSidebar));
    overlay?.addEventListener('click', tutupSidebar);

    document.querySelectorAll('[data-submenu-toggle]').forEach((btn) => {
        const isi = btn.parentElement.querySelector('.submenu');
        const panah = btn.querySelector('.submenu-arrow');
        if (btn.dataset.open === '1') panah?.classList.add('rotate-180');
        btn.addEventListener('click', () => {
            const tertutup = isi.classList.toggle('hidden');
            panah?.classList.toggle('rotate-180', !tertutup);
            btn.setAttribute('aria-expanded', String(!tertutup));
        });
    });

    const tutupSemuaDropdown = () => document.querySelectorAll('[data-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
    document.querySelectorAll('[data-dropdown]').forEach((dd) => {
        const tombol = dd.querySelector('[data-dropdown-toggle]');
        const menu = dd.querySelector('[data-dropdown-menu]');
        tombol.addEventListener('click', (e) => {
            e.stopPropagation();
            const terbuka = !menu.classList.contains('hidden');
            tutupSemuaDropdown();
            if (!terbuka) menu.classList.remove('hidden');
            tombol.setAttribute('aria-expanded', String(!terbuka));
        });
    });
    document.addEventListener('click', (e) => { if (!e.target.closest('[data-dropdown-menu]')) tutupSemuaDropdown(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { tutupSemuaDropdown(); tutupSidebar(); } });

    const header = document.getElementById('header');
    if (header) {
        const cekScroll = () => header.classList.toggle('is-sticky', window.scrollY > 50);
        window.addEventListener('scroll', cekScroll, { passive: true });
        cekScroll();
    }

    // Pencarian menu (hasil dibuat dengan textContent -> aman dari XSS).
    const input = document.getElementById('search-menu');
    const hasil = document.getElementById('search-result');
    if (input && hasil) {
        const semuaMenu = [...document.querySelectorAll('#sidebar [data-search]')]
            .map((a) => ({ nama: a.dataset.search, url: a.getAttribute('href') }));
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            hasil.replaceChildren();
            if (!q) { hasil.classList.add('hidden'); return; }
            const cocok = semuaMenu.filter((m) => m.nama.toLowerCase().includes(q));
            if (!cocok.length) {
                const p = document.createElement('p');
                p.className = 'text-center font-medium';
                p.textContent = 'Menu tidak ditemukan';
                hasil.appendChild(p);
            }
            cocok.forEach((m) => {
                const a = document.createElement('a');
                a.href = m.url;
                a.className = 'search-item';
                a.textContent = m.nama;
                hasil.appendChild(a);
            });
            hasil.classList.remove('hidden');
        });
        document.addEventListener('click', (e) => {
            if (e.target !== input && !hasil.contains(e.target)) hasil.classList.add('hidden');
        });
    }
}
