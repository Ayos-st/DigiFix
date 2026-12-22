<x-app-layout>
    @php
        $aspects = [
            [
                'field' => 'rating_response_time',
                'number' => 1,
                'title' => 'Kecepatan Penanganan',
                'subtitle' => 'Waktu respons hingga perbaikan dimulai',
            ],
            [
                'field' => 'rating_quality',
                'number' => 2,
                'title' => 'Kualitas Hasil Perbaikan',
                'subtitle' => 'Masalah terselesaikan dengan rapi dan awet',
            ],
            [
                'field' => 'rating_technician',
                'number' => 3,
                'title' => 'Pelayanan Teknisi',
                'subtitle' => 'Keramahan dan profesionalisme petugas',
            ],
            [
                'field' => 'rating_communication',
                'number' => 4,
                'title' => 'Komunikasi Progres',
                'subtitle' => 'Kejelasan informasi progres perbaikan',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <!-- Page Header -->
        <div>
            <h1 class="text-2xl font-bold text-swiss-text">Penilaian &amp; Feedback Layanan</h1>
            <p class="text-sm text-swiss-muted mt-1">
                Berikan penilaian pada tiket yang telah berstatus Selesai. Setiap tiket dapat dinilai satu kali untuk membantu peningkatan layanan.
            </p>
        </div>

        @if ($pendingTickets->isEmpty() && $ratedTickets->isEmpty())
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-10 text-center space-y-3">
                <div class="text-base font-bold text-swiss-text">Belum ada tiket selesai yang dapat dinilai</div>
                <p class="text-sm text-swiss-muted max-w-md mx-auto">
                    Setelah laporan kerusakan Anda diverifikasi selesai oleh Admin, formulir penilaian layanan akan muncul di halaman ini.
                </p>
                <div class="pt-1">
                    <a
                        href="{{ route('tickets.index') }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                    >
                        Lihat Tiket Saya
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left Column: Menunggu Penilaian & Sudah Dinilai -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Menunggu Penilaian -->
                    <section class="space-y-3">
                        <h2 class="text-sm font-bold text-swiss-text">Menunggu Penilaian</h2>

                        @forelse ($pendingTickets as $ticket)
                            @php
                                $isSelected = $selectedTicket && $selectedTicket->id === $ticket->id;
                                $technicianName = $ticket->currentTechnician()?->name ?? 'Tim Operasional';
                                $completedDate = $ticket->completed_at?->locale('id')->translatedFormat('d M Y') ?? '-';
                            @endphp
                            <a
                                href="{{ route('feedback.index', ['ticket' => $ticket->id]) }}"
                                class="block rounded-2xl bg-swiss-surface p-5 transition {{ $isSelected ? 'border-2 border-swiss-primary shadow-sm' : 'border border-swiss-border hover:border-swiss-primary/50' }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-swiss-muted">{{ $ticket->ticket_number }}</span>
                                    <x-badge variant="success">Selesai</x-badge>
                                </div>

                                <div class="mt-2 font-bold text-base text-swiss-text leading-snug">
                                    {{ $ticket->title }}
                                </div>
                                <div class="mt-1 text-xs text-swiss-muted">
                                    Ditangani oleh {{ $technicianName }} &middot; Selesai {{ $completedDate }}
                                </div>

                                @if ($isSelected)
                                    <div class="mt-3 text-xs font-semibold text-swiss-primary">
                                        Sedang dinilai
                                    </div>
                                @endif
                            </a>
                        @empty
                            <div class="rounded-2xl border border-swiss-border bg-swiss-surface p-5 text-xs text-swiss-muted">
                                Semua tiket selesai Anda sudah diberi penilaian.
                            </div>
                        @endforelse
                    </section>

                    <!-- Sudah Dinilai -->
                    <section class="space-y-3">
                        <h2 class="text-sm font-bold text-swiss-text">Sudah Dinilai</h2>

                        @forelse ($ratedTickets as $ticket)
                            @php
                                $isSelected = $selectedTicket && $selectedTicket->id === $ticket->id;
                                $feedback = $ticket->feedback;
                                $submittedDate = $feedback?->submitted_at?->locale('id')->translatedFormat('d M Y') ?? '-';
                                $avgLabel = $feedback ? number_format((float) $feedback->overall_rating, 1, ',', '.') : '-';
                            @endphp
                            <a
                                href="{{ route('feedback.index', ['ticket' => $ticket->id]) }}"
                                class="block rounded-2xl bg-swiss-surface p-5 transition {{ $isSelected ? 'border-2 border-swiss-primary shadow-sm' : 'border border-swiss-border hover:border-swiss-primary/50' }}"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-swiss-muted">{{ $ticket->ticket_number }}</span>
                                    <x-badge variant="neutral">Terkirim</x-badge>
                                </div>

                                <div class="mt-2 font-bold text-base text-swiss-text leading-snug">
                                    {{ $ticket->title }}
                                </div>
                                <div class="mt-1 text-xs text-swiss-muted">
                                    Rata-rata penilaian Anda: {{ $avgLabel }} / 5 &middot; {{ $submittedDate }}
                                </div>
                            </a>
                        @empty
                            <div class="rounded-2xl border border-swiss-border bg-swiss-surface p-5 text-xs text-swiss-muted">
                                Belum ada riwayat penilaian yang dikirim.
                            </div>
                        @endforelse
                    </section>
                </div>

                <!-- Right Column: Form Feedback / Detail Terkirim -->
                @if ($selectedTicket)
                    @php
                        $selectedTechName = $selectedTicket->currentTechnician()?->name ?? 'Tim Operasional';
                        $existingFeedback = $selectedTicket->feedback;
                    @endphp
                    <section class="lg:col-span-7 bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="text-xs font-medium text-swiss-muted">
                                    {{ $selectedTicket->ticket_number }} &middot; Teknisi: {{ $selectedTechName }}
                                </div>
                                <h2 class="text-xl font-bold text-swiss-text leading-snug">
                                    {{ $selectedTicket->title }}
                                </h2>
                            </div>

                            @if ($existingFeedback)
                                <x-badge variant="success" class="px-3 py-1 text-xs">
                                    Terkirim &middot; {{ number_format((float) $existingFeedback->overall_rating, 1, ',', '.') }} / 5
                                </x-badge>
                            @endif
                        </div>

                        @if ($existingFeedback)
                            <!-- Read-only Submitted Feedback (1 tiket = 1 feedback) -->
                            <div class="space-y-3">
                                @foreach ($aspects as $aspect)
                                    @php
                                        $score = (int) $existingFeedback->{$aspect['field']};
                                    @endphp
                                    <div class="rounded-xl bg-swiss-bg/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div>
                                            <div class="text-sm font-bold text-swiss-text">
                                                {{ $aspect['number'] }}. {{ $aspect['title'] }}
                                            </div>
                                            <div class="text-xs text-swiss-muted mt-0.5">
                                                {{ $aspect['subtitle'] }}
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <div class="flex items-center gap-1" aria-label="Rating {{ $score }} dari 5">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <svg
                                                        class="w-5 h-5 {{ $star <= $score ? 'text-amber-600' : 'text-swiss-border' }}"
                                                        fill="currentColor"
                                                        viewBox="0 0 20 20"
                                                    >
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                    </svg>
                                                @endfor
                                            </div>
                                            <span class="text-xs font-bold text-swiss-text">{{ $score }}/5</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="rounded-xl bg-swiss-bg/50 border border-swiss-border/70 p-4 space-y-1">
                                <div class="text-xs font-semibold text-swiss-muted">Komentar Tambahan</div>
                                <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">
                                    {{ $existingFeedback->comment ?: 'Tidak ada komentar tambahan.' }}
                                </p>
                            </div>

                            <p class="text-xs text-swiss-muted">
                                Penilaian untuk tiket ini telah dikirim pada {{ $existingFeedback->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }} dan tidak dapat diubah atau dikirim ulang.
                            </p>
                        @else
                            <!-- 4-Aspect Feedback Form -->
                            <form method="POST" action="{{ route('tickets.feedback.store', $selectedTicket) }}" class="space-y-4">
                                @csrf

                                <div class="space-y-3">
                                    @foreach ($aspects as $aspect)
                                        @php
                                            $field = $aspect['field'];
                                            $initialScore = (int) old($field, 0);
                                        @endphp
                                        <div
                                            x-data="{ rating: @js($initialScore), hover: 0 }"
                                            class="rounded-xl bg-swiss-bg/70 p-4 space-y-2"
                                        >
                                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                                <div>
                                                    <div class="text-sm font-bold text-swiss-text">
                                                        {{ $aspect['number'] }}. {{ $aspect['title'] }}
                                                    </div>
                                                    <div class="text-xs text-swiss-muted mt-0.5">
                                                        {{ $aspect['subtitle'] }}
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1 shrink-0" role="radiogroup" aria-label="{{ $aspect['title'] }}">
                                                    @for ($star = 1; $star <= 5; $star++)
                                                    <label
                                                        for="{{ $field }}_{{ $star }}"
                                                        @mouseenter="hover = {{ $star }}"
                                                        @mouseleave="hover = 0"
                                                        class="cursor-pointer p-0.5 transition transform hover:scale-110"
                                                        title="{{ $star }} bintang"
                                                        >
                                                        <input
                                                            id="{{ $field }}_{{ $star }}"
                                                            type="radio"
                                                            name="{{ $field }}"
                                                            value="{{ $star }}"
                                                            x-model.number="rating"
                                                            class="sr-only"
                                                            required
                                                        />
                                                        <span class="sr-only">{{ $star }} bintang</span>
                                                        <svg
                                                            aria-hidden="true"
                                                            class="w-6 h-6 transition-colors"
                                                            :class="(hover ? hover : rating) >= {{ $star }} ? 'text-amber-600' : 'text-swiss-border'"
                                                            fill="currentColor"
                                                            viewBox="0 0 20 20"
                                                        >
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                        </svg>
                                                    </label>
                                                @endfor
                                                </div>
                                            </div>
                                            <x-input-error :messages="$errors->get($field)" />
                                        </div>
                                    @endforeach
                                </div>

                                <div>
                                    <label for="feedback_comment" class="block text-xs font-semibold text-swiss-text mb-1.5">
                                        Komentar Tambahan (Opsional)
                                    </label>
                                    <textarea
                                        id="feedback_comment"
                                        name="comment"
                                        rows="4"
                                        placeholder="Tuliskan masukan atau apresiasi untuk teknisi dan tim operasional..."
                                        class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                                    >{{ old('comment') }}</textarea>
                                    <x-input-error :messages="$errors->get('comment')" class="mt-1" />
                                </div>

                                <div class="pt-2 border-t border-swiss-border/60 flex justify-end">
                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Kirim Feedback Final</span>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </section>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
