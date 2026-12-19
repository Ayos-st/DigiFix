<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';

    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'submitted_by',
        'rating_response_time',
        'rating_quality',
        'rating_technician',
        'rating_communication',
        'overall_rating',
        'comment',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'rating_response_time' => 'integer',
            'rating_quality' => 'integer',
            'rating_technician' => 'integer',
            'rating_communication' => 'integer',
            'overall_rating' => 'decimal:1',
            'submitted_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
