<x-app-layout>
    @php
        $cards = $metrics['cards'];
        $satisfactionAvg = $cards['satisfaction_average'];
        $satisfactionDisplay = $satisfactionAvg !== null ? number_format($satisfactionAvg, 1, ',', '.') : '-';

        $initialResponseMinutes = $metrics['avg_initial_response_minutes'];
        if ($initialResponseMinutes === null) {
            $initialResponseDisplay = '-';
        } elseif ($initialResponseMinutes >= 60) {
            $initialResponseDisplay = number_format($initialResponseMinutes / 60, 1, ',', '.') . ' jam';
        } else {
            $initialResponseDisplay = number_format(round($initialResponseMinutes), 0, ',', '.') . ' menit';
        }

        $totalCompletionHours = $metrics['avg_total_completion_hours'];
        $totalCompletionDisplay = $totalCompletionHours !== null
            ? number_format($totalCompletionHours, 1, ',', '.') . ' jam'
            : '-';

        $categoryBarColors = [
            'bg-swiss-primary',
            'bg-sky-600',
            'bg-amber-600',
            'bg-indigo-500',
            'bg-slate-500',
        ];

        $priorityTiles = [
            'kritis' => [
                'label' => 'Kritis',
                'boxClass' => 'bg-priority-critical-bg text-priority-critical-text',
            ],
            'tinggi' => [
                'label' => 'Tinggi',
                'boxClass' => 'bg-priority-high-bg text-priority-high-text',
            ],
            'sedang' => [
                'label' => 'Sedang',
                'boxClass' => 'bg-priority-medium-bg text-priority-medium-text',
            ],
            'rendah' => [
                'label' => 'Rendah',
                'boxClass' => 'bg-priority-low-bg text-priority-low-text',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <!-- Page Header & Period Filter -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Dashboard Statistik &amp; Analisis</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Ringkasan performa penanganan tiket, distribusi kategori kerusakan, dan beban kerja teknisi.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}" class="shrink-0">
                <select
                    name="period"
                    aria-label="Filter Periode Dashboard"
                    onchange="this.form.submit()"
                    class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-4 py-2.5 pr-9 font-medium focus:border-swiss-primary focus:ring-swiss-primary"
                >
                    @foreach ($periodOptions as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Top 4 KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <!-- Card 1: Belum Diambil -->
            <a
                href="{{ route('admin.tickets.index', ['status' => \App\Enums\TicketStatus::MenungguPenugasan->value]) }}"
                class="group block bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3 hover:border-swiss-primary/50 hover:shadow-sm transition focus:outline-none focus:ring-2 focus:ring-swiss-primary/30"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted group-hover:text-swiss-primary transition">Belum Diambil</span>
                    <span class="w-8 h-8 rounded-xl bg-status-waiting-bg text-status-waiting-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-bold text-swiss-text">{{ $cards['waiting_assignment'] }}</div>
                <p class="text-xs text-swiss-muted">
                    {{ $cards['waiting_assignment_critical'] }} prioritas Kritis belum diambil
                </p>
            </a>

            <!-- Card 2: Dalam Pengerjaan -->
            <a
                href="{{ route('admin.tickets.index', ['status' => \App\Enums\TicketStatus::DalamPengerjaan->value]) }}"
                class="group block bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3 hover:border-swiss-primary/50 hover:shadow-sm transition focus:outline-none focus:ring-2 focus:ring-swiss-primary/30"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted group-hover:text-swiss-primary transition">Dalam Pengerjaan</span>
                    <span class="w-8 h-8 rounded-xl bg-status-progress-bg text-status-progress-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-bold text-swiss-text">{{ $cards['in_progress'] }}</div>
                <p class="text-xs text-swiss-muted">
                    Ditangani oleh {{ $cards['in_progress_active_technicians'] }} teknisi aktif
                </p>
            </a>

            <!-- Card 3: Menunggu Verifikasi -->
            <a
                href="{{ route('admin.tickets.index', ['status' => \App\Enums\TicketStatus::MenungguVerifikasi->value]) }}"
                class="group block bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3 hover:border-swiss-primary/50 hover:shadow-sm transition focus:outline-none focus:ring-2 focus:ring-swiss-primary/30"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted group-hover:text-swiss-primary transition">Menunggu Verifikasi</span>
                    <span class="w-8 h-8 rounded-xl bg-status-verification-bg text-status-verification-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-bold text-swiss-text">{{ $cards['waiting_verification'] }}</div>
                <p class="text-xs text-swiss-muted">
                    Catatan perbaikan telah diisi teknisi
                </p>
            </a>

            <!-- Card 4: Kepuasan Layanan -->
            <a
                href="{{ route('admin.analytics.index') }}"
                class="group block bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3 hover:border-swiss-primary/50 hover:shadow-sm transition focus:outline-none focus:ring-2 focus:ring-swiss-primary/30"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted group-hover:text-swiss-primary transition">Kepuasan Layanan</span>
                    <span class="w-8 h-8 rounded-xl bg-status-done-bg text-status-done-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-1">
                    <span class="text-3xl font-bold text-swiss-text">{{ $satisfactionDisplay }}</span>
                    <span class="text-sm font-medium text-swiss-muted">/5</span>
                </div>
                <p class="text-xs text-swiss-muted">
                    Dari {{ $cards['satisfaction_count'] }} feedback tiket selesai
                </p>
            </a>
        </div>

        <!-- Middle Row: Category Distribution & Technician Workload -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Distribusi Kategori Kerusakan -->
            <section class="lg:col-span-7 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Distribusi {{ $metrics['category_distribution']->count() }} Kategori Kerusakan</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        Total {{ $metrics['total_period_tickets'] }} laporan pada {{ mb_strtolower($metrics['period']['label']) }}
                    </p>
                </div>

                @if ($metrics['category_distribution']->isEmpty())
                    <p class="text-sm text-swiss-muted">Belum ada kategori kerusakan yang terdaftar.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($metrics['category_distribution'] as $category)
                            @php
                                $pctFormatted = rtrim(rtrim(number_format((float) $category['percentage'], 1, ',', '.'), '0'), ',');
                                $barColor = $categoryBarColors[$loop->index % count($categoryBarColors)];
                            @endphp
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="font-medium text-swiss-text">{{ $category['name'] }}</span>
                                    <span class="text-xs font-semibold text-swiss-muted whitespace-nowrap">
                                        {{ $category['count'] }} tiket ({{ $pctFormatted }}%)
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-swiss-bg overflow-hidden">
                                    <div
                                        class="h-full rounded-full {{ $barColor }} transition-all duration-300"
                                        style="width: {{ min(100, max(0, (float) $category['percentage'])) }}%"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Beban Kerja Teknisi -->
            <section class="lg:col-span-5 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Beban Kerja Teknisi</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        {{ $metrics['total_active_assigned_tickets'] }} tiket ditangani oleh {{ $metrics['active_technicians_with_tasks_count'] }} teknisi aktif
                    </p>
                </div>

                @if ($metrics['technicians_workload']->isEmpty())
                    <p class="text-sm text-swiss-muted">Belum ada teknisi aktif yang terdaftar.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($metrics['technicians_workload'] as $technician)
                            @php
                                $initials = collect(explode(' ', trim($technician['name'])))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                            @endphp
                            <div class="rounded-xl bg-swiss-bg/70 px-4 py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-full bg-swiss-chip text-swiss-primary flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ $initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-swiss-text truncate">{{ $technician['name'] }}</div>
                                        <div class="text-xs text-swiss-muted truncate">
                                            {{ $technician['specialization'] ?: 'Teknisi Operasional' }}
                                        </div>
                                    </div>
                                </div>

                                @if ($technician['is_available'])
                                    <x-badge variant="success">Tersedia</x-badge>
                                @else
                                    <x-badge variant="info">{{ $technician['label'] }}</x-badge>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <!-- Bottom Row: Final Priority Composition & Average Resolution Times -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <!-- Komposisi Prioritas Final -->
            <section class="lg:col-span-6 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Komposisi Prioritas Final</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        Distribusi prioritas final tiket pada {{ mb_strtolower($metrics['period']['label']) }}
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($priorityTiles as $key => $tile)
                        <div class="rounded-xl p-4 {{ $tile['boxClass'] }} space-y-1">
                            <div class="text-xs font-semibold">{{ $tile['label'] }}</div>
                            <div class="text-2xl font-bold text-swiss-text">
                                {{ $metrics['priority_composition'][$key] ?? 0 }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Rata-rata Waktu Penyelesaian -->
            <section class="lg:col-span-6 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Rata-rata Waktu Penyelesaian</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        Dihitung dari tiket diajukan hingga verifikasi Selesai
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="rounded-xl bg-swiss-bg/70 p-4 space-y-1">
                        <div class="text-xs font-medium text-swiss-muted">Respon Awal</div>
                        <div class="text-2xl font-bold text-swiss-text">{{ $initialResponseDisplay }}</div>
                    </div>

                    <div class="rounded-xl bg-swiss-bg/70 p-4 space-y-1">
                        <div class="text-xs font-medium text-swiss-muted">Penyelesaian Total</div>
                        <div class="text-2xl font-bold text-swiss-text">{{ $totalCompletionDisplay }}</div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
