<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTicketPriorityRequest;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $tab = $request->query('tab') === 'permintaan' ? 'permintaan' : 'semua';
        $search = trim((string) $request->query('search', ''));
        $categoryFilter = (string) ($request->query('category_id', $request->query('category', '')));
        $priorityFilter = (string) $request->query('priority', '');
        $statusFilter = (string) $request->query('status', '');

        $resolvedPriority = Priority::tryFromInsensitive($priorityFilter);
        $resolvedStatus = TicketStatus::tryFrom($statusFilter);

        $tickets = Ticket::query()
            ->with([
                'category',
                'location',
                'reporter',
                'activeAssignment.technician',
                'latestAssignment.technician',
            ])
            ->withCount('pendingClaims')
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
                $query->where(function ($subQuery) use ($resolvedPriority) {
                    $subQuery->where('final_priority', $resolvedPriority->value)
                        ->orWhere(function ($aiQuery) use ($resolvedPriority) {
                            $aiQuery->whereNull('final_priority')
                                ->where('ai_priority', $resolvedPriority->value);
                        });
                });
            })
            ->when($resolvedStatus !== null, function ($query) use ($resolvedStatus) {
                $query->where('status', $resolvedStatus->value);
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $pendingClaims = TicketClaim::query()
            ->where('status', ClaimStatus::Pending->value)
            ->with([
                'ticket.category',
                'ticket.location',
                'ticket.reporter',
                'technician' => fn ($query) => $query->withActiveWorkloadCount(),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $totalTicketsCount = Ticket::query()->count();
        $pendingClaimsCount = TicketClaim::query()
            ->where('status', ClaimStatus::Pending->value)
            ->count();

        return view('admin.tickets.index', [
            'tab' => $tab,
            'tickets' => $tickets,
            'pendingClaims' => $pendingClaims,
            'totalTicketsCount' => $totalTicketsCount,
            'pendingClaimsCount' => $pendingClaimsCount,
            'categories' => TicketCategory::active()->orderBy('name')->get(),
            'priorities' => Priority::cases(),
            'statuses' => TicketStatus::cases(),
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
            'latestAiAnalysis',
            'attachments',
            'activeAssignment.technician',
            'latestAssignment.technician',
            'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
        ])->loadCount('pendingClaims');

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

        $isOverride = $ticket->ai_priority !== null && $newPriority !== $ticket->ai_priority;

        $ticket->update([
            'final_priority' => $newPriority,
            'priority_override_reason' => $isOverride
                ? (string) $validated['priority_override_reason']
                : null,
            'priority_set_at' => $ticket->priority_set_at ?? now(),
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', "Prioritas final tiket {$ticket->ticket_number} disimpan ({$newPriority->label()}).");
    }

    public function assign(Request $request, Ticket $ticket, TicketWorkflowService $workflowService): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        if ($ticket->final_priority === null) {
            abort(422, 'Tetapkan prioritas final terlebih dahulu');
        }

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
}
