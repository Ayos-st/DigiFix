<div
    x-show="activeModal === 'create-ticket'"
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
    style="display: none;"
>
    <div
        @click.outside="closeModal()"
        class="w-full max-w-2xl bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5 max-h-[90vh] overflow-y-auto"
    >
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 class="text-lg font-bold text-swiss-text">Buat Laporan Kerusakan Baru</h3>
                <p class="text-xs text-swiss-muted mt-0.5">
                    Lengkapi detail kerusakan fasilitas agar tim Admin dapat segera menugaskan teknisi PIC.
                </p>
            </div>
            <button
                type="button"
                @click="closeModal()"
                aria-label="Tutup modal"
                class="text-swiss-muted hover:text-swiss-text text-xl leading-none p-1"
            >&times;</button>
        </div>

        <form
            method="POST"
            action="{{ route('tickets.store') }}"
            enctype="multipart/form-data"
            class="space-y-4"
        >
            @csrf
            <input type="hidden" name="_modal" value="create-ticket" />

            <div>
                <label for="ticket_title" class="block text-xs font-semibold text-swiss-text mb-1">
                    Judul Laporan <span class="text-priority-critical-text">*</span>
                </label>
                <input
                    id="ticket_title"
                    name="title"
                    type="text"
                    value="{{ old('title') }}"
                    placeholder="Contoh: AC Ruang Server Lt. 2 Bocor"
                    required
                    class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                />
                @if (old('_modal') === 'create-ticket')
                    <x-input-error :messages="$errors->get('title')" class="mt-1" />
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ticket_category_id" class="block text-xs font-semibold text-swiss-text mb-1">
                        Kategori Kerusakan <span class="text-priority-critical-text">*</span>
                    </label>
                    <select
                        id="ticket_category_id"
                        name="category_id"
                        required
                        class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                    >
                        <option value="">Pilih Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @if (old('_modal') === 'create-ticket')
                        <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <label for="ticket_location_id" class="block text-xs font-semibold text-swiss-text mb-1">
                        Lokasi Kejadian <span class="text-priority-critical-text">*</span>
                    </label>
                    <select
                        id="ticket_location_id"
                        name="location_id"
                        required
                        class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                    >
                        <option value="">Pilih Lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>
                                {{ $location->name }}{{ $location->building ? ' — '.$location->building : '' }}{{ $location->floor ? ' ('.$location->floor.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if (old('_modal') === 'create-ticket')
                        <x-input-error :messages="$errors->get('location_id')" class="mt-1" />
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ticket_impact" class="block text-xs font-semibold text-swiss-text mb-1">
                        Tingkat Dampak <span class="text-priority-critical-text">*</span>
                    </label>
                    <select
                        id="ticket_impact"
                        name="impact"
                        required
                        class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                    >
                        <option value="">Pilih Tingkat Dampak</option>
                        @foreach ($impacts as $impact)
                            <option value="{{ $impact }}" @selected(old('impact') === $impact)>
                                {{ $impact }}
                            </option>
                        @endforeach
                    </select>
                    @if (old('_modal') === 'create-ticket')
                        <x-input-error :messages="$errors->get('impact')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <span class="block text-xs font-semibold text-swiss-text mb-1">
                        Risiko Keselamatan <span class="text-priority-critical-text">*</span>
                    </span>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-swiss-border bg-swiss-surface text-sm cursor-pointer hover:bg-swiss-bg/50">
                            <input
                                type="radio"
                                name="safety_risk"
                                value="0"
                                @checked(old('safety_risk', '0') === '0')
                                class="text-swiss-primary focus:ring-swiss-primary"
                            />
                            <span class="font-medium text-swiss-text">Tidak</span>
                        </label>
                        <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-swiss-border bg-swiss-surface text-sm cursor-pointer hover:bg-swiss-bg/50">
                            <input
                                type="radio"
                                name="safety_risk"
                                value="1"
                                @checked(old('safety_risk') === '1')
                                class="text-swiss-primary focus:ring-swiss-primary"
                            />
                            <span class="font-medium text-swiss-text">Ya</span>
                        </label>
                    </div>
                    @if (old('_modal') === 'create-ticket')
                        <x-input-error :messages="$errors->get('safety_risk')" class="mt-1" />
                    @endif
                </div>
            </div>

            <div>
                <label for="ticket_asset_name" class="block text-xs font-semibold text-swiss-text mb-1">
                    Nama Aset Terkait <span class="text-swiss-muted font-normal">(Opsional)</span>
                </label>
                <input
                    id="ticket_asset_name"
                    name="asset_name"
                    type="text"
                    value="{{ old('asset_name') }}"
                    placeholder="Contoh: Daikin Split Inverter 2PK (AST-AC-04)"
                    class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                />
                @if (old('_modal') === 'create-ticket')
                    <x-input-error :messages="$errors->get('asset_name')" class="mt-1" />
                @endif
            </div>

            <div>
                <label for="ticket_description" class="block text-xs font-semibold text-swiss-text mb-1">
                    Deskripsi Masalah <span class="text-priority-critical-text">*</span>
                </label>
                <textarea
                    id="ticket_description"
                    name="description"
                    rows="4"
                    required
                    placeholder="Jelaskan kondisi kerusakan, gejala yang muncul, dan dampaknya terhadap aktivitas kerja..."
                    class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                >{{ old('description') }}</textarea>
                @if (old('_modal') === 'create-ticket')
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                @endif
            </div>

            <div>
                <label for="ticket_attachments" class="block text-xs font-semibold text-swiss-text mb-1">
                    Foto Bukti <span class="text-swiss-muted font-normal">(Opsional — JPG, JPEG, PNG maks. 2 MB/file)</span>
                </label>
                <input
                    id="ticket_attachments"
                    name="attachments[]"
                    type="file"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    multiple
                    @change="handleFiles($event)"
                    class="block w-full text-xs text-swiss-muted file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-swiss-border file:text-xs file:font-semibold file:bg-swiss-bg file:text-swiss-text hover:file:bg-swiss-chip/60 cursor-pointer"
                />
                <template x-if="selectedFiles.length > 0">
                    <ul class="mt-2 space-y-1">
                        <template x-for="(file, idx) in selectedFiles" :key="idx">
                            <li class="flex items-center justify-between text-xs px-3 py-1.5 rounded-lg border border-swiss-border/70 bg-swiss-bg/60">
                                <span class="truncate text-swiss-text font-medium" x-text="file.name"></span>
                                <span
                                    class="shrink-0 ml-2 font-semibold"
                                    :class="file.tooLarge ? 'text-priority-critical-text' : 'text-swiss-muted'"
                                    x-text="file.sizeLabel + (file.tooLarge ? ' (Melebihi 2 MB)' : '')"
                                ></span>
                            </li>
                        </template>
                    </ul>
                </template>
                @if (old('_modal') === 'create-ticket')
                    <x-input-error :messages="$errors->get('attachments')" class="mt-1" />
                    @foreach ($errors->get('attachments.*') as $attachmentErrors)
                        <x-input-error :messages="$attachmentErrors" class="mt-1" />
                    @endforeach
                @endif
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-swiss-border/60">
                <button
                    type="button"
                    @click="closeModal()"
                    class="px-4 py-2 rounded-xl border border-swiss-border text-sm font-medium text-swiss-muted hover:bg-swiss-bg transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                >
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>
