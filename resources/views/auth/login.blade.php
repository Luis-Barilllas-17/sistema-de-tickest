<x-layouts.app title="Acceso B2B">
    <section class="nexo-login nexo-login-v2">
        <form class="nexo-login-card" method="POST" action="{{ route('login.store') }}">
            @csrf
            <img class="nexo-login-logo" src="{{ asset('images/nexodesk-logo.png') }}" alt="NexoDesk">
            <h1>Login</h1>
            <p>Controla solicitudes, tecnicos e inventario desde un solo lugar.</p>
            <label>
                Correo
                <input name="email" type="email" value="{{ old('email') }}" placeholder="usuario@empresa.com" required autofocus>
            </label>
            <label>
                Contrasena
                <input name="password" type="password" required>
            </label>
            <button class="primary-button full" type="submit">Entrar</button>
            <a class="small-link" href="{{ route('register') }}">Registrar empresa</a>
            <small>NexoDesk mantiene separada la informacion de cada empresa.</small>
        </form>

        <div class="nexo-illustration support-flow-scene" aria-hidden="true">
            <div class="flow-grid"></div>
            <div class="flow-orbit">
                <span></span><span></span><span></span><span></span>
            </div>
            <div class="flow-card main-flow-card">
                <small>Centro de soporte</small>
                <strong>NexoDesk</strong>
                <i></i>
            </div>
            <div class="flow-card flow-card-one"><b>#2048</b><span>Incidente</span></div>
            <div class="flow-card flow-card-two"><b>#2051</b><span>Asignado</span></div>
            <div class="flow-card flow-card-three"><b>#2054</b><span>Resuelto</span></div>
            <div class="flow-lines">
                <i></i><i></i><i></i>
            </div>
        </div>
    </section>
</x-layouts.app>
