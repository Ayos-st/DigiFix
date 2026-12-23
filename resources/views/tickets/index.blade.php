<x-app-layout>
    @php
        $initialModal = old('_modal', '');
    @endphp

    <div
        x-data="{
            activeModal: @js($initialModal),
            selectedFiles: [],
            openCreateModal() {
                this.selectedFiles = [];
                this.activeModal = 'create-ticket';
            },
            closeModal() {
                this.activeModal = '';
            },
            handleFiles(event) {
                const files = Array.from(event.target.files || []);
                this.selectedFiles = files.map((file) => {
                    const kb = Math.round(file.size / 1024);
                    const mb = (file.size / (1024 * 1024)).toFixed(2);
                    return {
                        name: file.name,
                        sizeLabel: kb >= 1024 ? `${mb} MB` : `${kb} KB`,
                        tooLarge: file.size > 2 * 1024 * 1024,
                    };
                });
            }
        }"
        @keydown.escape.window="closeModal()"
        class="space-y-6"
    >
        <!-- Page Header & Controls -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Tiket Laporan Saya</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Pantau perkembangan seluruh laporan kerusakan atau buat laporan baru langsung dari halaman ini.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <form method="GET" action="{{ route('tickets.index') }}">
                    <select
                        name="status"
                        aria-label="Filter Status"
                        onchange="this.form.submit()"
                        class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-3.5 py-2.5 pr-9 focus:border-swiss-primary focus:ring-swiss-primary"
                    >
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <button
                    type="button"
                    @click="openCreateModal()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                >
                    <span>+ Buat Laporan Baru</span>
                </button>
            </div>
        </div>

        <!-- Tickets Table -->
        <x-table>
            <x-slot:head>
                <th class="py-3.5 px-6">No. Tiket</th>
                <th class="py-3.5 px-4">Judul &amp; Lokasi</th>
                <th class="py-3.5 px-4">Teknisi</th>
                <th class="py-3.5 px-4">Status</th>
                <th class="py-3.5 px-6 text-right">Aksi</th>
            </x-slot:head>

            @forelse ($tickets as $ticket)
                @php
                    $technician = $ticket->currentTechnician();
                    $locationLabel = $ticket->location
                        ? ($ticket->location->building ? "{$ticket->location->building} - {$ticket->location->name}" : $ticket->location->name)
                        : '-';
                @endphp
                <tr class="hover:bg-swiss-bg/40 transition">
                    <td class="py-4 px-6 whitespace-nowrap align-top">
                        <div class="font-semibold text-swiss-text">{{ $ticket->ticket_number }}</div>
                        <div class="text-xs text-swiss-muted mt-0.5">
                            {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                        </div>
                    </td>
                    <td class="py-4 px-4 align-top">
                        <div class="font-semibold text-swiss-text">{{ $ticket->title }}</div>
                        <div class="text-xs text-swiss-muted mt-0.5">
                            {{ $ticket->category?->name ?? '-' }} &middot; {{ $locationLabel }}
                        </div>
                    </td>
                    <td class="py-4 px-4 whitespace-nowrap align-middle">
                        @if ($technician)
                            <span class="font-medium text-swiss-text">{{ $technician->name }}</span>
                        @elseif ($ticket->status === \App\Enums\TicketStatus::Ditolak)
                            <span class="text-swiss-muted">-</span>
                        @else
                            <span class="text-swiss-muted">Menunggu Teknisi</span>
                        @endif
                    </td>
                    <td class="py-4 px-4 whitespace-nowrap align-middle">
                        <x-status-badge :status="$ticket->status" />
                    </td>
                    <td class="py-4 px-6 text-right whitespace-nowrap align-middle">
                        <a
                            href="{{ route('tickets.show', $ticket) }}"
                            class="text-sm font-semibold text-swiss-primary hover:underline"
                        >
                            Lihat Progres
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-12 px-6 text-center">
                        <div class="text-sm font-semibold text-swiss-text">
                            {{ $statusFilter !== '' ? 'Tidak ada laporan dengan status tersebut.' : 'Belum ada laporan kerusakan yang diajukan.' }}
                        </div>
                        <p class="text-xs text-swiss-muted mt-1">
                            {{ $statusFilter !== '' ? 'Ubah filter status untuk melihat laporan Anda lainnya.' : 'Klik tombol "+ Buat Laporan Baru" untuk melaporkan kerusakan fasilitas kantor.' }}
                        </p>
                        @if ($statusFilter !== '')
                            <a
                                href="{{ route('tickets.index') }}"
                                class="inline-flex items-center mt-4 px-3.5 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                            >
                                Tampilkan Semua Status
                            </a>
                        @endif
                    </td>
                </tr>
            @endforelse

            @if ($tickets->hasPages())
                <x-slot:footer>
                    {{ $tickets->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        @include('modals.create-ticket')
    </div>
</x-app-layout>
