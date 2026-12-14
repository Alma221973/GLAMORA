@php($cliente=auth()->user()->role === \App\Enums\UserRole::Cliente)
@extends($cliente ? 'layouts.public' : 'layouts.admin')
@section('title',ucfirst($tipo).' · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>{{ $papelera ? 'Papelera de ventas' : ($cliente ? 'Mis pedidos' : ucfirst($tipo)) }}</h1><p>{{ $filas->total() }} resultados</p></div>
        <div class="clientes-acciones">
            @if ($cliente)<a class="button button-outline" href="{{ route('productos.catalogo') }}">Ver tienda</a>
            @else
                <a class="button button-primary" href="{{ route('comercio.pos') }}">Punto de venta</a>
                @if ($tipo==='ventas')
                    @if ($papelera)<a class="button button-outline" href="{{ route('comercio.ventas') }}">Volver a ventas</a>@endif
                @endif
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar <input class="control" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Código o cliente"></label>
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach ($estados as $estado)<option value="{{ $estado }}" @selected(request('estado')===$estado)>{{ \App\Models\Pedido::ETIQUETAS[$estado] ?? \App\Models\Venta::ETIQUETAS[$estado] ?? ucfirst(str_replace('_',' ',$estado)) }}</option>@endforeach</select></label>
        <label class="field">Desde <input class="control" type="date" name="desde" value="{{ request('desde') }}"></label>
        <label class="field">Hasta <input class="control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
        <label class="field">Por página <select class="control" name="per_page">@foreach ([10,20,50] as $cantidad)<option @selected((int) request('per_page',10)===$cantidad)>{{ $cantidad }}</option>@endforeach</select></label>
        <div class="clientes-acciones"><x-acciones-filtros :limpiar="url()->current()" /></div>
    </form>
    <div class="reserva-lista">
        @forelse ($filas as $fila)
            <article class="card ficha-operacion ficha-comercio">
                <div>
                    <div class="ficha-meta">
                        @unless($cliente)<strong>{{ $fila->referencia() }}</strong>@endunless
                        <span class="reserva-estado pedido-{{ $fila->estado }}">{{ $tipo === 'pedidos' ? $fila->estadoEntrega() : \App\Models\Venta::ETIQUETAS[$fila->estado] }}</span>
                    </div>
                    <h2><x-identidad-admin :registro="$fila->cliente" :nombre="$fila->cliente?->nombre ?? 'Venta de mostrador'" /></h2>
                    <time datetime="{{ $fila->created_at->toIso8601String() }}">{{ $fila->created_at->timezone('America/Tegucigalpa')->locale('es')->isoFormat('D MMM YYYY · HH:mm') }}</time>
                </div>
                <strong class="ficha-monto">L {{ $fila->total }}</strong>
                @if ($papelera)<form method="POST" action="{{ route('comercio.ventas.restaurar',$fila->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                @else
                    <div class="clientes-acciones ficha-comercio-acciones">
                        <a class="button button-outline" href="{{ route($cliente ? 'comercio.mis-pedidos.show' : 'comercio.'.$tipo.'.show',$fila) }}">Ver detalle</a>
                        @if (!$cliente && (($tipo === 'pedidos' && $fila->estado === 'cancelado') || ($tipo === 'ventas' && $fila->estado === 'anulada')))
                            @can('administrar', \App\Models\Venta::class)
                                <form method="POST" action="{{ route('comercio.'.$tipo.'.delete', $fila) }}" onsubmit="return confirm('¿Eliminar este registro del listado?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="button button-outline ficha-eliminar">Eliminar</button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @endif
            </article>
        @empty <div class="card"><h2>No hay resultados</h2><p>Prueba con otros criterios.</p></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$filas])
</div>
@endsection
