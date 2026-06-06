<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CompanyArea;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isUser()) {
            return $this->userDashboard($request);
        }

        if ($user->isTechnician()) {
            return $this->technicianDashboard($request);
        }

        return $this->adminDashboard($request);
    }

    private function adminDashboard(Request $request): View
    {
        $companyId = $request->user()->company_id;
        $allTickets = Ticket::with(['requester', 'assignee', 'equipment'])
            ->where('company_id', $companyId)
            ->get();

        $resolvedTickets = $allTickets->whereIn('status', ['resuelto', 'cerrado'])->filter->closed_at;
        $avgResolution = $resolvedTickets->avg(fn (Ticket $ticket) => $ticket->created_at->diffInHours($ticket->closed_at));

        $areas = $allTickets->pluck('area')
            ->merge(Equipment::where('company_id', $companyId)->pluck('area'))
            ->filter()
            ->unique()
            ->values()
            ->take(8);
        $monthlyStats = collect(range(5, 0))->map(function (int $offset) use ($allTickets): array {
            $month = now()->subMonths($offset);
            $monthTickets = $allTickets->filter(fn (Ticket $ticket) => $ticket->created_at->format('Y-m') === $month->format('Y-m'));

            return [
                'label' => $month->format('m/Y'),
                'total' => $monthTickets->count(),
                'resueltos' => $monthTickets->whereIn('status', ['resuelto', 'cerrado'])->count(),
                'pendientes' => $monthTickets->where('status', 'pendiente_aprobacion')->count(),
            ];
        });

        return view('dashboards.admin', [
            'metrics' => [
                'abiertos' => $allTickets->whereIn('status', ['abierto', 'asignado', 'en_proceso', 'en_espera'])->count(),
                'pendientes' => $allTickets->where('status', 'pendiente_aprobacion')->count(),
                'vencidos' => $allTickets->filter->is_overdue->count(),
                'resueltos' => $allTickets->whereIn('status', ['resuelto', 'cerrado'])->count(),
                'criticos' => $allTickets->whereIn('priority', ['alta', 'critica'])->count(),
                'tecnicos' => User::where('company_id', $companyId)->where('role', 'tecnico')->where('is_active', true)->count(),
                'usuarios' => User::where('company_id', $companyId)->where('role', 'usuario')->where('is_active', true)->count(),
                'inventario' => Equipment::where('company_id', $companyId)->count(),
                'promedio' => $avgResolution ? round($avgResolution, 1).' h' : '0 h',
            ],
            'byStatus' => $allTickets->groupBy('status')->map->count(),
            'byPriority' => $allTickets->groupBy('priority')->map->count(),
            'byArea' => $allTickets->groupBy(fn (Ticket $ticket) => $ticket->area ?: 'Sin area')->map->count()->sortDesc()->take(8),
            'monthlyStats' => $monthlyStats,
            'maxMonthly' => max(1, $monthlyStats->max('total')),
            'areas' => $areas,
            'tickets' => $allTickets->sortByDesc('created_at')->take(20),
            'technicians' => User::where('company_id', $companyId)
                ->where('role', 'tecnico')
                ->where('is_active', true)
                ->withCount(['createdUsers'])
                ->orderBy('name')
                ->take(6)
                ->get(),
            'activity' => AuditLog::with('user')
                ->where('company_id', $companyId)
                ->latest()
                ->take(6)
                ->get(),
        ]);
    }

    private function technicianDashboard(Request $request): View
    {
        $user = $request->user();
        $assigned = Ticket::with(['requester', 'assignee', 'equipment'])
            ->where('company_id', $user->company_id)
            ->where('assignee_id', $user->id)
            ->get();

        return view('dashboards.technician', [
            'metrics' => [
                'asignados' => $assigned->whereNotIn('status', ['resuelto', 'cerrado', 'rechazado'])->count(),
                'en_proceso' => $assigned->where('status', 'en_proceso')->count(),
                'vencidos' => $assigned->filter->is_overdue->count(),
                'resueltos' => $assigned->whereIn('status', ['resuelto', 'cerrado'])->count(),
                'carga' => $assigned->whereIn('status', ['abierto', 'asignado', 'en_proceso', 'en_espera'])->count(),
            ],
            'assignedTickets' => $assigned->sortByDesc('created_at')->take(8),
        ]);
    }

    private function userDashboard(Request $request): View
    {
        $user = $request->user();
        $tickets = Ticket::with(['assignee', 'equipment'])
            ->where('company_id', $user->company_id)
            ->where('requester_id', $user->id)
            ->latest()
            ->get();

        return view('dashboards.user', [
            'metrics' => [
                'creados' => $tickets->count(),
                'abiertos' => $tickets->whereIn('status', ['pendiente_aprobacion', 'abierto', 'asignado', 'en_proceso', 'en_espera'])->count(),
                'resueltos' => $tickets->whereIn('status', ['resuelto', 'cerrado'])->count(),
            ],
            'latestTicket' => $tickets->first(),
            'tickets' => $tickets->take(6),
            'equipment' => Equipment::where('company_id', $user->company_id)
                ->where('status', '!=', 'baja')
                ->where(function ($query) use ($user): void {
                    $query->where('assigned_user_id', $user->id)
                        ->orWhere(function ($legacy) use ($user): void {
                            $legacy->whereNull('assigned_user_id')
                                ->where('assigned_to', $user->name);
                        });
                })
                ->orderBy('code')
                ->get(),
            'areas' => CompanyArea::where('company_id', $user->company_id)
                ->orderBy('name')
                ->get(),
        ]);
    }
}
