<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metricsService): View
    {
        $period = (string) $request->query('period', '30_days');
        $metrics = $metricsService->getAdminMetrics($period);

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'period' => $metrics['period']['key'],
            'periodOptions' => [
                '30_days' => '30 Hari Terakhir',
                '7_days' => '7 Hari Terakhir',
                'this_month' => 'Bulan Ini',
                'all' => 'Semua Waktu',
            ],
        ]);
    }
}
