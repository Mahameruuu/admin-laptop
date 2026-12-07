<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Manajemen stok (PRD 3.3): pemantauan; perubahan stok lewat edit barang. */
class StockController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(['tersedia', 'rendah', 'habis'])],
        ]);
        $threshold = config('store.low_stock_threshold');

        $products = Product::active()
            ->search($filters['q'] ?? null)
            ->when(($filters['state'] ?? null) === 'tersedia', fn ($q) => $q->where('stock', '>', 0))
            ->when(($filters['state'] ?? null) === 'rendah', fn ($q) => $q->lowStock())
            ->when(($filters['state'] ?? null) === 'habis', fn ($q) => $q->outOfStock())
            ->orderBy('stock')->orderBy('name')
            ->paginate(15)->withQueryString();

        $counts = [
            'units' => (int) Product::active()->sum('stock'),
            'available' => Product::active()->where('stock', '>', 0)->count(),
            'low' => Product::active()->lowStock()->count(),
            'out' => Product::active()->outOfStock()->count(),
        ];

        return view('stock.index', compact('products', 'counts', 'filters', 'threshold'));
    }
}
