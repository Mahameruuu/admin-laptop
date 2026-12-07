/*
 * Form transaksi baru: tambah/hapus baris barang, hitung subtotal & total otomatis,
 * dan beri peringatan jika jumlah melebihi stok.
 * Catatan: ini hanya bantuan tampilan. Harga, stok, dan total tetap dihitung
 * ulang dan divalidasi di server (SaleService).
 */
import { angka, formatRupiah, initRupiahInputs } from '../ui';

export function initSaleForm() {
    const form = document.getElementById('sale-form');
    if (!form) return;

    const body = form.querySelector('[data-items]');
    const template = document.getElementById('item-row-template');
    const totalEl = form.querySelector('[data-total]');
    const addBtn = form.querySelector('[data-add-item]');
    const payType = form.querySelector('select[name="payment_type"]');
    const payMethod = form.querySelector('select[name="payment_method"]');
    const payAmount = form.querySelector('input[name="payment_amount"]');
    let index = body.querySelectorAll('[data-row]').length;
    let total = 0;

    const hitung = () => {
        total = 0;
        const dipakai = {};
        body.querySelectorAll('[data-row]').forEach((row) => {
            const opt = row.querySelector('select').selectedOptions[0];
            const qtyInput = row.querySelector('input[data-qty]');
            const harga = opt?.value ? Number(opt.dataset.price) : 0;
            const stok = opt?.value ? Number(opt.dataset.stock) : 0;
            const qty = Math.max(0, parseInt(qtyInput.value, 10) || 0);
            const sub = harga * qty;

            row.querySelector('[data-price-cell]').textContent = opt?.value ? formatRupiah(harga) : '-';
            row.querySelector('[data-subtotal-cell]').textContent = formatRupiah(sub);
            if (opt?.value) {
                qtyInput.max = String(stok);
                dipakai[opt.value] = (dipakai[opt.value] || 0) + qty;
            }

            const warn = row.querySelector('[data-stock-warning]');
            const lebih = opt?.value && dipakai[opt.value] > stok;
            warn.textContent = lebih ? `Stok tidak mencukupi (tersedia ${stok} unit)` : (opt?.value ? `Stok tersedia: ${stok}` : '');
            warn.classList.toggle('text-error', !!lebih);
            warn.classList.toggle('text-muted-foreground', !lebih);
            qtyInput.classList.toggle('is-invalid', !!lebih);
            total += sub;
        });
        totalEl.textContent = formatRupiah(total);
        form.querySelector('[data-submit]').disabled = body.querySelectorAll('[data-row]').length === 0;
        // Lunas: nominal selalu = total (server juga memakai total, bukan isian ini).
        if (payAmount && payType?.value === 'LUNAS') {
            payAmount.value = total ? total.toLocaleString('id-ID') : '';
        }
        if (payAmount && payType?.value === 'DP') {
            payAmount.max = String(Math.max(0, total - 1));
        }
    };

    const pasangBaris = (row) => {
        row.querySelector('select').addEventListener('change', hitung);
        row.querySelector('input[data-qty]').addEventListener('input', hitung);
        row.querySelector('[data-remove]').addEventListener('click', () => {
            row.remove();
            hitung();
        });
    };

    const tambahBaris = (productId = '') => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(index++));
        const wrap = document.createElement('tbody');
        wrap.innerHTML = html; // isi template berasal dari server (Blade, sudah di-escape)
        const row = wrap.firstElementChild;
        body.appendChild(row);
        if (productId) row.querySelector('select').value = productId;
        pasangBaris(row);
        hitung();
    };

    body.querySelectorAll('[data-row]').forEach(pasangBaris);
    addBtn.addEventListener('click', () => tambahBaris());
    if (!body.querySelector('[data-row]')) tambahBaris(form.dataset.preselect || '');

    // Status pembayaran: Lunas / DP / Belum Bayar menentukan isian yang tampil.
    const tampilkan = (attr, key) => form.querySelectorAll(`[${attr}]`).forEach((el) => {
        el.hidden = el.getAttribute(attr) !== key;
    });
    const aturPembayaran = () => {
        const type = payType?.value || '';
        const tanpaBayar = type === 'BELUM_BAYAR';
        form.querySelector('[data-pay-fields]')?.classList.toggle('hidden', tanpaBayar);
        form.querySelectorAll('[data-pay-fields] input, [data-pay-fields] select').forEach((el) => { el.disabled = tanpaBayar; });
        if (payAmount) {
            payAmount.readOnly = type === 'LUNAS';
            payAmount.required = type === 'DP';
            if (type === 'DP' && payAmount.dataset.fromDp !== '1') payAmount.value = '';
            payAmount.dataset.fromDp = type === 'DP' ? '1' : '0';
        }
        tampilkan('data-type-hint', type);
        tampilkan('data-amount-hint', type);
        hitung();
    };
    payType?.addEventListener('change', aturPembayaran);
    payMethod?.addEventListener('change', () => tampilkan('data-method-hint', payMethod.value));
    if (payMethod) tampilkan('data-method-hint', payMethod.value);
    if (payAmount && payType?.value === 'DP' && payAmount.value) payAmount.dataset.fromDp = '1';
    aturPembayaran();

    initRupiahInputs(form);
    hitung();
}
