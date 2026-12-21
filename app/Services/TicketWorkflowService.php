<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketClaim;
use App\Models\TicketStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TicketWorkflowService
{
    /**
     * @var array<string, list<TicketStatus>>
     */
    private const ALLOWED_TRANSITIONS = [
        TicketStatus::MenungguPenugasan->value => [TicketStatus::DalamPengerjaan],
        TicketStatus::DalamPengerjaan->value => [TicketStatus::MenungguVerifikasi],
        TicketStatus::MenungguVerifikasi->value => [TicketStatus::Selesai, TicketStatus::DalamPengerjaan],
        TicketStatus::Selesai->value => [],
    ];

    public function assignTechnician(
        Ticket $ticket,
        User $technician,
        User $assignedBy,
        ?string $notes = null,
    ): TicketAssignment {
        return DB::transaction(function () use ($ticket, $technician, $assignedBy, $notes): TicketAssignment {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->final_priority === null) {
                throw new HttpException(422, 'Tetapkan prioritas final terlebih dahulu');
            }

            if ($lockedTicket->status !== TicketStatus::MenungguPenugasan || $lockedTicket->activeAssignment()->exists()) {
                throw new HttpException(422, 'Tiket sudah memiliki teknisi PIC atau tidak berstatus Menunggu Penugasan.');
            }

            if (! $technician->isTechnician() || ! $technician->is_active) {
                throw ValidationException::withMessages([
                    'technician_id' => 'Teknisi yang dipilih tidak valid atau sedang nonaktif.',
                ]);
            }

            $now = now();

            $assignment = TicketAssignment::create([
                'ticket_id' => $lockedTicket->id,
                'technician_id' => $technician->id,
                'assigned_by' => $assignedBy->id,
                'assigned_at' => $now,
                'ended_at' => null,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            // Close out any remaining pending claims when a PIC is assigned manually.
            TicketClaim::query()
                ->where('ticket_id', $lockedTicket->id)
                ->where('status', ClaimStatus::Pending->value)
                ->update([
                    'status' => ClaimStatus::Rejected->value,
                    'reviewed_by' => $assignedBy->id,
                    'reviewed_at' => $now,
                ]);

            $this->transitionStatus(
                ticket: $lockedTicket,
                toStatus: TicketStatus::DalamPengerjaan,
                actor: $assignedBy,
                note: "Teknisi PIC ditetapkan: {$technician->name}.",
            );

            return $assignment;
        });
    }

    public function transitionStatus(
        Ticket $ticket,
        TicketStatus $toStatus,
        User $actor,
        ?string $note = null,
    ): TicketStatusLog {
        $fromStatus = $ticket->status;
        $allowed = self::ALLOWED_TRANSITIONS[$fromStatus->value] ?? [];

        if (! in_array($toStatus, $allowed, true)) {
            throw new HttpException(422, "Transisi status dari {$fromStatus->label()} ke {$toStatus->label()} tidak diperbolehkan.");
        }

        $now = now();

        $ticket->status = $toStatus;
        if ($toStatus === TicketStatus::Selesai) {
            $ticket->completed_at = $now;
            $ticket->activeAssignment()->update(['ended_at' => $now]);
        }
        $ticket->save();

        return TicketStatusLog::create([
            'ticket_id' => $ticket->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $actor->id,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'created_at' => $now,
        ]);
    }
}
