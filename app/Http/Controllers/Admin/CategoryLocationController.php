<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\TicketCategory;
use Illuminate\View\View;

class CategoryLocationController extends Controller
{
    public function index(): View
    {
        $categories = TicketCategory::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $locations = Location::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.master-data.index', [
            'categories' => $categories,
            'locations' => $locations,
        ]);
    }
}
