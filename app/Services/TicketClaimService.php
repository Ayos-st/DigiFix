<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketClaim;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TicketClaimService
{
    public function __construct(
        private readonly TicketWorkflowService $workflowService,
    ) {}

    public function submitClaim(Ticket $ticket, User $technician, ?string $note = null): TicketClaim
    {
        return DB::transaction(function () use ($ticket, $technician, $note): TicketClaim {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->status !== TicketStatus::MenungguPenugasan || $lockedTicket->activeAssignment()->exists()) {
                throw new HttpException(422, 'Tiket ini sudah tidak terbuka untuk pengajuan klaim.');
            }

            if (! $technician->isTechnician() || ! $technician->is_active) {
                throw new HttpException(403, 'Hanya teknisi aktif yang dapat mengajukan klaim tiket.');
            }

            $alreadyPending = TicketClaim::query()
                ->where('ticket_id', $lockedTicket->id)
                ->where('technician_id', $technician->id)
                ->where('status', ClaimStatus::Pending->value)
                ->exists();

            if ($alreadyPending) {
                throw ValidationException::withMessages([
                    'claim' => 'Anda sudah mengajukan klaim untuk tiket ini dan sedang menunggu peninjauan Admin.',
                ]);
            }

            return TicketClaim::create([
                'ticket_id' => $lockedTicket->id,
                'technician_id' => $technician->id,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'status' => ClaimStatus::Pending,
                'created_at' => now(),
            ]);
        });
    }

    public function approve(TicketClaim $claim, User $admin): TicketAssignment
    {
        return DB::transaction(function () use ($claim, $admin): TicketAssignment {
            $lockedClaim = TicketClaim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTicket = Ticket::query()
                ->whereKey($lockedClaim->ticket_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== ClaimStatus::Pending) {
                throw new HttpException(422, 'Pengajuan klaim ini sudah diproses sebelumnya.');
            }

            if ($lockedTicket->final_priority === null) {
                throw new HttpException(422, 'Tetapkan prioritas final terlebih dahulu');
            }

            $technician = User::query()->findOrFail($lockedClaim->technician_id);
            $now = now();

            $lockedClaim->update([
                'status' => ClaimStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $now,
            ]);

            // Auto-reject all competing pending claims on the same ticket.
            TicketClaim::query()
                ->where('ticket_id', $lockedTicket->id)
                ->where('id', '!=', $lockedClaim->id)
                ->where('status', ClaimStatus::Pending->value)
                ->update([
                    'status' => ClaimStatus::Rejected->value,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => $now,
                ]);

            return $this->workflowService->assignTechnician(
                ticket: $lockedTicket,
                technician: $technician,
                assignedBy: $admin,
                notes: $lockedClaim->note,
            );
        });
    }

    public function reject(TicketClaim $claim, User $admin): TicketClaim
    {
        return DB::transaction(function () use ($claim, $admin): TicketClaim {
            $lockedClaim = TicketClaim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== ClaimStatus::Pending) {
                throw new HttpException(422, 'Pengajuan klaim ini sudah diproses sebelumnya.');
            }

            $lockedClaim->update([
                'status' => ClaimStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $now = now(),
            ]);

            return $lockedClaim->refresh();
        });
    }
}
