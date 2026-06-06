<x-layouts.app heading="Plantillas">
    @php
        $typeLabels = [
            'incidente' => 'Incidente',
            'requerimiento' => 'Requerimiento',
            'acceso' => 'Acceso',
            'mantenimiento' => 'Mantenimiento',
            'consulta' => 'Consulta',
            'cambio' => 'Cambio',
        ];
        $fieldLabels = [
            'text' => 'Texto corto',
            'textarea' => 'Texto largo',
            'select' => 'Lista',
            'number' => 'Numero',
            'date' => 'Fecha',
        ];
    @endphp

    <section class="templates-page">
        <div class="ticket-workbench-head">
            <div>
                <span class="eyebrow">Formularios configurables</span>
                <h2>Plantillas por tipo de solicitud</h2>
                <p>Define campos propios para cada tipo. El usuario vera estos campos al crear el ticket.</p>
            </div>
        </div>

        <div class="templates-grid">
            @foreach($templates as $template)
                <article class="panel template-card">
                    <form method="POST" action="{{ route('templates.update', $template) }}" class="template-main-form">
                        @csrf
                        @method('PATCH')
                        <div class="template-card-head">
                            <span>{{ $typeLabels[$template->request_type] ?? ucfirst($template->request_type) }}</span>
                            <label class="toggle-line">
                                <input type="checkbox" name="is_active" value="1" @checked($template->is_active)>
                                Activa
                            </label>
                        </div>
                        <label>Nombre <input name="name" value="{{ old('name', $template->name) }}" maxlength="120" required></label>
                        <label>Descripcion <textarea name="description" rows="2" maxlength="800">{{ old('description', $template->description) }}</textarea></label>
                        <button class="secondary-button" type="submit">Guardar plantilla</button>
                    </form>

                    <div class="template-fields-list">
                        @forelse($template->fields as $field)
                            <form method="POST" action="{{ route('templates.fields.update', $field) }}" class="template-field-row">
                                @csrf
                                @method('PATCH')
                                <input name="label" value="{{ $field->label }}" maxlength="120" required>
                                <select name="type">
                                    @foreach($fieldLabels as $type => $label)
                                        <option value="{{ $type }}" @selected($field->type === $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <textarea name="options" rows="2" placeholder="Opciones separadas por linea">{{ implode("\n", $field->options ?? []) }}</textarea>
                                <input name="sort_order" type="number" min="0" max="999" value="{{ $field->sort_order }}">
                                <label class="check-row"><input type="checkbox" name="is_required" value="1" @checked($field->is_required)> Obligatorio</label>
                                <button class="secondary-button" type="submit">Actualizar</button>
                            </form>
                            <form method="POST" action="{{ route('templates.fields.destroy', $field) }}">
                                @csrf
                                @method('DELETE')
                                <button class="danger-button subtle-danger" type="submit">Eliminar {{ $field->label }}</button>
                            </form>
                        @empty
                            <div class="empty-state">No hay campos configurados.</div>
                        @endforelse
                    </div>

                    <form method="POST" action="{{ route('templates.fields.store', $template) }}" class="template-add-field">
                        @csrf
                        <h3>Agregar campo</h3>
                        <div class="form-grid">
                            <label>Etiqueta <input name="label" maxlength="120" placeholder="Ej. Sistema afectado" required></label>
                            <label>
                                Tipo
                                <select name="type">
                                    @foreach($fieldLabels as $type => $label)
                                        <option value="{{ $type }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="span-2">Opciones para lista <textarea name="options" rows="3" placeholder="Una opcion por linea"></textarea></label>
                            <label>Orden <input name="sort_order" type="number" min="0" max="999" placeholder="10"></label>
                            <label class="check-row"><input type="checkbox" name="is_required" value="1"> Obligatorio</label>
                        </div>
                        <button class="primary-button full" type="submit">Agregar campo</button>
                    </form>
                </article>
            @endforeach
        </div>
    </section>
</x-layouts.app>
