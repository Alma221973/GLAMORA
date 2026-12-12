@if ($servicios->isEmpty())
    <div class="card clientes-vacio">
        <h2>{{ $servicios->total() ? 'Esta página está vacía.' : 'No encontramos servicios.' }}</h2>
        @if ($servicios->total())
            <a class="button button-outline" href="{{ $servicios->url(1) }}">Ir a la primera página</a>
        @else
            <p>{{ $papelera ? 'Aquí aparecerán los servicios enviados a la papelera.' : 'Prueba otra búsqueda o limpia los filtros.' }}</p>
        @endif
    </div>
@else
    {{ $slot }}
    <div class="clientes-pie-listado">
        <p>Mostrando {{ $servicios->firstItem() }}–{{ $servicios->lastItem() }} de {{ $servicios->total() }}</p>
        {{ $servicios->onEachSide(1)->links('clientes.paginacion', ['etiqueta' => 'Páginas de Servicios']) }}
    </div>
@endif
