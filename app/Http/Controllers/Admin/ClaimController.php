<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketClaim;
use App\Services\TicketClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClaimController extends Controller
{
    public function approve(Request $request, TicketClaim $claim, TicketClaimService $claimService): RedirectResponse
    {
        Gate::authorize('approve', $claim);

        $assignment = $claimService->approve($claim, $request->user());
        $assignment->loadMissing(['ticket', 'technician']);

        return redirect()
            ->route('admin.tickets.index', ['tab' => 'permintaan'])
            ->with(
                'success',
                "Pengajuan {$assignment->technician->name} disetujui. Tiket {$assignment->ticket->ticket_number} kini Dalam Pengerjaan."
            );
    }

    public function reject(Request $request, TicketClaim $claim, TicketClaimService $claimService): RedirectResponse
    {
        Gate::authorize('reject', $claim);

        $rejectedClaim = $claimService->reject($claim, $request->user());
        $rejectedClaim->loadMissing(['ticket', 'technician']);

        return redirect()
            ->route('admin.tickets.index', ['tab' => 'permintaan'])
            ->with(
                'success',
                "Pengajuan {$rejectedClaim->technician->name} untuk tiket {$rejectedClaim->ticket->ticket_number} ditolak."
            );
    }
}
