<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FeedbackAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request, FeedbackAnalyticsService $analyticsService): View
    {
        $period = (string) $request->query('period', '30_days');
        $search = trim((string) $request->query('search', ''));

        $analytics = $analyticsService->getSatisfactionAnalytics(
            period: $period,
            search: $search !== '' ? $search : null,
        );

        return view('admin.analytics.index', [
            'analytics' => $analytics,
            'period' => $analytics['period']['key'],
            'search' => $search,
            'periodOptions' => [
                '30_days' => '30 Hari Terakhir',
                '7_days' => '7 Hari Terakhir',
                'this_month' => 'Bulan Ini',
                'all' => 'Semua Waktu',
            ],
        ]);
    }
}
