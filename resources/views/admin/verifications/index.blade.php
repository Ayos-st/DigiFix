<x-app-layout>
    @php
        $initialModal = old('_modal', '');
        $initialTicketId = old('_ticket_id');
        $initialAction = $initialTicketId ? route('admin.tickets.verify', $initialTicketId) : '';
        $initialTicketNumber = old('_ticket_number', '');
        $initialTicketTitle = old('_ticket_title', '');
    @endphp

    <div
        x-data="{
            returnModalOpen: @js($initialModal === 'return-ticket' && $initialTicketId !== null),
            returnAction: @js($initialAction),
            returnTicketId: @js($initialTicketId),
            returnTicketNumber: @js($initialTicketNumber),
            returnTicketTitle: @js($initialTicketTitle),
            openReturnModal(config) {
                this.returnAction = config.action;
                this.returnTicketId = config.id;
                this.returnTicketNumber = config.ticketNumber;
                this.returnTicketTitle = config.ticketTitle;
                this.returnModalOpen = true;
            },
            closeReturnModal() {
                this.returnModalOpen = false;
            }
        }"
        @keydown.escape.window="closeReturnModal()"
        class="space-y-6"
    >
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Verifikasi Penyelesaian Tiket</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Periksa catatan hasil kerja teknisi. Jika sudah sesuai, tutup tiket menjadi Selesai agar form feedback terbuka bagi pelapor.
                </p>
            </div>

            <x-badge variant="chip" class="self-start sm:self-auto px-3.5 py-1.5 text-xs">
                {{ $tickets->count() }} Menunggu Verifikasi
            </x-badge>
        </div>

        @if ($errors->has('note') || $errors->has('decision'))
            <div class="rounded-xl border border-priority-critical-text/20 bg-priority-critical-bg px-4 py-3 text-sm font-medium text-priority-critical-text">
                {{ $errors->first('note') ?: $errors->first('decision') }}
            </div>
        @endif

        @if ($tickets->isEmpty())
            <div class="bg-swiss-surface border border-swiss-border rounded-2xl p-10 text-center space-y-3">
                <div class="text-base font-bold text-swiss-text">Tidak ada tiket yang menunggu verifikasi</div>
                <p class="text-sm text-swiss-muted max-w-md mx-auto">
                    Seluruh pekerjaan teknisi yang diajukan selesai telah diperiksa dan diverifikasi.
                </p>
                <div class="pt-1">
                    <a
                        href="{{ route('admin.tickets.index', ['tab' => 'semua']) }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-swiss-border bg-swiss-surface text-sm font-semibold text-swiss-text hover:bg-swiss-bg transition"
                    >
                        Lihat Semua Tiket
                    </a>
                </div>
            </div>
        @else
            <div class="space-y-5">
                @foreach ($tickets as $ticket)
                    @php
                        $technician = $ticket->currentTechnician();
                        $locationParts = array_filter([
                            $ticket->location?->building,
                            $ticket->location?->name,
                        ]);
                        $locationLabel = $locationParts !== [] ? implode(' - ', $locationParts) : '-';

                        $verificationRequestedLog = $ticket->statusLogs
                            ->filter(fn ($log) => $log->to_status === \App\Enums\TicketStatus::MenungguVerifikasi)
                            ->last();
                        $submittedVerificationAt = ($verificationRequestedLog?->created_at ?? $ticket->updated_at)
                            ?->locale('id')
                            ->translatedFormat('d M, H:i') ?? '-';

                        $latestWorkLog = $ticket->workLogs->last();
                        $earlierWorkLogs = $ticket->workLogs->slice(0, max(0, $ticket->workLogs->count() - 1));
                    @endphp

                    <section class="bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4">
                        <!-- Top Meta & Title -->
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-medium text-swiss-muted">{{ $ticket->ticket_number }}</span>
                                    <x-status-badge :status="$ticket->status" />
                                    <x-priority-badge
                                        :priority="$ticket->final_priority"
                                        prefix="Prioritas:"
                                        fallback="Belum ditetapkan"
                                    />
                                </div>

                                <h2 class="text-lg font-bold text-swiss-text">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}" class="hover:text-swiss-primary transition">
                                        {{ $ticket->title }}
                                    </a>
                                </h2>

                                <p class="text-xs text-swiss-muted">
                                    {{ $ticket->category?->name ?? '-' }}
                                    &middot; {{ $locationLabel }}
                                    &middot; Teknisi: {{ $technician?->name ?? '-' }}
                                    &middot; Diajukan selesai: {{ $submittedVerificationAt }}
                                </p>
                            </div>

                            <a
                                href="{{ route('admin.tickets.show', $ticket) }}"
                                class="inline-flex items-center px-3 py-1.5 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition shrink-0"
                            >
                                Lihat Detail
                            </a>
                        </div>

                        <!-- Catatan Hasil Perbaikan Teknisi -->
                        <div class="rounded-xl bg-swiss-bg/70 p-4 space-y-2.5">
                            <div class="text-xs font-semibold text-swiss-muted">Catatan Hasil Perbaikan Teknisi</div>

                            @if ($latestWorkLog)
                                <div class="space-y-1.5">
                                    <p class="text-sm text-swiss-text leading-relaxed whitespace-pre-line">
                                        {{ $latestWorkLog->work_description }}
                                    </p>
                                    @if ($latestWorkLog->result)
                                        <div class="text-xs text-swiss-muted">
                                            <span class="font-semibold text-swiss-text">Hasil:</span>
                                            <span class="whitespace-pre-line">{{ $latestWorkLog->result }}</span>
                                        </div>
                                    @endif
                                </div>

                                @if ($earlierWorkLogs->isNotEmpty())
                                    <div class="pt-2.5 border-t border-swiss-border/60 space-y-1.5">
                                        <div class="text-[11px] font-semibold text-swiss-muted">
                                            Catatan Progres Sebelumnya ({{ $earlierWorkLogs->count() }})
                                        </div>
                                        @foreach ($earlierWorkLogs as $oldLog)
                                            <div class="text-xs text-swiss-muted">
                                                <span class="font-medium text-swiss-text">
                                                    {{ $oldLog->created_at?->locale('id')->translatedFormat('d M, H:i') ?? '-' }}:
                                                </span>
                                                {{ $oldLog->work_description }}
                                                @if ($oldLog->result)
                                                    ({{ $oldLog->result }})
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <p class="text-sm text-swiss-muted">Belum ada catatan hasil perbaikan yang tersimpan.</p>
                            @endif
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                            <button
                                type="button"
                                @click="openReturnModal({
                                    id: {{ $ticket->id }},
                                    action: @js(route('admin.tickets.verify', $ticket)),
                                    ticketNumber: @js($ticket->ticket_number),
                                    ticketTitle: @js($ticket->title)
                                })"
                                class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-swiss-border bg-swiss-surface text-sm font-semibold text-swiss-text hover:bg-swiss-bg transition"
                            >
                                Kembalikan ke Pengerjaan
                            </button>

                            <form method="POST" action="{{ route('admin.tickets.verify', $ticket) }}" class="inline">
                                @csrf
                                <input type="hidden" name="decision" value="selesai" />
                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-swiss-primary text-white text-sm font-semibold hover:bg-swiss-primary/90 transition"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Verifikasi &amp; Tandai Selesai</span>
                                </button>
                            </form>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        <!-- Modal Kembalikan ke Pengerjaan (Alasan Wajib) -->
        <div
            x-show="returnModalOpen"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-swiss-text/50"
            style="display: none;"
        >
            <div
                @click.outside="closeReturnModal()"
                class="w-full max-w-lg bg-swiss-surface border border-swiss-border rounded-2xl p-6 space-y-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-swiss-text">Kembalikan ke Pengerjaan</h3>
                        <p class="text-xs text-swiss-muted mt-0.5">
                            <span class="font-semibold text-swiss-text" x-text="returnTicketNumber"></span>
                            &mdash;
                            <span x-text="returnTicketTitle"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeReturnModal()"
                        aria-label="Tutup modal"
                        class="text-swiss-muted hover:text-swiss-text text-xl leading-none p-1"
                    >&times;</button>
                </div>

                <form method="POST" :action="returnAction" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="kembalikan" />
                    <input type="hidden" name="_modal" value="return-ticket" />
                    <input type="hidden" name="_ticket_id" :value="returnTicketId" />
                    <input type="hidden" name="_ticket_number" :value="returnTicketNumber" />
                    <input type="hidden" name="_ticket_title" :value="returnTicketTitle" />

                    <div>
                        <label for="return_note" class="block text-xs font-semibold text-swiss-text mb-1.5">
                            Alasan Pengembalian <span class="text-priority-critical-text">*</span>
                        </label>
                        <textarea
                            id="return_note"
                            name="note"
                            rows="4"
                            required
                            placeholder="Jelaskan kekurangan atau hal yang perlu diperbaiki ulang oleh teknisi..."
                            class="w-full text-sm border border-swiss-border rounded-xl bg-swiss-surface text-swiss-text placeholder:text-swiss-muted/70 focus:border-swiss-primary focus:ring-swiss-primary"
                        >{{ old('_modal') === 'return-ticket' ? old('note') : '' }}</textarea>
                        <p class="text-[11px] text-swiss-muted mt-1">
                            Alasan ini wajib diisi dan akan langsung terlihat oleh teknisi pada panel detail tugas.
                        </p>
                        @if (old('_modal') === 'return-ticket')
                            <x-input-error :messages="$errors->get('note')" class="mt-1" />
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="closeReturnModal()"
                            class="px-4 py-2 rounded-xl border border-swiss-border text-xs font-semibold text-swiss-text hover:bg-swiss-bg transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl bg-swiss-primary text-white text-xs font-semibold hover:bg-swiss-primary/90 transition"
                        >
                            Kembalikan ke Pengerjaan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
