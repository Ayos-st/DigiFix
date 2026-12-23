<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketStatusLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $statusFilter = (string) ($request->query('status') ?? $request->query('tab', ''));
        $resolvedStatus = TicketStatus::tryFrom(strtolower(trim($statusFilter)));

        $baseQuery = Ticket::query()
            ->where('reported_by', $request->user()->id);

        $tickets = (clone $baseQuery)
            ->with([
                'category',
                'location',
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

        $statusTabs = [
            [
                'label' => 'Semua',
                'href' => route('tickets.index'),
                'active' => $resolvedStatus === null,
                'count' => (int) $statusCounts->sum(),
            ],
        ];

        foreach (TicketStatus::cases() as $status) {
            $statusTabs[] = [
                'label' => $status->label(),
                'href' => route('tickets.index', ['status' => $status->value]),
                'active' => $resolvedStatus === $status,
                'count' => (int) ($statusCounts[$status->value] ?? 0),
            ];
        }

        $categories = TicketCategory::active()
            ->orderBy('name')
            ->get();

        $locations = Location::active()
            ->orderBy('building')
            ->orderBy('name')
            ->get();

        return view('tickets.index', [
            'tickets' => $tickets,
            'statuses' => TicketStatus::cases(),
            'statusTabs' => $statusTabs,
            'statusFilter' => $resolvedStatus?->value ?? '',
            'categories' => $categories,
            'locations' => $locations,
            'impacts' => ['Rendah', 'Sedang', 'Tinggi'],
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);

        $validated = $request->validated();
        $user = $request->user();
        $storedPaths = [];

        try {
            $ticket = DB::transaction(function () use ($validated, $user, $request, &$storedPaths): Ticket {
                $now = now();

                $ticket = Ticket::create([
                    'ticket_number' => Ticket::generateTicketNumber(),
                    'reported_by' => $user->id,
                    'category_id' => $validated['category_id'],
                    'location_id' => $validated['location_id'],
                    'asset_name' => isset($validated['asset_name']) && trim($validated['asset_name']) !== ''
                        ? trim($validated['asset_name'])
                        : null,
                    'title' => trim($validated['title']),
                    'description' => trim($validated['description']),
                    'impact' => $validated['impact'],
                    'safety_risk' => (bool) $validated['safety_risk'],
                    'status' => TicketStatus::MenungguPenugasan,
                    'submitted_at' => $now,
                ]);

                TicketStatusLog::create([
                    'ticket_id' => $ticket->id,
                    'from_status' => null,
                    'to_status' => TicketStatus::MenungguPenugasan,
                    'changed_by' => $user->id,
                    'note' => 'Laporan kerusakan diajukan oleh pelapor.',
                    'created_at' => $now,
                ]);

                foreach ($request->file('attachments', []) as $file) {
                    $path = $file->store("tickets/{$ticket->id}", 'public');
                    $storedPaths[] = $path;

                    TicketAttachment::create([
                        'ticket_id' => $ticket->id,
                        'uploaded_by' => $user->id,
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType() ?: $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                return $ticket;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', "Laporan {$ticket->ticket_number} berhasil dikirim dan menunggu penanganan teknisi.");
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'category',
            'location',
            'reporter.division',
            'activeAssignment.technician',
            'latestAssignment.technician',
            'attachments',
            'statusLogs' => fn ($query) => $query->with('changedBy')->orderBy('created_at')->orderBy('id'),
            'workLogs' => fn ($query) => $query->with('technician')->orderBy('created_at')->orderBy('id'),
            'feedback',
        ]);

        return view('tickets.show', [
            'ticket' => $ticket,
        ]);
    }
}
