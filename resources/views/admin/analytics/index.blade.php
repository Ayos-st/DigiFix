<x-app-layout>
    @php
        $totalFeedbacks = $analytics['total_feedbacks'];
        $overallAvg = $analytics['overall_average'];
        $overallFormatted = $overallAvg !== null ? number_format($overallAvg, 1, ',', '.') : '0,0';
        $filledStars = $overallAvg !== null ? (int) round($overallAvg) : 0;
        $participationRate = rtrim(rtrim(number_format((float) $analytics['participation_rate'], 1, ',', '.'), '0'), ',');

        $barColors = [
            'rating_technician' => 'bg-status-done-text',
            'rating_quality' => 'bg-swiss-primary',
            'rating_communication' => 'bg-sky-600',
            'rating_response_time' => 'bg-sky-700',
        ];
    @endphp

    <div class="space-y-6">
        <!-- Page Header & Period Selector -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Analitik Kepuasan Layanan</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Agregasi statistik penilaian pelapor pada 4 aspek layanan setelah tiket berstatus Selesai.
                </p>
            </div>

            <form method="GET" action="{{ route('admin.analytics.index') }}" class="shrink-0">
                @if ($search !== '')
                    <input type="hidden" name="search" value="{{ $search }}" />
                @endif
                <select
                    name="period"
                    aria-label="Filter Periode Analitik"
                    onchange="this.form.submit()"
                    class="text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text px-4 py-2.5 pr-9 font-medium focus:border-swiss-primary focus:ring-swiss-primary"
                >
                    @foreach ($periodOptions as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Top Summary Row -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            <!-- Left: Overall Average Number (NO progress bar) -->
            <section class="lg:col-span-4 bg-swiss-surface border border-swiss-border rounded-2xl p-6 flex flex-col justify-between gap-5">
                <div class="space-y-3">
                    <div class="text-xs font-semibold text-swiss-muted">Rata-rata Kepuasan Umum</div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-4xl font-bold text-swiss-text tracking-tight">{{ $overallFormatted }}</span>
                        <span class="text-base font-medium text-swiss-muted">/ 5,0</span>
                    </div>

                    <div class="flex items-center gap-1" aria-label="Rata-rata {{ $overallFormatted }} dari 5">
                        @for ($star = 1; $star <= 5; $star++)
                            <svg
                                class="w-5 h-5 {{ $star <= $filledStars ? 'text-amber-600' : 'text-swiss-border' }}"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                            </svg>
                        @endfor
                    </div>
                </div>

                <div class="pt-4 border-t border-swiss-border/60 text-xs text-swiss-muted leading-relaxed">
                    Dihitung dari <span class="font-semibold text-swiss-text">{{ $totalFeedbacks }}</span> feedback final
                    ({{ $participationRate }}% tingkat partisipasi pelapor).
                </div>
            </section>

            <!-- Right: 4 Aspect Ratings (Skala 1-5) -->
            <section class="lg:col-span-8 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                <h2 class="text-base font-bold text-swiss-text">Rata-rata Rating per Aspek (Skala 1–5)</h2>

                <div class="space-y-4">
                    @foreach ($analytics['aspect_averages'] as $aspect)
                        @php
                            $aspectAvg = $aspect['average'];
                            $aspectFormatted = $aspectAvg !== null ? number_format($aspectAvg, 1, ',', '.') : '0,0';
                            $widthPercent = $aspectAvg !== null ? min(100, max(0, round(($aspectAvg / 5) * 100, 1))) : 0;
                            $barClass = $barColors[$aspect['key']] ?? 'bg-swiss-primary';
                        @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-medium text-swiss-text">{{ $aspect['label'] }}</span>
                                <span class="font-semibold text-swiss-text whitespace-nowrap">{{ $aspectFormatted }} / 5,0</span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-swiss-bg overflow-hidden">
                                <div
                                    class="h-full rounded-full {{ $barClass }} transition-all duration-300"
                                    style="width: {{ $widthPercent }}%"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <!-- Reporter Comments & Input -->
        <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-bold text-swiss-text">Komentar &amp; Masukan Pelapor</h2>

                <form method="GET" action="{{ route('admin.analytics.index') }}" class="flex items-center gap-2 sm:w-80">
                    <input type="hidden" name="period" value="{{ $period }}" />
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
                            placeholder="Cari komentar atau nomor tiket..."
                            aria-label="Cari komentar atau nomor tiket"
                            class="w-full pl-10 pr-3.5 py-2 text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                        />
                    </div>
                    @if ($search !== '')
                        <a
                            href="{{ route('admin.analytics.index', ['period' => $period]) }}"
                            class="px-3 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-muted hover:text-swiss-text hover:bg-swiss-bg transition"
                        >
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if ($analytics['comments']->isEmpty())
                <div class="rounded-xl bg-swiss-bg/60 p-6 text-center text-sm text-swiss-muted">
                    {{ $search !== '' ? 'Tidak ada komentar pelapor yang sesuai dengan pencarian.' : 'Belum ada komentar pelapor pada periode ini.' }}
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($analytics['comments'] as $feedback)
                        @php
                            $ticketNumber = $feedback->ticket?->ticket_number ?? '-';
                            $submitterName = $feedback->submitter?->name ?? '-';
                            $divisionName = $feedback->submitter?->division?->name;
                            $ratingFormatted = number_format((float) $feedback->overall_rating, 1, ',', '.');
                        @endphp
                        <div class="rounded-xl bg-swiss-bg/70 p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-xs text-swiss-muted">
                                    <span class="font-semibold text-swiss-text">{{ $ticketNumber }}</span>
                                    &middot; {{ $submitterName }}
                                    @if ($divisionName)
                                        ({{ $divisionName }})
                                    @endif
                                    &middot; {{ $feedback->submitted_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                                </div>
                                <x-badge variant="success">{{ $ratingFormatted }} / 5</x-badge>
                            </div>
                            <p class="text-sm text-swiss-text leading-relaxed">
                                "{{ $feedback->comment }}"
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
