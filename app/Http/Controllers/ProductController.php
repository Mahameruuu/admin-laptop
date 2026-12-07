<?php

namespace App\Http\Controllers;

use App\Enums\ProductCondition;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:50'],
            'condition' => ['nullable', Rule::in(ProductCondition::values())],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif', 'semua'])],
        ]);
        $status = $filters['status'] ?? 'aktif';

        $products = Product::query()
            ->search($filters['q'] ?? null)
            ->when($filters['brand'] ?? null, fn ($q, $b) => $q->where('brand', $b))
            ->when($filters['condition'] ?? null, fn ($q, $c) => $q->where('condition', $c))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'brands' => Product::query()->distinct()->orderBy('brand')->pluck('brand'),
            'conditions' => ProductCondition::values(),
            'filters' => $filters + ['status' => $status],
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'product' => new Product(['product_code' => $this->products->nextCode(), 'stock' => 1, 'is_active' => true]),
            'conditions' => ProductCondition::values(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated());

        return redirect()->route('products.show', $product)
            ->with('success', "Barang {$product->name} berhasil ditambahkan.");
    }

    public function show(Product $product): View
    {
        $product->loadCount('saleItems');
        $sold = (int) $product->saleItems()
            ->whereHas('sale', fn ($q) => $q->valid())->sum('quantity');

        return view('products.show', compact('product', 'sold'));
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'conditions' => ProductCondition::values(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('products.show', $product)
            ->with('success', "Data {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $result = $this->products->delete($product);

        $message = $result === 'deleted'
            ? "Barang {$product->name} berhasil dihapus."
            : "Barang {$product->name} sudah punya riwayat transaksi, sehingga dinonaktifkan (tidak dihapus permanen).";

        return redirect()->route('products.index')->with('success', $message);
    }
}
