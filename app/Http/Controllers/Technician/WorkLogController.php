<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WorkLogController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('updateProgress', $ticket);

        $validated = $request->validate([
            'work_description' => ['required', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
        ], [
            'work_description.required' => 'Catatan tindakan perbaikan wajib diisi.',
        ]);

        $workflowService->recordWorkLog(
            ticket: $ticket,
            technician: $request->user(),
            workDescription: $validated['work_description'],
            result: $validated['result'] ?? null,
        );

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id])
            ->with('success', "Catatan progres untuk tiket {$ticket->ticket_number} berhasil disimpan.");
    }

    public function requestVerification(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('requestVerification', $ticket);

        $validated = $request->validate([
            'work_description' => ['nullable', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflowService->requestVerification(
            ticket: $ticket,
            technician: $request->user(),
            workDescription: $validated['work_description'] ?? null,
            result: $validated['result'] ?? null,
        );

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id])
            ->with('success', "Tiket {$ticket->ticket_number} berhasil diajukan untuk verifikasi pelapor.");
    }
}
