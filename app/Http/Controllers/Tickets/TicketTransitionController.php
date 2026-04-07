<?php

namespace App\Http\Controllers\Tickets;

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
        TransitionTicketStatus $transitionTicketStatus
    ): RedirectResponse {
        $validated = $request->validated();

        $transitionTicketStatus($ticket, $validated['to_status'], $validated);

        return back()->with('status', 'ticket-transitioned');
    }
}
