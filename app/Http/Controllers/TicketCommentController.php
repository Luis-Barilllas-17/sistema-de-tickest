<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\AuditsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    use AuditsActivity;

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->company_id === $request->user()->company_id, 404);
        abort_if($request->user()->isUser() && $ticket->requester_id !== $request->user()->id, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:3'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_internal' => ! $request->user()->isUser() && $request->boolean('is_internal'),
        ]);

        $this->audit($request, 'ticket_commented', $ticket);

        return back()->with('status', 'Comentario agregado.');
    }
}
