@php
    $roleLabels = ['usuario' => 'Usuario', 'tecnico' => 'Tecnico', 'admin' => 'Administrador'];
    $themeLabels = ['dark' => 'Modo oscuro', 'light' => 'Modo claro'];
@endphp

<x-layouts.app heading="Usuarios">
    <section class="management-page">
        <div class="panel wide management-panel">
            <div class="panel-head block-head management-head">
                <div>
                    <h2>Cuentas registradas</h2>
                    <p class="muted">Administra usuarios, tecnicos y administradores desde un solo apartado.</p>
                </div>
                <button class="primary-button" type="button" data-open-modal="userCreateModal">Agregar cuenta</button>
            </div>

            <form class="filters user-account-filters" method="GET">
                <input name="q" value="{{ request('q') }}" placeholder="Buscar nombre, correo o area">
                <select name="role">
                    <option value="">Todos los roles</option>
                    @foreach($roleLabels as $role => $label)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ $label }} ({{ $roleCounts[$role] ?? 0 }})</option>
                    @endforeach
                </select>
                <select name="status">
                    <option value="">Todos los estados</option>
                    <option value="activo" @selected(request('status') === 'activo')>Activos</option>
                    <option value="inactivo" @selected(request('status') === 'inactivo')>Inactivos</option>
                </select>
                <button class="secondary-button" type="submit">Filtrar</button>
            </form>

            <div class="role-filter-pills">
                <a class="{{ request('role') ? '' : 'active' }}" href="{{ route('users.index', request()->except(['role', 'page'])) }}">Todos</a>
                @foreach($roleLabels as $role => $label)
                    <a class="{{ request('role') === $role ? 'active' : '' }}" href="{{ route('users.index', array_merge(request()->except('page'), ['role' => $role])) }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="user-management-grid readonly-users-grid">
                @forelse($users as $user)
                    <article class="user-management-card readonly-user-card">
                        <div class="account-card-top">
                            <div class="account-profile">
                                <span class="avatar-chip">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                                <div class="account-identity">
                                    <strong>{{ $user->name }}</strong>
                                    <small>{{ $user->email }}</small>
                                </div>
                            </div>
                            <div class="account-badges">
                                <em class="role-pill role-{{ $user->role }}">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</em>
                                <span class="status-dot {{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Activo' : 'Inactivo' }}</span>
                            </div>
                        </div>

                        <div class="readonly-user-details">
                            <div><span>Nombre</span><strong>{{ $user->name }}</strong></div>
                            <div><span>Correo</span><strong>{{ $user->email }}</strong></div>
                            <div><span>Rol</span><strong>{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</strong></div>
                            <div><span>Area</span><strong>{{ $user->area ?? 'Sin area' }}</strong></div>
                            <div><span>Interfaz</span><strong>{{ $themeLabels[$user->theme_mode ?? 'dark'] ?? 'Modo oscuro' }}</strong></div>
                            @if($user->role === 'tecnico')
                                <div><span>Tickets asignados</span><strong>{{ $user->assigned_tickets_count }}</strong></div>
                                <div><span>Activos</span><strong>{{ $user->assigned_open_count }}</strong></div>
                                <div><span>Resueltos</span><strong>{{ $user->assigned_resolved_count }}</strong></div>
                            @else
                                <div><span>Tickets creados</span><strong>{{ $user->tickets_count }}</strong></div>
                            @endif
                        </div>

                        <div class="card-actions">
                            <button class="secondary-button" type="button" data-open-modal="editUser{{ $user->id }}">Editar</button>
                            <form method="POST" action="{{ route('users.destroy', $user) }}">
                                @csrf
                                @method('DELETE')
                                <button class="danger-button" type="submit" @disabled($user->id === auth()->id())>Desactivar</button>
                            </form>
                        </div>
                    </article>

                    <dialog class="app-modal" id="editUser{{ $user->id }}">
                        <form class="modal-card" method="POST" action="{{ route('users.update', $user) }}">
                            @csrf
                            @method('PUT')
                            <div class="modal-head">
                                <div>
                                    <h2>Editar cuenta</h2>
                                    <p>Actualiza rol, area, tema visual o credenciales.</p>
                                </div>
                                <button class="icon-close" type="button" data-close-modal="editUser{{ $user->id }}" aria-label="Cerrar">x</button>
                            </div>

                            <div class="form-grid">
                                <label>Nombre <input name="name" value="{{ old('name', $user->name) }}" maxlength="120" required></label>
                                <label>Correo <input name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="160" required></label>
                                <label>
                                    Rol
                                    <select name="role" data-role-select required>
                                        @foreach($roleLabels as $role => $label)
                                            <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label>
                                    Area
                                    <select name="area" data-area-select>
                                        <option value="">Sin area</option>
                                        @foreach($areas as $area)
                                            <option value="{{ $area->name }}" @selected(old('area', $user->area) === $area->name)>{{ $area->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label>
                                    Tema visual
                                    <select name="theme_mode" required>
                                        <option value="dark" @selected(old('theme_mode', $user->theme_mode ?? 'dark') === 'dark')>Modo oscuro</option>
                                        <option value="light" @selected(old('theme_mode', $user->theme_mode ?? 'dark') === 'light')>Modo claro</option>
                                    </select>
                                </label>
                                <label>Clave nueva <input name="password" type="password" placeholder="Opcional" autocomplete="new-password"></label>
                                <label>Confirmar <input name="password_confirmation" type="password" placeholder="Opcional" autocomplete="new-password"></label>
                                <label class="check-row"><input name="is_active" type="checkbox" value="1" @checked($user->is_active)> Activo</label>
                            </div>

                            <div class="modal-actions">
                                <button class="secondary-button" type="button" data-close-modal="editUser{{ $user->id }}">Cancelar</button>
                                <button class="primary-button" type="submit">Guardar cambios</button>
                            </div>
                        </form>
                    </dialog>
                @empty
                    <div class="empty-state">No se encontraron cuentas con esos filtros.</div>
                @endforelse
            </div>

            {{ $users->links() }}
        </div>
    </section>

    <dialog class="app-modal" id="userCreateModal">
        <form class="modal-card" method="POST" action="{{ route('users.store') }}">
            @csrf
            <div class="modal-head">
                <div>
                    <h2>Agregar cuenta</h2>
                    <p>Desde aqui puedes crear usuario, tecnico o administrador.</p>
                </div>
                <button class="icon-close" type="button" data-close-modal="userCreateModal" aria-label="Cerrar">x</button>
            </div>

            <div class="form-grid">
                <label>Nombre <input name="name" value="{{ old('name') }}" maxlength="120" placeholder="Ej. Diego Lopez" required></label>
                <label>Correo <input name="email" type="email" value="{{ old('email') }}" maxlength="160" placeholder="usuario@empresa.com" required></label>
                <label>
                    Rol
                    <select name="role" data-role-select required>
                        <option value="usuario" @selected(old('role') === 'usuario')>Usuario</option>
                        <option value="tecnico" @selected(old('role') === 'tecnico')>Tecnico</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrador</option>
                    </select>
                </label>
                <label>
                    Area
                    <select name="area" data-area-select>
                        <option value="">Selecciona un area</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->name }}" @selected(old('area') === $area->name)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Tema visual
                    <select name="theme_mode" required>
                        <option value="dark" @selected(old('theme_mode', 'dark') === 'dark')>Modo oscuro</option>
                        <option value="light" @selected(old('theme_mode') === 'light')>Modo claro</option>
                    </select>
                </label>
                <label>Contrasena <input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Minimo 8 caracteres" required></label>
                <label>Confirmar <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la contrasena" required></label>
            </div>

            <div class="modal-actions">
                <button class="secondary-button" type="button" data-close-modal="userCreateModal">Cancelar</button>
                <button class="primary-button" type="submit">Guardar cuenta</button>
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
        document.querySelectorAll('[data-role-select]').forEach((roleSelect) => {
            const areaSelect = roleSelect.closest('form')?.querySelector('[data-area-select]');
            const syncAreaRequirement = () => {
                if (!areaSelect) return;
                areaSelect.required = roleSelect.value === 'usuario';
            };

            roleSelect.addEventListener('change', syncAreaRequirement);
            syncAreaRequirement();
        });
    </script>
</x-layouts.app>
