<x-app-layout>
    @php
        $initialModal = old('_modal', '');
    @endphp

    <div
        x-data="{
            activeModal: @js($initialModal),
            createCategory: {
                name: @js(old('_modal') === 'create-category' ? old('name', '') : ''),
                description: @js(old('_modal') === 'create-category' ? old('description', '') : ''),
            },
            editCategory: {
                id: @js(old('_modal') === 'edit-category' ? old('_edit_id') : null),
                action: @js(old('_modal') === 'edit-category' ? old('_edit_action', '') : ''),
                name: @js(old('_modal') === 'edit-category' ? old('name', '') : ''),
                description: @js(old('_modal') === 'edit-category' ? old('description', '') : ''),
                is_active: @js(old('_modal') === 'edit-category' ? (bool) old('is_active', true) : true),
            },
            createLocation: {
                name: @js(old('_modal') === 'create-location' ? old('name', '') : ''),
                building: @js(old('_modal') === 'create-location' ? old('building', '') : ''),
                floor: @js(old('_modal') === 'create-location' ? old('floor', '') : ''),
                detail: @js(old('_modal') === 'create-location' ? old('detail', '') : ''),
            },
            editLocation: {
                id: @js(old('_modal') === 'edit-location' ? old('_edit_id') : null),
                action: @js(old('_modal') === 'edit-location' ? old('_edit_action', '') : ''),
                name: @js(old('_modal') === 'edit-location' ? old('name', '') : ''),
                building: @js(old('_modal') === 'edit-location' ? old('building', '') : ''),
                floor: @js(old('_modal') === 'edit-location' ? old('floor', '') : ''),
                detail: @js(old('_modal') === 'edit-location' ? old('detail', '') : ''),
                is_active: @js(old('_modal') === 'edit-location' ? (bool) old('is_active', true) : true),
            },
            openCreateCategory() {
                this.createCategory = { name: '', description: '' };
                this.activeModal = 'create-category';
            },
            openEditCategory(cat) {
                this.editCategory = { ...cat };
                this.activeModal = 'edit-category';
            },
            openCreateLocation() {
                this.createLocation = { name: '', building: '', floor: '', detail: '' };
                this.activeModal = 'create-location';
            },
            openEditLocation(loc) {
                this.editLocation = { ...loc };
                this.activeModal = 'edit-location';
            },
            closeModal() {
                this.activeModal = '';
            }
        }"
        @keydown.escape.window="closeModal()"
        class="space-y-6"
    >
        <!-- Page Header -->
        <div>
            <h1 class="text-2xl font-bold text-swiss-text">Kategori Kerusakan &amp; Master Lokasi</h1>
            <p class="text-sm text-swiss-muted mt-1">
                Atur kategori utama fasilitas kantor dan daftar lokasi ruangan yang dipilih pelapor saat mengirim tiket.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Kategori Kerusakan -->
            <section class="lg:col-span-5 bg-swiss-surface border border-swiss-border rounded-2xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-swiss-text">
                        Kategori Kerusakan ({{ $categories->count() }})
                    </h2>
                    <button
                        type="button"
                        @click="openCreateCategory()"
                        class="px-3 py-1.5 rounded-lg border border-swiss-border bg-swiss-surface text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                    >
                        Tambah
                    </button>
                </div>

                <div class="space-y-3">
                    @forelse ($categories as $category)
                        <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-swiss-text">{{ $category->name }}</div>
                                @if ($category->description)
                                    <p class="text-xs text-swiss-muted mt-0.5">{{ $category->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $category->is_active ? 'bg-status-done-bg text-status-done-text' : 'bg-priority-low-bg text-priority-low-text' }}">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <button
                                    type="button"
                                    @click="openEditCategory({
                                        id: {{ $category->id }},
                                        action: @js(route('admin.categories.update', $category)),
                                        name: @js($category->name),
                                        description: @js($category->description ?? ''),
                                        is_active: {{ $category->is_active ? 'true' : 'false' }},
                                    })"
                                    class="text-xs font-semibold text-swiss-primary hover:underline"
                                >
                                    Ubah
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-swiss-muted py-4 text-center">Belum ada kategori kerusakan.</p>
                    @endforelse
                </div>
            </section>

            <!-- Right: Master Lokasi Kantor -->
            <section class="lg:col-span-7 bg-swiss-surface border border-swiss-border rounded-2xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-swiss-text">Master Lokasi Kantor</h2>
                    <button
                        type="button"
                        @click="openCreateLocation()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Tambah Lokasi</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-swiss-border text-xs font-semibold text-swiss-muted uppercase tracking-wider">
                                <th class="py-3 pr-4">Nama Lokasi</th>
                                <th class="py-3 px-4">Gedung &amp; Lantai</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 pl-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-swiss-border/60 text-sm">
                            @forelse ($locations as $location)
                                <tr class="hover:bg-swiss-bg/40 transition">
                                    <td class="py-4 pr-4">
                                        <div class="font-semibold text-swiss-text">{{ $location->name }}</div>
                                        @if ($location->detail)
                                            <div class="text-xs text-swiss-muted mt-0.5">{{ $location->detail }}</div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-swiss-muted">
                                        {{ collect([$location->building, $location->floor])->filter()->implode(' · ') ?: '-' }}
                                    </td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $location->is_active ? 'bg-status-done-bg text-status-done-text' : 'bg-priority-low-bg text-priority-low-text' }}">
                                            {{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="py-4 pl-4 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openEditLocation({
                                                id: {{ $location->id }},
                                                action: @js(route('admin.locations.update', $location)),
                                                name: @js($location->name),
                                                building: @js($location->building ?? ''),
                                                floor: @js($location->floor ?? ''),
                                                detail: @js($location->detail ?? ''),
                                                is_active: {{ $location->is_active ? 'true' : 'false' }},
                                            })"
                                            class="text-sm font-semibold text-swiss-primary hover:underline"
                                        >
                                            Ubah
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-sm text-swiss-muted">
                                        Belum ada data lokasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Modal: Tambah Kategori -->
        <div
            x-show="activeModal === 'create-category'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Tambah Kategori Kerusakan</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="create-category" />

                    <div>
                        <label for="create_category_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Kategori</label>
                        <input id="create_category_name" name="name" type="text" x-model="createCategory.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-category')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="create_category_description" class="block text-xs font-semibold text-swiss-text mb-1">Deskripsi (Opsional)</label>
                        <textarea id="create_category_description" name="description" rows="2" x-model="createCategory.description" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Ubah Kategori -->
        <div
            x-show="activeModal === 'edit-category'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Ubah Kategori Kerusakan</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" :action="editCategory.action" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-category" />
                    <input type="hidden" name="_edit_id" :value="editCategory.id" />
                    <input type="hidden" name="_edit_action" :value="editCategory.action" />

                    <div>
                        <label for="edit_category_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Kategori</label>
                        <input id="edit_category_name" name="name" type="text" x-model="editCategory.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-category')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <label for="edit_category_description" class="block text-xs font-semibold text-swiss-text mb-1">Deskripsi (Opsional)</label>
                        <textarea id="edit_category_description" name="description" rows="2" x-model="editCategory.description" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3.5 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-swiss-text">Status Kategori</div>
                            <div class="text-xs text-swiss-muted" x-text="editCategory.is_active ? 'Aktif — dapat dipilih pelapor saat membuat tiket.' : 'Nonaktif — disembunyikan dari pilihan tiket baru.'"></div>
                        </div>
                        <input type="hidden" name="is_active" :value="editCategory.is_active ? 1 : 0" />
                        <button
                            type="button"
                            @click="editCategory.is_active = !editCategory.is_active"
                            :class="editCategory.is_active ? 'bg-swiss-primary' : 'bg-swiss-border'"
                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                            role="switch"
                            :aria-checked="editCategory.is_active"
                        >
                            <span
                                :class="editCategory.is_active ? 'translate-x-5' : 'translate-x-0'"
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

        <!-- Modal: Tambah Lokasi -->
        <div
            x-show="activeModal === 'create-location'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Tambah Lokasi Baru</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.locations.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_modal" value="create-location" />

                    <div>
                        <label for="create_location_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Lokasi</label>
                        <input id="create_location_name" name="name" type="text" x-model="createLocation.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'create-location')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_location_building" class="block text-xs font-semibold text-swiss-text mb-1">Gedung</label>
                            <input id="create_location_building" name="building" type="text" x-model="createLocation.building" placeholder="Gedung Utama" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'create-location')
                                <x-input-error :messages="$errors->get('building')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="create_location_floor" class="block text-xs font-semibold text-swiss-text mb-1">Lantai (Opsional)</label>
                            <input id="create_location_floor" name="floor" type="text" x-model="createLocation.floor" placeholder="Lt. 2" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        </div>
                    </div>

                    <div>
                        <label for="create_location_detail" class="block text-xs font-semibold text-swiss-text mb-1">Keterangan Detail (Opsional)</label>
                        <textarea id="create_location_detail" name="detail" rows="2" x-model="createLocation.detail" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                        <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90">
                            Simpan Lokasi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Ubah Lokasi -->
        <div
            x-show="activeModal === 'edit-location'"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div @click.outside="closeModal()" class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-swiss-text">Ubah Data Lokasi</h3>
                    <button type="button" @click="closeModal()" class="text-swiss-muted hover:text-swiss-text text-xl leading-none">&times;</button>
                </div>

                <form method="POST" :action="editLocation.action" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_modal" value="edit-location" />
                    <input type="hidden" name="_edit_id" :value="editLocation.id" />
                    <input type="hidden" name="_edit_action" :value="editLocation.action" />

                    <div>
                        <label for="edit_location_name" class="block text-xs font-semibold text-swiss-text mb-1">Nama Lokasi</label>
                        <input id="edit_location_name" name="name" type="text" x-model="editLocation.name" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        @if (old('_modal') === 'edit-location')
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_location_building" class="block text-xs font-semibold text-swiss-text mb-1">Gedung</label>
                            <input id="edit_location_building" name="building" type="text" x-model="editLocation.building" required class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                            @if (old('_modal') === 'edit-location')
                                <x-input-error :messages="$errors->get('building')" class="mt-1" />
                            @endif
                        </div>
                        <div>
                            <label for="edit_location_floor" class="block text-xs font-semibold text-swiss-text mb-1">Lantai (Opsional)</label>
                            <input id="edit_location_floor" name="floor" type="text" x-model="editLocation.floor" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary" />
                        </div>
                    </div>

                    <div>
                        <label for="edit_location_detail" class="block text-xs font-semibold text-swiss-text mb-1">Keterangan Detail (Opsional)</label>
                        <textarea id="edit_location_detail" name="detail" rows="2" x-model="editLocation.detail" class="w-full text-sm border border-swiss-border rounded-xl focus:border-swiss-primary focus:ring-swiss-primary"></textarea>
                    </div>

                    <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3.5 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-swiss-text">Status Lokasi</div>
                            <div class="text-xs text-swiss-muted" x-text="editLocation.is_active ? 'Aktif — dapat dipilih pelapor saat membuat tiket.' : 'Nonaktif — disembunyikan dari pilihan tiket baru.'"></div>
                        </div>
                        <input type="hidden" name="is_active" :value="editLocation.is_active ? 1 : 0" />
                        <button
                            type="button"
                            @click="editLocation.is_active = !editLocation.is_active"
                            :class="editLocation.is_active ? 'bg-swiss-primary' : 'bg-swiss-border'"
                            class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                            role="switch"
                            :aria-checked="editLocation.is_active"
                        >
                            <span
                                :class="editLocation.is_active ? 'translate-x-5' : 'translate-x-0'"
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
