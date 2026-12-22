<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metricsService): View
    {
        $period = (string) $request->query('period', 'this_month');
        $metrics = $metricsService->getTechnicianMetrics($request->user(), $period);

        return view('technician.dashboard', [
            'metrics' => $metrics,
            'period' => $metrics['period']['key'],
            'periodOptions' => [
                'this_month' => 'Bulan Ini (' . now()->locale('id')->translatedFormat('M Y') . ')',
                '30_days' => '30 Hari Terakhir',
                '7_days' => '7 Hari Terakhir',
                'all' => 'Semua Waktu',
            ],
        ]);
    }
}
