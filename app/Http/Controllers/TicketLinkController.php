<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketLinkController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->company_id === $request->user()->company_id, 404);
        abort_if($request->user()->isUser(), 403);

        $data = $request->validate([
            'related_ticket_id' => ['required', 'exists:tickets,id'],
            'type' => ['required', 'in:relacionado,duplicado,bloquea'],
            'notes' => ['nullable', 'string', 'max:240'],
        ], [], [
            'related_ticket_id' => 'ticket relacionado',
            'type' => 'tipo de relacion',
            'notes' => 'nota',
        ]);

        abort_if((int) $data['related_ticket_id'] === $ticket->id, 422);

        $relatedTicket = Ticket::where('company_id', $request->user()->company_id)->findOrFail($data['related_ticket_id']);

        TicketLink::firstOrCreate(
            [
                'ticket_id' => $ticket->id,
                'related_ticket_id' => $relatedTicket->id,
                'type' => $data['type'],
            ],
            [
                'company_id' => $ticket->company_id,
                'created_by_id' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return back()->with('status', 'Ticket relacionado correctamente.');
    }

    public function destroy(Request $request, TicketLink $ticketLink): RedirectResponse
    {
        abort_unless($ticketLink->company_id === $request->user()->company_id, 404);
        abort_if($request->user()->isUser(), 403);

        $ticketLink->delete();

        return back()->with('status', 'Relacion eliminada.');
    }
}
