<x-layouts.app heading="Panel administrador">
    <section class="metric-grid">
        <article class="metric accent-green"><span>Abiertos</span><strong>{{ $metrics['abiertos'] }}</strong></article>
        <article class="metric accent-red"><span>Vencidos</span><strong>{{ $metrics['vencidos'] }}</strong></article>
        <article class="metric accent-blue"><span>Resueltos</span><strong>{{ $metrics['resueltos'] }}</strong></article>
        <article class="metric accent-amber"><span>Alta prioridad</span><strong>{{ $metrics['criticos'] }}</strong></article>
    </section>

    <section class="content-grid">
        <div class="panel wide">
            <div class="panel-head">
                <h2>Tickets recientes</h2>
                <a href="{{ route('tickets.index') }}">Ver todos</a>
            </div>
            <div class="ticket-list">
                @forelse($tickets as $ticket)
                    <a class="ticket-row admin-ticket-row" href="{{ route('tickets.show', $ticket) }}">
                        <span class="ticket-code">{{ $ticket->code }}</span>
                        <span>
                            <strong>{{ $ticket->subject }}</strong>
                            <small>{{ $ticket->requester->name }} - {{ $ticket->category }}</small>
                        </span>
                        <span class="badge {{ $ticket->priority }}">● Prioridad: {{ $ticket->priority }}</span>
                        <span class="status {{ $ticket->status }}">↻ Estado: {{ str_replace('_', ' ', $ticket->status) }}</span>
                        <span class="assignee-mini">{{ $ticket->assignee?->name ?? 'Sin asignar' }}</span>
                    </a>
                @empty
                    <div class="empty-state">Aun no hay tickets registrados.</div>
                @endforelse
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h2>Actividad</h2>
            </div>
            <div class="activity-list">
                @forelse($activity as $log)
                    <div>
                        <strong>{{ str_replace('_', ' ', $log->action) }}</strong>
                        <small>{{ $log->user?->name ?? 'Sistema' }} - {{ $log->created_at->diffForHumans() }}</small>
                    </div>
                @empty
                    <div class="empty-state">La bitacora se llenara con acciones importantes.</div>
                @endforelse
            </div>
        </div>
    </section>
</x-layouts.app>
