<x-app-layout>
    @php
        $authId = Auth::id();
        $activeDivisionsCount = $divisions->where('is_active', true)->count();
        $initialModal = old('_modal', '');
    @endphp

    <div
        x-data="{
            activeModal: @js($initialModal),
            authUserId: {{ $authId }},
            createEmployee: {
                employee_code: @js(old('_modal') === 'create-employee' ? old('employee_code', '') : ''),
                name: @js(old('_modal') === 'create-employee' ? old('name', '') : ''),
                email: @js(old('_modal') === 'create-employee' ? old('email', '') : ''),
                role: @js(old('_modal') === 'create-employee' ? old('role', 'pelapor') : 'pelapor'),
                division_id: @js(old('_modal') === 'create-employee' ? old('division_id', '') : ''),
                specialization: @js(old('_modal') === 'create-employee' ? old('specialization', '') : ''),
            },
            editEmployee: {
                id: @js(old('_modal') === 'edit-employee' ? old('_edit_id') : null),
                action: @js(old('_modal') === 'edit-employee' ? old('_edit_action', '') : ''),
                employee_code: @js(old('_modal') === 'edit-employee' ? old('employee_code', '') : ''),
                name: @js(old('_modal') === 'edit-employee' ? old('name', '') : ''),
                email: @js(old('_modal') === 'edit-employee' ? old('email', '') : ''),
                role: @js(old('_modal') === 'edit-employee' ? old('role', 'pelapor') : 'pelapor'),
                division_id: @js(old('_modal') === 'edit-employee' ? old('division_id', '') : ''),
                specialization: @js(old('_modal') === 'edit-employee' ? old('specialization', '') : ''),
                is_active: @js(old('_modal') === 'edit-employee' ? (bool) old('is_active', true) : true),
            },
            createDivision: {
                division_code: @js(old('_modal') === 'create-division' ? old('division_code', '') : ''),
                name: @js(old('_modal') === 'create-division' ? old('name', '') : ''),
                description: @js(old('_modal') === 'create-division' ? old('description', '') : ''),
            },
            editDivision: {
                id: @js(old('_modal') === 'edit-division' ? old('_edit_id') : null),
                action: @js(old('_modal') === 'edit-division' ? old('_edit_action', '') : ''),
                division_code: @js(old('_modal') === 'edit-division' ? old('division_code', '') : ''),
                name: @js(old('_modal') === 'edit-division' ? old('name', '') : ''),
                description: @js(old('_modal') === 'edit-division' ? old('description', '') : ''),
                is_active: @js(old('_modal') === 'edit-division' ? (bool) old('is_active', true) : true),
            },
            openCreateEmployee() {
                this.createEmployee = { employee_code: '', name: '', email: '', role: 'pelapor', division_id: '', specialization: '' };
                this.activeModal = 'create-employee';
            },
            openEditEmployee(emp) {
                this.editEmployee = { ...emp };
                this.activeModal = 'edit-employee';
            },
            openCreateDivision() {
                this.createDivision = { division_code: '', name: '', description: '' };
                this.activeModal = 'create-division';
            },
            openEditDivision(div) {
                this.editDivision = { ...div };
                this.activeModal = 'edit-division';
            },
            closeModal() {
                this.activeModal = '';
            }
        }"
        @keydown.escape.window="closeModal()"
        class="space-y-6"
    >
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Kelola Karyawan &amp; Divisi</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Seluruh akun dibuat oleh Admin tanpa registrasi mandiri. Gunakan penonaktifan akun agar riwayat tiket lama tetap utuh.
                </p>
            </div>
            <button
                type="button"
                @click="openCreateEmployee()"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Tambah Karyawan</span>
            </button>
        </div>

        <!-- Divisions Section -->
        <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-base font-bold text-swiss-text">
                    Divisi Perusahaan ({{ $activeDivisionsCount }} Aktif)
                </h2>
                <button
                    type="button"
                    @click="openCreateDivision()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-swiss-border bg-swiss-surface text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                >
                    <span>Tambah Divisi</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse ($divisions as $division)
                    <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-4 flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-swiss-muted">{{ $division->division_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $division->is_active ? 'bg-status-done-bg text-status-done-text' : 'bg-priority-low-bg text-priority-low-text' }}">
                                    {{ $division->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="font-bold text-sm text-swiss-text leading-snug">{{ $division->name }}</div>
                            @if ($division->description)
                                <p class="text-xs text-swiss-muted line-clamp-2">{{ $division->description }}</p>
                            @endif
                        </div>
                        <div class="pt-2 border-t border-swiss-border/50 flex justify-end">
                            <button
                                type="button"
                                @click="openEditDivision({
                                    id: {{ $division->id }},
                                    action: @js(route('admin.divisions.update', $division)),
                                    division_code: @js($division->division_code),
                                    name: @js($division->name),
                                    description: @js($division->description ?? ''),
                                    is_active: {{ $division->is_active ? 'true' : 'false' }},
                                })"
                                class="text-xs font-semibold text-swiss-primary hover:underline"
                            >
                                Ubah
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-sm text-swiss-muted py-4 text-center">
                        Belum ada data divisi.
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Employees Section -->
        <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 sm:p-6 space-y-5">
            <!-- Search & Role Filter -->
            <form method="GET" action="{{ route('admin.employees.index') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                <div class="relative flex-1 max-w-md">
                    <svg class="w-4 h-4 text-swiss-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <label for="search-input" class="sr-only">Cari karyawan</label>
                    <input
                        id="search-input"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari kode karyawan, nama, atau email..."
                        class="w-full pl-10 pr-4 py-2 text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <label for="role-filter" class="sr-only">Filter berdasarkan peran</label>
                    <select
                        id="role-filter"
                        name="role"
                        onchange="this.form.submit()"
                        class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-3.5 py-2 focus:border-swiss-primary focus:ring-swiss-primary"
                    >
                        <option value="">Semua Peran</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-text hover:bg-swiss-bg transition">
                        Cari
                    </button>
                    @if ($search !== '' || $roleFilter !== '')
                        <a href="{{ route('admin.employees.index') }}" class="px-3 py-2 text-xs font-medium text-swiss-muted hover:text-swiss-primary">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Employee Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-swiss-border text-xs font-semibold text-swiss-muted uppercase tracking-wider">
                            <th class="py-3 pr-4">Kode</th>
                            <th class="py-3 px-4">Nama &amp; Email</th>
                            <th class="py-3 px-4">Divisi</th>
                            <th class="py-3 px-4">Peran</th>
                            <th class="py-3 px-4">Spesialisasi</th>
                            <th class="py-3 px-4">Status Akun</th>
                            <th class="py-3 pl-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-swiss-border/60 text-sm">
                        @forelse ($employees as $employee)
                            @php
                                $roleBadgeClass = match ($employee->role) {
                                    \App\Enums\Role::Admin => 'bg-swiss-chip text-swiss-primary',
                                    \App\Enums\Role::Teknisi => 'bg-status-progress-bg text-status-progress-text',
                                    \App\Enums\Role::Pelapor => 'bg-priority-low-bg text-priority-low-text',
                                };
                            @endphp
                            <tr class="hover:bg-swiss-bg/40 transition">
                                <td class="py-4 pr-4 font-medium text-swiss-muted whitespace-nowrap">
                                    {{ $employee->employee_code }}
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-semibold text-swiss-text">{{ $employee->name }}</div>
                                    <div class="text-xs text-swiss-muted">{{ $employee->email }}</div>
                                </td>
                                <td class="py-4 px-4 text-swiss-text">
                                    {{ $employee->division?->name ?? '-' }}
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $roleBadgeClass }}">
                                        {{ $employee->role->label() }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-swiss-muted">
                                    {{ $employee->role === \App\Enums\Role::Teknisi && $employee->specialization ? $employee->specialization : '-' }}
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $employee->is_active ? 'bg-status-done-bg text-status-done-text' : 'bg-priority-low-bg text-priority-low-text' }}">
                                        {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-4 pl-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openEditEmployee({
                                            id: {{ $employee->id }},
                                            action: @js(route('admin.employees.update', $employee)),
                                            employee_code: @js($employee->employee_code),
                                            name: @js($employee->name),
                                            email: @js($employee->email),
                                            role: @js($employee->role->value),
                                            division_id: @js((string) ($employee->division_id ?? '')),
                                            specialization: @js($employee->specialization ?? ''),
                                            is_active: {{ $employee->is_active ? 'true' : 'false' }},
                                        })"
                                        class="text-sm font-semibold text-swiss-primary hover:underline"
                                    >
                                        Ubah
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-sm text-swiss-muted">
                                    Tidak ada data karyawan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Modal: Tambah Karyawan -->
        <div
            x-show="activeModal === 'create-employee'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-lg bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Tambah Karyawan Baru</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.employees.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="create-employee" />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_employee_code" class="block text-xs font-semibold text-swiss-text mb-1">Kode Karyawan</label>
                            <input id="create_employee_code" name="employee_code" type="text" x-model="createEmployee.employee_code" placeholder="EMP-018" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('employee_code')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="create_employee_role" class="block text-xs font-semibold text-swiss-text mb-1">Peran</label>
                            <select id="create_employee_role" name="role" x-model="createEmployee.role" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('role')" class="mt-1" />
                            @endif
                        </div>
                    </div>

                    <div>
                        <label for="create_employee_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Lengkap</label>
                        <input id="create_employee_name" name="name" type="text" x-model="createEmployee.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-employee')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="create_employee_email" class="block text-xs font-semibold text-swiss-text mb-1">Email Perusahaan</label>
                        <input id="create_employee_email" name="email" type="email" x-model="createEmployee.email" placeholder="nama@digision.id" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-employee')
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_employee_password" class="block text-xs font-semibold text-swiss-text mb-1">Password Awal</label>
                            <input id="create_employee_password" name="password" type="password" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('password')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="create_employee_division" class="block text-xs font-semibold text-swiss-text mb-1">Divisi</label>
                            <select id="create_employee_division" name="division_id" x-model="createEmployee.division_id" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary">
                                <option value="">Pilih Divisi</option>
                                @foreach ($divisions->where('is_active', true) as $division)
                                    <option value="{{ $division->id }}">{{ $division->name }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'create-employee')
                                <x-input-error :messages="$errors->get('division_id')" class="mt-1" />
                            @endif
                        </div>
                    </div>

                    <div x-show="createEmployee.role === 'teknisi'" x-transition>
                        <label for="create_employee_specialization" class="block text-xs font-semibold text-swiss-text mb-1">Spesialisasi Teknisi</label>
                        <input id="create_employee_specialization" name="specialization" type="text" x-model="createEmployee.specialization" placeholder="Mis. AC &amp; Listrik" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-employee')
                            <x-input-error :messages="$errors->get('specialization')" class="mt-1" />
                        @endif
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Karyawan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Ubah Karyawan -->
        <div
            x-show="activeModal === 'edit-employee'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-lg bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Ubah Data Karyawan</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" :action="editEmployee.action" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-employee" />
                    <input type="hidden" name="_edit_id" :value="editEmployee.id" />
                    <input type="hidden" name="_edit_action" :value="editEmployee.action" />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_employee_code" class="block text-xs font-semibold text-swiss-text mb-1">Kode Karyawan</label>
                            <input id="edit_employee_code" name="employee_code" type="text" x-model="editEmployee.employee_code" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'edit-employee')
                                <x-input-error :messages="$errors->get('employee_code')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="edit_employee_role" class="block text-xs font-semibold text-swiss-text mb-1">Peran</label>
                            <select id="edit_employee_role" name="role" x-model="editEmployee.role" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit-employee')
                                <x-input-error :messages="$errors->get('role')" class="mt-1" />
                            @endif
                        </div>
                    </div>

                    <div>
                        <label for="edit_employee_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Lengkap</label>
                        <input id="edit_employee_name" name="name" type="text" x-model="editEmployee.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-employee')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="edit_employee_email" class="block text-xs font-semibold text-swiss-text mb-1">Email Perusahaan</label>
                        <input id="edit_employee_email" name="email" type="email" x-model="editEmployee.email" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-employee')
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_employee_password" class="block text-xs font-semibold text-swiss-text mb-1">Password Baru (Opsional)</label>
                            <input id="edit_employee_password" name="password" type="password" placeholder="Kosongkan jika tetap" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'edit-employee')
                                <x-input-error :messages="$errors->get('password')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="edit_employee_division" class="block text-xs font-semibold text-swiss-text mb-1">Divisi</label>
                            <select id="edit_employee_division" name="division_id" x-model="editEmployee.division_id" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary">
                                <option value="">Pilih Divisi</option>
                                @foreach ($divisions as $division)
                                    <option value="{{ $division->id }}">
                                        {{ $division->name }}{{ $division->is_active ? '' : ' (Nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_modal') === 'edit-employee')
                                <x-input-error :messages="$errors->get('division_id')" class="mt-1" />
                            @endif
                        </div>
                    </div>

                    <div x-show="editEmployee.role === 'teknisi'" x-transition>
                        <label for="edit_employee_specialization" class="block text-xs font-semibold text-swiss-text mb-1">Spesialisasi Teknisi</label>
                        <input id="edit_employee_specialization" name="specialization" type="text" x-model="editEmployee.specialization" placeholder="Mis. AC &amp; Listrik" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-employee')
                            <x-input-error :messages="$errors->get('specialization')" class="mt-1" />
                        @endif
                    </div>

                    <!-- Toggle Status Aktif -->
                    <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3.5 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-swiss-text">Status Akun</div>
                            <div class="text-xs text-swiss-muted" x-text="editEmployee.id === authUserId ? 'Anda tidak dapat menonaktifkan akun Anda sendiri.' : (editEmployee.is_active ? 'Aktif — karyawan dapat masuk ke DigiFix.' : 'Nonaktif — karyawan ditolak saat login, riwayat tiket tetap utuh.')"></div>
                        </div>
                        <input type="hidden" name="is_active" :value="(editEmployee.id === authUserId || editEmployee.is_active) ? 1 : 0" />
                        <button
                            type="button"
                            :disabled="editEmployee.id === authUserId"
                            @click="if (editEmployee.id !== authUserId) editEmployee.is_active = !editEmployee.is_active"
                            :class="(editEmployee.id === authUserId || editEmployee.is_active) ? 'bg-swiss-primary' : 'bg-swiss-border'"
                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
                            role="switch"
                            :aria-checked="editEmployee.is_active"
                        >
                            <span
                                :class="(editEmployee.id === authUserId || editEmployee.is_active) ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white transition duration-200 ease-in-out"
                            ></span>
                        </button>
                    </div>
                    @if (old('_modal') === 'edit-employee')
                        <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
                    @endif

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Tambah Divisi -->
        <div
            x-show="activeModal === 'create-division'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Tambah Divisi Baru</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.divisions.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="create-division" />

                    <div>
                        <label for="create_division_code" class="block text-xs font-semibold text-swiss-text mb-1">Kode Divisi</label>
                        <input id="create_division_code" name="division_code" type="text" x-model="createDivision.division_code" placeholder="DIV-MKT" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-division')
                            <x-input-error :messages="$errors->get('division_code')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="create_division_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Divisi</label>
                        <input id="create_division_name" name="name" type="text" x-model="createDivision.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-division')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="create_division_description" class="block text-xs font-semibold text-swiss-text mb-1">Deskripsi (Opsional)</label>
                        <textarea id="create_division_description" name="description" rows="2" x-model="createDivision.description" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Divisi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Ubah Divisi -->
        <div
            x-show="activeModal === 'edit-division'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Ubah Data Divisi</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" :action="editDivision.action" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-division" />
                    <input type="hidden" name="_edit_id" :value="editDivision.id" />
                    <input type="hidden" name="_edit_action" :value="editDivision.action" />

                    <div>
                        <label for="edit_division_code" class="block text-xs font-semibold text-swiss-text mb-1">Kode Divisi</label>
                        <input id="edit_division_code" name="division_code" type="text" x-model="editDivision.division_code" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-division')
                            <x-input-error :messages="$errors->get('division_code')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="edit_division_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Divisi</label>
                        <input id="edit_division_name" name="name" type="text" x-model="editDivision.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-division')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="edit_division_description" class="block text-xs font-semibold text-swiss-text mb-1">Deskripsi (Opsional)</label>
                        <textarea id="edit_division_description" name="description" rows="2" x-model="editDivision.description" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3.5 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-swiss-text">Status Divisi</div>
                            <div class="text-xs text-swiss-muted" x-text="editDivision.is_active ? 'Aktif — tersedia pada pilihan divisi karyawan.' : 'Nonaktif — disembunyikan dari pilihan karyawan baru.'"></div>
                        </div>
                        <input type="hidden" name="is_active" :value="editDivision.is_active ? 1 : 0" />
                        <button
                            type="button"
                            @click="editDivision.is_active = !editDivision.is_active"
                            :class="editDivision.is_active ? 'bg-swiss-primary' : 'bg-swiss-border'"
                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                            role="switch"
                            :aria-checked="editDivision.is_active"
                        >
                            <span
                                :class="editDivision.is_active ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white transition duration-200 ease-in-out"
                            ></span>
                        </button>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>