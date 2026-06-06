<!DOCTYPE html>
<html lang="es">
<head>
    @php
        $browserLogo = auth()->check() && auth()->user()->company?->logo_path
            ? asset(auth()->user()->company->logo_path)
            : asset('images/nexodesk-logo.png');
        $browserTitle = auth()->check()
            ? (auth()->user()->company?->trade_name ?? auth()->user()->company?->name ?? config('app.name', 'NexoDesk'))
            : ($title ?? 'NexoDesk');
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $browserTitle }}</title>
    <link rel="icon" href="{{ $browserLogo }}">
    <link rel="apple-touch-icon" href="{{ $browserLogo }}">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>{!! file_get_contents(resource_path('css/app.css')) !!}</style>
    @endif
</head>
<body>
    <div class="app-shell role-{{ auth()->user()?->role ?? 'guest' }} theme-{{ auth()->user()?->company?->default_theme_mode ?? auth()->user()?->theme_mode ?? 'dark' }} palette-{{ auth()->user()?->company?->color_palette ?? 'terracotta' }} {{ auth()->check() && auth()->user()->isUser() ? 'user-shell' : '' }}">
        @auth
            @if(auth()->user()->company?->primary_color && auth()->user()->company?->secondary_color)
                <style>
                    .app-shell {
                        --green: {{ auth()->user()->company->primary_color }};
                        --blue: {{ auth()->user()->company->secondary_color }};
                        --brand-primary: {{ auth()->user()->company->primary_color }};
                        --brand-secondary: {{ auth()->user()->company->secondary_color }};
                    }
                    .app-shell .primary-button,
                    .app-shell .brand-mark,
                    .app-shell .nav a.active,
                    .app-shell .user-nav a.active {
                        background: linear-gradient(135deg, {{ auth()->user()->company->primary_color }}, {{ auth()->user()->company->secondary_color }});
                    }
                </style>
            @endif
        @endauth
        @auth
            @if(! auth()->user()->isUser())
            <aside class="sidebar">
                <a href="{{ route('dashboard') }}" class="brand">
                    @if(auth()->user()->company?->logo_path)
                        <img class="brand-logo" src="{{ asset(auth()->user()->company->logo_path) }}" alt="Logo">
                    @else
                        <span class="brand-mark">ST</span>
                    @endif
                    <span>
                        <strong>{{ auth()->user()->company?->trade_name ?? 'Tickets' }}</strong>
                        <small>{{ auth()->user()->company?->name }}</small>
                    </span>
                </a>

                <nav class="nav">
                    <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Panel</a>
                    @if(auth()->user()->isAdmin())
                        <a class="{{ request()->routeIs('tickets.*') ? 'active' : '' }}" href="{{ route('tickets.index') }}">Tickets</a>
                        <a class="{{ request()->routeIs('approvals.index') ? 'active' : '' }}" href="{{ route('approvals.index') }}">Aprobaciones</a>
                        <a class="{{ request()->routeIs('users.index') ? 'active' : '' }}" href="{{ route('users.index') }}">Usuarios</a>
                        <a class="{{ request()->routeIs('equipment.*') ? 'active' : '' }}" href="{{ route('equipment.index') }}">Inventario</a>
                        <a class="{{ request()->routeIs('reports.index') ? 'active' : '' }}" href="{{ route('reports.index') }}">Reportes</a>
                        <a class="{{ request()->routeIs('company.settings') ? 'active' : '' }}" href="{{ route('company.settings') }}">Configuracion</a>
                    @else
                        <a class="{{ request()->routeIs('tickets.index', 'tickets.show', 'tickets.edit') ? 'active' : '' }}" href="{{ route('tickets.index') }}">Mis ticket</a>
                        <a class="{{ request()->routeIs('tickets.create') ? 'active' : '' }}" href="{{ route('tickets.create') }}">Crear ticket</a>
                        <a class="{{ request()->routeIs('technician.calendar') ? 'active' : '' }}" href="{{ route('technician.calendar') }}">Calendario de Atencion</a>
                        <a class="{{ request()->routeIs('technician.solutions') ? 'active' : '' }}" href="{{ route('technician.solutions') }}">Historial de Soluciones</a>
                        <a class="{{ request()->routeIs('equipment.*') ? 'active' : '' }}" href="{{ route('equipment.index') }}">Inventario</a>
                    @endif
                </nav>

                <form method="POST" action="{{ route('logout') }}" class="sidebar-footer">
                    @csrf
                    <span>{{ auth()->user()->name }}</span>
                    <button class="ghost-button" type="submit">Salir</button>
                </form>
            </aside>
            @else
                <header class="user-header">
                    <a href="{{ route('dashboard') }}" class="brand user-brand">
                        @if(auth()->user()->company?->logo_path)
                            <img class="brand-logo" src="{{ asset(auth()->user()->company->logo_path) }}" alt="Logo">
                        @else
                            <span class="brand-mark">ST</span>
                        @endif
                        <span>
                            <strong>{{ auth()->user()->company?->trade_name ?? 'Soporte' }}</strong>
                            <small>{{ auth()->user()->company?->name }}</small>
                        </span>
                    </a>
                    <nav class="user-nav">
                        <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Panel informativo</a>
                        <a class="{{ request()->routeIs('user.tickets.create') ? 'active' : '' }}" href="{{ route('user.tickets.create') }}">Crear ticket</a>
                        <a class="{{ request()->routeIs('user.tickets.index') ? 'active' : '' }}" href="{{ route('user.tickets.index') }}">Historial</a>
                    </nav>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="ghost-button user-logout-button" type="submit">Cerrar sesion</button>
                    </form>
                </header>
            @endif
        @endauth

        <main class="main {{ auth()->check() ? '' : 'main-public' }} {{ auth()->check() && auth()->user()->isUser() ? 'user-main' : '' }}">
            @auth
                @if(! auth()->user()->isUser())
                <header class="topbar">
                    <div>
                        <h1>{{ $heading ?? 'Panel de servicio' }}</h1>
                    </div>
                </header>
                @endif
            @endauth

            @if(session('status'))
                <div class="notice auto-notice" role="status" data-auto-dismiss="20000">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="notice danger auto-notice validation-notice" role="alert" aria-live="assertive" data-auto-dismiss="20000">
                    <strong>Revisa estos datos antes de continuar:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <small>Conservamos lo que estaba correcto. Por seguridad, las contrasenas y archivos deben seleccionarse de nuevo.</small>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
    <script>
        document.querySelectorAll('[data-auto-dismiss]').forEach((notice) => {
            const delay = Number(notice.dataset.autoDismiss || 20000);
            window.setTimeout(() => {
                notice.classList.add('is-hiding');
                window.setTimeout(() => notice.remove(), 320);
            }, delay);
        });
    </script>
</body>
</html>
