<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->where('reported_by', $request->user()->id)
            ->where('status', TicketStatus::MenungguVerifikasi->value)
            ->with([
                'category',
                'location',
                'activeAssignment.technician',
                'latestAssignment.technician',
                'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
                'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return view('verifications.index', [
            'tickets' => $tickets,
        ]);
    }

    public function verify(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('verify', $ticket);

        $validated = $request->validate([
            'decision' => ['required', 'in:selesai,kembalikan'],
            'note' => ['required_if:decision,kembalikan', 'nullable', 'string', 'max:2000'],
        ], [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi harus selesai atau kembalikan.',
            'note.required_if' => 'Alasan pengembalian wajib diisi saat mengembalikan tiket ke pengerjaan.',
        ]);

        $workflowService->verifyTicket(
            ticket: $ticket,
            reporter: $request->user(),
            decision: $validated['decision'],
            note: $validated['note'] ?? null,
        );

        $message = $validated['decision'] === 'selesai'
            ? "Tiket {$ticket->ticket_number} telah diverifikasi dan ditandai Selesai."
            : "Tiket {$ticket->ticket_number} dikembalikan ke Dalam Pengerjaan dengan catatan perbaikan.";

        return redirect()
            ->route('verifications.index')
            ->with('success', $message);
    }
}
