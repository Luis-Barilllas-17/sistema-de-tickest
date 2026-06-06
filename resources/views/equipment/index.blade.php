<x-layouts.app heading="Inventario">
    <section class="management-page">
        <div class="panel wide management-panel">
            <div class="panel-head block-head management-head">
                <div>
                    <h2>Equipos registrados</h2>
                    <p class="muted">Computadoras, impresoras, routers, perifericos, licencias y otros activos de la empresa.</p>
                </div>
                @if($canManageInventory)
                    <div class="button-row">
                        <button class="secondary-button" type="button" data-open-modal="equipmentImportModal">Importar CSV</button>
                        <button class="primary-button" type="button" data-open-modal="equipmentCreateModal">Agregar equipo</button>
                    </div>
                @endif
            </div>

            <div class="inventory-grid inventory-showcase">
                @forelse($equipment as $item)
                    <article class="inventory-card">
                        <div class="inventory-icon">{{ strtoupper(substr($item->type, 0, 2)) }}</div>
                        <span class="ticket-code">{{ $item->code }}</span>
                        <strong>{{ $item->name }}</strong>
                        <small>{{ $item->type }} - {{ $item->area ?? 'Sin area' }}</small>
                        <small class="inventory-assigned">Asignado a: {{ $item->assignedUser?->name ?? $item->assigned_to ?? 'Sin asignar' }}</small>
                        <em>{{ $item->status }}</em>
                        @if($canManageInventory)
                            <button class="secondary-button full" type="button" data-open-modal="equipmentEdit{{ $item->id }}">Modificar</button>
                        @else
                            <form method="POST" action="{{ route('equipment.report', $item) }}">
                                @csrf
                                <button class="primary-button full" type="submit">Reportar</button>
                            </form>
                        @endif
                    </article>
                    @if($canManageInventory)
                        <dialog class="app-modal" id="equipmentEdit{{ $item->id }}">
                            <form class="modal-card" method="POST" action="{{ route('equipment.update', $item) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-head">
                                    <div>
                                        <h2>Modificar equipo</h2>
                                        <p>Actualiza los datos del activo sin cambiar la empresa.</p>
                                    </div>
                                    <button class="icon-close" type="button" data-close-modal="equipmentEdit{{ $item->id }}" aria-label="Cerrar">x</button>
                                </div>

                                <div class="form-grid">
                                    <label>Codigo <input name="code" value="{{ old('code', $item->code) }}" maxlength="60" required></label>
                                    <label>Nombre <input name="name" value="{{ old('name', $item->name) }}" maxlength="120" required></label>
                                    <label>Tipo <input name="type" value="{{ old('type', $item->type) }}" maxlength="80" required></label>
                                    <label>
                                        Area
                                        <select name="area">
                                            <option value="">Sin area</option>
                                            @foreach($areas as $area)
                                                <option value="{{ $area->name }}" @selected(old('area', $item->area) === $area->name)>{{ $area->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label>
                                        Asignado a
                                        <select name="assigned_user_id">
                                            <option value="">Sin asignar</option>
                                            @foreach($assignableUsers as $assignableUser)
                                                <option value="{{ $assignableUser->id }}" @selected((int) old('assigned_user_id', $item->assigned_user_id) === $assignableUser->id)>
                                                    {{ $assignableUser->name }} - {{ $assignableUser->area ?? 'Sin area' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label>
                                        Estado
                                        <select name="status">
                                            <option value="activo" @selected(old('status', $item->status) === 'activo')>Activo</option>
                                            <option value="mantenimiento" @selected(old('status', $item->status) === 'mantenimiento')>Mantenimiento</option>
                                            <option value="baja" @selected(old('status', $item->status) === 'baja')>Baja</option>
                                        </select>
                                    </label>
                                    <label class="span-2">Notas <textarea name="notes" rows="3" maxlength="1000">{{ old('notes', $item->notes) }}</textarea></label>
                                </div>

                                <div class="modal-actions">
                                    <button class="secondary-button" type="button" data-close-modal="equipmentEdit{{ $item->id }}">Cancelar</button>
                                    <button class="primary-button" type="submit">Guardar cambios</button>
                                </div>
                            </form>
                        </dialog>
                    @endif
                @empty
                    <div class="empty-state">Aun no hay equipos registrados.</div>
                @endforelse
            </div>
        </div>
    </section>

    @if($canManageInventory)
        <dialog class="app-modal" id="equipmentCreateModal">
            <form class="modal-card" method="POST" action="{{ route('equipment.store') }}">
                @csrf
                <div class="modal-head">
                    <div>
                        <h2>Agregar equipo</h2>
                        <p>El codigo aparecera como opcion dentro del formulario de ticket.</p>
                    </div>
                    <button class="icon-close" type="button" data-close-modal="equipmentCreateModal" aria-label="Cerrar">x</button>
                </div>

                <div class="form-grid">
                    <label>Codigo <input name="code" value="{{ old('code') }}" maxlength="60" placeholder="EQ-001" required></label>
                    <label>Nombre <input name="name" value="{{ old('name') }}" maxlength="120" placeholder="Laptop Dell Latitude" required></label>
                    <label>Tipo <input name="type" value="{{ old('type', 'Computadora') }}" maxlength="80" required></label>
                    <label>
                        Area
                        <select name="area">
                            <option value="">Sin area</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->name }}" @selected(old('area') === $area->name)>{{ $area->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Asignado a
                        <select name="assigned_user_id">
                            <option value="">Sin asignar</option>
                            @foreach($assignableUsers as $assignableUser)
                                <option value="{{ $assignableUser->id }}" @selected((int) old('assigned_user_id') === $assignableUser->id)>
                                    {{ $assignableUser->name }} - {{ $assignableUser->area ?? 'Sin area' }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Estado
                        <select name="status">
                            <option value="activo" @selected(old('status') === 'activo')>Activo</option>
                            <option value="mantenimiento" @selected(old('status') === 'mantenimiento')>Mantenimiento</option>
                            <option value="baja" @selected(old('status') === 'baja')>Baja</option>
                        </select>
                    </label>
                    <label class="span-2">Notas <textarea name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea></label>
                </div>

                <div class="modal-actions">
                    <button class="secondary-button" type="button" data-close-modal="equipmentCreateModal">Cancelar</button>
                    <button class="primary-button" type="submit">Guardar equipo</button>
                </div>
            </form>
        </dialog>

        <dialog class="app-modal" id="equipmentImportModal">
            <form class="modal-card" method="POST" action="{{ route('equipment.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-head">
                    <div>
                        <h2>Importar inventario</h2>
                        <p>Usa columnas: code, name, type, area, assigned_to, status, notes. Si assigned_to coincide con nombre o correo de un usuario, queda enlazado.</p>
                    </div>
                    <button class="icon-close" type="button" data-close-modal="equipmentImportModal" aria-label="Cerrar">x</button>
                </div>
                <label class="file-drop">
                    <span>Archivo CSV</span>
                    <input name="csv" type="file" accept=".csv,text/csv,text/plain" required>
                    <small>Si un codigo ya existe, se actualiza dentro de esta misma empresa.</small>
                </label>
                <div class="csv-example">
                    <strong>Ejemplo</strong>
                    <code>code,name,type,area,assigned_to,status,notes</code>
                    <code>EQ-100,Laptop Dell,Computadora,Soporte,Ana,activo,Equipo nuevo</code>
                </div>
                <div class="modal-actions">
                    <button class="secondary-button" type="button" data-close-modal="equipmentImportModal">Cancelar</button>
                    <button class="primary-button" type="submit">Importar</button>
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
    @endif
</x-layouts.app>
