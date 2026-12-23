<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketStatusLog;
use App\Models\TicketWorkLog;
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
        TicketStatus::MenungguPenugasan->value => [TicketStatus::DalamPengerjaan, TicketStatus::Ditolak],
        TicketStatus::DalamPengerjaan->value => [TicketStatus::MenungguVerifikasi, TicketStatus::Ditolak],
        TicketStatus::MenungguVerifikasi->value => [TicketStatus::Selesai, TicketStatus::DalamPengerjaan],
        TicketStatus::Selesai->value => [],
        TicketStatus::Ditolak->value => [],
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

            if ($lockedTicket->status === TicketStatus::Ditolak) {
                throw new HttpException(422, "Tiket {$lockedTicket->ticket_number} telah ditolak oleh Admin sehingga tidak dapat diambil atau ditugaskan.");
            }

            if ($lockedTicket->status !== TicketStatus::MenungguPenugasan || $lockedTicket->activeAssignment()->exists()) {
                throw new HttpException(422, 'Tiket ini sudah diambil oleh teknisi lain atau tidak berstatus Menunggu Penugasan.');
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

            $statusNote = $assignedBy->id === $technician->id
                ? "Tiket diambil langsung oleh teknisi: {$technician->name}."
                : "Teknisi PIC ditetapkan: {$technician->name}.";

            $this->transitionStatus(
                ticket: $lockedTicket,
                toStatus: TicketStatus::DalamPengerjaan,
                actor: $assignedBy,
                note: $statusNote,
            );

            return $assignment;
        });
    }

    public function recordWorkLog(
        Ticket $ticket,
        User $technician,
        string $workDescription,
        ?string $result = null,
    ): TicketWorkLog {
        return DB::transaction(function () use ($ticket, $technician, $workDescription, $result): TicketWorkLog {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTechnicianCanWorkOn($lockedTicket, $technician);

            $trimmedDescription = trim($workDescription);
            $trimmedResult = $result !== null ? trim($result) : '';

            if ($trimmedDescription === '') {
                throw ValidationException::withMessages([
                    'work_description' => 'Catatan tindakan perbaikan wajib diisi.',
                ]);
            }

            return TicketWorkLog::create([
                'ticket_id' => $lockedTicket->id,
                'technician_id' => $technician->id,
                'work_description' => $trimmedDescription,
                'result' => $trimmedResult !== '' ? $trimmedResult : null,
                'created_at' => now(),
            ]);
        });
    }

    public function requestVerification(
        Ticket $ticket,
        User $technician,
        ?string $workDescription = null,
        ?string $result = null,
    ): TicketStatusLog {
        return DB::transaction(function () use ($ticket, $technician, $workDescription, $result): TicketStatusLog {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureTechnicianCanWorkOn($lockedTicket, $technician);

            $trimmedDescription = $workDescription !== null ? trim($workDescription) : '';
            $trimmedResult = $result !== null ? trim($result) : '';

            if ($trimmedDescription !== '' || $trimmedResult !== '') {
                $errors = [];
                if ($trimmedDescription === '') {
                    $errors['work_description'] = 'Catatan tindakan perbaikan wajib diisi sebelum mengajukan verifikasi selesai.';
                }
                if ($trimmedResult === '') {
                    $errors['result'] = 'Hasil perbaikan wajib diisi sebelum mengajukan verifikasi selesai.';
                }
                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                TicketWorkLog::create([
                    'ticket_id' => $lockedTicket->id,
                    'technician_id' => $technician->id,
                    'work_description' => $trimmedDescription,
                    'result' => $trimmedResult,
                    'created_at' => now(),
                ]);
            } elseif (! $this->hasCompleteWorkLogSinceLastReturn($lockedTicket)) {
                throw ValidationException::withMessages([
                    'work_description' => 'Catatan tindakan perbaikan wajib diisi sebelum mengajukan verifikasi selesai.',
                    'result' => 'Hasil perbaikan wajib diisi sebelum mengajukan verifikasi selesai.',
                ]);
            }

            return $this->transitionStatus(
                ticket: $lockedTicket,
                toStatus: TicketStatus::MenungguVerifikasi,
                actor: $technician,
                note: 'Teknisi mengajukan verifikasi penyelesaian pekerjaan.',
            );
        });
    }

    public function verifyTicket(
        Ticket $ticket,
        User $reporter,
        string $decision,
        ?string $note = null,
    ): TicketStatusLog {
        return DB::transaction(function () use ($ticket, $reporter, $decision, $note): TicketStatusLog {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $reporter->isReporter() || ! $reporter->is_active || $lockedTicket->reported_by !== $reporter->id) {
                throw new HttpException(403, 'Hanya pelapor pemilik tiket yang dapat memverifikasi tiket ini.');
            }

            $trimmedNote = $note !== null ? trim($note) : '';

            return match ($decision) {
                'selesai' => $this->transitionStatus(
                    ticket: $lockedTicket,
                    toStatus: TicketStatus::Selesai,
                    actor: $reporter,
                    note: $trimmedNote !== '' ? $trimmedNote : 'Verifikasi penyelesaian disetujui oleh Pelapor.',
                ),
                'kembalikan' => $this->transitionStatus(
                    ticket: $lockedTicket,
                    toStatus: TicketStatus::DalamPengerjaan,
                    actor: $reporter,
                    note: $trimmedNote,
                ),
                default => throw ValidationException::withMessages([
                    'decision' => 'Keputusan verifikasi tidak valid.',
                ]),
            };
        });
    }

    public function rejectTicket(
        Ticket $ticket,
        User $admin,
        ?string $note = null,
    ): TicketStatusLog {
        return DB::transaction(function () use ($ticket, $admin, $note): TicketStatusLog {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $admin->isAdmin() || ! $admin->is_active) {
                throw new HttpException(403, 'Hanya admin aktif yang dapat menolak tiket.');
            }

            $trimmedNote = $note !== null ? trim($note) : '';
            if ($trimmedNote === '') {
                throw ValidationException::withMessages([
                    'note' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            if (! in_array($lockedTicket->status, [TicketStatus::MenungguPenugasan, TicketStatus::DalamPengerjaan], true)) {
                throw new HttpException(
                    422,
                    "Tiket berstatus {$lockedTicket->status->label()} tidak dapat ditolak. Penolakan hanya berlaku untuk status Menunggu Penugasan atau Dalam Pengerjaan."
                );
            }

            return $this->transitionStatus(
                ticket: $lockedTicket,
                toStatus: TicketStatus::Ditolak,
                actor: $admin,
                note: $trimmedNote,
            );
        });
    }

    public function transitionStatus(
        Ticket $ticket,
        TicketStatus $toStatus,
        User $actor,
        ?string $note = null,
    ): TicketStatusLog {
        return DB::transaction(function () use ($ticket, $toStatus, $actor, $note): TicketStatusLog {
            $fromStatus = $ticket->status;
            $allowed = self::ALLOWED_TRANSITIONS[$fromStatus->value] ?? [];

            if (! in_array($toStatus, $allowed, true)) {
                throw new HttpException(422, "Transisi status dari {$fromStatus->label()} ke {$toStatus->label()} tidak diperbolehkan.");
            }

            $trimmedNote = $note !== null ? trim($note) : '';

            if (
                $fromStatus === TicketStatus::MenungguVerifikasi
                && $toStatus === TicketStatus::DalamPengerjaan
                && $trimmedNote === ''
            ) {
                throw ValidationException::withMessages([
                    'note' => 'Alasan pengembalian wajib diisi saat mengembalikan tiket ke Dalam Pengerjaan.',
                ]);
            }

            if ($toStatus === TicketStatus::Ditolak && $trimmedNote === '') {
                throw ValidationException::withMessages([
                    'note' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $now = now();

            $ticket->status = $toStatus;
            if ($toStatus === TicketStatus::Selesai) {
                $ticket->completed_at = $ticket->completed_at ?? $now;
                $ticket->activeAssignment()->update(['ended_at' => $now]);
            } elseif ($toStatus === TicketStatus::Ditolak) {
                $ticket->assignments()->whereNull('ended_at')->update(['ended_at' => $now]);
            }
            $ticket->save();

            return TicketStatusLog::create([
                'ticket_id' => $ticket->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'changed_by' => $actor->id,
                'note' => $trimmedNote !== '' ? $trimmedNote : null,
                'created_at' => $now,
            ]);
        });
    }

    private function ensureTechnicianCanWorkOn(Ticket $ticket, User $technician): void
    {
        if (! $technician->isTechnician() || ! $technician->is_active) {
            throw new HttpException(403, 'Hanya teknisi aktif yang dapat mencatat progres pekerjaan.');
        }

        if ($ticket->status === TicketStatus::Ditolak) {
            throw new HttpException(422, "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga progres atau pengajuan verifikasi tidak dapat diproses.");
        }

        if ($ticket->status !== TicketStatus::DalamPengerjaan) {
            throw new HttpException(422, 'Progres hanya dapat dicatat pada tiket berstatus Dalam Pengerjaan.');
        }

        $isAssignedPic = $ticket->activeAssignment()
            ->where('technician_id', $technician->id)
            ->exists();

        if (! $isAssignedPic) {
            throw new HttpException(403, 'Anda bukan teknisi PIC aktif untuk tiket ini.');
        }
    }

    private function hasCompleteWorkLogSinceLastReturn(Ticket $ticket): bool
    {
        $lastReturnLog = TicketStatusLog::query()
            ->where('ticket_id', $ticket->id)
            ->where('from_status', TicketStatus::MenungguVerifikasi->value)
            ->where('to_status', TicketStatus::DalamPengerjaan->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return TicketWorkLog::query()
            ->where('ticket_id', $ticket->id)
            ->when($lastReturnLog !== null, function ($query) use ($lastReturnLog): void {
                $query->where('created_at', '>=', $lastReturnLog->created_at);
            })
            ->whereNotNull('work_description')
            ->where('work_description', '!=', '')
            ->whereNotNull('result')
            ->where('result', '!=', '')
            ->exists();
    }
}
