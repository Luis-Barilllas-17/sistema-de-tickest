<x-layouts.app title="Sistema de Tickets">
    <section class="role-portal">
        <div class="portal-hero">
            <span class="product-pill">Sistema de Tickets</span>
            <h1>Selecciona tu tipo de acceso</h1>
            <p>El personal tecnico administra el servicio; los usuarios reportan solicitudes y consultan su avance.</p>
        </div>

        <div class="role-cards">
            <a class="role-card admin-card" href="{{ route('admin.login') }}">
                <span>01</span>
                <h2>Administrador</h2>
                <p>Panel tecnico, asignacion de responsables, inventario, usuarios y seguimiento de tickets.</p>
                <strong>Entrar como admin</strong>
            </a>
            <a class="role-card user-card-entry" href="{{ route('user.login') }}">
                <span>02</span>
                <h2>Usuario</h2>
                <p>Formulario simple para reportar un problema y consultar el estado del ticket.</p>
                <strong>Entrar como usuario</strong>
            </a>
        </div>
    </section>
</x-layouts.app>
