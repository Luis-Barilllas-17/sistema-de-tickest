<x-layouts.app heading="Panel informativo">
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
        $openTickets = $tickets->whereIn('status', ['pendiente_aprobacion', 'abierto', 'asignado', 'en_proceso', 'en_espera']);
    @endphp

    <section class="user-dashboard-hero">
        <div>
            <span class="eyebrow">Panel informativo</span>
            <h1>Hola, {{ auth()->user()->name }}</h1>
            <p>Este es el resumen de tus solicitudes y del seguimiento que soporte esta realizando.</p>
        </div>
        <a class="primary-button" href="{{ route('user.tickets.create') }}">Crear ticket</a>
    </section>

    <section class="user-dashboard-metrics">
        <article class="metric-card blue">
            <span>Total creados</span>
            <strong>{{ $metrics['creados'] }}</strong>
        </article>
        <article class="metric-card amber">
            <span>En seguimiento</span>
            <strong>{{ $metrics['abiertos'] }}</strong>
        </article>
        <article class="metric-card green">
            <span>Resueltos</span>
            <strong>{{ $metrics['resueltos'] }}</strong>
        </article>
    </section>

    <section class="user-dashboard-layout">
        <article class="panel user-feature-card">
            <div class="panel-head block-head">
                <div>
                    <h2>Ultimo movimiento</h2>
                    <p class="muted">El ticket mas reciente de tu historial.</p>
                </div>
            </div>

            @if($latestTicket)
                <div class="latest-ticket-focus">
                    <div>
                        <span class="ticket-code">{{ $latestTicket->code }}</span>
                        <h3>{{ $latestTicket->subject }}</h3>
                        <p>{{ $latestTicket->description }}</p>
                    </div>
                    <div class="status-ribbon {{ $latestTicket->status }}">
                        <span>Estado</span>
                        <strong>{{ $statusLabels[$latestTicket->status] ?? $latestTicket->status }}</strong>
                    </div>
                </div>

                <div class="user-summary-list">
                    <div><span>Area</span><strong>{{ $latestTicket->area ?? 'Sin area' }}</strong></div>
                    <div><span>Equipo</span><strong>{{ $latestTicket->equipment?->code ?? 'No aplica' }}</strong></div>
                    <div>
                        <span>Tecnico asignado</span>
                        @if($latestTicket->assignee)
                            <strong>{{ $latestTicket->assignee->name }}</strong>
                        @else
                            <strong class="loading-tech"><i></i> Pendiente</strong>
                        @endif
                    </div>
                </div>

                <a class="secondary-button full" href="{{ route('tickets.show', $latestTicket) }}">Ver detalle</a>
            @else
                <div class="empty-state">Todavia no has creado tickets.</div>
            @endif
        </article>

        <article class="panel user-feature-card">
            <div class="panel-head block-head">
                <div>
                    <h2>Solicitudes activas</h2>
                    <p class="muted">Casos que aun necesitan seguimiento.</p>
                </div>
            </div>

            <div class="user-ticket-list refined-list">
                @forelse($openTickets as $ticket)
                    <a href="{{ route('tickets.show', $ticket) }}">
                        <span class="ticket-code">{{ $ticket->code }}</span>
                        <strong>{{ $ticket->subject }}</strong>
                        <small>{{ $ticket->area }} - {{ $statusLabels[$ticket->status] ?? $ticket->status }}</small>
                    </a>
                @empty
                    <div class="empty-state">No tienes tickets activos ahora mismo.</div>
                @endforelse
            </div>
        </article>

    </section>
</x-layouts.app>
