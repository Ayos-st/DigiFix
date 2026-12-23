<?php

namespace App\Http\Controllers\Technician;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $user = $request->user();
        $tab = $request->query('tab') === 'terbuka' ? 'terbuka' : 'tugas-saya';
        $search = trim((string) $request->query('search', ''));
        $categoryFilter = (string) ($request->query('category_id', $request->query('category', '')));

        $myTasks = Ticket::query()
            ->whereIn('status', [
                TicketStatus::DalamPengerjaan->value,
                TicketStatus::MenungguVerifikasi->value,
            ])
            ->whereHas('activeAssignment', fn ($query) => $query->where('technician_id', $user->id))
            ->with([
                'category',
                'location',
                'reporter.division',
                'attachments',
                'activeAssignment',
                'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
                'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $selectedTicket = null;
        if ($tab === 'tugas-saya') {
            $requestedTicketId = $request->query('ticket');
            if ($requestedTicketId !== null && $requestedTicketId !== '') {
                $selectedTicket = Ticket::query()
                    ->with([
                        'category',
                        'location',
                        'reporter.division',
                        'attachments',
                        'activeAssignment',
                        'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
                        'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
                    ])
                    ->findOrFail($requestedTicketId);

                Gate::authorize('viewActiveTask', $selectedTicket);
            } else {
                $selectedTicket = $myTasks->first();
            }
        }

        $openTickets = Ticket::query()
            ->where('status', TicketStatus::MenungguPenugasan->value)
            ->whereDoesntHave('activeAssignment')
            ->with([
                'category',
                'location',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($catQuery) => $catQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('location', function ($locQuery) use ($search) {
                            $locQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('building', 'like', "%{$search}%");
                        });
                });
            })
            ->when($categoryFilter !== '' && ctype_digit($categoryFilter), function ($query) use ($categoryFilter) {
                $query->where('category_id', (int) $categoryFilter);
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $openTicketsCount = Ticket::query()
            ->where('status', TicketStatus::MenungguPenugasan->value)
            ->whereDoesntHave('activeAssignment')
            ->count();

        $categories = TicketCategory::active()
            ->orderBy('name')
            ->get();

        return view('technician.tickets.index', [
            'tab' => $tab,
            'myTasks' => $myTasks,
            'selectedTicket' => $selectedTicket,
            'openTickets' => $openTickets,
            'activeTasksCount' => $myTasks->count(),
            'openTicketsCount' => $openTicketsCount,
            'categories' => $categories,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
        ]);
    }

    public function take(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('take', $ticket);

        $technician = $request->user();

        try {
            $workflowService->assignTechnician(
                ticket: $ticket,
                technician: $technician,
                assignedBy: $technician,
            );
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 422 && ! $request->expectsJson()) {
                $message = $ticket->fresh()?->status === TicketStatus::Ditolak
                    ? $exception->getMessage()
                    : "Tiket {$ticket->ticket_number} sudah diambil oleh teknisi lain.";

                return redirect()
                    ->route('technician.tickets.index', ['tab' => 'terbuka'])
                    ->with('error', $message);
            }

            throw $exception;
        }

        return redirect()
            ->route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id])
            ->with('success', "Tiket {$ticket->ticket_number} berhasil diambil dan kini berstatus Dalam Pengerjaan.");
    }

    public function history(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $user = $request->user();

        $completedTickets = Ticket::query()
            ->where('status', TicketStatus::Selesai->value)
            ->whereHas('latestAssignment', fn ($query) => $query->where('technician_id', $user->id))
            ->with([
                'category',
                'location',
                'workLogs' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
                'feedback',
            ])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $completedThisMonthCount = Ticket::query()
            ->where('status', TicketStatus::Selesai->value)
            ->whereHas('latestAssignment', fn ($query) => $query->where('technician_id', $user->id))
            ->whereBetween('completed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return view('technician.history', [
            'tickets' => $completedTickets,
            'completedThisMonthCount' => $completedThisMonthCount,
        ]);
    }
}
