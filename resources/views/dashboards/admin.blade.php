<x-layouts.app heading="Dashboard general">
    @php
        $statusLabels = [
            'pendiente_aprobacion' => 'Pendiente de aprobacion',
            'abierto' => 'Abierto',
            'asignado' => 'Asignado',
            'en_proceso' => 'En proceso',
            'en_espera' => 'En espera',
            'escalado' => 'Escalado',
            'resuelto' => 'Resuelto',
            'cerrado' => 'Cerrado',
            'rechazado' => 'Rechazado',
        ];
        $priorityLabels = ['baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta', 'critica' => 'Critica'];
    @endphp

    <section class="metric-grid role-metrics admin-dashboard-metrics">
        <article class="metric accent-green"><span>Abiertos</span><strong>{{ $metrics['abiertos'] }}</strong></article>
        <article class="metric accent-amber"><span>Pendientes de aprobacion</span><strong>{{ $metrics['pendientes'] }}</strong></article>
        <article class="metric accent-red"><span>Vencidos SLA</span><strong>{{ $metrics['vencidos'] }}</strong></article>
        <article class="metric accent-blue"><span>Resueltos</span><strong>{{ $metrics['resueltos'] }}</strong></article>
        <article class="metric accent-green"><span>Tecnicos activos</span><strong>{{ $metrics['tecnicos'] }}</strong></article>
        <article class="metric accent-blue"><span>Usuarios activos</span><strong>{{ $metrics['usuarios'] }}</strong></article>
        <article class="metric accent-amber"><span>Inventario</span><strong>{{ $metrics['inventario'] }}</strong></article>
        <article class="metric accent-red"><span>Prom. resolucion</span><strong>{{ $metrics['promedio'] }}</strong></article>
    </section>

    <section class="panel dashboard-graph-panel">
        <div class="panel-head block-head">
            <div>
                <h2>Grafica real de tickets</h2>
                <p class="muted">Datos generados desde los tickets de {{ auth()->user()->company?->trade_name ?? auth()->user()->company?->name }}.</p>
            </div>
        </div>
        <div class="dashboard-bar-chart">
            @foreach($monthlyStats as $month)
                <div class="dashboard-bar-column">
                    <div class="dashboard-bar-stack">
                        <i class="total" style="--bar: {{ round(($month['total'] / $maxMonthly) * 100) }}%"></i>
                        <i class="solved" style="--bar: {{ round(($month['resueltos'] / $maxMonthly) * 100) }}%"></i>
                        <i class="pending" style="--bar: {{ round(($month['pendientes'] / $maxMonthly) * 100) }}%"></i>
                    </div>
                    <strong>{{ $month['label'] }}</strong>
                    <small>{{ $month['total'] }} creados</small>
                </div>
            @endforeach
        </div>
        <div class="chart-legend">
            <span><i class="total"></i>Creados</span>
            <span><i class="resolved"></i>Resueltos</span>
            <span><i class="overdue"></i>Pendientes aprobacion</span>
        </div>
    </section>

    <section class="dashboard-table-grid">
        <article class="panel wide">
            <div class="panel-head">
                <h2>Tickets recientes</h2>
                <a href="{{ route('tickets.index') }}">Ver todos</a>
            </div>
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Codigo</th>
                            <th>Asunto</th>
                            <th>Area</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th>Tecnico</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tickets as $ticket)
                            <tr>
                                <td><a class="ticket-code" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->code }}</a></td>
                                <td>
                                    <strong>{{ $ticket->subject }}</strong>
                                    <small>{{ $ticket->requester->name }} - {{ $ticket->equipment?->code ?? 'sin equipo' }}</small>
                                </td>
                                <td>{{ $ticket->area ?? 'Sin area' }}</td>
                                <td><span class="badge {{ $ticket->priority }}">{{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</span></td>
                                <td><span class="status {{ $ticket->status }}">{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span></td>
                                <td>{{ $ticket->assignee?->name ?? 'Sin asignar' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Aun no hay tickets registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <div class="panel-head block-head">
                <div>
                    <h2>Estado general</h2>
                    <p class="muted">Distribucion viva de la mesa de ayuda.</p>
                </div>
            </div>
            <div class="status-bars">
                @foreach($statusLabels as $status => $label)
                    <div>
                        <span>{{ $label }}</span>
                        <strong>{{ $byStatus[$status] ?? 0 }}</strong>
                        <i style="--bar: {{ min(100, (($byStatus[$status] ?? 0) * 12) + 8) }}%"></i>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="panel">
            <div class="panel-head block-head">
                <div>
                    <h2>Tickets por area</h2>
                    <p class="muted">Pulsa un area para filtrar tickets.</p>
                </div>
            </div>
            <div class="area-report-list">
                @forelse($byArea as $area => $total)
                    <a href="{{ route('tickets.index', ['area' => $area]) }}">
                        <span>{{ $area }}</span>
                        <strong>{{ $total }}</strong>
                    </a>
                @empty
                    <div class="empty-state">Sin areas con tickets.</div>
                @endforelse
            </div>
        </article>

    </section>
</x-layouts.app>
