<x-layouts.app heading="Editar ticket">
    <section class="panel">
        <form method="POST" action="{{ route('tickets.update', $ticket) }}">
            @method('PUT')
            @include('tickets._form')
            <div class="form-actions">
                <a class="secondary-button" href="{{ route('tickets.show', $ticket) }}">Cancelar</a>
                <button class="primary-button" type="submit">Guardar cambios</button>
            </div>
        </form>
    </section>
</x-layouts.app>
