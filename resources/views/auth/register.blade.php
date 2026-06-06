<x-layouts.app title="Registro de empresa">
    <section class="b2b-register">
        <div class="register-shell">
            <aside class="register-hero">
                <img src="{{ asset('images/nexodesk-logo.png') }}" alt="NexoDesk">
                <h1>Activa el soporte de tu empresa</h1>
                <p>Configura la identidad, el administrador y el equipo inicial que atendera las solicitudes.</p>
                <div class="register-hero-grid">
                    <div><strong>01</strong><span>Empresa aislada</span></div>
                    <div><strong>02</strong><span>Marca propia</span></div>
                    <div><strong>03</strong><span>Administrador inicial</span></div>
                </div>
            </aside>

            <form class="register-panel" method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="register-section">
                    <div class="section-title">
                        <span>01</span>
                        <div>
                            <h2>Datos de la empresa</h2>
                            <p>Esta informacion define el espacio B2B de la organizacion.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label>Nombre de la empresa <input name="company_name" value="{{ old('company_name') }}" maxlength="160" placeholder="Ej. Grupo Nova" required></label>
                        <label>Razon social <input name="legal_name" value="{{ old('legal_name') }}" maxlength="180" placeholder="Ej. Grupo Nova, S.R.L." required></label>
                        <label>Nombre comercial <input name="trade_name" value="{{ old('trade_name') }}" maxlength="160" placeholder="Ej. Nova Soporte" required></label>
                        <label>
                            Tipo de empresa
                            <select name="company_type" required>
                                @foreach(['individual','sociedad','corporacion','ong','gobierno','otro'] as $type)
                                    <option value="{{ $type }}" @selected(old('company_type') === $type)>{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </div>

                <div class="register-section brand-section">
                    <div>
                        <div class="section-title">
                            <span>02</span>
                            <div>
                                <h2>Identidad visual</h2>
                                <p>El portal tomara estos colores cuando la empresa inicie sesion.</p>
                            </div>
                        </div>
                        <label>Logo de empresa <input id="logoInput" name="logo" type="file" accept="image/png,image/jpeg,image/webp"></label>
                        <div class="custom-colors">
                            <label>
                                Color principal
                                <input name="primary_color" type="color" value="{{ old('primary_color', '#1f7aff') }}">
                            </label>
                            <label>
                                Color secundario
                                <input name="secondary_color" type="color" value="{{ old('secondary_color', '#00d1ff') }}">
                            </label>
                        </div>
                        <div class="color-presets">
                            <button type="button" class="color-preset" data-primary="#1f7aff" data-secondary="#00d1ff" style="--preset-a:#1f7aff;--preset-b:#00d1ff;"><i></i><span>Azul soporte</span></button>
                            <button type="button" class="color-preset" data-primary="#2563eb" data-secondary="#22c55e" style="--preset-a:#2563eb;--preset-b:#22c55e;"><i></i><span>Azul verde</span></button>
                            <button type="button" class="color-preset" data-primary="#0ea5e9" data-secondary="#a855f7" style="--preset-a:#0ea5e9;--preset-b:#a855f7;"><i></i><span>Neon serio</span></button>
                        </div>
                    </div>

                    <aside class="brand-preview" id="brandPreview">
                        <small>Vista previa</small>
                        <div class="preview-logo" id="previewLogo">LOGO</div>
                        <strong id="previewName">Nombre comercial</strong>
                        <span>Portal de soporte</span>
                        <button type="button">Crear ticket</button>
                    </aside>
                </div>

                <div class="register-section">
                    <div class="section-title">
                        <span>03</span>
                        <div>
                            <h2>Administrador</h2>
                            <p>Esta cuenta administrara la empresa y podra crear mas tecnicos.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label>Nombre <input name="admin_name" value="{{ old('admin_name') }}" maxlength="120" placeholder="Ej. Maria Lopez" required></label>
                        <label>Correo <input name="admin_email" type="email" value="{{ old('admin_email') }}" maxlength="160" placeholder="admin@tuempresa.com" required></label>
                        <label>Contrasena <input name="admin_password" type="password" minlength="8" autocomplete="new-password" placeholder="Minimo 8 caracteres" required></label>
                        <label>Confirmar contrasena <input name="admin_password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la contrasena" required></label>
                    </div>
                </div>

                <div class="register-section">
                    <div class="panel-head">
                        <div class="section-title">
                            <span>04</span>
                            <div>
                                <h2>Tecnicos</h2>
                                <p>Agrega uno o varios tecnicos para empezar a operar.</p>
                            </div>
                        </div>
                        <button class="secondary-button" type="button" id="addTechnician">Agregar tecnico</button>
                    </div>
                    <div id="technicianRows" class="tech-row-list">
                        <div class="tech-row form-grid">
                            <label>Nombre <input name="technicians[0][name]" value="{{ old('technicians.0.name') }}" maxlength="120" placeholder="Ej. Luis Angel"></label>
                            <label>Correo <input name="technicians[0][email]" type="email" value="{{ old('technicians.0.email') }}" maxlength="160" placeholder="soporte@tuempresa.com"></label>
                            <label>Contrasena <input name="technicians[0][password]" type="password" minlength="8" autocomplete="new-password" placeholder="Minimo 8 caracteres"></label>
                            <label>Confirmar contrasena <input name="technicians[0][password_confirmation]" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la contrasena"></label>
                        </div>
                    </div>
                </div>

                <div class="register-actions">
                    <a class="secondary-button" href="{{ route('login') }}">Volver</a>
                    <button class="primary-button" type="submit">Registrar empresa</button>
                </div>
            </form>
        </div>
    </section>

    <script>
        const nameInput = document.querySelector('[name="trade_name"]');
        const previewName = document.getElementById('previewName');
        const preview = document.getElementById('brandPreview');
        const logoInput = document.getElementById('logoInput');
        const previewLogo = document.getElementById('previewLogo');
        const primaryInput = document.querySelector('[name="primary_color"]');
        const secondaryInput = document.querySelector('[name="secondary_color"]');
        function updatePreview() {
            previewName.textContent = nameInput.value || 'Nombre comercial';
            preview.style.setProperty('--preview-dark', primaryInput.value);
            preview.style.setProperty('--preview-accent', secondaryInput.value);
            preview.style.setProperty('--preview-soft', '#f4f8ff');
        }
        nameInput.addEventListener('input', updatePreview);
        primaryInput.addEventListener('input', updatePreview);
        secondaryInput.addEventListener('input', updatePreview);
        logoInput.addEventListener('change', () => {
            const file = logoInput.files[0];
            if (! file || ! file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                previewLogo.textContent = '';
                previewLogo.classList.add('has-image');
                previewLogo.style.backgroundImage = `url('${event.target.result}')`;
            };
            reader.readAsDataURL(file);
        });
        document.querySelectorAll('.color-preset').forEach((button) => {
            button.addEventListener('click', () => {
                primaryInput.value = button.dataset.primary;
                secondaryInput.value = button.dataset.secondary;
                updatePreview();
            });
        });
        updatePreview();

        const rows = document.getElementById('technicianRows');
        const addButton = document.getElementById('addTechnician');
        let technicianIndex = 1;
        addButton.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'tech-row form-grid';
            row.innerHTML = `
                <label>Nombre <input name="technicians[${technicianIndex}][name]" maxlength="120" placeholder="Ej. Luis Angel"></label>
                <label>Correo <input name="technicians[${technicianIndex}][email]" type="email" maxlength="160" placeholder="soporte@tuempresa.com"></label>
                <label>Contrasena <input name="technicians[${technicianIndex}][password]" type="password" minlength="8" autocomplete="new-password" placeholder="Minimo 8 caracteres"></label>
                <label>Confirmar contrasena <input name="technicians[${technicianIndex}][password_confirmation]" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la contrasena"></label>
            `;
            rows.appendChild(row);
            technicianIndex++;
        });
    </script>
</x-layouts.app>
