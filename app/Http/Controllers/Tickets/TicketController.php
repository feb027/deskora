<?php

namespace App\Http\Controllers\Tickets;

use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Tickets\Actions\CreateTicket;
use App\Domain\Tickets\Actions\UpdateTicket;
use App\Domain\Tickets\Models\Ticket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user();
        $activeApprovalTicketIds = [];

        $ticketsQuery = Ticket::query()
            ->where('organization_id', $actor->organization_id)
            ->with([
                'requester:id,name,email',
                'assignee:id,name,email',
            ]);

        if ($actor->hasRole('technician')) {
            $activeApprovalTicketIds = ApprovalRequest::query()
                ->where('organization_id', $actor->organization_id)
                ->where('approver_id', $actor->id)
                ->whereIn('state', [
                    ApprovalState::PENDING_L1->value,
                    ApprovalState::PENDING_L2->value,
                ])
                ->pluck('ticket_id')
                ->all();

            $ticketsQuery->where(function ($query) use ($actor, $activeApprovalTicketIds): void {
                $query
                    ->where('assignee_id', $actor->id)
                    ->orWhere('requester_id', $actor->id);

                if ($activeApprovalTicketIds !== []) {
                    $query->orWhereIn('id', $activeApprovalTicketIds);
                }
            });
        } elseif (! $actor->hasRole('admin')) {
            $ticketsQuery->where('requester_id', $actor->id);
        }

        $tickets = $ticketsQuery
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Ticket $ticket): array => $this->serializeTicket($ticket))
            ->values();

        return Inertia::render('modules/tickets/pages/TicketListPage', [
            'tickets' => $tickets,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('modules/tickets/pages/TicketCreatePage', [
            'defaults' => [
                'priority' => 'medium',
                'ticket_type' => 'incident',
            ],
        ]);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $actor = $request->user();
        $this->authorizeView($actor, $ticket);

        $ticket->load([
            'requester:id,name,email',
            'assignee:id,name,email',
            'activities' => fn ($query) => $query->with('actor:id,name,email')->latest('id'),
        ]);

        return Inertia::render('modules/tickets/pages/TicketDetailPage', [
            'ticket' => $this->serializeTicket($ticket),
            'activities' => $ticket->activities->map(static fn ($activity): array => [
                'id' => $activity->id,
                'activity_type' => $activity->activity_type,
                'payload' => $activity->payload_json,
                'actor' => $activity->actor?->only(['id', 'name', 'email']),
                'created_at' => optional($activity->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }

    public function edit(Request $request, Ticket $ticket): Response
    {
        $actor = $request->user();

        if (
            $actor->organization_id !== $ticket->organization_id
            || (! $actor->hasRole('admin') && $ticket->assignee_id !== $actor->id)
        ) {
            abort(403);
        }

        $ticket->load([
            'requester:id,name,email',
            'assignee:id,name,email',
        ]);

        return Inertia::render('modules/tickets/pages/TicketEditPage', [
            'ticket' => $this->serializeTicket($ticket),
        ]);
    }

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): RedirectResponse
    {
        $ticket = $createTicket($request->validated());

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'ticket-created');
    }

    public function update(
        UpdateTicketRequest $request,
        Ticket $ticket,
        UpdateTicket $updateTicket
    ): RedirectResponse {
        $updateTicket($ticket, $request->validated());

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('status', 'ticket-updated');
    }

    private function authorizeView($actor, Ticket $ticket): void
    {
        if ($actor->organization_id !== $ticket->organization_id) {
            abort(403);
        }

        if ($actor->hasRole('admin')) {
            return;
        }

        if ($actor->hasRole('technician') && ($ticket->assignee_id === $actor->id || $ticket->requester_id === $actor->id)) {
            return;
        }

        if ($this->isActiveApproverForTicket($actor->id, $ticket->id, $ticket->organization_id)) {
            return;
        }

        if ($ticket->requester_id === $actor->id) {
            return;
        }

        abort(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTicket(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'ticket_number' => $ticket->ticket_number,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'ticket_type' => $ticket->ticket_type,
            'priority' => $ticket->priority,
            'status' => $ticket->status->value,
            'requester' => $ticket->requester?->only(['id', 'name', 'email']),
            'assignee' => $ticket->assignee?->only(['id', 'name', 'email']),
            'opened_at' => optional($ticket->opened_at)->toIso8601String(),
            'triaged_at' => optional($ticket->triaged_at)->toIso8601String(),
            'resolved_at' => optional($ticket->resolved_at)->toIso8601String(),
            'closed_at' => optional($ticket->closed_at)->toIso8601String(),
            'created_at' => optional($ticket->created_at)->toIso8601String(),
            'updated_at' => optional($ticket->updated_at)->toIso8601String(),
        ];
    }

    private function isActiveApproverForTicket(int $actorId, int $ticketId, int $organizationId): bool
    {
        return ApprovalRequest::query()
            ->where('organization_id', $organizationId)
            ->where('ticket_id', $ticketId)
            ->where('approver_id', $actorId)
            ->whereIn('state', [
                ApprovalState::PENDING_L1->value,
                ApprovalState::PENDING_L2->value,
            ])
            ->exists();
    }
}
