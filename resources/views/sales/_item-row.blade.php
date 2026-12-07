<tr data-row>
    <td>
        <label class="sr-only" for="item-{{ $index }}">Laptop</label>
        {{-- $options sudah di-escape saat dibuat (lihat sales/create) --}}
        <select id="item-{{ $index }}" name="items[{{ $index }}][product_id]" required class="form-input">{!! $options !!}</select>
        <p class="text-xs mt-1 text-muted-foreground" data-stock-warning></p>
    </td>
    <td class="num" data-price-cell>-</td>
    <td>
        <label class="sr-only" for="qty-{{ $index }}">Jumlah</label>
        <input id="qty-{{ $index }}" name="items[{{ $index }}][quantity]" type="number" min="1" step="1" required value="{{ (int) $qty }}" class="form-input w-24" data-qty>
    </td>
    <td class="num font-semibold" data-subtotal-cell>Rp0</td>
    <td class="text-right">
        <button type="button" class="btn-icon hover:!bg-lighterror hover:!text-error" data-remove aria-label="Hapus baris"><x-icon name="solar:trash-bin-trash-linear" class="size-4" /></button>
    </td>
</tr>
