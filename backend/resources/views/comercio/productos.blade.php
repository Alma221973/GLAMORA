@extends($publico ? 'layouts.public' : 'layouts.admin')
@section('title', ($papelera ? 'Papelera de productos' : 'Productos').' · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $papelera ? 'Papelera de productos' : ($publico ? 'Tienda de belleza' : 'Productos') }}</h1>
            @if ($publico)<p>Elige tus productos y paga al recoger en el salón.</p>@endif
            <p>{{ $productos->total() }} resultados</p></div>
        @if ($publico)
            @can('reservar-en-linea')<a class="button button-outline" href="{{ route('comercio.carrito') }}">Mi carrito</a>@endcan
        @else
            @can('administrar', \App\Models\Venta::class)
                <div class="clientes-acciones">
                    @if ($papelera)<a class="button button-outline" href="{{ route('productos.index') }}">Volver al directorio</a>
                    @else <a class="button button-outline" href="{{ route('productos.papelera') }}">Papelera</a><a class="button button-primary" href="{{ route('productos.create') }}">Nuevo producto</a>@endif
                </div>
            @endcan
        @endif
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar <input class="control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Nombre o SKU"></label>
        <label class="field">Categoría <input class="control" name="categoria" maxlength="80" value="{{ request('categoria') }}"></label>
        <label class="field">Disponibilidad <select class="control" name="disponibilidad"><option value="">Todas</option><option value="disponible" @selected(request('disponibilidad')==='disponible')>Disponible</option><option value="agotado" @selected(request('disponibilidad')==='agotado')>Agotado</option></select></label>
        @if (! $publico && auth()->user()->can('administrar', \App\Models\Venta::class))
            <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach (['activo','inactivo'] as $estado)<option @selected(request('estado')===$estado)>{{ $estado }}</option>@endforeach</select></label>
        @endif
        <label class="field">Por página <select class="control" name="per_page">@foreach ([10,20,50] as $cantidad)<option @selected((int) request('per_page',10)===$cantidad)>{{ $cantidad }}</option>@endforeach</select></label>
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ url()->current() }}">Limpiar</a></div>
    </form>
    @if ($publico)
        <ul class="servicios-catalogo comercio-grilla" role="list">
            @foreach ($productos as $producto)
                <li class="card servicio-tarjeta">
                    @include('comercio.imagen')
                    <div class="servicio-tarjeta-contenido">
                        <p class="clientes-ceja">{{ $producto->categoria }}</p><h2>{{ $producto->nombre }}</h2>
                        @if ($producto->descripcion)<p>{{ $producto->descripcion }}</p>@endif
                        <div class="servicio-resumen"><strong>L {{ $producto->precio }}</strong><span>{{ $producto->existencia > $producto->reservadas ? 'Disponible' : 'Agotado' }}</span></div>
                        @can('reservar-en-linea')
                            @if ($producto->existencia > $producto->reservadas)
                                <form method="POST" action="{{ route('comercio.carrito.actualizar') }}">
                                    @csrf <input type="hidden" name="producto_id" value="{{ $producto->id }}"><input type="hidden" name="cantidad" value="1"><input type="hidden" name="agregar" value="1">
                                    <button class="button button-primary">Agregar al carrito</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <div class="reserva-lista">
            @foreach ($productos as $producto)
                <article class="card reserva-fila">
                    <div><strong>{{ $producto->nombre }}</strong> <span class="reserva-estado">{{ $producto->estado }}</span>
                        <p>{{ $producto->sku }} · {{ $producto->categoria }} · L {{ $producto->precio }} · {{ $producto->existencia - $producto->reservadas }} disponibles</p></div>
                    @if ($papelera)
                        <form method="POST" action="{{ route('productos.restaurar',$producto->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                    @else <a class="button button-outline" href="{{ route('productos.show',$producto) }}">Ver ficha</a>@endif
                </article>
            @endforeach
        </div>
    @endif
    @if ($productos->isEmpty())<div class="card"><h2>No encontramos productos</h2><p>Modifica los filtros o limpia los criterios.</p></div>@endif
    @include('comercio.paginacion',['paginas'=>$productos])
</div>
@endsection
