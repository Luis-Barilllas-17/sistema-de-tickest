<x-layouts.app heading="Aprobaciones">
    <section class="approval-page">
        <div class="ticket-workbench-head approval-hero">
            <div>
                <span class="eyebrow">Bandeja dedicada</span>
                <h2>Tickets pendientes de aprobacion</h2>
                <p>Revisa solicitudes antes de enviarlas a la cola tecnica. Cada accion queda documentada en el historial.</p>
            </div>
            <div class="approval-hero-stats">
                <strong class="approval-count">{{ $tickets->total() }}</strong>
                <span>en revision</span>
            </div>
        </div>

        <section class="approval-grid">
            @forelse($tickets as $ticket)
                <article class="panel approval-card">
                    <div class="approval-card-head">
                        <div>
                            <span class="ticket-code">{{ $ticket->code }}</span>
                            <small>{{ $ticket->created_at->format('d/m/Y H:i') }}</small>
                        </div>
                        <span class="badge {{ $ticket->priority }}">Prioridad: {{ ucfirst($ticket->priority) }}</span>
                    </div>
                    <div class="approval-title-block">
                        <h3>{{ $ticket->subject }}</h3>
                        <p>{{ $ticket->description }}</p>
                    </div>

                    <div class="approval-meta">
                        <div><span>Solicitante</span><strong>{{ $ticket->requester->name }}</strong></div>
                        <div><span>Area</span><strong>{{ $ticket->area ?? 'Sin area' }}</strong></div>
                        <div><span>Equipo</span><strong>{{ $ticket->equipment?->code ?? 'No aplica' }}</strong></div>
                        <div><span>Tipo</span><strong>{{ ucfirst($ticket->request_type) }}</strong></div>
                    </div>

                    @if($ticket->dynamicValues->isNotEmpty())
                        <div class="dynamic-values-list">
                            @foreach($ticket->dynamicValues as $value)
                                <div><span>{{ $value->field->label }}</span><strong>{{ $value->value }}</strong></div>
                            @endforeach
                        </div>
                    @endif

                    <div class="approval-actions">
                        <form method="POST" action="{{ route('tickets.approve', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <button class="primary-button full" type="submit">Aprobar</button>
                        </form>
                        <form method="POST" action="{{ route('tickets.reject', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <textarea name="reason" rows="2" minlength="5" maxlength="500" placeholder="Motivo si se rechaza" required></textarea>
                            <button class="danger-button full" type="submit">Rechazar</button>
                        </form>
                        <a class="secondary-button full" href="{{ route('tickets.show', $ticket) }}">Ver detalle</a>
                    </div>
                </article>
            @empty
                <div class="panel empty-state">No hay tickets pendientes de aprobacion.</div>
            @endforelse
        </section>

        {{ $tickets->links() }}
    </section>
</x-layouts.app>
