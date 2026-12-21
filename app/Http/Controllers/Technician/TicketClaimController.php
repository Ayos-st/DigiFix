<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketClaim;
use App\Services\TicketClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketClaimController extends Controller
{
    public function store(Request $request, Ticket $ticket, TicketClaimService $claimService): RedirectResponse
    {
        Gate::authorize('create', [TicketClaim::class, $ticket]);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $claimService->submitClaim(
            ticket: $ticket,
            technician: $request->user(),
            note: $validated['note'] ?? null,
        );

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'terbuka'])
            ->with('success', "Pengajuan ambil tiket {$ticket->ticket_number} telah dikirim dan menunggu persetujuan Admin.");
    }
}
