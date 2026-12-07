@php($state = $product->stockState())
<span @class([
    'badge-error' => $state === 'habis',
    'badge-warning' => $state === 'rendah',
    'badge-success' => $state === 'tersedia',
])>{{ $state === 'habis' ? 'Habis' : $product->stock.' unit' }}</span>
