<?php

namespace App\Http\Controllers\Tickets;

use App\Application\Workflows\TicketLifecycleWorkflow;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Actions\TransitionTicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\TransitionTicketRequest;
use Illuminate\Http\RedirectResponse;

class TicketTransitionController extends Controller
{
    public function store(
        TransitionTicketRequest $request,
        Ticket $ticket,
        TransitionTicketStatus $transitionTicketStatus,
        TicketLifecycleWorkflow $ticketLifecycleWorkflow
    ): RedirectResponse {
        $validated = $request->validated();

        $fromStatus = $ticket->status instanceof TicketStatus
            ? $ticket->status
            : TicketStatus::from((string) $ticket->status);
        $toStatus = TicketStatus::from((string) $validated['to_status']);

        $transitioned = $transitionTicketStatus($ticket, $validated['to_status'], $validated);

        try {
            $ticketLifecycleWorkflow->afterTransition($transitioned->refresh(), $fromStatus, $toStatus);
        } catch (DomainException $exception) {
            return back()->withErrors(['ticket' => $exception->domainCode]);
        }

        return back()->with('status', 'ticket-transitioned');
    }
}
