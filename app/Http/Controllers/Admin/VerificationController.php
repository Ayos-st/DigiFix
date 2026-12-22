<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->where('status', TicketStatus::MenungguVerifikasi->value)
            ->with([
                'category',
                'location',
                'reporter',
                'activeAssignment.technician',
                'latestAssignment.technician',
                'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
                'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderBy('updated_at')
            ->orderBy('id')
            ->get();

        return view('admin.verifications.index', [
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
            admin: $request->user(),
            decision: $validated['decision'],
            note: $validated['note'] ?? null,
        );

        $message = $validated['decision'] === 'selesai'
            ? "Tiket {$ticket->ticket_number} telah diverifikasi dan ditandai Selesai."
            : "Tiket {$ticket->ticket_number} dikembalikan ke Dalam Pengerjaan dengan catatan perbaikan.";

        return redirect()
            ->route('admin.verifications.index')
            ->with('success', $message);
    }
}
