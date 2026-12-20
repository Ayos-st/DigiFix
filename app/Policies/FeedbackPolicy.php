<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class FeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isReporter();
    }

    public function create(User $user, Ticket $ticket): bool
    {
        return $user->is_active
            && $user->isReporter()
            && $ticket->reported_by === $user->id
            && $ticket->status === TicketStatus::Selesai
            && ! $ticket->feedback()->exists();
    }
}
