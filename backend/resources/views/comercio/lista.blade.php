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
                <a class="button button-primary" href="{{ route('comercio.pos') }}">Abrir POS</a>
                @if ($tipo==='ventas')
                    @can('administrar', \App\Models\Venta::class)<a class="button button-outline" href="{{ route($papelera ? 'comercio.ventas' : 'comercio.ventas.papelera') }}">{{ $papelera ? 'Volver a ventas' : 'Papelera' }}</a>@endcan
                @endif
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar <input class="control" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Número o cliente"></label>
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach ($estados as $estado)<option value="{{ $estado }}" @selected(request('estado')===$estado)>{{ ucfirst(str_replace('_',' ',$estado)) }}</option>@endforeach</select></label>
        <label class="field">Desde <input class="control" type="date" name="desde" value="{{ request('desde') }}"></label>
        <label class="field">Hasta <input class="control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
        <label class="field">Por página <select class="control" name="per_page">@foreach ([10,20,50] as $cantidad)<option @selected((int) request('per_page',10)===$cantidad)>{{ $cantidad }}</option>@endforeach</select></label>
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ url()->current() }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($filas as $fila)
            <article class="card reserva-fila"><div><strong>#{{ $fila->id }}</strong> <span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$fila->estado)) }}</span><p>{{ $fila->cliente?->nombre ?? 'Venta de mostrador' }} · L {{ $fila->total }}</p></div>
                @if ($papelera)<form method="POST" action="{{ route('comercio.ventas.restaurar',$fila->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                @else <a class="button button-outline" href="{{ route($cliente ? 'comercio.mis-pedidos.show' : 'comercio.'.$tipo.'.show',$fila) }}">Ver detalle</a>@endif
            </article>
        @empty <div class="card"><h2>No hay resultados</h2><p>Prueba con otros criterios.</p></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$filas])
</div>
@endsection
