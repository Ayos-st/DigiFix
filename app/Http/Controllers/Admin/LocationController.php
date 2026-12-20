<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'building' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'detail' => ['nullable', 'string'],
        ]);

        Location::create([
            'name' => $validated['name'],
            'building' => $validated['building'],
            'floor' => $validated['floor'] ?? null,
            'detail' => $validated['detail'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.master-data.index')
            ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'building' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'detail' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $location->update([
            'name' => $validated['name'],
            'building' => $validated['building'],
            'floor' => $validated['floor'] ?? null,
            'detail' => $validated['detail'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()
            ->route('admin.master-data.index')
            ->with('success', 'Data lokasi berhasil diperbarui.');
    }
}
