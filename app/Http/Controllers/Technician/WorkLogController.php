<?php

namespace App\Http\Controllers\Technician;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WorkLogController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        if ($this->wasRejectedWhileTechnicianAssigned($request, $ticket)) {
            $message = "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga catatan progres tidak dapat disimpan.";

            if ($request->expectsJson()) {
                abort(422, $message);
            }

            return redirect()
                ->route('technician.tickets.index', ['tab' => 'tugas-saya'])
                ->with('error', $message);
        }

        Gate::authorize('updateProgress', $ticket);

        $validated = $request->validate([
            'work_description' => ['required', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
        ], [
            'work_description.required' => 'Catatan tindakan perbaikan wajib diisi.',
        ]);

        try {
            $workflowService->recordWorkLog(
                ticket: $ticket,
                technician: $request->user(),
                workDescription: $validated['work_description'],
                result: $validated['result'] ?? null,
            );
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 422 && ! $request->expectsJson()) {
                return redirect()
                    ->route('technician.tickets.index', ['tab' => 'tugas-saya'])
                    ->with('error', $exception->getMessage());
            }

            throw $exception;
        }

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id])
            ->with('success', "Catatan progres untuk tiket {$ticket->ticket_number} berhasil disimpan.");
    }

    public function requestVerification(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        if ($this->wasRejectedWhileTechnicianAssigned($request, $ticket)) {
            $message = "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga pengajuan verifikasi tidak dapat diproses.";

            if ($request->expectsJson()) {
                abort(422, $message);
            }

            return redirect()
                ->route('technician.tickets.index', ['tab' => 'tugas-saya'])
                ->with('error', $message);
        }

        Gate::authorize('requestVerification', $ticket);

        $validated = $request->validate([
            'work_description' => ['nullable', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $workflowService->requestVerification(
                ticket: $ticket,
                technician: $request->user(),
                workDescription: $validated['work_description'] ?? null,
                result: $validated['result'] ?? null,
            );
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 422 && ! $request->expectsJson()) {
                return redirect()
                    ->route('technician.tickets.index', ['tab' => 'tugas-saya'])
                    ->with('error', $exception->getMessage());
            }

            throw $exception;
        }

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id])
            ->with('success', "Tiket {$ticket->ticket_number} berhasil diajukan untuk verifikasi pelapor.");
    }

    private function wasRejectedWhileTechnicianAssigned(Request $request, Ticket $ticket): bool
    {
        $user = $request->user();

        return $user !== null
            && $user->is_active
            && $user->isTechnician()
            && $ticket->status === TicketStatus::Ditolak
            && $ticket->assignments()->where('technician_id', $user->id)->exists();
    }
}
