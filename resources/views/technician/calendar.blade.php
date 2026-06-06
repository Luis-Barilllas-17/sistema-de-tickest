<x-layouts.app heading="Calendario de atencion">
    @php
        $statusLabels = [
            'pendiente_aprobacion' => 'Pendiente de aprobacion',
            'abierto' => 'Abierto',
            'asignado' => 'Asignado',
            'en_proceso' => 'En proceso',
            'en_espera' => 'En espera',
            'escalado' => 'Escalado',
        ];
        $overdueCount = $tickets->filter->is_overdue->count();
        $todayCount = $tickets->filter(fn ($ticket) => $ticket->sla_due_at?->isToday())->count();
        $weekCount = $tickets->filter(fn ($ticket) => $ticket->sla_due_at?->between(now()->startOfDay(), now()->addDays(7)->endOfDay()))->count();
    @endphp

    <section class="calendar-hero">
        <div>
            <span class="eyebrow">Agenda tecnica</span>
            <h2>Ruta de atencion</h2>
            <p>Tickets activos ordenados por vencimiento SLA para que atiendas primero lo mas urgente.</p>
        </div>
        <button class="primary-button" type="button" data-open-modal="taskCreateModal">Agregar tarea</button>
        <div class="calendar-stat-grid">
            <div><span>Hoy</span><strong>{{ $todayCount }}</strong></div>
            <div><span>Semana</span><strong>{{ $weekCount }}</strong></div>
            <div><span>Vencidos</span><strong>{{ $overdueCount }}</strong></div>
        </div>
    </section>

    <section class="management-page calendar-page">
        <div class="panel wide management-panel calendar-panel">
            <div class="panel-head block-head management-head calendar-head">
                <div>
                    <h2>Agenda de tickets asignados</h2>
                    <p class="muted">Cada tarjeta abre el detalle completo del ticket.</p>
                </div>
            </div>

            <div class="calendar-section-head">
                <h3>Tareas programadas</h3>
                <p class="muted">Servicios de mantenimiento, visitas o revisiones que agregaste al calendario.</p>
            </div>

            <div class="task-board">
                @forelse($tasks as $task)
                    <article class="task-card {{ $task->status }}">
                        <div class="calendar-date">
                            <strong>{{ $task->scheduled_at->format('d') }}</strong>
                            <span>{{ $task->scheduled_at->format('M') }}</span>
                        </div>
                        <div>
                            <h3>{{ $task->title }}</h3>
                            <p>{{ $task->description ?: 'Sin descripcion adicional.' }}</p>
                            <small>{{ $task->scheduled_at->format('d/m/Y H:i') }} @if($task->ticket) - {{ $task->ticket->code }} @endif</small>
                        </div>
                        <form method="POST" action="{{ route('technician.tasks.update', $task) }}">
                            @csrf
                            @method('PATCH')
                            <select name="status">
                                <option value="pendiente" @selected($task->status === 'pendiente')>Pendiente</option>
                                <option value="realizada" @selected($task->status === 'realizada')>Realizada</option>
                                <option value="cancelada" @selected($task->status === 'cancelada')>Cancelada</option>
                            </select>
                            <button class="secondary-button" type="submit">Guardar</button>
                        </form>
                    </article>
                @empty
                    <div class="empty-state">Aun no agregaste tareas manuales.</div>
                @endforelse
            </div>

            <div class="calendar-section-head">
                <h3>Tickets por SLA</h3>
                <p class="muted">Solicitudes asignadas que siguen abiertas.</p>
            </div>

            <div class="calendar-board">
                @forelse($tickets as $ticket)
                    <a class="calendar-card {{ $ticket->is_overdue ? 'overdue' : '' }}" href="{{ route('tickets.show', $ticket) }}">
                        <span class="calendar-priority-line {{ $ticket->priority }}"></span>
                        <div class="calendar-date">
                            <strong>{{ $ticket->sla_due_at?->format('d') ?? '--' }}</strong>
                            <span>{{ $ticket->sla_due_at?->format('M') ?? 'Sin SLA' }}</span>
                        </div>
                        <div class="calendar-info">
                            <span class="ticket-code">{{ $ticket->code }}</span>
                            <h3>{{ $ticket->subject }}</h3>
                            <p>{{ $ticket->requester->name }} - {{ $ticket->area ?? 'Sin area' }} - {{ $ticket->equipment?->code ?? 'sin equipo' }}</p>
                            <div class="calendar-progress">
                                <i class="{{ in_array($ticket->status, ['asignado', 'en_proceso', 'en_espera', 'escalado'], true) ? 'done' : '' }}"></i>
                                <i class="{{ in_array($ticket->status, ['en_proceso', 'en_espera', 'escalado'], true) ? 'done' : '' }}"></i>
                                <i class="{{ in_array($ticket->status, ['en_espera', 'escalado'], true) ? 'done' : '' }}"></i>
                            </div>
                        </div>
                        <div class="calendar-meta">
                            <span class="badge {{ $ticket->priority }}">Prioridad: {{ $ticket->priority }}</span>
                            <span class="status {{ $ticket->status }}">{{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                            <small>{{ $ticket->sla_due_at ? $ticket->sla_due_at->format('H:i') : 'Sin hora' }}</small>
                        </div>
                    </a>
                @empty
                    <div class="empty-state">No tienes tickets programados o pendientes de atencion.</div>
                @endforelse
            </div>
        </div>
    </section>

    <dialog class="app-modal" id="taskCreateModal">
        <form class="modal-card" method="POST" action="{{ route('technician.tasks.store') }}">
            @csrf
            <div class="modal-head">
                <div>
                    <h2>Agregar tarea al calendario</h2>
                    <p>Programa mantenimientos, revisiones o actividades de soporte.</p>
                </div>
                <button class="icon-close" type="button" data-close-modal="taskCreateModal" aria-label="Cerrar">x</button>
            </div>
            <div class="form-grid">
                <label>Nombre principal <input name="title" maxlength="140" placeholder="Ej. Mantenimiento de impresora" required></label>
                <label>Fecha <input name="scheduled_at" type="datetime-local" required></label>
                <label class="span-2">Ticket relacionado
                    <select name="ticket_id">
                        <option value="">Sin ticket relacionado</option>
                        @foreach($tickets as $ticket)
                            <option value="{{ $ticket->id }}">{{ $ticket->code }} - {{ $ticket->subject }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="span-2">Descripcion <textarea name="description" rows="4" maxlength="1000" placeholder="Describe que se realizara"></textarea></label>
            </div>
            <div class="modal-actions">
                <button class="secondary-button" type="button" data-close-modal="taskCreateModal">Cancelar</button>
                <button class="primary-button" type="submit">Agregar al calendario</button>
            </div>
        </form>
    </dialog>

    <script>
        document.querySelectorAll('[data-open-modal]').forEach((button) => {
            button.addEventListener('click', () => document.getElementById(button.dataset.openModal)?.showModal());
        });
        document.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => document.getElementById(button.dataset.closeModal)?.close());
        });
    </script>
</x-layouts.app>
