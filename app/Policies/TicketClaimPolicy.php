<?php

namespace App\Policies;

use App\Enums\ClaimStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketClaim;
use App\Models\User;

class TicketClaimPolicy
{
    public function create(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isTechnician()
            && $ticket->status === TicketStatus::MenungguPenugasan
            && ! $ticket->activeAssignment()->exists();
    }

    public function approve(User $user, TicketClaim $claim): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $claim->status === ClaimStatus::Pending;
    }

    public function reject(User $user, TicketClaim $claim): bool
    {
        return $user->is_active
            && $user->isAdmin()
            && $claim->status === ClaimStatus::Pending;
    }
}
