<x-app-layout>
    @php
        $tabs = [
            [
                'label' => 'Semua Tiket',
                'href' => route('admin.tickets.index', ['tab' => 'semua']),
                'active' => $tab === 'semua',
                'count' => $totalTicketsCount,
            ],
            [
                'label' => 'Permintaan Teknisi',
                'href' => route('admin.tickets.index', ['tab' => 'permintaan']),
                'active' => $tab === 'permintaan',
                'count' => $pendingClaimsCount,
            ],
        ];

        $groupedClaims = $pendingClaims->groupBy('ticket_id');
    @endphp

    <div
        x-data="{
            confirmAction: null,
            confirmTitle: '',
            confirmMessage: '',
            confirmSubmitLabel: '',
            confirmTone: 'primary',
            openConfirm(config) {
                this.confirmAction = config.action;
                this.confirmTitle = config.title;
                this.confirmMessage = config.message;
                this.confirmSubmitLabel = config.submitLabel;
                this.confirmTone = config.tone || 'primary';
            },
            closeConfirm() {
                this.confirmAction = null;
            }
        }"
        @keydown.escape.window="closeConfirm()"
        class="space-y-6"
    >
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Semua Tiket Laporan</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Cari, saring, kelola seluruh tiket kerusakan, dan tinjau pengajuan penanganan dari para teknisi.
                </p>
            </div>

            <span class="self-start sm:self-auto inline-flex items-center px-3.5 py-1.5 rounded-full bg-swiss-surface border border-swiss-border text-xs font-semibold text-swiss-text">
                {{ $totalTicketsCount }} Total Tiket
            </span>
        </div>

        <!-- Segmented Tabs -->
        <div>
            <x-tabs :tabs="$tabs" />
        </div>

        @if ($tab === 'permintaan')
            <!-- Tab Permintaan Teknisi -->
            @if ($groupedClaims->isEmpty())
                <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-10 text-center space-y-2">
                    <div class="text-base font-bold text-swiss-text">Tidak ada permintaan klaim teknisi yang menunggu</div>
                    <p class="text-sm text-swiss-muted">
                        Seluruh pengajuan pengambilan tiket dari teknisi sudah selesai ditinjau.
                    </p>
                </div>
            @else
                <div class="space-y-5">
                    @foreach ($groupedClaims as $ticketClaims)
                        @php
                            $ticket = $ticketClaims->first()->ticket;
                            $hasFinalPriority = $ticket->final_priority !== null;
                            $locationParts = array_filter([
                                $ticket->location?->building,
                                $ticket->location?->name,
                            ]);
                            $locationLabel = $locationParts !== [] ? implode(' - ', $locationParts) : '-';
                        @endphp

                        <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                            <!-- Ticket Summary Header -->
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-medium text-swiss-muted">{{ $ticket->ticket_number }}</span>
                                        <x-priority-badge
                                            :priority="$ticket->final_priority"
                                            prefix="Prioritas:"
                                            fallback="Prioritas: Belum ditetapkan"
                                        />
                                        <x-badge variant="neutral">Menunggu Persetujuan Admin</x-badge>
                                    </div>

                                    <h2 class="text-lg font-bold text-swiss-text">
                                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:text-swiss-primary transition">
                                            {{ $ticket->title }}
                                        </a>
                                    </h2>

                                    <p class="text-xs text-swiss-muted">
                                        {{ $ticket->category?->name ?? '-' }}
                                        &middot; {{ $locationLabel }}
                                        &middot; Pelapor: {{ $ticket->reporter?->name ?? '-' }}
                                        &middot; Diajukan {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M, H:i') ?? '-' }}
                                    </p>
                                </div>

                                <a
                                    href="{{ route('admin.tickets.show', $ticket) }}"
                                    class="inline-flex items-center px-3 py-1.5 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition shrink-0"
                                >
                                    {{ $hasFinalPriority ? 'Lihat Detail Tiket' : 'Tetapkan Prioritas' }}
                                </a>
                            </div>

                            <!-- Applicant List -->
                            <div class="space-y-2.5">
                                <div class="text-xs font-semibold text-swiss-text">
                                    Teknisi yang Mengajukan Diri ({{ $ticketClaims->count() }}):
                                </div>

                                <div class="space-y-3">
                                    @foreach ($ticketClaims as $claim)
                                        @php
                                            $technician = $claim->technician;
                                            $workload = (int) ($technician->active_tasks_count ?? 0);
                                        @endphp
                                        <div class="rounded-xl border border-swiss-border p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-bold text-swiss-text">{{ $technician->name }}</span>
                                                    <x-badge :variant="$workload === 0 ? 'success' : ($workload >= 3 ? 'warning' : 'neutral')">
                                                        Beban: {{ $workload }} tugas aktif
                                                    </x-badge>
                                                </div>
                                                <div class="text-xs text-swiss-muted">
                                                    {{ $technician->specialization ?: 'Teknisi Operasional' }}
                                                    &middot; Diajukan {{ $claim->created_at?->locale('id')->diffForHumans() ?? '-' }}
                                                </div>
                                                @if ($claim->note)
                                                    <p class="text-xs text-swiss-text bg-swiss-bg/60 rounded-lg px-3 py-1.5 mt-1.5">
                                                        "{{ $claim->note }}"
                                                    </p>
                                                @endif
                                            </div>

                                            <div class="flex flex-col items-start md:items-end gap-1.5 shrink-0">
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        @click="openConfirm({
                                                            action: @js(route('admin.claims.reject', $claim)),
                                                            title: 'Tolak Pengajuan Klaim',
                                                            message: @js("Tolak pengajuan dari {$technician->name} untuk tiket {$ticket->ticket_number}?"),
                                                            submitLabel: 'Ya, Tolak Klaim',
                                                            tone: 'danger'
                                                        })"
                                                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl border border-swiss-border bg-swiss-surface text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                                                    >
                                                        Tolak
                                                    </button>

                                                    @if ($hasFinalPriority)
                                                        <button
                                                            type="button"
                                                            @click="openConfirm({
                                                                action: @js(route('admin.claims.approve', $claim)),
                                                                title: 'Setujui Teknisi Penanggung Jawab',
                                                                message: @js("Tetapkan {$technician->name} sebagai PIC untuk tiket {$ticket->ticket_number}? Pengajuan teknisi lain pada tiket ini akan otomatis ditolak."),
                                                                submitLabel: 'Ya, Setujui sebagai Teknisi',
                                                                tone: 'primary'
                                                            })"
                                                            class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                                                        >
                                                            Setujui sebagai Teknisi
                                                        </button>
                                                    @else
                                                        <button
                                                            type="button"
                                                            disabled
                                                            class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-swiss-bg border border-swiss-border text-swiss-muted text-xs font-semibold cursor-not-allowed opacity-75"
                                                        >
                                                            Setujui sebagai Teknisi
                                                        </button>
                                                    @endif
                                                </div>

                                                @if (! $hasFinalPriority)
                                                    <p class="text-[11px] font-medium text-swiss-muted">
                                                        Tetapkan prioritas final terlebih dahulu
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        @else
            <!-- Tab Semua Tiket -->
            <form
                method="GET"
                action="{{ route('admin.tickets.index') }}"
                class="bg-swiss-surface border border-swiss-border rounded-2xl p-4"
            >
                <input type="hidden" name="tab" value="semua" />

                <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-swiss-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nomor tiket, judul, pelapor, atau lokasi..."
                            aria-label="Cari nomor tiket, judul, pelapor, atau lokasi"
                            class="w-full pl-10 pr-4 py-2 text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <select
                            name="category_id"
                            aria-label="Filter Kategori"
                            onchange="this.form.submit()"
                            class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-3.5 py-2 pr-9 focus:border-swiss-primary focus:ring-swiss-primary"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            name="priority"
                            aria-label="Filter Prioritas"
                            onchange="this.form.submit()"
                            class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-3.5 py-2 pr-9 focus:border-swiss-primary focus:ring-swiss-primary"
                        >
                            <option value="">Semua Prioritas</option>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority->value }}" @selected($priorityFilter === $priority->value)>
                                    {{ $priority->label() }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            name="status"
                            aria-label="Filter Status"
                            onchange="this.form.submit()"
                            class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-3.5 py-2 pr-9 focus:border-swiss-primary focus:ring-swiss-primary"
                        >
                            <option value="">Semua Status</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>

                        @if ($search !== '' || $categoryFilter !== '' || $priorityFilter !== '' || $statusFilter !== '')
                            <a
                                href="{{ route('admin.tickets.index', ['tab' => 'semua']) }}"
                                class="px-3 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-muted hover:text-swiss-text hover:bg-swiss-bg transition whitespace-nowrap"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <x-table>
                <x-slot:head>
                    <th class="py-3.5 px-6">No. Tiket</th>
                    <th class="py-3.5 px-4">Laporan &amp; Pelapor</th>
                    <th class="py-3.5 px-4">Prioritas (AI / Final)</th>
                    <th class="py-3.5 px-4">Teknisi</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-6 text-right">Aksi</th>
                </x-slot:head>

                @forelse ($tickets as $ticket)
                    @php
                        $technician = $ticket->currentTechnician();
                        $locationParts = array_filter([
                            $ticket->location?->building,
                            $ticket->location?->name,
                        ]);
                        $locationLabel = $locationParts !== [] ? implode(' - ', $locationParts) : '-';
                    @endphp
                    <tr class="hover:bg-swiss-bg/40 transition">
                        <td class="py-4 px-6 whitespace-nowrap align-middle">
                            <div class="font-semibold text-swiss-text">{{ $ticket->ticket_number }}</div>
                            <div class="text-xs text-swiss-muted mt-0.5">
                                {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M, H:i') ?? '-' }}
                            </div>
                        </td>

                        <td class="py-4 px-4 align-middle">
                            <div class="font-semibold text-swiss-text">{{ $ticket->title }}</div>
                            <div class="text-xs text-swiss-muted mt-0.5">
                                {{ $ticket->category?->name ?? '-' }}
                                &middot; {{ $locationLabel }}
                                &middot; Pelapor: {{ $ticket->reporter?->name ?? '-' }}
                            </div>
                        </td>

                        <td class="py-4 px-4 whitespace-nowrap align-middle">
                            @if ($ticket->final_priority !== null)
                                <x-priority-badge :priority="$ticket->final_priority" prefix="Final:" />
                            @elseif ($ticket->ai_priority !== null)
                                <x-priority-badge :priority="$ticket->ai_priority" prefix="AI:" />
                            @else
                                <x-priority-badge :priority="null" fallback="Belum ditetapkan" />
                            @endif
                        </td>

                        <td class="py-4 px-4 whitespace-nowrap align-middle">
                            @if ($technician)
                                <span class="font-medium text-swiss-text">{{ $technician->name }}</span>
                            @elseif ($ticket->pending_claims_count > 0)
                                <x-badge variant="chip">{{ $ticket->pending_claims_count }} pengaju menunggu</x-badge>
                            @else
                                <span class="text-swiss-muted">Belum ditugaskan</span>
                            @endif
                        </td>

                        <td class="py-4 px-4 whitespace-nowrap align-middle">
                            <x-status-badge :status="$ticket->status" />
                        </td>

                        <td class="py-4 px-6 text-right whitespace-nowrap align-middle">
                            @if ($ticket->status === \App\Enums\TicketStatus::MenungguPenugasan)
                                <a
                                    href="{{ route('admin.tickets.show', $ticket) }}"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                                >
                                    Tinjau &amp; Tugaskan
                                </a>
                            @elseif ($ticket->status === \App\Enums\TicketStatus::MenungguVerifikasi && Route::has('admin.verifications.index'))
                                <a
                                    href="{{ route('admin.verifications.index') }}"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                                >
                                    Verifikasi
                                </a>
                            @else
                                <a
                                    href="{{ route('admin.tickets.show', $ticket) }}"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl border border-swiss-border bg-swiss-surface text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                                >
                                    Lihat Detail
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 px-6 text-center">
                            <div class="text-sm font-semibold text-swiss-text">
                                Tidak ada tiket yang ditemukan.
                            </div>
                            <p class="text-xs text-swiss-muted mt-1">
                                Ubah kata kunci pencarian atau filter untuk melihat tiket lainnya.
                            </p>
                        </td>
                    </tr>
                @endforelse

                @if ($tickets->hasPages())
                    <x-slot:footer>
                        {{ $tickets->links() }}
                    </x-slot:footer>
                @endif
            </x-table>
        @endif

        <!-- Confirmation Modal for Claim Approve / Reject -->
        <div
            x-show="confirmAction !== null"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div
                @click.outside="closeConfirm()"
                class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-base font-bold text-swiss-text" x-text="confirmTitle">Konfirmasi</h3>
                    <button
                        type="button"
                        @click="closeConfirm()"
                        aria-label="Tutup"
                        class="text-swiss-muted hover:text-swiss-text text-xl leading-none"
                    >&times;</button>
                </div>

                <p class="text-sm text-swiss-muted leading-relaxed" x-text="confirmMessage"></p>

                <form method="POST" :action="confirmAction" class="flex items-center justify-end gap-2.5 pt-2">
                    @csrf
                    <button
                        type="button"
                        @click="closeConfirm()"
                        class="px-4 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :class="confirmTone === 'danger' ? 'bg-priority-critical-text text-white hover:opacity-90' : 'bg-swiss-primary text-white hover:bg-swiss-primary/90'"
                        class="px-4 py-2 rounded-xl text-xs font-semibold transition"
                        x-text="confirmSubmitLabel"
                    ></button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>