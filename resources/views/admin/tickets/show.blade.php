<x-app-layout>
    @php
        $assignedTechnician = $ticket->currentTechnician();
        $techInitials = $assignedTechnician
            ? collect(explode(' ', trim($assignedTechnician->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('')
            : null;

        $locationParts = array_filter([
            $ticket->location?->building,
            $ticket->location?->name,
            $ticket->location?->floor,
        ]);
        $locationLabel = $locationParts !== [] ? implode(' · ', $locationParts) : '-';

        $isAwaitingAssignment = $ticket->status === \App\Enums\TicketStatus::MenungguPenugasan
            && $ticket->activeAssignment === null;

        $canReject = in_array($ticket->status, [
            \App\Enums\TicketStatus::MenungguPenugasan,
            \App\Enums\TicketStatus::DalamPengerjaan,
        ], true);

        $rejectionLog = $ticket->statusLogs
            ->filter(fn ($log) => $log->to_status === \App\Enums\TicketStatus::Ditolak)
            ->last();

        $rejectModalInitiallyOpen = old('_modal') === 'reject-ticket' && $canReject;

        $selectedPriorityValue = old('final_priority', $ticket->final_priority?->value ?? '');
    @endphp

    <div
        x-data="{
            rejectModalOpen: @js($rejectModalInitiallyOpen),
            openRejectModal() {
                this.rejectModalOpen = true;
            },
            closeRejectModal() {
                this.rejectModalOpen = false;
            }
        }"
        @keydown.escape.window="closeRejectModal()"
        class="space-y-6"
    >
        <!-- Back Link & Title Header -->
        <div class="space-y-3">
            <a
                href="{{ route('admin.tickets.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-swiss-primary hover:underline"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar Tiket</span>
            </a>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-3 py-1 rounded-xl bg-swiss-surface border border-swiss-border text-sm font-semibold text-swiss-text">
                        {{ $ticket->ticket_number }}
                    </span>
                    <h1 class="text-2xl font-bold text-swiss-text">{{ $ticket->title }}</h1>
                    <x-status-badge :status="$ticket->status" />
                </div>

                @if ($canReject)
                    <button
                        type="button"
                        @click="openRejectModal()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl border border-priority-critical-text/30 bg-priority-critical-bg text-priority-critical-text text-xs font-semibold hover:bg-priority-critical-bg/80 transition shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span>Tolak Tiket</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column: Ticket Info, Attachments, Timeline, Work Logs -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Informasi Laporan Kerusakan -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-swiss-border/60">
                        <h2 class="text-base font-bold text-swiss-text">Informasi Laporan Kerusakan</h2>
                        <span class="text-xs text-swiss-muted">
                            Diajukan {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <div class="text-xs font-semibold text-swiss-muted">Pelapor &amp; Divisi</div>
                            <div class="mt-1 font-medium text-swiss-text">
                                {{ $ticket->reporter?->name ?? '-' }}
                                @if ($ticket->reporter?->division)
                                    &middot; {{ $ticket->reporter->division->name }}
                                @endif
                            </div>
                            @if ($ticket->reporter?->email)
                                <div class="mt-0.5 text-xs text-swiss-muted">
                                    <a href="mailto:{{ $ticket->reporter->email }}" class="text-swiss-primary hover:underline">
                                        {{ $ticket->reporter->email }}
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div>
                            <div class="text-xs font-semibold text-swiss-muted">Kategori &amp; Lokasi</div>
                            <div class="mt-1 font-medium text-swiss-text">
                                {{ $ticket->category?->name ?? '-' }} &middot; {{ $locationLabel }}
                            </div>
                        </div>

                        <div>
                            <div class="text-xs font-semibold text-swiss-muted">Tingkat Dampak &amp; Risiko</div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <x-badge :variant="$ticket->impact === 'Tinggi' ? 'warning' : ($ticket->impact === 'Sedang' ? 'chip' : 'neutral')">
                                    Dampak: {{ $ticket->impact }}
                                </x-badge>
                                <x-badge :variant="$ticket->safety_risk ? 'danger' : 'neutral'">
                                    Risiko Keselamatan: {{ $ticket->safety_risk ? 'Ya' : 'Tidak' }}
                                </x-badge>
                            </div>
                        </div>

                        <div>
                            <div class="text-xs font-semibold text-swiss-muted">Aset Terkait (Opsional)</div>
                            <div class="mt-1 font-medium text-swiss-text">
                                {{ $ticket->asset_name ?: '-' }}
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-swiss-border/60">
                        <div class="text-xs font-semibold text-swiss-muted mb-1.5">Deskripsi Masalah</div>
                        <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                    </div>

                    @if ($ticket->attachments->isNotEmpty())
                        <div class="pt-4 border-t border-swiss-border/60 space-y-2.5">
                            <div class="text-xs font-semibold text-swiss-muted">
                                Foto Bukti ({{ $ticket->attachments->count() }})
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                @foreach ($ticket->attachments as $attachment)
                                    @php
                                        $fileUrl = Storage::disk('public')->url($attachment->path);
                                        $sizeKb = max(1, (int) round($attachment->size / 1024));
                                    @endphp
                                    <a
                                        href="{{ $fileUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="group block rounded-xl border border-swiss-border bg-swiss-bg/40 overflow-hidden hover:border-swiss-primary transition"
                                    >
                                        <div class="aspect-[4/3] bg-swiss-bg overflow-hidden">
                                            <img
                                                src="{{ $fileUrl }}"
                                                alt="{{ $attachment->original_name }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition duration-200"
                                            />
                                        </div>
                                        <div class="px-3 py-2 flex items-center justify-between gap-2 text-xs">
                                            <span class="font-medium text-swiss-text truncate">{{ $attachment->original_name }}</span>
                                            <span class="text-swiss-muted shrink-0">{{ $sizeKb }} KB</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Linimasa Status Tiket -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                    <h2 class="text-base font-bold text-swiss-text">Linimasa Status Tiket</h2>

                    <div class="space-y-4">
                        <!-- Step 1: Laporan Diajukan -->
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 w-6 h-6 rounded-full bg-status-done-bg text-status-done-text flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold text-swiss-text">Laporan Diajukan</div>
                                <div class="text-xs text-swiss-muted mt-0.5">
                                    {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                    &middot; Oleh {{ $ticket->reporter?->name ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <!-- Step 2..N: Status Logs -->
                        @foreach ($ticket->statusLogs as $log)
                            <div class="flex items-start gap-3">
                                @if ($log->to_status === \App\Enums\TicketStatus::Ditolak)
                                    <span class="mt-0.5 w-6 h-6 rounded-full bg-priority-critical-bg text-priority-critical-text flex items-center justify-center shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </span>
                                @else
                                    <span class="mt-0.5 w-6 h-6 rounded-full bg-status-done-bg text-status-done-text flex items-center justify-center shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold text-swiss-text">{{ $log->to_status->label() }}</div>
                                    <div class="text-xs text-swiss-muted mt-0.5">
                                        {{ $log->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                        @if ($log->changedBy)
                                            &middot; Oleh {{ $log->changedBy->name }}
                                        @endif
                                    </div>
                                    @if ($log->note)
                                        <p class="mt-1.5 text-xs text-swiss-text bg-swiss-bg/70 border border-swiss-border/70 rounded-lg px-3 py-2">
                                            {{ $log->note }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <!-- Active Waiting Step -->
                        @if ($ticket->status === \App\Enums\TicketStatus::MenungguPenugasan)
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 w-6 h-6 rounded-full bg-status-waiting-bg text-status-waiting-text flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm font-semibold text-swiss-text">
                                        Menunggu Penanganan Teknisi
                                    </div>
                                    <div class="text-xs text-swiss-muted mt-0.5">Tahap aktif saat ini</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                @if ($ticket->workLogs->isNotEmpty())
                    <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                        <h2 class="text-base font-bold text-swiss-text">Catatan Perbaikan Teknisi</h2>
                        <div class="space-y-3">
                            @foreach ($ticket->workLogs as $workLog)
                                <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/40 p-4 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-swiss-muted">
                                        <span class="font-semibold text-swiss-text">{{ $workLog->technician?->name ?? 'Teknisi' }}</span>
                                        <span>{{ $workLog->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                                    </div>
                                    <p class="text-sm text-swiss-text">{{ $workLog->work_description }}</p>
                                    @if ($workLog->result)
                                        <div class="text-xs text-swiss-muted">
                                            <span class="font-semibold text-swiss-text">Hasil:</span> {{ $workLog->result }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            <!-- Right Column: Rejection Summary (if rejected) + Final Priority + Manual PIC Assignment -->
            <div class="lg:col-span-5 space-y-6">
                @if ($ticket->status === \App\Enums\TicketStatus::Ditolak)
                    <section class="bg-priority-critical-bg/50 border border-priority-critical-text/20 rounded-2xl p-6 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-priority-critical-text">Tiket Ditolak</h2>
                            <x-status-badge :status="$ticket->status" />
                        </div>
                        @if ($rejectionLog)
                            <div class="text-xs text-swiss-muted">
                                Ditolak {{ $rejectionLog->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                @if ($rejectionLog->changedBy)
                                    &middot; Oleh {{ $rejectionLog->changedBy->name }}
                                @endif
                            </div>
                            @if ($rejectionLog->note)
                                <div class="rounded-xl bg-swiss-surface border border-priority-critical-text/20 p-3.5 space-y-1">
                                    <div class="text-xs font-semibold text-priority-critical-text">Alasan Penolakan</div>
                                    <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $rejectionLog->note }}</p>
                                </div>
                            @endif
                        @endif
                    </section>
                @endif

                <!-- Penetapan Prioritas Final -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-swiss-text leading-tight">Prioritas Final</h2>
                            <p class="text-xs text-swiss-muted mt-0.5">Tetapkan tingkat prioritas tiket</p>
                        </div>

                        <x-priority-badge :priority="$ticket->final_priority" fallback="Belum ditetapkan" />
                    </div>

                    <!-- Form Prioritas Final -->
                    <form method="POST" action="{{ route('admin.tickets.priority.update', $ticket) }}" class="space-y-4 pt-1">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="final_priority" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                Tetapkan Prioritas Final
                            </label>
                            <select
                                id="final_priority"
                                name="final_priority"
                                required
                                class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                            >
                                <option value="">-- Pilih Prioritas Final --</option>
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority->value }}" @selected($selectedPriorityValue === $priority->value)>
                                        {{ $priority->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('final_priority')" class="mt-1" />
                        </div>

                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                        >
                            Simpan Prioritas Final
                        </button>

                        @if ($ticket->final_priority !== null)
                            <div class="pt-2 border-t border-swiss-border/60 flex flex-wrap items-center justify-between gap-2 text-xs text-swiss-muted">
                                <span>Prioritas final tersimpan:</span>
                                <x-priority-badge :priority="$ticket->final_priority" />
                            </div>
                        @endif
                    </form>
                </section>

                <!-- Penugasan Manual PIC -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-swiss-text">{{ $isAwaitingAssignment ? 'Tugaskan Teknisi' : 'Teknisi yang Bertugas' }}</h2>
                        <p class="text-xs text-swiss-muted mt-0.5">
                            {{ $isAwaitingAssignment ? 'Pilih 1 teknisi penanggung jawab untuk tiket ini' : 'Teknisi penanggung jawab tiket ini' }}
                        </p>
                    </div>

                    @if ($isAwaitingAssignment)
                        <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="space-y-4">
                            @csrf

                            <div>
                                <label for="technician_id" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                    Pilih Teknisi
                                </label>
                                <select
                                    id="technician_id"
                                    name="technician_id"
                                    required
                                    class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text focus:border-swiss-primary focus:ring-swiss-primary"
                                >
                                    <option value="">-- Pilih Teknisi PIC --</option>
                                    @foreach ($technicians as $technician)
                                        <option value="{{ $technician->id }}" @selected((string) old('technician_id') === (string) $technician->id)>
                                            {{ $technician->name }} &mdash; {{ $technician->specialization ?: 'Teknisi Operasional' }} ({{ (int) $technician->active_tasks_count }} tugas aktif)
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('technician_id')" class="mt-1" />
                            </div>

                            <div>
                                <label for="assign_notes" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                    Catatan Penugasan (Opsional)
                                </label>
                                <textarea
                                    id="assign_notes"
                                    name="notes"
                                    rows="3"
                                    placeholder="Instruksi khusus untuk teknisi di lapangan..."
                                    class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                                >{{ old('notes') }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                            </div>

                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                <span>Tugaskan Teknisi</span>
                            </button>
                        </form>
                    @else
                        <!-- Already Assigned PIC -->
                        @if ($assignedTechnician)
                            <div class="flex items-center gap-3 rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3.5">
                                <div class="w-10 h-10 rounded-full bg-swiss-chip text-swiss-primary flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ $techInitials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-swiss-text truncate">{{ $assignedTechnician->name }}</div>
                                    <div class="text-xs text-swiss-muted truncate">
                                        {{ $assignedTechnician->specialization ?: 'Teknisi Operasional' }}
                                    </div>
                                </div>
                            </div>
                        @endif

                        @php
                            $assignment = $ticket->activeAssignment ?? $ticket->latestAssignment;
                        @endphp
                        @if ($assignment)
                            <div class="text-xs text-swiss-muted space-y-1">
                                <div>
                                    Ditugaskan {{ $assignment->assigned_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                </div>
                                @if ($assignment->notes)
                                    <div class="rounded-lg bg-swiss-bg/60 px-3 py-2 text-swiss-text">
                                        <span class="font-semibold">Catatan:</span> {{ $assignment->notes }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </section>
            </div>
        </div>

        @if ($canReject)
            <!-- Modal Konfirmasi Tolak Tiket -->
            <div
                x-show="rejectModalOpen"
                x-transition.opacity
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
                style="display: none;"
            >
                <div
                    @click.outside="closeRejectModal()"
                    class="w-full max-w-lg bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-swiss-text">Tolak Tiket</h3>
                            <p class="text-xs text-swiss-muted mt-0.5">
                                <span class="font-semibold text-swiss-text">{{ $ticket->ticket_number }}</span>
                                &mdash;
                                {{ $ticket->title }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="closeRejectModal()"
                            aria-label="Tutup modal"
                            class="text-swiss-muted hover:text-swiss-text text-xl leading-none p-1"
                        >&times;</button>
                    </div>

                    <p class="text-sm text-swiss-muted leading-relaxed">
                        Apakah Anda yakin ingin menolak tiket ini? Status tiket akan berubah menjadi <span class="font-semibold text-swiss-text">Ditolak</span>, penugasan teknisi aktif (jika ada) akan diakhiri, dan data tiket tetap tersimpan untuk riwayat pelapor.
                    </p>

                    <form method="POST" action="{{ route('admin.tickets.reject', $ticket) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_modal" value="reject-ticket" />

                        <div>
                            <label for="reject_note" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                Alasan Penolakan <span class="text-priority-critical-text">*</span>
                            </label>
                            <textarea
                                id="reject_note"
                                name="note"
                                rows="4"
                                required
                                placeholder="Tuliskan alasan penolakan tiket secara jelas agar dapat dipahami oleh pelapor..."
                                class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                            >{{ old('_modal') === 'reject-ticket' ? old('note') : '' }}</textarea>
                            <p class="text-[11px] text-swiss-muted mt-1">
                                Alasan ini wajib diisi dan akan ditampilkan kepada pelapor pada halaman detail tiket.
                            </p>
                            @if (old('_modal') === 'reject-ticket')
                                <x-input-error :messages="$errors->get('note')" class="mt-1" />
                            @endif
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                @click="closeRejectModal()"
                                class="px-4 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="px-4 py-2 rounded-xl bg-priority-critical-text text-white text-xs font-semibold hover:opacity-90 transition"
                            >
                                Ya, Tolak Tiket
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
