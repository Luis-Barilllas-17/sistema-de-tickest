<x-layouts.app heading="Historial de soluciones">
    <section class="management-page">
        <div class="panel wide management-panel">
            <div class="panel-head block-head management-head">
                <div>
                    <h2>Soluciones aplicadas</h2>
                    <p class="muted">Este modulo muestra solo tickets resueltos o cerrados que fueron asignados a tu cuenta tecnica.</p>
                </div>
            </div>

            <div class="solutions-grid">
                @forelse($tickets as $ticket)
                    @php
                        $solution = $ticket->comments
                            ->where('is_internal', false)
                            ->sortByDesc('created_at')
                            ->first();
                    @endphp
                    <article class="solution-card">
                        <div class="solution-head">
                            <span class="ticket-code">{{ $ticket->code }}</span>
                            <span class="status {{ $ticket->status }}">{{ ucfirst($ticket->status) }}</span>
                        </div>
                        <h3>{{ $ticket->subject }}</h3>
                        <p>{{ $solution?->body ?? 'Sin comentario de solucion registrado.' }}</p>
                        <div class="readonly-user-details">
                            <div><span>Solicitante</span><strong>{{ $ticket->requester->name }}</strong></div>
                            <div><span>Equipo</span><strong>{{ $ticket->equipment?->code ?? 'No aplica' }}</strong></div>
                            <div><span>Categoria</span><strong>{{ $ticket->category }}</strong></div>
                            <div><span>Cierre</span><strong>{{ $ticket->closed_at?->format('d/m/Y H:i') ?? 'Sin fecha' }}</strong></div>
                        </div>
                    </article>
                @empty
                    <div class="empty-state">Aun no tienes soluciones registradas.</div>
                @endforelse
            </div>
        </div>
    </section>
</x-layouts.app>
