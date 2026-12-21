<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\TicketStatus;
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
        'ai_priority',
        'final_priority',
        'priority_override_reason',
        'priority_set_at',
        'status',
        'submitted_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'safety_risk' => 'boolean',
            'ai_priority' => Priority::class,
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

    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(TicketAiAnalysis::class);
    }

    public function latestAiAnalysis(): HasOne
    {
        return $this->hasOne(TicketAiAnalysis::class)->latestOfMany();
    }

    public function claims(): HasMany
    {
        return $this->hasMany(TicketClaim::class);
    }

    public function pendingClaims(): HasMany
    {
        return $this->hasMany(TicketClaim::class)->where('status', ClaimStatus::Pending->value);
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
