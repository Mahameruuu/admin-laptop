<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private const RULES = [
        'name' => ['required', 'string', 'max:100'],
        'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
    ];

    public function index(Request $request): JsonResponse
    {
        $q = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $customers = Customer::query()
            ->when($q !== '', fn ($c) => $c->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)))
            ->withCount('sales')->orderBy('name')->paginate(20, ['id', 'name', 'phone']);

        return response()->json($customers);
    }

    public function store(Request $request): JsonResponse
    {
        $customer = Customer::create($request->validate(self::RULES));

        return response()->json(['data' => $customer->only('id', 'name', 'phone')], 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $customer->update($request->validate(self::RULES));

        return response()->json(['data' => $customer->only('id', 'name', 'phone')]);
    }
}
