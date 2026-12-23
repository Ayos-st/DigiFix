<x-app-layout>
    @php
        $tabs = [
            [
                'label' => 'Tugas Saya',
                'href' => route('technician.tickets.index', ['tab' => 'tugas-saya']),
                'active' => $tab === 'tugas-saya',
                'count' => $activeTasksCount,
            ],
            [
                'label' => 'Tiket Terbuka',
                'href' => route('technician.tickets.index', ['tab' => 'terbuka']),
                'active' => $tab === 'terbuka',
                'count' => $openTicketsCount,
            ],
        ];
    @endphp

    <div
        x-data="{
            takeAction: null,
            takeTicketNumber: '',
            takeTicketTitle: '',
            openTakeModal(config) {
                this.takeAction = config.action;
                this.takeTicketNumber = config.ticketNumber;
                this.takeTicketTitle = config.ticketTitle;
            },
            closeTakeModal() {
                this.takeAction = null;
            }
        }"
        @keydown.escape.window="closeTakeModal()"
        class="space-y-6"
    >
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Tiket &amp; Tugas</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Kelola tugas perbaikan aktif Anda dan ambil tiket fasilitas yang terbuka.
                </p>
            </div>

            <x-badge variant="chip" class="self-start sm:self-auto px-3 py-1.5 text-xs">
                {{ $activeTasksCount }} Tugas Aktif &middot; {{ $openTicketsCount }} Tiket Terbuka
            </x-badge>
        </div>

        <!-- Segmented Tabs -->
        <div>
            <x-tabs :tabs="$tabs" />
        </div>

        @if ($tab === 'terbuka')
            <!-- Search & Category Filter Card -->
            <form
                method="GET"
                action="{{ route('technician.tickets.index') }}"
                class="bg-swiss-surface border border-swiss-border rounded-2xl p-4"
            >
                <input type="hidden" name="tab" value="terbuka" />

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <div class="relative flex-1 sm:max-w-md">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-swiss-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari nomor tiket, kategori, atau lokasi..."
                            aria-label="Cari nomor tiket, kategori, atau lokasi"
                            class="w-full pl-10 pr-4 py-2 text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                        />
                    </div>

                    <div class="flex items-center gap-2.5">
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

                        @if ($search !== '' || $categoryFilter !== '')
                            <a
                                href="{{ route('technician.tickets.index', ['tab' => 'terbuka']) }}"
                                class="px-3 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-muted hover:text-swiss-text hover:bg-swiss-bg transition whitespace-nowrap"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            <!-- Open Tickets Table -->
            <x-table>
                <x-slot:head>
                    <th class="py-3.5 px-6">No. Tiket</th>
                    <th class="py-3.5 px-4">Kerusakan &amp; Lokasi</th>
                    <th class="py-3.5 px-4">Prioritas</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-6 text-right">Aksi</th>
                </x-slot:head>

                @forelse ($openTickets as $ticket)
                    @php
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
                                {{ $ticket->category?->name ?? '-' }} &middot; {{ $locationLabel }}
                            </div>
                        </td>

                        <td class="py-4 px-4 whitespace-nowrap align-middle">
                            <x-priority-badge :priority="$ticket->final_priority" fallback="Belum ditetapkan" />
                        </td>

                        <td class="py-4 px-4 whitespace-nowrap align-middle">
                            <x-badge variant="neutral">Terbuka</x-badge>
                        </td>

                        <td class="py-4 px-6 text-right whitespace-nowrap align-middle">
                            <button
                                type="button"
                                @click="openTakeModal({
                                    action: @js(route('technician.tickets.take', $ticket)),
                                    ticketNumber: @js($ticket->ticket_number),
                                    ticketTitle: @js($ticket->title)
                                })"
                                class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                            >
                                Ambil Tiket
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 px-6 text-center">
                            <div class="text-sm font-semibold text-swiss-text">
                                {{ ($search !== '' || $categoryFilter !== '') ? 'Tidak ada tiket terbuka yang sesuai filter.' : 'Belum ada tiket terbuka saat ini.' }}
                            </div>
                            <p class="text-xs text-swiss-muted mt-1">
                                {{ ($search !== '' || $categoryFilter !== '') ? 'Coba ubah kata kunci pencarian atau pilih kategori lain.' : 'Semua laporan yang masuk sudah memiliki teknisi penanggung jawab.' }}
                            </p>
                        </td>
                    </tr>
                @endforelse
            </x-table>
        @else
            <!-- Tab Tugas Saya: Master-Detail Layout -->
            @if ($myTasks->isEmpty())
                <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-10 text-center space-y-3">
                    <div class="text-base font-bold text-swiss-text">Belum ada tugas perbaikan aktif</div>
                    <p class="text-sm text-swiss-muted max-w-md mx-auto">
                        Anda belum memiliki tiket yang sedang ditangani. Periksa tab Tiket Terbuka untuk mengajukan pengambilan tiket baru.
                    </p>
                    <div class="pt-1">
                        <a
                            href="{{ route('technician.tickets.index', ['tab' => 'terbuka']) }}"
                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                        >
                            Lihat Tiket Terbuka
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Master: Task Cards List -->
                    <div class="lg:col-span-5 space-y-3">
                        @foreach ($myTasks as $task)
                            @php
                                $isSelected = $selectedTicket && $selectedTicket->id === $task->id;
                                $taskLocationParts = array_filter([
                                    $task->location?->building,
                                    $task->location?->name,
                                ]);
                                $taskLocation = $taskLocationParts !== [] ? implode(' - ', $taskLocationParts) : '-';
                            @endphp
                            <a
                                href="{{ route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $task->id]) }}"
                                class="block rounded-2xl bg-swiss-surface p-5 transition {{ $isSelected ? 'border-2 border-swiss-primary shadow-sm' : 'border border-swiss-border hover:border-swiss-primary/50' }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-swiss-muted">{{ $task->ticket_number }}</span>
                                    {{-- Hanya tampilkan final_priority --}}
                                    <x-priority-badge :priority="$task->final_priority" prefix="Prioritas:" fallback="Belum ditetapkan" />
                                </div>

                                <div class="mt-2.5 font-bold text-base text-swiss-text leading-snug">
                                    {{ $task->title }}
                                </div>
                                <div class="mt-1 text-xs text-swiss-muted">
                                    {{ $task->category?->name ?? '-' }} &middot; {{ $taskLocation }}
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-2">
                                    <x-status-badge :status="$task->status" />
                                    @if ($task->status === \App\Enums\TicketStatus::MenungguVerifikasi)
                                        <span class="text-xs font-medium text-swiss-muted">
                                            {{ $isSelected ? 'Sedang dibuka · Menunggu Verifikasi' : 'Menunggu Verifikasi' }}
                                        </span>
                                    @elseif ($isSelected)
                                        <span class="text-xs font-semibold text-swiss-primary">Sedang dibuka</span>
                                    @else
                                        <span class="text-xs font-medium text-swiss-muted">Lihat detail</span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <!-- Detail: Selected Task Panel -->
                    @if ($selectedTicket)
                        @php
                            $detailLocationParts = array_filter([
                                $selectedTicket->location?->name,
                                $selectedTicket->location?->building,
                                $selectedTicket->location?->floor,
                            ]);
                            $detailLocation = $detailLocationParts !== [] ? implode(' · ', $detailLocationParts) : '-';
                            $latestReturnLog = $selectedTicket->statusLogs
                                ->filter(fn ($log) => $log->from_status === \App\Enums\TicketStatus::MenungguVerifikasi && $log->to_status === \App\Enums\TicketStatus::DalamPengerjaan)
                                ->last();
                        @endphp
                        <section class="lg:col-span-7 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                            <!-- Top Detail Header -->
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="text-xs font-medium text-swiss-muted">{{ $selectedTicket->ticket_number }}</div>
                                    <h2 class="text-xl font-bold text-swiss-text leading-snug">{{ $selectedTicket->title }}</h2>
                                    <div class="text-xs text-swiss-muted">
                                        {{ $detailLocation }}
                                        @if ($selectedTicket->reporter)
                                            &middot; Pelapor: {{ $selectedTicket->reporter->name }}
                                            @if ($selectedTicket->reporter->division)
                                                ({{ $selectedTicket->reporter->division->name }})
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                {{-- Hanya tampilkan final_priority --}}
                                <x-priority-badge :priority="$selectedTicket->final_priority" prefix="Prioritas Final:" fallback="Belum ditetapkan" />
                            </div>

                            <!-- Keluhan Pelapor -->
                            <div class="rounded-xl bg-swiss-bg/70 p-4 space-y-2">
                                <div class="text-xs font-semibold text-swiss-muted">Keluhan Pelapor</div>
                                <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $selectedTicket->description }}</p>

                                <div class="pt-2 flex flex-wrap items-center gap-2">
                                    <x-badge :variant="$selectedTicket->impact === 'Tinggi' ? 'warning' : ($selectedTicket->impact === 'Sedang' ? 'chip' : 'neutral')">
                                        Dampak: {{ $selectedTicket->impact }}
                                    </x-badge>
                                    <x-badge :variant="$selectedTicket->safety_risk ? 'danger' : 'neutral'">
                                        Risiko Keselamatan: {{ $selectedTicket->safety_risk ? 'Ya' : 'Tidak' }}
                                    </x-badge>
                                    @if ($selectedTicket->asset_name)
                                        <x-badge variant="neutral">
                                            Aset: {{ $selectedTicket->asset_name }}
                                        </x-badge>
                                    @endif
                                </div>
                            </div>

                            @if ($selectedTicket->activeAssignment?->notes)
                                <div class="rounded-xl border border-swiss-border/80 bg-swiss-surface p-4 space-y-1">
                                    <div class="text-xs font-semibold text-swiss-muted">Catatan Penugasan</div>
                                    <p class="text-sm text-swiss-text">{{ $selectedTicket->activeAssignment->notes }}</p>
                                </div>
                            @endif

                            @if ($selectedTicket->attachments->isNotEmpty())
                                <div class="space-y-2">
                                    <div class="text-xs font-semibold text-swiss-muted">
                                        Foto Bukti Pelapor ({{ $selectedTicket->attachments->count() }})
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                        @foreach ($selectedTicket->attachments as $attachment)
                                            @php
                                                $fileUrl = Storage::disk('public')->url($attachment->path);
                                            @endphp
                                            <a
                                                href="{{ $fileUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="group block rounded-xl border border-swiss-border overflow-hidden hover:border-swiss-primary transition"
                                            >
                                                <div class="aspect-[4/3] bg-swiss-bg overflow-hidden">
                                                    <img
                                                        src="{{ $fileUrl }}"
                                                        alt="{{ $attachment->original_name }}"
                                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-200"
                                                    />
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Status Pekerjaan (Baca-Saja) -->
                            <div class="rounded-xl bg-swiss-bg/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="text-sm font-semibold text-swiss-text">Status Pekerjaan</div>
                                    <div class="text-xs text-swiss-muted mt-0.5">
                                        @if ($selectedTicket->status === \App\Enums\TicketStatus::MenungguVerifikasi)
                                            Menunggu verifikasi pelapor sebelum tiket ditandai selesai.
                                        @else
                                            Diperbarui otomatis saat Anda mengajukan verifikasi selesai.
                                        @endif
                                    </div>
                                </div>
                                <x-status-badge :status="$selectedTicket->status" />
                            </div>

                            @if ($latestReturnLog)
                                <div class="rounded-xl border border-priority-high-text/25 bg-priority-high-bg/60 p-4 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-priority-high-text">
                                            Dikembalikan oleh Pelapor untuk Perbaikan Lanjutan
                                        </span>
                                        <span class="text-[11px] text-priority-high-text/80">
                                            {{ $latestReturnLog->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                            @if ($latestReturnLog->changedBy)
                                                &middot; {{ $latestReturnLog->changedBy->name }}
                                            @endif
                                        </span>
                                    </div>
                                    <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $latestReturnLog->note }}</p>
                                </div>
                            @endif

                            @if ($selectedTicket->workLogs->isNotEmpty())
                                <div class="space-y-2.5">
                                    <div class="text-xs font-semibold text-swiss-muted">
                                        Riwayat Catatan Progres ({{ $selectedTicket->workLogs->count() }})
                                    </div>
                                    <div class="space-y-2">
                                        @foreach ($selectedTicket->workLogs as $workLog)
                                            <div class="rounded-xl bg-swiss-bg/50 border border-swiss-border/70 p-3.5 text-xs space-y-1.5">
                                                <div class="flex items-center justify-between text-swiss-muted">
                                                    <span class="font-semibold text-swiss-text">{{ $workLog->technician?->name ?? 'Teknisi' }}</span>
                                                    <span>{{ $workLog->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                                                </div>
                                                <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $workLog->work_description }}</p>
                                                @if ($workLog->result)
                                                    <div class="text-xs text-swiss-muted pt-0.5">
                                                        <span class="font-semibold text-swiss-text">Hasil Perbaikan:</span>
                                                        <span class="whitespace-pre-line">{{ $workLog->result }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($selectedTicket->status === \App\Enums\TicketStatus::DalamPengerjaan)
                                <!-- Form Catatan Tindakan & Hasil Perbaikan -->
                                <form method="POST" action="{{ route('technician.tickets.work-logs.store', $selectedTicket) }}" class="space-y-4 pt-2 border-t border-swiss-border/60">
                                    @csrf

                                    <div>
                                        <div class="text-sm font-bold text-swiss-text">Catatan Tindakan &amp; Hasil Perbaikan</div>
                                        <p class="text-xs text-swiss-muted mt-0.5">
                                            Catat progres pengerjaan Anda. Saat pekerjaan selesai, pastikan tindakan dan hasil perbaikan terisi sebelum mengajukan verifikasi.
                                        </p>
                                    </div>

                                    <div>
                                        <label for="work_description" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                            Catatan Tindakan Perbaikan <span class="text-priority-critical-text">*</span>
                                        </label>
                                        <textarea
                                            id="work_description"
                                            name="work_description"
                                            rows="3"
                                            placeholder="Contoh: Mengganti adaptor switch 12V yang terbakar dan merapikan kabel patch panel..."
                                            class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                                        >{{ old('work_description') }}</textarea>
                                        <x-input-error :messages="$errors->get('work_description')" class="mt-1" />
                                    </div>

                                    <div>
                                        <label for="work_result" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                            Hasil Perbaikan
                                        </label>
                                        <textarea
                                            id="work_result"
                                            name="result"
                                            rows="2"
                                            placeholder="Wajib diisi sebelum mengajukan verifikasi. Contoh: Seluruh port switch kembali aktif dan koneksi LAN stabil."
                                            class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                                        >{{ old('result') }}</textarea>
                                        <p class="text-[11px] text-swiss-muted mt-1">
                                            Pelapor akan memeriksa catatan ini sebelum tiket ditandai sebagai Selesai.
                                        </p>
                                        <x-input-error :messages="$errors->get('result')" class="mt-1" />
                                    </div>

                                    <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                                        <button
                                            type="submit"
                                            formaction="{{ route('technician.tickets.work-logs.store', $selectedTicket) }}"
                                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-swiss-border bg-swiss-surface text-sm font-semibold text-swiss-text hover:bg-swiss-bg transition"
                                        >
                                            Simpan Catatan Progres
                                        </button>

                                        <button
                                            type="submit"
                                            formaction="{{ route('technician.tickets.request-verification', $selectedTicket) }}"
                                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>Ajukan Verifikasi Selesai</span>
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="rounded-xl border border-swiss-border/80 bg-swiss-chip/40 p-4 space-y-1">
                                    <div class="text-xs font-bold text-swiss-primary">Menunggu Verifikasi Pelapor</div>
                                    <p class="text-xs text-swiss-muted leading-relaxed">
                                        Pengajuan penyelesaian pekerjaan telah dikirim. Pelapor akan meninjau catatan hasil perbaikan Anda sebelum tiket ditandai selesai.
                                    </p>
                                </div>
                            @endif
                        </section>
                    @endif
                </div>
            @endif
        @endif

        <!-- Confirmation Modal for Direct Ticket Take -->
        <div
            x-show="takeAction !== null"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div
                @click.outside="closeTakeModal()"
                class="w-full max-w-md bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-swiss-text">Ambil Tiket</h3>
                        <p class="text-xs text-swiss-muted mt-0.5">
                            <span class="font-semibold text-swiss-text" x-text="takeTicketNumber"></span>
                            &mdash;
                            <span x-text="takeTicketTitle"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeTakeModal()"
                        aria-label="Tutup"
                        class="text-swiss-muted hover:text-swiss-text text-xl leading-none"
                    >&times;</button>
                </div>

                <p class="text-sm text-swiss-muted leading-relaxed">
                    Apakah Anda yakin ingin mengambil tiket ini? Status tiket akan langsung menjadi <span class="font-semibold text-swiss-text">Dalam Pengerjaan</span> dan masuk ke daftar Tugas Saya.
                </p>

                <form method="POST" :action="takeAction" class="flex items-center justify-end gap-2.5 pt-2">
                    @csrf
                    <button
                        type="button"
                        @click="closeTakeModal()"
                        class="px-4 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                    >
                        Ya, Ambil Tiket
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
