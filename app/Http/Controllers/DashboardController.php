<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            Role::Admin => redirect()->route('admin.dashboard'),
            Role::Teknisi => redirect()->route('technician.dashboard'),
            Role::Pelapor => redirect()->route('tickets.index'),
        };
    }
}
