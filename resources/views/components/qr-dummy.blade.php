@props(['seed' => 'SIMULASI', 'size' => 220])
@php
    // Pola kotak acak yang MIRIP QR, tetapi BUKAN kode QR (tidak berisi data,
    // tidak ada format/timing pattern), sehingga tidak bisa dipindai untuk membayar.
    $n = 25;
    $rng = new \Random\Randomizer(new \Random\Engine\Mt19937(crc32($seed)));
    $finder = function ($x, $y) use ($n) {
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$fx, $fy]) {
            if ($x >= $fx && $x < $fx + 7 && $y >= $fy && $y < $fy + 7) {
                $dx = $x - $fx; $dy = $y - $fy;
                return ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4)) ? 1 : 0;
            }
            if ($x >= $fx - 1 && $x <= $fx + 7 && $y >= $fy - 1 && $y <= $fy + 7) {
                return 0;
            }
        }
        return null;
    };
    $rects = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            $f = $finder($x, $y);
            $on = $f ?? ($rng->getInt(0, 99) < 45 ? 1 : 0);
            if ($on) {
                $rects .= '<rect x="'.($x + 2).'" y="'.($y + 2).'" width="1" height="1"/>';
            }
        }
    }
@endphp
<div class="qr-sim inline-block rounded-lg bg-white p-2 border border-border">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {{ $n + 4 }} {{ $n + 4 }}" width="{{ $size }}" height="{{ $size }}"
        role="img" aria-label="Gambar QR dummy bertanda SIMULASI, tidak dapat dipindai" shape-rendering="crispEdges">
        <rect width="100%" height="100%" fill="#fff"/>
        <g fill="#1c2536" opacity=".55">{!! $rects !!}</g>
        <text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle" font-size="4.2" font-weight="800"
            fill="#ef4444" transform="rotate(-30 {{ ($n + 4) / 2 }} {{ ($n + 4) / 2 }})" font-family="sans-serif" letter-spacing=".4">SIMULASI</text>
    </svg>
</div>
