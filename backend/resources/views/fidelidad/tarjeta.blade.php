@extends('layouts.public')
@section('title','Mis beneficios · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera">
        <div><h1>Mis beneficios</h1><p>Presenta tu tarjeta en caja para canjear una cortesía.</p></div>
        <a class="button button-outline" href="{{ route('servicios.catalogo') }}">Ver servicios</a>
    </header>
    @include('reservaciones.mensajes')
    <div class="fidelidad-panel">
        <section class="fidelidad-tarjeta" aria-labelledby="tarjeta-titulo">
            <div class="fidelidad-marca"><x-brand-leaves /><h2 id="tarjeta-titulo">Tarjeta GLAMORA</h2></div>
            <div><p class="fidelidad-titular">{{ $cliente->nombre }}</p><strong class="fidelidad-saldo">{{ number_format($saldo['disponible']) }}</strong> <span>puntos disponibles</span></div>
            <p>{{ number_format($saldo['acumulado']) }} puntos acumulados</p>
            <p>Ganas 1 punto por cada L 100 de una compra pagada en su totalidad.</p>
            @if ($saldo['por_compensar'])
                <p>{{ number_format($saldo['por_compensar']) }} puntos por compensar con tus próximas compras.</p>
            @endif
        </section>
        <section class="card reserva-formulario" aria-labelledby="beneficios-titulo">
            <h2 id="beneficios-titulo">Tus cortesías</h2>
            @if ($cumpleanos['saludo'])
                <div class="notice"><strong>{{ $cumpleanos['saludo'] }}</strong>
                    <p>{{ $cumpleanos['disponible'] ? $cumpleanos['beneficio'].' disponible este mes.' : 'El beneficio de este año no está disponible.' }}</p>
                </div>
            @endif
            @foreach ($beneficios as $beneficio)
                @php($servicio = $fotos->get($beneficio['nombre']))
                @php($faltan = $beneficio['puntos'] - $saldo['disponible'])
                <div class="premio">
                    @if($servicio)
                        @include('servicios.imagen')
                    @else
                        <div class="servicio-imagen"><x-brand-leaves /></div>
                    @endif
                    <div>
                        <strong>{{ $beneficio['nombre'] }}</strong> · {{ $beneficio['puntos'] }} puntos
                        <progress aria-label="{{ $beneficio['nombre'] }}" max="{{ $beneficio['puntos'] }}" value="{{ min($beneficio['puntos'], $saldo['disponible']) }}"></progress>
                        <small>{{ $faltan <= 0 ? 'Disponible en caja' : ($faltan === 1 ? 'Te falta 1 punto' : "Te faltan $faltan puntos") }}</small>
                    </div>
                </div>
            @endforeach
        </section>
    </div>
    @if($movimientos->total())
        <details class="card puntos-historial" @if(request()->has('movimientos')) open @endif>
            <summary>Ver movimientos · {{ $movimientos->total() }}</summary>
            @forelse ($movimientos as $movimiento)
                @php($suma = $movimiento->puntos > 0)
                <div class="punto-linea {{ $suma ? 'abono' : 'cargo' }}">
                    <span aria-hidden="true">{{ $suma ? '＋' : '−' }}</span>
                    <div><strong>{{ match($movimiento->tipo) {
                        'acreditacion'=>'Puntos por compra', 'canje'=>'Canje de cortesía',
                        'reversion_acreditacion'=>'Compra anulada', default=>'Puntos devueltos'
                    } }}</strong>
                    @if($movimiento->beneficio_nombre)<br>{{ $movimiento->beneficio_nombre }}@endif
                    <small>{{ $movimiento->created_at->timezone('America/Tegucigalpa')->locale('es')->translatedFormat('d M Y · H:i') }}</small></div>
                    <b>{{ $suma ? '+' : '' }}{{ $movimiento->puntos }} pts</b>
                </div>
            @empty <p>Aún no tienes movimientos.</p>@endforelse
            @include('comercio.paginacion',['paginas'=>$movimientos])
        </details>
    @endif
    <p class="puntos-historial"><a href="{{ route('reservaciones.mias', ['vista'=>'valorar']) }}">Mis reservaciones →</a></p>
</div>
@endsection
