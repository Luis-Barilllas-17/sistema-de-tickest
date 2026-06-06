<x-layouts.app heading="Panel tecnico">
    <section class="role-hero tech-hero technician-home-hero">
        <div>
            <p class="eyebrow">Tecnico</p>
            <h2>Espacio de atencion tecnica</h2>
            <p>Consulta tu informacion de cuenta y usa el menu lateral para entrar a tickets asignados, calendario, soluciones e inventario.</p>
        </div>
        <div class="tech-radar" aria-hidden="true"><span></span><i></i></div>
    </section>

    <section class="technician-home-grid">
        <article class="panel technician-profile-card">
            <div class="panel-head block-head">
                <div>
                    <h2>Mi informacion</h2>
                    <p class="muted">Datos principales de tu cuenta tecnica.</p>
                </div>
            </div>
            <span class="avatar-chip large-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
            <div class="meta-list">
                <div><span>Nombre</span><strong>{{ auth()->user()->name }}</strong></div>
                <div><span>Correo</span><strong>{{ auth()->user()->email }}</strong></div>
                <div><span>Empresa</span><strong>{{ auth()->user()->company?->trade_name ?? auth()->user()->company?->name }}</strong></div>
                <div><span>Rol</span><strong>Tecnico de soporte</strong></div>
            </div>
        </article>

        <article class="panel technician-scope-card">
            <div class="panel-head block-head">
                <div>
                    <h2>Modulos disponibles</h2>
                    <p class="muted">El acceso a cada apartado se realiza desde el menu lateral.</p>
                </div>
            </div>
            <div class="module-readonly-list">
                <div><strong>Mis ticket</strong><span>Tickets que debes atender.</span></div>
                <div><strong>Crear ticket</strong><span>Registrar una solicitud propia para seguimiento interno.</span></div>
                <div><strong>Calendario de Atencion</strong><span>Fechas de atencion y vencimientos SLA.</span></div>
                <div><strong>Historial de Soluciones</strong><span>Casos cerrados y soluciones aplicadas.</span></div>
                <div><strong>Inventario</strong><span>Equipos consultables de la empresa.</span></div>
            </div>
        </article>
    </section>
</x-layouts.app>
