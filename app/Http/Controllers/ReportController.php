<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $tickets = Ticket::with(['requester', 'assignee', 'equipment', 'comments', 'survey'])
            ->where('company_id', $request->user()->company_id)
            ->get();

        $activeStatuses = ['pendiente_aprobacion', 'abierto', 'asignado', 'en_proceso', 'en_espera', 'escalado'];
        $closedStatuses = ['resuelto', 'cerrado'];
        $total = $tickets->count();
        $resolvedTickets = $tickets->whereIn('status', ['resuelto', 'cerrado']);
        $resolved = $resolvedTickets->filter->closed_at;
        $withSla = $resolved->filter(fn (Ticket $ticket) => $ticket->sla_due_at !== null);
        $slaOk = $withSla->filter(fn (Ticket $ticket) => $ticket->closed_at->lessThanOrEqualTo($ticket->sla_due_at))->count();
        $assigned = $tickets->filter(fn (Ticket $ticket) => $ticket->assignee_id !== null);
        $documented = $tickets->filter(fn (Ticket $ticket) => $ticket->comments->isNotEmpty());
        $processed = $tickets->filter(fn (Ticket $ticket) => $ticket->status !== 'pendiente_aprobacion');
        $surveys = $tickets->pluck('survey')->filter();
        $averageResolution = $resolved->avg(fn (Ticket $ticket) => $ticket->created_at->diffInHours($ticket->closed_at));
        $monthly = collect(range(5, 0))->map(function (int $offset) use ($tickets): array {
            $month = now()->subMonths($offset);
            $monthTickets = $tickets->filter(fn (Ticket $ticket) => $ticket->created_at->format('Y-m') === $month->format('Y-m'));

            return [
                'label' => $month->format('m/Y'),
                'total' => $monthTickets->count(),
                'resueltos' => $monthTickets->whereIn('status', ['resuelto', 'cerrado'])->count(),
                'vencidos' => $monthTickets->filter->is_overdue->count(),
            ];
        });

        $technicians = User::where('company_id', $request->user()->company_id)
            ->where('role', 'tecnico')
            ->orderBy('name')
            ->get();

        $performance = $technicians->map(function (User $technician) use ($tickets, $activeStatuses, $closedStatuses): array {
            $assignedTickets = $tickets->where('assignee_id', $technician->id);
            $assignedCount = $assignedTickets->count();
            $resolvedTickets = $assignedTickets->whereIn('status', $closedStatuses);
            $closedResolvedTickets = $resolvedTickets->filter->closed_at;
            $activeCount = $assignedTickets->whereIn('status', $activeStatuses)->count();
            $overdueCount = $assignedTickets->filter->is_overdue->count();
            $resolvedWithSla = $closedResolvedTickets->filter(fn (Ticket $ticket) => $ticket->sla_due_at !== null);
            $resolvedSlaOk = $resolvedWithSla->filter(fn (Ticket $ticket) => $ticket->closed_at->lessThanOrEqualTo($ticket->sla_due_at))->count();
            $resolutionRate = $assignedCount > 0 ? round(($resolvedTickets->count() / $assignedCount) * 100) : 0;
            $slaRate = $resolvedWithSla->count() > 0 ? round(($resolvedSlaOk / $resolvedWithSla->count()) * 100) : 0;
            $overdueHealth = $assignedCount > 0 ? max(0, 100 - round(($overdueCount / $assignedCount) * 100)) : 0;
            $qualityScore = $assignedCount > 0 ? round(($slaRate * .45) + ($resolutionRate * .35) + ($overdueHealth * .2)) : 0;
            $averageHours = $closedResolvedTickets->avg(fn (Ticket $ticket) => $ticket->created_at->diffInHours($ticket->closed_at));
            $averageRating = $assignedTickets->pluck('survey')->filter()->avg('rating');

            return [
                'id' => $technician->id,
                'name' => $technician->name,
                'email' => $technician->email,
                'area' => $technician->area ?: 'Soporte general',
                'active' => $technician->is_active,
                'assigned' => $assignedCount,
                'open' => $activeCount,
                'resolved' => $resolvedTickets->count(),
                'overdue' => $overdueCount,
                'avg' => $averageHours ? round($averageHours, 1).' h' : '0 h',
                'resolution_rate' => $resolutionRate,
                'sla_rate' => $slaRate,
                'quality_score' => $qualityScore,
                'rating' => $averageRating ? round($averageRating, 1) : 0,
            ];
        })->sortByDesc('quality_score')->values();

        return view('reports.index', [
            'metrics' => [
                'total' => $total,
                'activos' => $tickets->whereIn('status', $activeStatuses)->count(),
                'vencidos' => $tickets->filter->is_overdue->count(),
                'resueltos' => $resolvedTickets->count(),
                'promedio' => $averageResolution ? round($averageResolution, 1).' h' : '0 h',
                'sla' => $withSla->count() > 0 ? round(($slaOk / $withSla->count()) * 100) : 0,
                'tecnicos' => $technicians->where('is_active', true)->count(),
                'encuestas' => $surveys->count(),
                'satisfaccion' => $surveys->count() > 0 ? round($surveys->avg('rating'), 1) : 0,
            ],
            'quality' => [
                ['label' => 'Cumplimiento SLA', 'value' => $withSla->count() > 0 ? round(($slaOk / $withSla->count()) * 100) : 0, 'hint' => 'Tickets cerrados dentro del tiempo acordado.'],
                ['label' => 'Trazabilidad', 'value' => $total > 0 ? round(($documented->count() / $total) * 100) : 0, 'hint' => 'Tickets con comentarios o evidencia de seguimiento.'],
                ['label' => 'Asignacion tecnica', 'value' => $total > 0 ? round(($assigned->count() / $total) * 100) : 0, 'hint' => 'Solicitudes con responsable tecnico definido.'],
                ['label' => 'Gestion de aprobacion', 'value' => $total > 0 ? round(($processed->count() / $total) * 100) : 0, 'hint' => 'Solicitudes revisadas por administracion.'],
            ],
            'monthly' => $monthly,
            'maxMonthly' => max(1, $monthly->max('total')),
            'performance' => $performance,
        ]);
    }
}
