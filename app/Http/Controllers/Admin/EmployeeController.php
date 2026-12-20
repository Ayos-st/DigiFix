<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = (string) $request->query('role', '');

        $employees = User::query()
            ->with('division')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('employee_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(Role::tryFrom($roleFilter) !== null, function ($query) use ($roleFilter) {
                $query->where('role', $roleFilter);
            })
            ->orderBy('employee_code')
            ->get();

        $divisions = Division::query()
            ->orderByDesc('is_active')
            ->orderBy('division_code')
            ->get();

        return view('admin.employees.index', [
            'employees' => $employees,
            'divisions' => $divisions,
            'roles' => Role::cases(),
            'search' => $search,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:users,employee_code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'division_id' => ['required', 'exists:divisions,id'],
            'specialization' => ['nullable', 'string', 'max:255'],
        ]);

        $isTechnician = $validated['role'] === Role::Teknisi->value;

        User::create([
            'employee_code' => $validated['employee_code'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'role' => $validated['role'],
            'division_id' => $validated['division_id'],
            'specialization' => $isTechnician ? ($validated['specialization'] ?: null) : null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', Rule::unique('users', 'employee_code')->ignore($employee->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'division_id' => ['required', 'exists:divisions,id'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $validated['is_active'];

        if ($employee->id === $request->user()->id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $isTechnician = $validated['role'] === Role::Teknisi->value;

        $payload = [
            'employee_code' => $validated['employee_code'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'division_id' => $validated['division_id'],
            'specialization' => $isTechnician ? ($validated['specialization'] ?: null) : null,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $employee->update($payload);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }
}
