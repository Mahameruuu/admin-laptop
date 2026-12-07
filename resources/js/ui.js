/* Komponen interaktif umum: modal konfirmasi, tab, input rupiah, cegah submit ganda. */

export const formatRupiah = (n) => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
export const angka = (s) => parseInt(String(s ?? '').replace(/\D/g, ''), 10) || 0;

/**
 * <form data-confirm="Pesan" data-confirm-title="Judul" data-confirm-ok="Ya" data-confirm-danger>
 * Menampilkan modal sebelum form dikirim (hapus, batal transaksi, konfirmasi pembayaran).
 */
function initConfirm() {
    const modal = document.getElementById('confirm-modal');
    if (!modal) return;
    const title = modal.querySelector('[data-cm-title]');
    const message = modal.querySelector('[data-cm-message]');
    const ok = modal.querySelector('[data-cm-ok]');
    let target = null;

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            target = form;
            title.textContent = form.dataset.confirmTitle || 'Konfirmasi';
            message.textContent = form.dataset.confirm;
            ok.textContent = form.dataset.confirmOk || 'Ya, lanjutkan';
            ok.className = form.hasAttribute('data-confirm-danger') ? 'btn-danger' : 'btn-primary';
            modal.showModal();
        });
    });

    ok.addEventListener('click', () => {
        if (!target) return;
        modal.close();
        target.dataset.confirmed = '1';
        target.requestSubmit();
    });
    modal.querySelectorAll('[data-modal-close]').forEach((b) => b.addEventListener('click', () => modal.close()));
}

/** Modal biasa: <button data-modal-open="id-dialog">. */
function initModals() {
    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        const dlg = document.getElementById(btn.dataset.modalOpen);
        btn.addEventListener('click', () => dlg?.showModal());
    });
    document.querySelectorAll('dialog [data-modal-close]').forEach((b) => {
        b.addEventListener('click', () => b.closest('dialog').close());
    });
}

/** Tombol submit dinonaktifkan setelah diklik: cegah transaksi/pembayaran tercatat ganda. */
function initSubmitOnce() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || form.method.toLowerCase() === 'get') return;
        setTimeout(() => {
            if (e.defaultPrevented) return;
            form.querySelectorAll('button[type="submit"]').forEach((b) => {
                b.disabled = true;
                b.dataset.label = b.textContent;
                b.textContent = 'Memproses...';
            });
        }, 0);
    });
}

/**
 * Tab: <div data-tabs data-tabs-input="nama_input_hidden">
 *        <button data-tab="CASH">..</button> ... <div data-tab-panel="CASH">..</div>
 */
function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach((box) => {
        const tabs = box.querySelectorAll('[data-tab]');
        const panels = box.querySelectorAll('[data-tab-panel]');
        const hidden = box.dataset.tabsInput ? box.querySelector(`input[name="${box.dataset.tabsInput}"]`) : null;
        const pilih = (key) => {
            tabs.forEach((t) => t.setAttribute('aria-selected', String(t.dataset.tab === key)));
            panels.forEach((p) => p.classList.toggle('hidden', p.dataset.tabPanel !== key));
            if (hidden) hidden.value = key;
            box.dispatchEvent(new CustomEvent('tab-change', { detail: key }));
        };
        tabs.forEach((t) => t.addEventListener('click', () => pilih(t.dataset.tab)));
        pilih(hidden?.value || tabs[0]?.dataset.tab);
    });
}

/** Input nominal otomatis diberi titik ribuan: 3000000 -> 3.000.000 */
export function initRupiahInputs(root = document) {
    root.querySelectorAll('input[data-rupiah]').forEach((input) => {
        if (input.dataset.rupiahReady) return;
        input.dataset.rupiahReady = '1';
        const rapikan = () => {
            const n = angka(input.value);
            input.value = n ? n.toLocaleString('id-ID') : '';
        };
        input.addEventListener('input', rapikan);
        rapikan();
    });
}

/** <select data-auto-submit>: filter langsung diterapkan saat pilihan diganti. */
function initAutoSubmit() {
    document.querySelectorAll('select[data-auto-submit]').forEach((sel) => {
        sel.addEventListener('change', () => sel.form?.requestSubmit());
    });
}

function initAlerts() {
    document.querySelectorAll('[data-dismiss]').forEach((b) => b.addEventListener('click', () => b.closest('[data-alert]')?.remove()));
}

export function initUi() {
    initConfirm();
    initModals();
    initSubmitOnce();
    initTabs();
    initAutoSubmit();
    initRupiahInputs();
    initAlerts();
}
