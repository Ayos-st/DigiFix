<x-app-layout>
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Semua Tiket Laporan</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Cari, saring, dan kelola seluruh tiket kerusakan fasilitas perusahaan.
                </p>
            </div>

            <span class="self-start sm:self-auto inline-flex items-center px-3.5 py-1.5 rounded-full bg-swiss-surface border border-swiss-border text-xs font-semibold text-swiss-text">
                {{ $totalTicketsCount }} Total Tiket
            </span>
        </div>

        <!-- Filter & Search -->
        <form
            method="GET"
            action="{{ route('admin.tickets.index') }}"
            class="bg-swiss-surface border border-swiss-border rounded-2xl p-4"
        >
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
                            href="{{ route('admin.tickets.index') }}"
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
                <th class="py-3.5 px-4">Prioritas</th>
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
                        <x-priority-badge :priority="$ticket->final_priority" fallback="Belum ditetapkan" />
                    </td>

                    <td class="py-4 px-4 whitespace-nowrap align-middle">
                        @if ($technician)
                            <span class="font-medium text-swiss-text">{{ $technician->name }}</span>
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
    </div>
</x-app-layout>
