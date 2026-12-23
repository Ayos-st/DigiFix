<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTicketPriorityRequest;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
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

        $search = trim((string) $request->query('search', ''));
        $categoryFilter = (string) ($request->query('category_id', $request->query('category', '')));
        $priorityFilter = (string) $request->query('priority', '');
        $statusFilter = (string) ($request->query('status') ?? $request->query('tab', ''));

        $resolvedPriority = Priority::tryFromInsensitive($priorityFilter);
        $resolvedStatus = TicketStatus::tryFrom(strtolower(trim($statusFilter)));

        $baseQuery = Ticket::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('reporter', fn ($repQuery) => $repQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('location', function ($locQuery) use ($search) {
                            $locQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('building', 'like', "%{$search}%");
                        });
                });
            })
            ->when($categoryFilter !== '' && ctype_digit($categoryFilter), function ($query) use ($categoryFilter) {
                $query->where('category_id', (int) $categoryFilter);
            })
            ->when($resolvedPriority !== null, function ($query) use ($resolvedPriority) {
                $query->where('final_priority', $resolvedPriority->value);
            });

        $tickets = (clone $baseQuery)
            ->with([
                'category',
                'location',
                'reporter',
                'activeAssignment.technician',
                'latestAssignment.technician',
            ])
            ->when($resolvedStatus !== null, function ($query) use ($resolvedStatus) {
                $query->where('status', $resolvedStatus->value);
            })
            ->orderByPriorityAndRecency()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $baseTabQuery = array_filter([
            'search' => $search !== '' ? $search : null,
            'category_id' => ($categoryFilter !== '' && ctype_digit($categoryFilter)) ? $categoryFilter : null,
            'priority' => $resolvedPriority?->value,
        ], fn ($value) => $value !== null && $value !== '');

        $statusTabs = [
            [
                'label' => 'Semua',
                'href' => route('admin.tickets.index', $baseTabQuery),
                'active' => $resolvedStatus === null,
                'count' => (int) $statusCounts->sum(),
            ],
        ];

        foreach (TicketStatus::cases() as $status) {
            $statusTabs[] = [
                'label' => $status->label(),
                'href' => route('admin.tickets.index', array_merge($baseTabQuery, ['status' => $status->value])),
                'active' => $resolvedStatus === $status,
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ];
        }

        $totalTicketsCount = Ticket::query()->count();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'totalTicketsCount' => $totalTicketsCount,
            'categories' => TicketCategory::active()->orderBy('name')->get(),
            'priorities' => Priority::cases(),
            'statuses' => TicketStatus::cases(),
            'statusTabs' => $statusTabs,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'priorityFilter' => $resolvedPriority?->value ?? '',
            'statusFilter' => $resolvedStatus?->value ?? '',
        ]);
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'category',
            'location',
            'reporter.division',
            'attachments',
            'activeAssignment.technician',
            'latestAssignment.technician',
            'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
        ]);

        $technicians = User::query()
            ->where('role', Role::Teknisi->value)
            ->active()
            ->withActiveWorkloadCount()
            ->orderBy('name')
            ->get();

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'technicians' => $technicians,
            'priorities' => Priority::cases(),
        ]);
    }

    public function updatePriority(UpdateTicketPriorityRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('setPriority', $ticket);

        $validated = $request->validated();
        $newPriority = Priority::from($validated['final_priority']);

        $ticket->update([
            'final_priority' => $newPriority,
            'priority_set_at' => $ticket->priority_set_at ?? now(),
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', "Prioritas final tiket {$ticket->ticket_number} disimpan ({$newPriority->label()}).");
    }

    public function assign(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $validated = $request->validate([
            'technician_id' => ['required', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'technician_id.required' => 'Teknisi PIC wajib dipilih.',
            'technician_id.exists' => 'Teknisi yang dipilih tidak ditemukan.',
        ]);

        $technician = User::query()->findOrFail($validated['technician_id']);

        $workflowService->assignTechnician(
            ticket: $ticket,
            technician: $technician,
            assignedBy: $request->user(),
            notes: $validated['notes'] ?? null,
        );

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', "Teknisi {$technician->name} berhasil ditugaskan ke tiket {$ticket->ticket_number}.");
    }

    public function reject(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('reject', $ticket);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => 'Alasan penolakan wajib diisi.',
            'note.max' => 'Alasan penolakan maksimal 2000 karakter.',
        ]);

        try {
            $workflowService->rejectTicket(
                ticket: $ticket,
                admin: $request->user(),
                note: $validated['note'],
            );
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() === 422 && ! $request->expectsJson()) {
                return redirect()
                    ->route('admin.tickets.show', $ticket)
                    ->with('error', $exception->getMessage());
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_number} telah ditolak.");
    }
}
