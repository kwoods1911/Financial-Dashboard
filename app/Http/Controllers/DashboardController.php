<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetrics;
use Inertia\Inertia;
use App\Models\ExchangeRate;

class DashboardController extends Controller
{
    public function index(DashboardMetrics $metrics)
    {
        return Inertia::render('Dashboard', [
            'kpis'              => $metrics->kpis(),
            'revenueOverTime'   => $metrics->revenueOverTime(),
            'revenueByCategory' => $metrics->revenueByCategory(),
            'ordersByStatus'    => $metrics->ordersByStatus(),
            'topProducts'       => $metrics->topProducts(),
            'topCustomers'      => $metrics->topCustomers(),
            'revenueByCountry'  => $metrics->revenueByCountry(),
            'ratesUpdatedAt' => ExchangeRate::max('fetched_at'),
        ]);
    }
}