<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketSurveyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->company_id === $request->user()->company_id, 404);
        abort_unless($request->user()->isUser() && $ticket->requester_id === $request->user()->id, 403);
        abort_unless(in_array($ticket->status, ['resuelto', 'cerrado'], true), 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:800'],
        ], [
            'rating.required' => 'Selecciona una calificacion del servicio.',
            'rating.min' => 'La calificacion debe estar entre 1 y 5.',
            'rating.max' => 'La calificacion debe estar entre 1 y 5.',
        ], [
            'rating' => 'calificacion',
            'comment' => 'comentario',
        ]);

        $ticket->survey()->updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'company_id' => $ticket->company_id,
                'user_id' => $request->user()->id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]
        );

        if ($ticket->status === 'resuelto') {
            $ticket->update([
                'status' => 'cerrado',
                'closed_at' => now(),
                'solution_validated_at' => now(),
                'solution_validated_by' => $request->user()->id,
            ]);

            $ticket->comments()->create([
                'user_id' => $request->user()->id,
                'body' => 'Solucion validada por el usuario. Ticket cerrado automaticamente con calificacion '.$data['rating'].'/5.',
            ]);
        }

        return back()->with('status', 'Gracias. Tu calificacion fue registrada y el ticket quedo cerrado.');
    }
}
