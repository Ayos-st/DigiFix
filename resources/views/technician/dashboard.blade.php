<x-app-layout>
    @php
        $cards = $metrics['cards'];
        $delta = $cards['completed_delta'];
        $periodComparisonUnit = $period === 'this_month' ? 'bulan lalu' : 'periode lalu';

        if ($period === 'all') {
            $completedCaption = 'Total pekerjaan selesai sepanjang waktu';
        } elseif ($delta > 0) {
            $completedCaption = "+{$delta} dibanding {$periodComparisonUnit}";
        } elseif ($delta < 0) {
            $completedCaption = "{$delta} dibanding {$periodComparisonUnit}";
        } else {
            $completedCaption = "Sama dengan {$periodComparisonUnit}";
        }

        $avgHours = $cards['avg_completion_hours'];
        $avgHoursDisplay = $avgHours !== null ? number_format($avgHours, 1, ',', '.') : '-';
        $targetHoursDisplay = number_format((float) $cards['target_completion_hours'], 1, ',', '.');

        if ($avgHours !== null) {
            $avgCaption = $cards['is_faster_than_target']
                ? "Lebih cepat dari target {$targetHoursDisplay} jam"
                : "Melebihi target {$targetHoursDisplay} jam";
        } else {
            $avgCaption = "Target penyelesaian {$targetHoursDisplay} jam";
        }

        $ratingAvg = $cards['rating_average'];
        $ratingDisplay = $ratingAvg !== null ? number_format($ratingAvg, 1, ',', '.') : '-';

        $categoryBarColors = [
            'bg-swiss-primary',
            'bg-amber-600',
            'bg-sky-600',
            'bg-indigo-500',
            'bg-slate-500',
        ];
    @endphp

    <div class="space-y-6">
        <!-- Page Header & Period Filter -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Dashboard Kinerja Teknisi</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Ringkasan capaian perbaikan, kecepatan penanganan, dan penilaian kepuasan dari pelapor.
                </p>
            </div>

            <form method="GET" action="{{ route('technician.dashboard') }}" class="shrink-0">
                <select
                    name="period"
                    aria-label="Filter Periode Kinerja"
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
            <!-- Card 1: Tugas Selesai -->
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted">Tugas Selesai</span>
                    <span class="w-8 h-8 rounded-xl bg-status-done-bg text-status-done-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-bold text-swiss-text">{{ $cards['completed_count'] }}</div>
                <p class="text-xs text-swiss-muted">{{ $completedCaption }}</p>
            </div>

            <!-- Card 2: Tugas Aktif -->
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted">Tugas Aktif</span>
                    <span class="w-8 h-8 rounded-xl bg-status-progress-bg text-status-progress-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-3xl font-bold text-swiss-text">{{ $cards['active_tasks_count'] }}</div>
                <p class="text-xs text-swiss-muted">
                    {{ $cards['waiting_verification_count'] }} menunggu verifikasi Admin
                </p>
            </div>

            <!-- Card 3: Rata-rata Selesai -->
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted">Rata-rata Selesai</span>
                    <span class="w-8 h-8 rounded-xl bg-swiss-chip text-swiss-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-1">
                    <span class="text-3xl font-bold text-swiss-text">{{ $avgHoursDisplay }}</span>
                    @if ($avgHours !== null)
                        <span class="text-sm font-medium text-swiss-muted">jam</span>
                    @endif
                </div>
                <p class="text-xs text-swiss-muted">{{ $avgCaption }}</p>
            </div>

            <!-- Card 4: Rating Pelapor -->
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-swiss-muted">Rating Pelapor</span>
                    <span class="w-8 h-8 rounded-xl bg-status-waiting-bg text-status-waiting-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                    </span>
                </div>
                <div class="flex items-baseline gap-1">
                    <span class="text-3xl font-bold text-swiss-text">{{ $ratingDisplay }}</span>
                    <span class="text-sm font-medium text-swiss-muted">/5</span>
                </div>
                <p class="text-xs text-swiss-muted">
                    Dari {{ $cards['rating_count'] }} penilaian pelayanan
                </p>
            </div>
        </div>

        <!-- Bottom 2-Column Section -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left: Pekerjaan Selesai per Kategori -->
            <section class="lg:col-span-7 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Pekerjaan Selesai per Kategori</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        Kontribusi perbaikan Anda pada {{ mb_strtolower($metrics['period']['label']) }}
                    </p>
                </div>

                @if ($metrics['completed_by_category']->isEmpty())
                    <div class="rounded-xl bg-swiss-bg/60 p-6 text-center text-sm text-swiss-muted">
                        Belum ada pekerjaan selesai pada periode ini.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($metrics['completed_by_category'] as $category)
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

            <!-- Right: Status Pengajuan Ambil Tiket -->
            <section class="lg:col-span-5 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-swiss-text">Status Pengajuan Ambil Tiket</h2>
                    <p class="text-xs text-swiss-muted mt-0.5">
                        Tiket terbuka yang sedang Anda ajukan ke Admin
                    </p>
                </div>

                @if ($metrics['pending_claims']->isEmpty())
                    <div class="rounded-xl bg-swiss-bg/60 p-5 text-center space-y-2.5">
                        <p class="text-xs text-swiss-muted">
                            Anda tidak memiliki pengajuan ambil tiket yang sedang menunggu persetujuan.
                        </p>
                        <a
                            href="{{ route('technician.tickets.index', ['tab' => 'terbuka']) }}"
                            class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl border border-swiss-border bg-swiss-surface text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                        >
                            Lihat Tiket Terbuka
                        </a>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($metrics['pending_claims'] as $claim)
                            @php
                                $claimTicket = $claim->ticket;
                            @endphp
                            <div class="rounded-xl bg-swiss-bg/70 p-4 flex items-center justify-between gap-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="text-xs font-medium text-swiss-muted">
                                        {{ $claimTicket?->ticket_number ?? '-' }}
                                    </div>
                                    <div class="text-sm font-bold text-swiss-text truncate">
                                        {{ $claimTicket?->title ?? '-' }}
                                    </div>
                                    <div class="text-xs text-swiss-muted truncate">
                                        {{ $claimTicket?->category?->name ?? '-' }}
                                    </div>
                                </div>

                                <x-badge variant="warning" class="shrink-0">Menunggu Admin</x-badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
