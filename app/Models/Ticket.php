<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'reported_by',
        'category_id',
        'location_id',
        'asset_name',
        'title',
        'description',
        'impact',
        'safety_risk',
        'final_priority',
        'priority_set_at',
        'status',
        'submitted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'safety_risk' => 'boolean',
            'final_priority' => Priority::class,
            'status' => TicketStatus::class,
            'priority_set_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function generateTicketNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "TKT-{$year}-";

        $latestNumber = self::query()
            ->where('ticket_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(ticket_number) DESC, ticket_number DESC')
            ->lockForUpdate()
            ->value('ticket_number');

        $nextSequence = 1;

        if (is_string($latestNumber) && str_starts_with($latestNumber, $prefix)) {
            $suffix = substr($latestNumber, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $exists = self::query()->where('ticket_number', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    public function scopeOrderByPriorityAndRecency(Builder $query): Builder
    {
        $statusColumn = $query->qualifyColumn('status');
        $priorityColumn = $query->qualifyColumn('final_priority');
        $submittedAtColumn = $query->qualifyColumn('submitted_at');
        $createdAtColumn = $query->qualifyColumn('created_at');
        $idColumn = $query->qualifyColumn('id');

        return $query
            ->orderByRaw(
                "CASE WHEN {$statusColumn} IN (?, ?) THEN 1 ELSE 0 END ASC",
                [
                    TicketStatus::Selesai->value,
                    TicketStatus::Ditolak->value,
                ]
            )
            ->orderByRaw(
                "CASE WHEN {$priorityColumn} = ? THEN 1 WHEN {$priorityColumn} = ? THEN 2 WHEN {$priorityColumn} = ? THEN 3 WHEN {$priorityColumn} = ? THEN 4 ELSE 5 END ASC",
                [
                    Priority::Kritis->value,
                    Priority::Tinggi->value,
                    Priority::Sedang->value,
                    Priority::Rendah->value,
                ]
            )
            ->orderByDesc($submittedAtColumn)
            ->orderByDesc($createdAtColumn)
            ->orderByDesc($idColumn);
    }

    public function currentTechnician(): ?User
    {
        if ($this->activeAssignment?->technician) {
            return $this->activeAssignment->technician;
        }

        if ($this->status !== TicketStatus::MenungguPenugasan) {
            return $this->latestAssignment?->technician;
        }

        return null;
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)
            ->whereNull('ended_at')
            ->latestOfMany('assigned_at');
    }

    public function latestAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->latestOfMany('assigned_at');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(TicketStatusLog::class);
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(TicketWorkLog::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }
}
