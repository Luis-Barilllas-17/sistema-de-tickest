<x-layouts.app heading="Configuracion">
    <section class="settings-grid">
        <form class="panel settings-card" method="POST" action="{{ route('company.settings.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="panel-head block-head">
                <div>
                    <h2>Marca y empresa</h2>
                    <p class="muted">Estos datos cambian la identidad visual que vera tu equipo al iniciar sesion.</p>
                </div>
            </div>

            <div class="form-grid">
                <label>
                    Nombre de la empresa
                    <input name="company_name" value="{{ old('company_name', $company->name) }}" maxlength="160" placeholder="Ej. Grupo Nova" required>
                </label>
                <label>
                    Razon social
                    <input name="legal_name" value="{{ old('legal_name', $company->legal_name) }}" maxlength="180" placeholder="Ej. Grupo Nova, S.R.L." required>
                </label>
                <label>
                    Nombre comercial
                    <input id="settingsTradeName" name="trade_name" value="{{ old('trade_name', $company->trade_name) }}" maxlength="160" placeholder="Ej. Nova Soporte" required>
                </label>
                <label>
                    Tipo de empresa
                    <select name="company_type" required>
                        @foreach(['individual','sociedad','corporacion','ong','gobierno','otro'] as $type)
                            <option value="{{ $type }}" @selected(old('company_type', $company->company_type) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="settings-brand-row">
                <div>
                    <label>
                        Logo de empresa
                        <input id="settingsLogoInput" name="logo" type="file" accept="image/png,image/jpeg,image/webp">
                    </label>

                    <div class="custom-colors">
                        <label>
                            Color principal
                            <input id="settingsPrimaryColor" name="primary_color" type="color" value="{{ old('primary_color', $company->primary_color ?? '#1f7aff') }}">
                        </label>
                        <label>
                            Color secundario
                            <input id="settingsSecondaryColor" name="secondary_color" type="color" value="{{ old('secondary_color', $company->secondary_color ?? '#00d1ff') }}">
                        </label>
                    </div>

                    <label class="theme-choice">
                        Modo de interfaz
                        <select name="default_theme_mode" required>
                            <option value="dark" @selected(old('default_theme_mode', $company->default_theme_mode ?? 'dark') === 'dark')>Modo oscuro</option>
                            <option value="light" @selected(old('default_theme_mode', $company->default_theme_mode ?? 'dark') === 'light')>Modo claro</option>
                        </select>
                    </label>

                    <div class="color-presets">
                        <button type="button" class="color-preset" data-primary="#1f7aff" data-secondary="#00d1ff" style="--preset-a:#1f7aff;--preset-b:#00d1ff;"><i></i><span>Azul soporte</span></button>
                        <button type="button" class="color-preset" data-primary="#2563eb" data-secondary="#22c55e" style="--preset-a:#2563eb;--preset-b:#22c55e;"><i></i><span>Azul verde</span></button>
                        <button type="button" class="color-preset" data-primary="#0ea5e9" data-secondary="#a855f7" style="--preset-a:#0ea5e9;--preset-b:#a855f7;"><i></i><span>Neon serio</span></button>
                    </div>
                </div>

                <aside class="brand-preview settings-preview" id="settingsBrandPreview">
                    <small>Vista previa</small>
                    <div class="preview-logo {{ $company->logo_path ? 'has-image' : '' }}" id="settingsPreviewLogo" @if($company->logo_path) style="background-image:url('{{ asset($company->logo_path) }}')" @endif>
                        @if(! $company->logo_path) LOGO @endif
                    </div>
                    <strong id="settingsPreviewName">{{ $company->trade_name ?? 'Nombre comercial' }}</strong>
                    <span>Portal de soporte</span>
                    <button type="button">Crear ticket</button>
                </aside>
            </div>

            <button class="primary-button full" type="submit">Guardar cambios</button>
        </form>

        <aside class="panel settings-card">
            <div class="panel-head block-head">
                <div>
                    <h2>Equipo tecnico</h2>
                    <p class="muted">Agrega tecnicos que podran atender y asignar tickets de esta empresa.</p>
                </div>
            </div>

            <form class="compact-form" method="POST" action="{{ route('users.store') }}">
                @csrf
                <input type="hidden" name="role" value="tecnico">
                <input type="hidden" name="theme_mode" value="{{ $company->default_theme_mode ?? 'dark' }}">
                <label>Nombre <input name="name" maxlength="120" placeholder="Ej. Luis Angel" required></label>
                <label>Correo <input name="email" type="email" maxlength="160" placeholder="soporte@empresa.com" required></label>
                <label>Contrasena <input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Minimo 8 caracteres" required></label>
                <label>Confirmar <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la contrasena" required></label>
                <button class="primary-button full" type="submit">Agregar tecnico</button>
            </form>

            <div class="staff-list">
                @foreach($staff as $person)
                    <div class="staff-item">
                        <span class="avatar-chip">{{ strtoupper(substr($person->name, 0, 2)) }}</span>
                        <div>
                            <strong>{{ $person->name }}</strong>
                            <small>{{ ucfirst($person->role) }} - {{ $person->email }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </aside>
    </section>

    <script>
        const settingsPreview = document.getElementById('settingsBrandPreview');
        const settingsNameInput = document.getElementById('settingsTradeName');
        const settingsPreviewName = document.getElementById('settingsPreviewName');
        const settingsPrimary = document.getElementById('settingsPrimaryColor');
        const settingsSecondary = document.getElementById('settingsSecondaryColor');
        const settingsLogoInput = document.getElementById('settingsLogoInput');
        const settingsPreviewLogo = document.getElementById('settingsPreviewLogo');

        function updateSettingsPreview() {
            settingsPreviewName.textContent = settingsNameInput.value || 'Nombre comercial';
            settingsPreview.style.setProperty('--preview-dark', settingsPrimary.value);
            settingsPreview.style.setProperty('--preview-accent', settingsSecondary.value);
        }

        document.querySelectorAll('.color-preset').forEach((button) => {
            button.addEventListener('click', () => {
                settingsPrimary.value = button.dataset.primary;
                settingsSecondary.value = button.dataset.secondary;
                updateSettingsPreview();
            });
        });

        settingsLogoInput.addEventListener('change', () => {
            const file = settingsLogoInput.files[0];
            if (! file || ! file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                settingsPreviewLogo.textContent = '';
                settingsPreviewLogo.classList.add('has-image');
                settingsPreviewLogo.style.backgroundImage = `url('${event.target.result}')`;
            };
            reader.readAsDataURL(file);
        });

        settingsNameInput.addEventListener('input', updateSettingsPreview);
        settingsPrimary.addEventListener('input', updateSettingsPreview);
        settingsSecondary.addEventListener('input', updateSettingsPreview);
        updateSettingsPreview();
    </script>
</x-layouts.app>
