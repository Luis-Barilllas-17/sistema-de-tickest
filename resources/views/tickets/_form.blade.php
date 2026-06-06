@csrf
<div class="form-grid">
    <label class="span-2">
        Asunto
        <input name="subject" value="{{ old('subject', $ticket->subject ?? '') }}" required>
    </label>
    <label>
        Categoria
        <select name="category" required>
            @foreach(['Incidente','Requerimiento','Acceso','Mantenimiento','Consulta','Cambio','Soporte general','Hardware','Software','Redes','Seguridad'] as $category)
                <option value="{{ $category }}" @selected(old('category', $ticket->category ?? '') === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Tipo de solicitud
        <select name="request_type" required>
            @foreach(['incidente','requerimiento','acceso','mantenimiento','consulta','cambio'] as $type)
                <option value="{{ $type }}" @selected(old('request_type', $ticket->request_type ?? 'incidente') === $type)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Prioridad
        <select name="priority" required>
            @foreach(['baja','media','alta','critica'] as $priority)
                <option value="{{ $priority }}" @selected(old('priority', $ticket->priority ?? 'media') === $priority)>Prioridad: {{ $priority }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Equipo
        <select name="equipment_id">
            <option value="">No aplica</option>
            @foreach($equipment as $item)
                <option value="{{ $item->id }}" @selected((int) old('equipment_id', $ticket->equipment_id ?? 0) === $item->id)>{{ $item->code }} - {{ $item->name }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Area
        <select name="area">
            <option value="">Sin area</option>
            @foreach($areas ?? [] as $area)
                <option value="{{ $area->name }}" @selected(old('area', $ticket->area ?? '') === $area->name)>{{ $area->name }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Telefono
        <input name="phone" value="{{ old('phone', $ticket->phone ?? '') }}">
    </label>
    @if(! auth()->user()->isUser())
        <label>
            Tecnico responsable
            <select name="assignee_id">
                <option value="">Sin asignar</option>
                @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" @selected((int) old('assignee_id', $ticket->assignee_id ?? 0) === $agent->id)>{{ $agent->name }}</option>
                @endforeach
            </select>
        </label>
        @isset($ticket)
            <label>
                Estado
                <select name="status">
                    @foreach(auth()->user()->isAdmin() ? ['pendiente_aprobacion','abierto','asignado','en_proceso','en_espera','escalado','resuelto','cerrado','rechazado'] : ['abierto','asignado','en_proceso','en_espera','escalado','resuelto','cerrado'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $ticket->status) === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </label>
        @endisset
    @endif
    <label class="span-2">
        Descripcion
        <textarea name="description" rows="7" required>{{ old('description', $ticket->description ?? '') }}</textarea>
    </label>
</div>
