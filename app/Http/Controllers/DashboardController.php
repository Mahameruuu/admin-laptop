<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('dashboard.index', [
            'summary' => $dashboard->summary(),
            'recentSales' => $dashboard->recentSales(5),
            'alerts' => $dashboard->stockAlerts(),
            'stockList' => $dashboard->stockPerProduct(8),
        ]);
    }
}
