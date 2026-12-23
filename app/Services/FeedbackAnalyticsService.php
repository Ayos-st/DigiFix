<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Feedback;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FeedbackAnalyticsService
{
    public const ASPECT_LABELS = [
        'rating_response_time' => 'Kecepatan Penanganan',
        'rating_quality' => 'Kualitas Hasil Perbaikan',
        'rating_technician' => 'Pelayanan Teknisi',
        'rating_communication' => 'Komunikasi Progres',
    ];

    public function calculateOverallRating(
        int $responseTime,
        int $quality,
        int $technician,
        int $communication,
    ): float {
        return round(($responseTime + $quality + $technician + $communication) / 4, 1);
    }

    /**
     * @param  array{rating_response_time: int, rating_quality: int, rating_technician: int, rating_communication: int, comment?: ?string}  $data
     */
    public function submitFeedback(Ticket $ticket, User $reporter, array $data): Feedback
    {
        return DB::transaction(function () use ($ticket, $reporter, $data): Feedback {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $reporter->isReporter() || ! $reporter->is_active || $lockedTicket->reported_by !== $reporter->id) {
                throw new HttpException(403, 'Anda tidak berwenang memberikan feedback untuk tiket ini.');
            }

            if ($lockedTicket->status !== TicketStatus::Selesai) {
                throw new HttpException(422, 'Feedback hanya dapat diberikan setelah tiket berstatus Selesai.');
            }

            if (Feedback::query()->where('ticket_id', $lockedTicket->id)->exists()) {
                throw ValidationException::withMessages([
                    'feedback' => 'Tiket ini sudah pernah dinilai. Setiap tiket hanya dapat diberi 1 feedback.',
                ]);
            }

            $responseTime = (int) $data['rating_response_time'];
            $quality = (int) $data['rating_quality'];
            $technician = (int) $data['rating_technician'];
            $communication = (int) $data['rating_communication'];
            $comment = isset($data['comment']) ? trim((string) $data['comment']) : '';

            return Feedback::create([
                'ticket_id' => $lockedTicket->id,
                'submitted_by' => $reporter->id,
                'rating_response_time' => $responseTime,
                'rating_quality' => $quality,
                'rating_technician' => $technician,
                'rating_communication' => $communication,
                'overall_rating' => $this->calculateOverallRating($responseTime, $quality, $technician, $communication),
                'comment' => $comment !== '' ? $comment : null,
                'submitted_at' => now(),
            ]);
        });
    }

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     start: ?CarbonImmutable,
     *     end: ?CarbonImmutable,
     *     previous_start: ?CarbonImmutable,
     *     previous_end: ?CarbonImmutable
     * }
     */
    public function resolvePeriod(string $period = '30_days'): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            '7_days' => [
                'key' => '7_days',
                'label' => '7 Hari Terakhir',
                'start' => $now->subDays(6)->startOfDay(),
                'end' => $now->endOfDay(),
                'previous_start' => $now->subDays(13)->startOfDay(),
                'previous_end' => $now->subDays(7)->endOfDay(),
            ],
            'this_month' => [
                'key' => 'this_month',
                'label' => 'Bulan Ini',
                'start' => $now->startOfMonth(),
                'end' => $now->endOfMonth(),
                'previous_start' => $now->subMonthNoOverflow()->startOfMonth(),
                'previous_end' => $now->subMonthNoOverflow()->endOfMonth(),
            ],
            'all' => [
                'key' => 'all',
                'label' => 'Semua Waktu',
                'start' => null,
                'end' => null,
                'previous_start' => null,
                'previous_end' => null,
            ],
            default => [
                'key' => '30_days',
                'label' => '30 Hari Terakhir',
                'start' => $now->subDays(29)->startOfDay(),
                'end' => $now->endOfDay(),
                'previous_start' => $now->subDays(59)->startOfDay(),
                'previous_end' => $now->subDays(30)->endOfDay(),
            ],
        };
    }

    /**
     * @return array{
     *     period: array{key: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable, previous_start: ?CarbonImmutable, previous_end: ?CarbonImmutable},
     *     total_feedbacks: int,
     *     completed_tickets_count: int,
     *     participation_rate: float,
     *     overall_average: ?float,
     *     aspect_averages: array<string, array{key: string, label: string, average: ?float}>,
     *     comments: Collection<int, Feedback>
     * }
     */
    public function getSatisfactionAnalytics(string $period = '30_days', ?string $search = null): array
    {
        $resolvedPeriod = $this->resolvePeriod($period);
        $start = $resolvedPeriod['start'];
        $end = $resolvedPeriod['end'];

        $feedbackQuery = Feedback::query()
            ->whereHas('ticket', fn ($query) => $query->where('status', '!=', TicketStatus::Ditolak->value))
            ->when($start !== null && $end !== null, function ($query) use ($start, $end): void {
                $query->whereBetween('submitted_at', [$start, $end]);
            });

        $totalFeedbacks = (clone $feedbackQuery)->count();

        $aggregates = (clone $feedbackQuery)
            ->selectRaw('AVG(overall_rating) as avg_overall')
            ->selectRaw('AVG(rating_response_time) as avg_response_time')
            ->selectRaw('AVG(rating_quality) as avg_quality')
            ->selectRaw('AVG(rating_technician) as avg_technician')
            ->selectRaw('AVG(rating_communication) as avg_communication')
            ->first();

        $completedTicketsCount = Ticket::query()
            ->where('status', TicketStatus::Selesai->value)
            ->when($start !== null && $end !== null, function ($query) use ($start, $end): void {
                $query->whereBetween('completed_at', [$start, $end]);
            })
            ->count();

        $participationRate = $completedTicketsCount > 0
            ? round(($totalFeedbacks / $completedTicketsCount) * 100, 1)
            : 0.0;

        $overallAverage = $totalFeedbacks > 0 && $aggregates?->avg_overall !== null
            ? round((float) $aggregates->avg_overall, 1)
            : null;

        $aspectMap = [
            'rating_technician' => $aggregates?->avg_technician,
            'rating_quality' => $aggregates?->avg_quality,
            'rating_communication' => $aggregates?->avg_communication,
            'rating_response_time' => $aggregates?->avg_response_time,
        ];

        $aspectAverages = [];
        foreach ($aspectMap as $column => $rawAvg) {
            $aspectAverages[$column] = [
                'key' => $column,
                'label' => self::ASPECT_LABELS[$column],
                'average' => $totalFeedbacks > 0 && $rawAvg !== null ? round((float) $rawAvg, 1) : null,
            ];
        }

        $trimmedSearch = $search !== null ? trim($search) : '';
        $comments = (clone $feedbackQuery)
            ->with(['ticket', 'submitter.division'])
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->when($trimmedSearch !== '', function ($query) use ($trimmedSearch): void {
                $query->where(function ($subQuery) use ($trimmedSearch): void {
                    $subQuery->where('comment', 'like', "%{$trimmedSearch}%")
                        ->orWhereHas('ticket', fn ($ticketQuery) => $ticketQuery->where('ticket_number', 'like', "%{$trimmedSearch}%"))
                        ->orWhereHas('submitter', fn ($userQuery) => $userQuery->where('name', 'like', "%{$trimmedSearch}%"));
                });
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return [
            'period' => $resolvedPeriod,
            'total_feedbacks' => $totalFeedbacks,
            'completed_tickets_count' => $completedTicketsCount,
            'participation_rate' => $participationRate,
            'overall_average' => $overallAverage,
            'aspect_averages' => $aspectAverages,
            'comments' => $comments,
        ];
    }

    /**
     * Rata-rata overall_rating tiket Selesai yang ditangani teknisi (assignment terakhir).
     *
     * @return array{average: ?float, count: int}
     */
    public function getTechnicianRating(
        User $technician,
        ?CarbonInterface $start = null,
        ?CarbonInterface $end = null,
    ): array {
        $feedbacks = Feedback::query()
            ->whereHas('ticket', function ($ticketQuery) use ($technician, $start, $end): void {
                $ticketQuery->where('status', TicketStatus::Selesai->value)
                    ->when($start !== null && $end !== null, function ($q) use ($start, $end): void {
                        $q->whereBetween('completed_at', [$start, $end]);
                    })
                    ->whereHas('latestAssignment', function ($assignmentQuery) use ($technician): void {
                        $assignmentQuery->where('technician_id', $technician->id);
                    });
            })
            ->get(['id', 'overall_rating']);

        $count = $feedbacks->count();

        return [
            'average' => $count > 0 ? round((float) $feedbacks->avg('overall_rating'), 1) : null,
            'count' => $count,
        ];
    }
}
