<x-app-layout>
    @php
        $technician = $ticket->currentTechnician();
        $techInitials = $technician
            ? collect(explode(' ', trim($technician->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('')
            : null;

        $statusDescription = match ($ticket->status) {
            \App\Enums\TicketStatus::MenungguPenugasan => 'Laporan Anda telah diterima dan sedang menunggu teknisi untuk menangani.',
            \App\Enums\TicketStatus::DalamPengerjaan => 'Teknisi PIC sedang menangani perbaikan kerusakan pada laporan ini.',
            \App\Enums\TicketStatus::MenungguVerifikasi => 'Perbaikan telah diselesaikan oleh teknisi dan sedang menunggu verifikasi Anda.',
            \App\Enums\TicketStatus::Selesai => 'Perbaikan telah selesai dan diverifikasi.',
            \App\Enums\TicketStatus::Ditolak => 'Laporan ini ditolak oleh Admin. Silakan periksa alasan penolakan di bawah.',
        };

        $rejectionLog = $ticket->statusLogs
            ->filter(fn ($log) => $log->to_status === \App\Enums\TicketStatus::Ditolak)
            ->last();

        $locationParts = array_filter([
            $ticket->location?->name,
            $ticket->location?->building,
            $ticket->location?->floor,
        ]);
    @endphp

    <div class="space-y-6">
        <!-- Back & Title Header -->
        <div class="space-y-3">
            <a
                href="{{ route('tickets.index') }}"
                class="inline-flex items-center gap-1.5 text-sm font-semibold text-swiss-primary hover:underline"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar Tiket</span>
            </a>

            <div class="flex flex-wrap items-center gap-3">
                <span class="px-3 py-1 rounded-full bg-swiss-surface border border-swiss-border text-xs font-semibold text-swiss-text">
                    {{ $ticket->ticket_number }}
                </span>
                <h1 class="text-2xl font-bold text-swiss-text">{{ $ticket->title }}</h1>
                <x-status-badge :status="$ticket->status" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column: Info, Attachments, Timeline & Work Logs -->
            <div class="lg:col-span-8 space-y-6">
                @if ($ticket->status === \App\Enums\TicketStatus::Ditolak)
                    <section class="bg-priority-critical-bg/50 border border-priority-critical-text/20 rounded-2xl p-6 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-priority-critical-text">Tiket Ditolak</h2>
                            @if ($rejectionLog?->created_at)
                                <span class="text-xs text-swiss-muted">
                                    {{ $rejectionLog->created_at->locale('id')->translatedFormat('d M Y, H:i') }}
                                    @if ($rejectionLog->changedBy)
                                        &middot; Oleh {{ $rejectionLog->changedBy->name }}
                                    @endif
                                </span>
                            @endif
                        </div>
                        @if ($rejectionLog?->note)
                            <div class="rounded-xl bg-swiss-surface border border-priority-critical-text/20 p-3.5 space-y-1">
                                <div class="text-xs font-semibold text-priority-critical-text">Alasan Penolakan</div>
                                <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">{{ $rejectionLog->note }}</p>
                            </div>
                        @endif
                    </section>
                @endif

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
                            <div class="text-xs font-semibold text-swiss-muted">Kategori</div>
                            <div class="mt-1 font-medium text-swiss-text">{{ $ticket->category?->name ?? '-' }}</div>
                        </div>

                        <div>
                            <div class="text-xs font-semibold text-swiss-muted">Lokasi</div>
                            <div class="mt-1 font-medium text-swiss-text">
                                {{ $locationParts !== [] ? implode(' · ', $locationParts) : '-' }}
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

                    <!-- Foto Bukti Lampiran -->
                    <div class="pt-4 border-t border-swiss-border/60">
                        <div class="text-xs font-semibold text-swiss-muted mb-2.5">
                            Foto Bukti ({{ $ticket->attachments->count() }})
                        </div>

                        @if ($ticket->attachments->isNotEmpty())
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
                        @else
                            <p class="text-sm text-swiss-muted">Tidak ada foto bukti yang dilampirkan.</p>
                        @endif
                    </div>
                </section>

                <!-- Linimasa Status Tiket -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                    <h2 class="text-base font-bold text-swiss-text">Linimasa Status Tiket</h2>

                    @if ($ticket->statusLogs->isNotEmpty())
                        <div class="space-y-4">
                            @foreach ($ticket->statusLogs as $log)
                                @php
                                    $isLatest = $loop->last;
                                @endphp
                                <div class="flex items-start gap-3">
                                    @if ($log->to_status === \App\Enums\TicketStatus::Ditolak)
                                        <span class="mt-0.5 w-6 h-6 rounded-full flex items-center justify-center shrink-0 bg-priority-critical-bg text-priority-critical-text">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </span>
                                    @else
                                        <span class="mt-0.5 w-6 h-6 rounded-full flex items-center justify-center shrink-0 {{ $isLatest ? 'bg-status-waiting-bg text-status-waiting-text' : 'bg-status-done-bg text-status-done-text' }}">
                                            @if ($isLatest && $ticket->status !== \App\Enums\TicketStatus::Selesai)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            @else
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-swiss-text">
                                            {{ $log->to_status->label() }}
                                        </div>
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
                        </div>
                    @else
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 w-6 h-6 rounded-full bg-status-done-bg text-status-done-text flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <div>
                                <div class="text-sm font-semibold text-swiss-text">Laporan Diajukan</div>
                                <div class="text-xs text-swiss-muted mt-0.5">
                                    {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                                </div>
                            </div>
                        </div>
                    @endif
                </section>

                <!-- Catatan Progres Teknisi -->
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                    <h2 class="text-base font-bold text-swiss-text">Catatan Perbaikan Teknisi</h2>

                    @if ($ticket->workLogs->isNotEmpty())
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
                    @else
                        <p class="text-sm text-swiss-muted">
                            Belum ada catatan progres perbaikan dari teknisi.
                        </p>
                    @endif
                </section>
            </div>

            <!-- Right Column: Status & PIC Summary -->
            <div class="lg:col-span-4 space-y-6">
                <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-swiss-text">Status Penanganan</h2>
                            <x-status-badge :status="$ticket->status" />
                        </div>
                        <p class="text-xs text-swiss-muted mt-2 leading-relaxed">
                            {{ $statusDescription }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-swiss-border/60 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-swiss-muted">Prioritas Final</span>
                            <x-priority-badge :priority="$ticket->final_priority" fallback="Belum ditetapkan" />
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-swiss-muted">Tanggal Diajukan</span>
                            <span class="text-xs font-medium text-swiss-text">
                                {{ $ticket->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}
                            </span>
                        </div>

                        @if ($ticket->completed_at)
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-swiss-muted">Tanggal Selesai</span>
                                <span class="text-xs font-medium text-swiss-text">
                                    {{ $ticket->completed_at->locale('id')->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-swiss-border/60 space-y-2.5">
                        <div class="text-xs font-semibold text-swiss-muted">Teknisi Penanggung Jawab (PIC)</div>
                        @if ($technician)
                            <div class="flex items-center gap-3 rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3">
                                <div class="w-9 h-9 rounded-full bg-swiss-chip text-swiss-primary flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ $techInitials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-swiss-text truncate">{{ $technician->name }}</div>
                                    <div class="text-xs text-swiss-muted truncate">
                                        {{ $technician->specialization ?: 'Teknisi Operasional' }}
                                    </div>
                                </div>
                            </div>
                        @elseif ($ticket->status === \App\Enums\TicketStatus::Ditolak)
                            <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3">
                                <div class="text-sm font-semibold text-swiss-text">Tidak Ditugaskan</div>
                                <div class="text-xs text-swiss-muted mt-0.5">
                                    Tiket ini telah ditolak oleh Admin.
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl border border-swiss-border/80 bg-swiss-bg/50 p-3">
                                <div class="text-sm font-semibold text-swiss-text">Menunggu Teknisi</div>
                                <div class="text-xs text-swiss-muted mt-0.5">
                                    Belum ada teknisi yang menangani laporan ini.
                                </div>
                            </div>
                        @endif
                    </div>
                </section>

                @if ($ticket->status === \App\Enums\TicketStatus::MenungguVerifikasi)
                    <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-3">
                        <h2 class="text-base font-bold text-swiss-text">Verifikasi Penyelesaian</h2>
                        <p class="text-xs text-swiss-muted leading-relaxed">
                            Teknisi telah menyelesaikan perbaikan. Periksa catatan hasil perbaikan melalui menu <span class="font-semibold text-swiss-text">Verifikasi Selesai</span> untuk menyetujui atau mengembalikan ke pengerjaan.
                        </p>
                        <a
                            href="{{ route('verifications.index') }}"
                            class="inline-flex items-center justify-center w-full px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                        >
                            Verifikasi Sekarang
                        </a>
                    </section>
                @endif

                @if ($ticket->status === \App\Enums\TicketStatus::Selesai)
                    <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-3">
                        <h2 class="text-base font-bold text-swiss-text">Feedback Layanan</h2>

                        @if ($ticket->feedback)
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-swiss-muted">Kepuasan Keseluruhan</span>
                                <x-badge variant="success">{{ number_format((float) $ticket->feedback->overall_rating, 1) }} / 5</x-badge>
                            </div>
                            @if ($ticket->feedback->comment)
                                <p class="text-xs text-swiss-muted leading-relaxed">
                                    "{{ $ticket->feedback->comment }}"
                                </p>
                            @endif
                        @else
                            <p class="text-xs text-swiss-muted leading-relaxed">
                                Laporan ini telah selesai ditangani. Anda dapat memberikan penilaian layanan melalui menu <span class="font-semibold text-swiss-text">Beri Feedback</span>.
                            </p>
                            @if (Route::has('feedback.index'))
                                <a
                                    href="{{ route('feedback.index') }}"
                                    class="inline-flex items-center justify-center w-full px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                                >
                                    Beri Feedback Sekarang
                                </a>
                            @endif
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
