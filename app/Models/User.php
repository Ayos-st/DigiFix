<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\TicketStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'employee_code',
    'name',
    'email',
    'password',
    'role',
    'division_id',
    'specialization',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function reportedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'reported_by');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(TicketClaim::class, 'technician_id');
    }

    public function reviewedClaims(): HasMany
    {
        return $this->hasMany(TicketClaim::class, 'reviewed_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'technician_id');
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'technician_id')->whereNull('ended_at');
    }

    public function assignedByMe(): HasMany
    {
        return $this->hasMany(TicketAssignment::class, 'assigned_by');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(TicketWorkLog::class, 'technician_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TicketStatusLog::class, 'changed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class, 'uploaded_by');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'submitted_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeWithActiveWorkloadCount(Builder $query): Builder
    {
        return $query->withCount([
            'activeAssignments as active_tasks_count' => function (Builder $assignmentQuery): void {
                $assignmentQuery->whereHas('ticket', function (Builder $ticketQuery): void {
                    $ticketQuery->whereIn('status', [
                        TicketStatus::DalamPengerjaan->value,
                        TicketStatus::MenungguVerifikasi->value,
                    ]);
                });
            },
        ]);
    }

    public function activeWorkloadCount(): int
    {
        return $this->activeAssignments()
            ->whereHas('ticket', function (Builder $ticketQuery): void {
                $ticketQuery->whereIn('status', [
                    TicketStatus::DalamPengerjaan->value,
                    TicketStatus::MenungguVerifikasi->value,
                ]);
            })
            ->count();
    }

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isTechnician(): bool
    {
        return $this->role === Role::Teknisi;
    }

    public function isReporter(): bool
    {
        return $this->role === Role::Pelapor;
    }
}
