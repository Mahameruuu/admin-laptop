<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:50'],
            'condition' => ['nullable', Rule::in(ProductCondition::values())],
            'active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->search($f['q'] ?? null)
            ->when($f['brand'] ?? null, fn ($q, $b) => $q->where('brand', $b))
            ->when($f['condition'] ?? null, fn ($q, $c) => $q->where('condition', $c))
            ->when(array_key_exists('active', $f), fn ($q) => $q->where('is_active', (bool) $f['active']))
            ->orderBy('name')
            ->paginate($f['per_page'] ?? 15);

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = $this->products->create($request->validated());

        return (new ProductResource($product))->response()->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return new ProductResource($product);
    }

    public function destroy(Product $product): JsonResponse
    {
        $result = $this->products->delete($product);

        return response()->json([
            'message' => $result === 'deleted'
                ? 'Barang berhasil dihapus.'
                : 'Barang memiliki riwayat transaksi sehingga dinonaktifkan.',
            'result' => $result,
        ]);
    }
}
