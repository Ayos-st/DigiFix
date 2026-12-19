<?php

namespace App\Models;

use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAiAnalysis extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'provider',
        'model_name',
        'recommended_priority',
        'rationale',
        'processing_status',
        'duration_ms',
        'error_message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'recommended_priority' => Priority::class,
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
