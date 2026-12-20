<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isReporter()) {
            return $ticket->reported_by === $user->id;
        }

        if ($user->isTechnician()) {
            if ($ticket->status === TicketStatus::MenungguPenugasan) {
                return true;
            }

            return $ticket->assignments()
                ->where('technician_id', $user->id)
                ->exists();
        }

        return false;
    }

    public function viewActiveTask(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isTechnician()
            && $ticket->activeAssignment()->where('technician_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isReporter();
    }

    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isTechnician()
            && $ticket->status === TicketStatus::MenungguPenugasan
            && ! $ticket->activeAssignment()->exists();
    }

    public function viewAiAnalysis(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function setPriority(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function updateProgress(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isTechnician()
            && $ticket->status === TicketStatus::DalamPengerjaan
            && $ticket->activeAssignment()->where('technician_id', $user->id)->exists();
    }

    public function requestVerification(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isTechnician()
            && $ticket->status === TicketStatus::DalamPengerjaan
            && $ticket->activeAssignment()->where('technician_id', $user->id)->exists();
    }

    public function verify(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $ticket->status === TicketStatus::MenungguVerifikasi;
    }
}
