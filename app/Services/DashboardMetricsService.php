<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    public function __construct(
        private readonly FeedbackAnalyticsService $feedbackAnalyticsService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getAdminMetrics(string $period = '30_days'): array
    {
        $resolvedPeriod = $this->feedbackAnalyticsService->resolvePeriod($period);
        $start = $resolvedPeriod['start'];
        $end = $resolvedPeriod['end'];

        // Operational snapshot cards
        $waitingAssignmentCount = Ticket::query()
            ->where('status', TicketStatus::MenungguPenugasan->value)
            ->count();

        $waitingAssignmentCriticalAiCount = Ticket::query()
            ->where('status', TicketStatus::MenungguPenugasan->value)
            ->where('ai_priority', Priority::Kritis->value)
            ->count();

        $inProgressCount = Ticket::query()
            ->where('status', TicketStatus::DalamPengerjaan->value)
            ->count();

        $activeTechniciansWithTasksCount = TicketAssignment::query()
            ->whereNull('ended_at')
            ->whereHas('ticket', function ($query): void {
                $query->whereIn('status', [
                    TicketStatus::DalamPengerjaan->value,
                    TicketStatus::MenungguVerifikasi->value,
                ]);
            })
            ->distinct('technician_id')
            ->count('technician_id');

        $waitingVerificationCount = Ticket::query()
            ->where('status', TicketStatus::MenungguVerifikasi->value)
            ->count();

        $satisfaction = $this->feedbackAnalyticsService->getSatisfactionAnalytics($resolvedPeriod['key']);

        // Period-scoped tickets for distributions, priority composition, AI approval accuracy, and response times
        $periodTickets = Ticket::query()
            ->when($start !== null && $end !== null, function ($query) use ($start, $end): void {
                $query->whereBetween('submitted_at', [$start, $end]);
            })
            ->get([
                'id',
                'category_id',
                'ai_priority',
                'final_priority',
                'priority_set_at',
                'submitted_at',
                'completed_at',
                'status',
            ]);

        $totalPeriodTickets = $periodTickets->count();

        // Category distribution
        $categories = TicketCategory::query()
            ->orderBy('name')
            ->get();

        $categoryCounts = $periodTickets->groupBy('category_id')->map->count();
        $categoryDistribution = $categories
            ->filter(fn (TicketCategory $cat) => $cat->is_active || ($categoryCounts->get($cat->id, 0) > 0))
            ->map(function (TicketCategory $category) use ($categoryCounts, $totalPeriodTickets): array {
                $count = (int) $categoryCounts->get($category->id, 0);

                return [
                    'category_id' => $category->id,
                    'name' => $category->name,
                    'count' => $count,
                    'percentage' => $totalPeriodTickets > 0 ? round(($count / $totalPeriodTickets) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        // Final priority composition
        $priorityComposition = collect(Priority::cases())->mapWithKeys(function (Priority $priority) use ($periodTickets): array {
            $count = $periodTickets
                ->filter(fn (Ticket $ticket) => $ticket->final_priority === $priority)
                ->count();

            return [$priority->value => $count];
        })->all();

        // AI recommendation approval accuracy: (final_priority = ai_priority / tickets having both) * 100%
        $ticketsWithBothPriorities = $periodTickets->filter(
            fn (Ticket $ticket) => $ticket->ai_priority !== null && $ticket->final_priority !== null
        );
        $aiBothCount = $ticketsWithBothPriorities->count();
        $aiMatchedCount = $ticketsWithBothPriorities
            ->filter(fn (Ticket $ticket) => $ticket->ai_priority === $ticket->final_priority)
            ->count();
        $aiAccuracyPercentage = $aiBothCount > 0
            ? round(($aiMatchedCount / $aiBothCount) * 100, 1)
            : null;

        // Average initial admin response time: avg(priority_set_at - submitted_at) in minutes
        $responseMinutes = $periodTickets
            ->filter(fn (Ticket $ticket) => $ticket->priority_set_at !== null && $ticket->submitted_at !== null)
            ->map(fn (Ticket $ticket) => max(0.0, $ticket->submitted_at->diffInSeconds($ticket->priority_set_at) / 60));
        $avgInitialResponseMinutes = $responseMinutes->isNotEmpty()
            ? round((float) $responseMinutes->avg(), 1)
            : null;

        // Average total completion time: avg(completed_at - submitted_at) for Selesai tickets in period (hours)
        $completedPeriodTickets = Ticket::query()
            ->where('status', TicketStatus::Selesai->value)
            ->whereNotNull('completed_at')
            ->whereNotNull('submitted_at')
            ->when($start !== null && $end !== null, function ($query) use ($start, $end): void {
                $query->whereBetween('completed_at', [$start, $end]);
            })
            ->get(['id', 'submitted_at', 'completed_at']);

        $completionHours = $completedPeriodTickets
            ->map(fn (Ticket $ticket) => max(0.0, $ticket->submitted_at->diffInSeconds($ticket->completed_at) / 3600));
        $avgTotalCompletionHours = $completionHours->isNotEmpty()
            ? round((float) $completionHours->avg(), 1)
            : null;

        // Technician active workload list
        $techniciansWorkload = User::query()
            ->where('role', Role::Teknisi->value)
            ->active()
            ->withActiveWorkloadCount()
            ->orderByDesc('active_tasks_count')
            ->orderBy('name')
            ->get()
            ->map(function (User $technician): array {
                $activeTasksCount = (int) ($technician->active_tasks_count ?? 0);

                return [
                    'id' => $technician->id,
                    'name' => $technician->name,
                    'specialization' => $technician->specialization,
                    'active_tasks_count' => $activeTasksCount,
                    'is_available' => $activeTasksCount === 0,
                    'label' => $activeTasksCount === 0 ? 'Tersedia' : "{$activeTasksCount} tugas aktif",
                ];
            });

        $totalActiveAssignedTickets = (int) $techniciansWorkload->sum('active_tasks_count');

        return [
            'period' => $resolvedPeriod,
            'cards' => [
                'waiting_assignment' => $waitingAssignmentCount,
                'waiting_assignment_critical_ai' => $waitingAssignmentCriticalAiCount,
                'in_progress' => $inProgressCount,
                'in_progress_active_technicians' => $activeTechniciansWithTasksCount,
                'waiting_verification' => $waitingVerificationCount,
                'satisfaction_average' => $satisfaction['overall_average'],
                'satisfaction_count' => $satisfaction['total_feedbacks'],
            ],
            'category_distribution' => $categoryDistribution,
            'total_period_tickets' => $totalPeriodTickets,
            'priority_composition' => $priorityComposition,
            'ai_accuracy_percentage' => $aiAccuracyPercentage,
            'ai_matched_count' => $aiMatchedCount,
            'ai_compared_count' => $aiBothCount,
            'avg_initial_response_minutes' => $avgInitialResponseMinutes,
            'avg_total_completion_hours' => $avgTotalCompletionHours,
            'technicians_workload' => $techniciansWorkload,
            'total_active_assigned_tickets' => $totalActiveAssignedTickets,
            'active_technicians_with_tasks_count' => $activeTechniciansWithTasksCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTechnicianMetrics(User $technician, string $period = 'this_month'): array
    {
        $resolvedPeriod = $this->feedbackAnalyticsService->resolvePeriod($period);
        $start = $resolvedPeriod['start'];
        $end = $resolvedPeriod['end'];
        $prevStart = $resolvedPeriod['previous_start'];
        $prevEnd = $resolvedPeriod['previous_end'];

        $completedTicketsQuery = Ticket::query()
            ->where('status', TicketStatus::Selesai->value)
            ->whereNotNull('completed_at')
            ->whereHas('latestAssignment', fn ($query) => $query->where('technician_id', $technician->id))
            ->with(['category', 'latestAssignment']);

        $completedTickets = (clone $completedTicketsQuery)
            ->when($start !== null && $end !== null, function ($query) use ($start, $end): void {
                $query->whereBetween('completed_at', [$start, $end]);
            })
            ->get();

        $completedCount = $completedTickets->count();

        $previousCompletedCount = 0;
        if ($prevStart !== null && $prevEnd !== null) {
            $previousCompletedCount = (clone $completedTicketsQuery)
                ->whereBetween('completed_at', [$prevStart, $prevEnd])
                ->count();
        }

        // Active tasks (DalamPengerjaan or MenungguVerifikasi with active assignment)
        $activeTasks = Ticket::query()
            ->whereIn('status', [
                TicketStatus::DalamPengerjaan->value,
                TicketStatus::MenungguVerifikasi->value,
            ])
            ->whereHas('activeAssignment', fn ($query) => $query->where('technician_id', $technician->id))
            ->get(['id', 'status']);

        $activeTasksCount = $activeTasks->count();
        $waitingVerificationCount = $activeTasks
            ->filter(fn (Ticket $ticket) => $ticket->status === TicketStatus::MenungguVerifikasi)
            ->count();

        // Average completion time: avg(completed_at - assigned_at) in hours vs target
        $completionHours = $completedTickets
            ->filter(fn (Ticket $ticket) => $ticket->latestAssignment?->assigned_at !== null && $ticket->completed_at !== null)
            ->map(fn (Ticket $ticket) => max(0.0, $ticket->latestAssignment->assigned_at->diffInSeconds($ticket->completed_at) / 3600));

        $avgCompletionHours = $completionHours->isNotEmpty()
            ? round((float) $completionHours->avg(), 1)
            : null;

        $targetHours = (float) config('digifix.technician.target_completion_hours', 4.5);

        // Reporter rating for this technician
        $rating = $this->feedbackAnalyticsService->getTechnicianRating($technician, $start, $end);

        // Completed jobs per category + percentage
        $completedByCategory = $completedTickets
            ->groupBy('category_id')
            ->map(function (Collection $group) use ($completedCount): array {
                $first = $group->first();
                $count = $group->count();

                return [
                    'category_id' => $first->category_id,
                    'name' => $first->category?->name ?? '-',
                    'count' => $count,
                    'percentage' => $completedCount > 0 ? round(($count / $completedCount) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        // Pending claim requests submitted by technician
        $pendingClaims = TicketClaim::query()
            ->where('technician_id', $technician->id)
            ->where('status', ClaimStatus::Pending->value)
            ->with(['ticket.category', 'ticket.location'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return [
            'period' => $resolvedPeriod,
            'cards' => [
                'completed_count' => $completedCount,
                'completed_delta' => $completedCount - $previousCompletedCount,
                'previous_completed_count' => $previousCompletedCount,
                'active_tasks_count' => $activeTasksCount,
                'waiting_verification_count' => $waitingVerificationCount,
                'avg_completion_hours' => $avgCompletionHours,
                'target_completion_hours' => $targetHours,
                'is_faster_than_target' => $avgCompletionHours !== null && $avgCompletionHours <= $targetHours,
                'rating_average' => $rating['average'],
                'rating_count' => $rating['count'],
            ],
            'completed_by_category' => $completedByCategory,
            'pending_claims' => $pendingClaims,
        ];
    }
}
