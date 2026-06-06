<x-layouts.app heading="Historial">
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
    @endphp

    <section class="user-info-hero">
        <div>
            <span class="eyebrow">Historial</span>
            <h1>Tus solicitudes registradas</h1>
            <p>Consulta el avance, tecnico asignado y detalle de cada ticket que has enviado.</p>
        </div>
        <a class="primary-button" href="{{ route('user.tickets.create') }}">Crear ticket</a>
    </section>

    <section class="user-ticket-grid user-history-grid">
        @forelse($tickets as $ticket)
            <a class="user-ticket-card" href="{{ route('tickets.show', $ticket) }}">
                <div class="ticket-card-head">
                    <span class="ticket-code">{{ $ticket->code }}</span>
                    <span class="status {{ $ticket->status }}">Estado: {{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                </div>
                <h2>{{ $ticket->subject }}</h2>
                <p>{{ $ticket->description }}</p>
                <div class="assigned-line">
                    @if($ticket->assignee)
                        <strong>Tecnico asignado</strong>
                        <span>{{ $ticket->assignee->name }}</span>
                    @else
                        <strong>Tecnico asignado</strong>
                        <span class="loading-tech"><i></i> Pendiente de asignacion</span>
                    @endif
                </div>
                <small>{{ $ticket->equipment?->code ?? 'Sin equipo' }} - {{ $ticket->area }}</small>
            </a>
        @empty
            <div class="panel empty-state">
                Aun no has generado tickets.
                <a class="primary-button" href="{{ route('user.tickets.create') }}">Crear ticket</a>
            </div>
        @endforelse
    </section>
</x-layouts.app>
