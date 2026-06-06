<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TechnicianTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function calendar(Request $request): View
    {
        abort_unless($request->user()->isTechnician(), 403);

        return view('technician.calendar', [
            'tickets' => Ticket::with(['requester', 'equipment'])
                ->where('company_id', $request->user()->company_id)
                ->where('assignee_id', $request->user()->id)
                ->whereNotIn('status', ['resuelto', 'cerrado', 'rechazado'])
                ->orderBy('sla_due_at')
                ->get(),
            'tasks' => TechnicianTask::with('ticket')
                ->where('company_id', $request->user()->company_id)
                ->where('technician_id', $request->user()->id)
                ->orderBy('scheduled_at')
                ->get(),
        ]);
    }

    public function storeTask(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isTechnician(), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scheduled_at' => ['required', 'date'],
            'ticket_id' => ['nullable', 'exists:tickets,id'],
        ], [
            'title.required' => 'Escribe el nombre principal de la tarea.',
            'scheduled_at.required' => 'Selecciona la fecha de la tarea.',
        ], [
            'title' => 'nombre principal',
            'description' => 'descripcion',
            'scheduled_at' => 'fecha',
            'ticket_id' => 'ticket',
        ]);

        if (! empty($data['ticket_id'])) {
            abort_unless(Ticket::where('company_id', $request->user()->company_id)->where('assignee_id', $request->user()->id)->whereKey($data['ticket_id'])->exists(), 403);
        }

        TechnicianTask::create([
            ...$data,
            'company_id' => $request->user()->company_id,
            'technician_id' => $request->user()->id,
            'status' => 'pendiente',
        ]);

        return back()->with('status', 'Tarea agregada al calendario.');
    }

    public function updateTask(Request $request, TechnicianTask $task): RedirectResponse
    {
        abort_unless($request->user()->isTechnician(), 403);
        abort_unless($task->company_id === $request->user()->company_id && $task->technician_id === $request->user()->id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:pendiente,realizada,cancelada'],
        ]);

        $task->update($data);

        return back()->with('status', 'Tarea actualizada.');
    }

    public function solutions(Request $request): View
    {
        abort_unless($request->user()->isTechnician(), 403);

        return view('technician.solutions', [
            'tickets' => Ticket::with(['requester', 'equipment', 'comments.user'])
                ->where('company_id', $request->user()->company_id)
                ->where('assignee_id', $request->user()->id)
                ->whereIn('status', ['resuelto', 'cerrado'])
                ->latest('closed_at')
                ->get(),
        ]);
    }
}
