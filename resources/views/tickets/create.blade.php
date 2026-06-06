<x-layouts.app heading="Crear ticket">
    @php
        $requestTypes = [
            'incidente' => ['label' => 'Incidente', 'hint' => 'Algo dejo de funcionar o afecta el trabajo.', 'icon' => '!'],
            'requerimiento' => ['label' => 'Requerimiento', 'hint' => 'Solicitud de equipo, servicio o apoyo.', 'icon' => '+'],
            'acceso' => ['label' => 'Acceso', 'hint' => 'Permisos, cuentas, carpetas o sistemas.', 'icon' => '#'],
            'mantenimiento' => ['label' => 'Mantenimiento', 'hint' => 'Revision preventiva o correctiva.', 'icon' => 'M'],
            'consulta' => ['label' => 'Consulta', 'hint' => 'Pregunta tecnica o aclaracion.', 'icon' => '?'],
            'cambio' => ['label' => 'Cambio', 'hint' => 'Modificacion planificada de servicio.', 'icon' => 'C'],
        ];
        $priorityOptions = [
            'baja' => ['label' => 'Baja', 'hint' => 'No detiene el trabajo.'],
            'media' => ['label' => 'Media', 'hint' => 'Afecta una tarea, pero hay alternativa.'],
            'alta' => ['label' => 'Alta', 'hint' => 'Bloquea trabajo importante.'],
            'critica' => ['label' => 'Critica', 'hint' => 'Servicio detenido o impacto general.'],
        ];
    @endphp

    <section class="ticket-create-hero">
        <div>
            <span class="eyebrow">Solicitud de soporte</span>
            <h1>Cuentanos que necesitas</h1>
            <p>Completa el formulario con datos claros para que el equipo tecnico pueda atenderte sin vueltas.</p>
        </div>
    </section>

    <section class="ticket-create-workspace">
        <div class="panel wide user-form-panel create-ticket-card">
            <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="service-catalog">
                    @foreach($requestTypes as $value => $type)
                        <label class="service-card">
                            <input type="radio" name="request_type" value="{{ $value }}" @checked(old('request_type', 'incidente') === $value)>
                            <span>{{ $type['icon'] }}</span>
                            <strong>{{ $type['label'] }}</strong>
                            <small>{{ $type['hint'] }}</small>
                        </label>
                    @endforeach
                </div>

                <div class="form-grid">
                    <label class="span-2">
                        Asunto
                        <input name="subject" value="{{ old('subject') }}" maxlength="180" placeholder="Ej. No imprime factura, laptop lenta, necesito acceso a carpeta" required>
                    </label>
                    <label>
                        Codigo de equipo
                        <select name="equipment_id">
                            <option value="">No aplica / no lo conozco</option>
                            @forelse($equipment as $item)
                                <option value="{{ $item->id }}" @selected((int) old('equipment_id') === $item->id)>
                                    {{ $item->code }} - {{ $item->name }}
                                </option>
                            @empty
                                <option value="" disabled>No tienes equipos asignados en inventario</option>
                            @endforelse
                        </select>
                        @if(auth()->user()->isUser())
                            <small class="field-hint">Solo aparecen los equipos asignados a tu cuenta.</small>
                        @endif
                    </label>
                    <label>
                        Area
                        <select name="area" required>
                            <option value="">Selecciona tu area</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->name }}" @selected(old('area', auth()->user()->area) === $area->name)>{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Telefono
                        <input name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="Ej. 5555-0000" required>
                    </label>
                    <div class="priority-choice span-2">
                        <span>Criticidad</span>
                        <div>
                            @foreach($priorityOptions as $value => $priority)
                                <label>
                                    <input type="radio" name="priority" value="{{ $value }}" @checked(old('priority', 'media') === $value)>
                                    <strong>{{ $priority['label'] }}</strong>
                                    <small>{{ $priority['hint'] }}</small>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="span-2 template-fields-shell">
                        @foreach($templates as $type => $template)
                            <section class="template-fields" data-template-fields="{{ $type }}">
                                <div class="section-mini-head">
                                    <strong>{{ $template->name }}</strong>
                                    <span>{{ $template->fields->count() }} campos</span>
                                </div>
                                @if($template->description)
                                    <p class="muted">{{ $template->description }}</p>
                                @endif
                                <div class="dynamic-field-grid">
                                    @forelse($template->fields as $field)
                                        <label class="{{ $field->type === 'textarea' ? 'span-2' : '' }}">
                                            {{ $field->label }} @if($field->is_required)<span class="required-mark">*</span>@endif
                                            @if($field->type === 'textarea')
                                                <textarea name="template_fields[{{ $field->id }}]" rows="3" maxlength="1000" placeholder="Completa este dato para soporte">{{ old('template_fields.'.$field->id) }}</textarea>
                                            @elseif($field->type === 'select')
                                                <select name="template_fields[{{ $field->id }}]">
                                                    <option value="">Selecciona una opcion</option>
                                                    @foreach($field->options ?? [] as $option)
                                                        <option value="{{ $option }}" @selected(old('template_fields.'.$field->id) === $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input name="template_fields[{{ $field->id }}]" type="{{ $field->type }}" value="{{ old('template_fields.'.$field->id) }}" maxlength="1000" placeholder="Ej. {{ $field->label }}">
                                            @endif
                                        </label>
                                    @empty
                                        <div class="empty-state">Esta plantilla no tiene campos extra.</div>
                                    @endforelse
                                </div>
                            </section>
                        @endforeach
                    </div>
                    <label class="span-2">
                        Descripcion
                        <textarea name="description" rows="8" minlength="5" placeholder="Describe que ocurre, desde cuando pasa, si hay mensaje de error y que necesitas." required>{{ old('description') }}</textarea>
                    </label>
                    <label class="span-2 file-drop">
                        <span>Imagenes de prueba</span>
                        <input id="ticketImagesInput" name="attachments[]" type="file" accept="image/png,image/jpeg,image/webp,image/gif" multiple>
                        <small>Opcional: capturas o fotos del problema. Maximo 5 imagenes, 4 MB cada una.</small>
                    </label>
                </div>
                <div class="attachment-preview-grid" id="ticketImagesPreview" aria-live="polite"></div>
                <div class="form-actions">
                    <button class="primary-button" type="submit">Enviar ticket</button>
                </div>
            </form>
        </div>
        @unless(auth()->user()->isUser())
            <aside class="ticket-create-side">
                <div class="create-side-card side-status">
                    <span>Estado inicial</span>
                    <strong>Pendiente de aprobacion</strong>
                    <small>El administrador revisara la solicitud antes de enviarla a la cola tecnica.</small>
                </div>
                <div class="create-side-card">
                    <span>Evidencia</span>
                    <strong>Capturas, fotos o errores</strong>
                    <small>Las imagenes quedan guardadas dentro del ticket para que el tecnico las vea al abrirlo.</small>
                </div>
                <div class="create-side-card side-flow">
                    <span>Flujo</span>
                    <strong>Crear - aprobar - asignar - resolver</strong>
                </div>
                <div class="create-side-card">
                    <span>Datos utiles</span>
                    <strong>Equipo, area y criticidad</strong>
                    <small>Con esos campos se puede priorizar mejor la cola y preparar reglas automaticas de asignacion.</small>
                </div>
            </aside>
        @endunless
    </section>

    <script>
        const ticketImagesInput = document.getElementById('ticketImagesInput');
        const ticketImagesPreview = document.getElementById('ticketImagesPreview');

        ticketImagesInput?.addEventListener('change', () => {
            ticketImagesPreview.innerHTML = '';
            Array.from(ticketImagesInput.files || []).slice(0, 5).forEach((file) => {
                if (! file.type.startsWith('image/')) {
                    return;
                }

                const item = document.createElement('div');
                item.className = 'attachment-preview';

                const image = document.createElement('img');
                image.src = URL.createObjectURL(file);
                image.alt = file.name;
                image.onload = () => URL.revokeObjectURL(image.src);

                const label = document.createElement('span');
                label.textContent = file.name;

                item.append(image, label);
                ticketImagesPreview.append(item);
            });
        });

        const requestTypeInputs = document.querySelectorAll('input[name="request_type"]');
        const templateSections = document.querySelectorAll('[data-template-fields]');

        function syncTemplateFields() {
            const selected = document.querySelector('input[name="request_type"]:checked')?.value;
            templateSections.forEach((section) => {
                section.hidden = section.dataset.templateFields !== selected;
            });
        }

        requestTypeInputs.forEach((input) => input.addEventListener('change', syncTemplateFields));
        syncTemplateFields();
    </script>
</x-layouts.app>
