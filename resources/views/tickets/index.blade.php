<x-layouts.app heading="{{ auth()->user()->isTechnician() ? 'Mis ticket' : 'Tickets' }}">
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

    <section class="ticket-workbench">
        <div class="ticket-workbench-head">
            <div>
                <span class="eyebrow">{{ auth()->user()->isTechnician() ? 'Cola tecnica' : 'Mesa de ayuda' }}</span>
                <h2>{{ auth()->user()->isTechnician() ? 'Trabajo activo' : 'Control de solicitudes' }}</h2>
                <p>Prioriza por SLA, estado, area y responsable sin mezclar informacion de otras empresas.</p>
            </div>
            @if(auth()->user()->isTechnician())
                <a class="primary-button" href="{{ route('tickets.create') }}">Crear ticket</a>
            @endif
        </div>

        <div class="queue-metric-strip">
            <a href="{{ route('tickets.index') }}" class="queue-metric is-total">
                <span>Total visible</span>
                <strong>{{ $queueMetrics['total'] }}</strong>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'pendiente_aprobacion']) }}" class="queue-metric is-pending">
                <span>Pendientes</span>
                <strong>{{ $queueMetrics['pendientes'] }}</strong>
            </a>
            <a href="{{ route('tickets.index', ['status' => 'asignado']) }}" class="queue-metric is-assigned">
                <span>Asignados</span>
                <strong>{{ $queueMetrics['asignados'] }}</strong>
            </a>
            <div class="queue-metric is-overdue">
                <span>Vencidos SLA</span>
                <strong>{{ $queueMetrics['vencidos'] }}</strong>
            </div>
            <a href="{{ route('tickets.index', ['status' => 'resuelto']) }}" class="queue-metric is-solved">
                <span>Resueltos</span>
                <strong>{{ $queueMetrics['resueltos'] }}</strong>
            </a>
        </div>

        <form class="filters polished-filters ticket-search-panel" method="GET">
            <input name="q" placeholder="Buscar codigo o asunto" value="{{ request('q') }}">
            @if(auth()->user()->isTechnician())
                <select name="scope">
                    <option value="">Mi cola completa</option>
                    <option value="mine" @selected(request('scope') === 'mine')>Mis ticket</option>
                    <option value="unassigned" @selected(request('scope') === 'unassigned')>Nuevos sin asignar</option>
                </select>
            @endif
            <select name="status">
                <option value="">Todos los estados</option>
                @foreach($statusLabels as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>Estado: {{ $label }}</option>
                @endforeach
            </select>
            <select name="area">
                <option value="">Todas las areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->name }}" @selected(request('area') === $area->name)>Area: {{ $area->name }}</option>
                @endforeach
            </select>
            <select name="priority">
                <option value="">Todas las prioridades</option>
                @foreach($priorityLabels as $priority => $label)
                    <option value="{{ $priority }}" @selected(request('priority') === $priority)>Prioridad: {{ $label }}</option>
                @endforeach
            </select>
            <button class="secondary-button" type="submit">Filtrar</button>
        </form>

        <section class="saved-filter-bar">
            <form method="GET" action="{{ route('tickets.index') }}">
                <select name="saved_filter">
                    <option value="">Aplicar filtro guardado</option>
                    @foreach($savedFilters as $filter)
                        <option value="{{ $filter->id }}">{{ $filter->name }}</option>
                    @endforeach
                </select>
                <button class="secondary-button" type="submit">Aplicar</button>
            </form>
            <form method="POST" action="{{ route('saved-filters.store') }}">
                @csrf
                <input type="hidden" name="context" value="tickets">
                @foreach(['q', 'scope', 'status', 'area', 'priority'] as $filterKey)
                    <input type="hidden" name="filters[{{ $filterKey }}]" value="{{ request($filterKey) }}">
                @endforeach
                <input name="name" maxlength="100" placeholder="Nombre del filtro">
                <button class="primary-button" type="submit">Guardar filtro</button>
            </form>
        </section>

        @if($savedFilters->isNotEmpty())
            <div class="saved-filter-chips">
                @foreach($savedFilters as $filter)
                    <form method="POST" action="{{ route('saved-filters.destroy', $filter) }}">
                        @csrf
                        @method('DELETE')
                        <span>{{ $filter->name }}</span>
                        <button type="submit" aria-label="Eliminar filtro {{ $filter->name }}">x</button>
                    </form>
                @endforeach
            </div>
        @endif
    </section>

    <section class="panel ticket-list-panel">
        <div class="panel-head block-head">
            <div>
                <h2>Tickets encontrados</h2>
                <p class="muted">La lista mantiene el filtro actual y solo muestra solicitudes visibles para tu rol.</p>
            </div>
        </div>
        <div class="ticket-list polished-list">
            @forelse($tickets as $ticket)
                <a class="ticket-row admin-ticket-row" href="{{ route('tickets.show', $ticket) }}">
                    <span class="ticket-code">{{ $ticket->code }}</span>
                    <span>
                        <strong>{{ $ticket->subject }}</strong>
                        <small>{{ $ticket->requester->name }} - {{ $ticket->category }} - {{ $ticket->equipment?->code ?? 'sin equipo' }}</small>
                    </span>
                    <span class="badge {{ $ticket->priority }}">Prioridad: {{ $priorityLabels[$ticket->priority] ?? $ticket->priority }}</span>
                    <span class="status {{ $ticket->status }}">Estado: {{ $statusLabels[$ticket->status] ?? $ticket->status }}</span>
                    <span class="assignee-mini">{{ $ticket->assignee?->name ?? 'Sin asignar' }}</span>
                </a>
            @empty
                <div class="empty-state">No se encontraron tickets con esos filtros.</div>
            @endforelse
        </div>
    </section>

    {{ $tickets->links() }}
</x-layouts.app>
