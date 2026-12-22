<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Feedback;
use App\Models\Ticket;
use App\Services\FeedbackAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Feedback::class);

        $user = $request->user();

        $pendingTickets = Ticket::query()
            ->where('reported_by', $user->id)
            ->where('status', TicketStatus::Selesai->value)
            ->doesntHave('feedback')
            ->with([
                'category',
                'location',
                'activeAssignment.technician',
                'latestAssignment.technician',
            ])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $ratedTickets = Ticket::query()
            ->where('reported_by', $user->id)
            ->where('status', TicketStatus::Selesai->value)
            ->has('feedback')
            ->with([
                'category',
                'location',
                'activeAssignment.technician',
                'latestAssignment.technician',
                'feedback',
            ])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $requestedTicketId = $request->query('ticket');
        $selectedTicket = null;

        if ($requestedTicketId !== null && $requestedTicketId !== '') {
            $candidate = Ticket::query()
                ->with([
                    'category',
                    'location',
                    'activeAssignment.technician',
                    'latestAssignment.technician',
                    'feedback',
                ])
                ->findOrFail($requestedTicketId);

            Gate::authorize('view', $candidate);

            if ($candidate->status === TicketStatus::Selesai) {
                $selectedTicket = $candidate;
            }
        }

        if ($selectedTicket === null) {
            $selectedTicket = $pendingTickets->first() ?? $ratedTickets->first();
        }

        return view('feedback.index', [
            'pendingTickets' => $pendingTickets,
            'ratedTickets' => $ratedTickets,
            'selectedTicket' => $selectedTicket,
        ]);
    }

    public function store(Request $request, Ticket $ticket, FeedbackAnalyticsService $feedbackService): RedirectResponse
    {
        Gate::authorize('create', [Feedback::class, $ticket]);

        $validated = $request->validate([
            'rating_response_time' => ['required', 'integer', 'between:1,5'],
            'rating_quality' => ['required', 'integer', 'between:1,5'],
            'rating_technician' => ['required', 'integer', 'between:1,5'],
            'rating_communication' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating_response_time.required' => 'Penilaian Kecepatan Penanganan wajib dipilih (1–5).',
            'rating_response_time.between' => 'Penilaian Kecepatan Penanganan harus antara 1 sampai 5.',
            'rating_quality.required' => 'Penilaian Kualitas Hasil Perbaikan wajib dipilih (1–5).',
            'rating_quality.between' => 'Penilaian Kualitas Hasil Perbaikan harus antara 1 sampai 5.',
            'rating_technician.required' => 'Penilaian Pelayanan Teknisi wajib dipilih (1–5).',
            'rating_technician.between' => 'Penilaian Pelayanan Teknisi harus antara 1 sampai 5.',
            'rating_communication.required' => 'Penilaian Komunikasi Progres wajib dipilih (1–5).',
            'rating_communication.between' => 'Penilaian Komunikasi Progres harus antara 1 sampai 5.',
        ]);

        $feedbackService->submitFeedback(
            ticket: $ticket,
            reporter: $request->user(),
            data: $validated,
        );

        return redirect()
            ->route('feedback.index', ['ticket' => $ticket->id])
            ->with('success', "Terima kasih! Feedback untuk tiket {$ticket->ticket_number} telah berhasil disimpan.");
    }
}
