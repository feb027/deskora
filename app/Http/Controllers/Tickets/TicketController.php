<?php

namespace App\Http\Controllers\Tickets;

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

        $ticketsQuery = Ticket::query()
            ->where('organization_id', $actor->organization_id);

        if ($actor->hasRole('technician')) {
            $ticketsQuery->where(function ($query) use ($actor): void {
                $query
                    ->where('assignee_id', $actor->id)
                    ->orWhere('requester_id', $actor->id);
            });
        } elseif (! $actor->hasRole('admin')) {
            $ticketsQuery->where('requester_id', $actor->id);
        }

        $tickets = $ticketsQuery
            ->latest()
            ->limit(50)
            ->get();

        return Inertia::render('Dashboard', [
            'tickets' => $tickets,
        ]);
    }

    public function store(StoreTicketRequest $request, CreateTicket $createTicket): RedirectResponse
    {
        $createTicket($request->validated());

        return back()->with('status', 'ticket-created');
    }

    public function update(
        UpdateTicketRequest $request,
        Ticket $ticket,
        UpdateTicket $updateTicket
    ): RedirectResponse {
        $updateTicket($ticket, $request->validated());

        return back()->with('status', 'ticket-updated');
    }
}
