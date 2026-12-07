<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SaleResource;
use App\Http\Requests\ReportRequest;
use App\Services\DashboardService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function summary(): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->summary()]);
    }

    public function salesChart(Request $request): JsonResponse
    {
        $period = $request->validate(['period' => ['nullable', Rule::in(['daily', 'monthly'])]])['period'] ?? 'daily';

        return response()->json(['data' => $this->dashboard->salesChart($period)]);
    }

    public function recentSales()
    {
        return SaleResource::collection($this->dashboard->recentSales(5));
    }

    public function lowStock(): JsonResponse
    {
        $alerts = $this->dashboard->stockAlerts();

        return response()->json(['data' => [
            'threshold' => config('store.low_stock_threshold'),
            'low_stock' => ProductResource::collection($alerts['low']),
            'out_of_stock' => ProductResource::collection($alerts['out']),
        ]]);
    }

    public function salesReport(ReportRequest $request, ReportService $reports)
    {
        $filters = $request->filters();

        return SaleResource::collection($reports->rows($filters)->paginate(50))
            ->additional(['summary' => $reports->summary($filters), 'filters' => $filters]);
    }
}
