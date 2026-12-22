<x-app-layout>
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-swiss-text">Riwayat Pekerjaan Selesai</h1>
                <p class="text-sm text-swiss-muted mt-1">
                    Daftar tiket perbaikan yang telah Anda selesaikan dan diverifikasi oleh Admin.
                </p>
            </div>

            <x-badge variant="success" class="self-start sm:self-auto px-3.5 py-1.5 text-xs">
                {{ $completedThisMonthCount }} Tugas Selesai Bulan Ini
            </x-badge>
        </div>

        <!-- Completed Tickets Table -->
        <x-table>
            <x-slot:head>
                <th class="py-3.5 px-6">No. Tiket</th>
                <th class="py-3.5 px-4">Pekerjaan &amp; Lokasi</th>
                <th class="py-3.5 px-4">Catatan Hasil Kerja</th>
                <th class="py-3.5 px-4">Rating</th>
                <th class="py-3.5 px-6 text-right">Status</th>
            </x-slot:head>

            @forelse ($tickets as $ticket)
                @php
                    $locationParts = array_filter([
                        $ticket->location?->building,
                        $ticket->location?->name,
                    ]);
                    $locationLabel = $locationParts !== [] ? implode(' - ', $locationParts) : '-';
                    $latestWorkLog = $ticket->workLogs->last();
                    $feedback = $ticket->feedback;
                @endphp
                <tr class="hover:bg-swiss-bg/40 transition">
                    <td class="py-4 px-6 whitespace-nowrap align-top">
                        <div class="font-semibold text-swiss-text">{{ $ticket->ticket_number }}</div>
                        <div class="text-xs text-swiss-muted mt-0.5">
                            {{ $ticket->completed_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                        </div>
                    </td>

                    <td class="py-4 px-4 align-top">
                        <div class="font-semibold text-swiss-text">{{ $ticket->title }}</div>
                        <div class="text-xs text-swiss-muted mt-0.5">
                            {{ $ticket->category?->name ?? '-' }} &middot; {{ $locationLabel }}
                        </div>
                    </td>

                    <td class="py-4 px-4 align-top max-w-md">
                        @if ($latestWorkLog)
                            <div class="text-sm text-swiss-text leading-relaxed">
                                {{ $latestWorkLog->work_description }}
                            </div>
                            @if ($latestWorkLog->result)
                                <div class="text-xs text-swiss-muted mt-1">
                                    <span class="font-semibold text-swiss-text">Hasil:</span> {{ $latestWorkLog->result }}
                                </div>
                            @endif
                        @else
                            <span class="text-xs text-swiss-muted">-</span>
                        @endif
                    </td>

                    <td class="py-4 px-4 whitespace-nowrap align-middle">
                        @if ($feedback)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-status-waiting-bg text-status-waiting-text text-xs font-semibold">
                                <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>{{ number_format((float) $feedback->overall_rating, 1, ',', '.') }} / 5</span>
                            </div>
                        @else
                            <span class="text-xs text-swiss-muted">Belum dinilai</span>
                        @endif
                    </td>

                    <td class="py-4 px-6 text-right whitespace-nowrap align-middle">
                        <x-status-badge :status="$ticket->status" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-12 px-6 text-center">
                        <div class="text-sm font-semibold text-swiss-text">
                            Belum ada riwayat pekerjaan selesai.
                        </div>
                        <p class="text-xs text-swiss-muted mt-1">
                            Tiket yang telah Anda selesaikan dan diverifikasi oleh Admin akan muncul di halaman ini.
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
