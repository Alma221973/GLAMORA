@php
    $cliente=auth()->user()->role === \App\Enums\UserRole::Cliente;
    $esPedido=$tipo==='pedidos';
    $miPedido = $cliente && $esPedido;
    $pendiente=$esPedido && in_array($registro->estado,['pendiente_retiro','listo_retiro'],true);
@endphp
@extends($cliente ? 'layouts.public' : 'layouts.admin')
@section('title',($miPedido ? 'Mi pedido' : ($esPedido ? 'Pedido' : 'Venta').' #'.$registro->id).' · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    @if ($miPedido)
        @include('comercio.pedido-cliente')
        <section class="card retiro-resumen">
            <h2>Resumen del pedido</h2>
            <div class="bolsa-cuenta"><span>Unidades</span><strong>{{ $registro->detalles->sum('cantidad') }}</strong></div>
            <div class="retiro-importe">
                <span>{{ $pendiente ? 'Total a pagar' : 'Total del pedido' }}</span>
                <strong>L {{ $registro->total }}</strong>
            </div>
            @if ($pendiente)
                <p class="retiro-pago">
                    <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/></svg>
                    Pago pendiente al recoger
                </p>
            @endif
    @else
    <header class="clientes-cabecera"><div><h1>{{ $esPedido ? 'Pedido' : 'Venta' }} {{ $registro->referencia() }}</h1>
        <p><span class="reserva-estado pedido-{{ $registro->estado }}">{{ $tipo === 'pedidos' ? $registro->estadoEntrega() : \App\Models\Venta::ETIQUETAS[$registro->estado] ?? ucfirst(str_replace('_',' ',$registro->estado)) }}</span></p>
        <a class="clientes-volver" href="{{ route($cliente ? 'comercio.mis-pedidos' : 'comercio.'.$tipo) }}"><span aria-hidden="true">←</span> Volver</a></div></header>
    @include('reservaciones.mensajes')
    <section class="card reserva-formulario caja-detalle">
        @if ($esPedido)
            <header>
                <p class="clientes-ceja">{{ $registro->created_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }} · Retiro en el salón</p>
                <h2><x-identidad-admin :registro="$registro->cliente" :nombre="$registro->cliente?->nombre ?? 'Pedido en tienda'" /></h2>
            </header>
            @include('comercio.lineas-pedido')
            <div class="caja-importe">
                <span>{{ $pendiente ? 'Por cobrar al entregar' : 'Total del pedido' }}</span>
                <strong>L {{ $registro->total }}</strong>
            </div>
            @if ($registro->estado === 'recogido' && $registro->venta?->estado === 'finalizada')
                <span class="reserva-estado factura-pagada">✓ Pago completado</span>
            @endif
        @else
            <header>
                <p class="clientes-ceja">{{ $registro->created_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }}</p>
                <h2><x-identidad-admin :registro="$registro->cliente" :nombre="$registro->cliente?->nombre ?? 'Venta de mostrador'" /></h2>
            </header>
            @foreach ($registro->detalles as $d)
                <div class="registro-linea">
                    <div><strong><x-identidad-admin :registro="$d->producto ?? $d->servicio" :nombre="$d->nombre_acordado" /></strong><small class="registro-fecha">{{ $d->cantidad }} × L {{ $d->precio_unitario }}</small></div>
                    <strong>L {{ \App\Actions\GestionarComercio::importe(\App\Actions\GestionarComercio::centavos($d->precio_unitario) * $d->cantidad) }}</strong>
                </div>
            @endforeach
            <div class="caja-importe">
                <span>{{ match ($registro->estado) { 'borrador'=>'Por cobrar', 'anulada'=>'Importe anulado', default=>'Total pagado' } }}</span>
                <strong>L {{ $registro->total }}</strong>
            </div>
            @if ($registro->estado === 'anulada')<p>Motivo de anulación · {{ $registro->motivo_anulacion }}</p>@endif
        @endif
        @if (! $esPedido && $registro->pagos->isNotEmpty())
            <h3 class="pagos-titulo">Pagos registrados</h3>
            @foreach ($registro->pagos as $p)
                <div class="registro-linea"><span>{{ $p->tipo === 'cobro' ? 'Cobro' : 'Reversión' }} · {{ ucfirst($p->metodo) }} · {{ $p->referencia() }}</span><strong>{{ $p->tipo === 'cobro' ? '' : '−' }}L {{ $p->monto }}</strong></div>
            @endforeach
        @endif
    @endif
        @if ($miPedido && $registro->estado === 'recogido' && $registro->venta?->estado === 'finalizada' && auth()->user()->can('view', $registro->venta))
            <span class="reserva-estado factura-pagada">Pagado</span>
            <a class="button button-primary" href="{{ route('comercio.factura', $registro) }}">Ver factura</a>
        @endif
        @unless($cliente)<div class="clientes-acciones caja-documentos">@endunless
        @if (($esPedido && $registro->venta && auth()->user()->can('view',$registro->venta)) || (! $esPedido && $registro->estado!=='borrador'))
            <a class="button button-outline" href="{{ route('comercio.comprobante',$esPedido ? $registro->venta : $registro) }}">Descargar comprobante PDF</a>
        @endif
        @php($ventaBeneficio = $esPedido ? $registro->venta : $registro)
        @if ($ventaBeneficio?->cliente_id && in_array($ventaBeneficio->estado, ['finalizada', 'anulada'], true))
            @can('confirmarBeneficios', [\App\Models\ValoracionServicio::class, $ventaBeneficio])
                <a class="button button-outline" href="{{ route('fidelidad.caja', $ventaBeneficio) }}">Beneficios de fidelidad</a>
            @endcan
        @endif
        @unless($cliente)</div>@endunless
        @if ($esPedido && $registro->estado === 'pendiente_retiro')
            @unless ($cliente)<div class="pedido-acciones">
                <form method="POST" action="{{ route('comercio.pedidos.preparar',$registro) }}">@csrf<button class="button button-primary">Marcar listo para recoger</button></form>
            @endunless
            <form method="POST" action="{{ route($cliente?'comercio.mis-pedidos.cancelar':'comercio.pedidos.cancelar',$registro) }}" onsubmit="return confirm('¿Cancelar el pedido y liberar las unidades apartadas?')">@csrf<button class="button button-outline">Cancelar pedido</button></form>
            @unless ($cliente)</div>@endunless
        @endif
        @if (!$cliente && (($esPedido && $registro->estado === 'listo_retiro') || (!$esPedido && $registro->estado==='borrador')))
            @if (!$esPedido)<a class="button button-outline" href="{{ route('comercio.ventas.edit',$registro) }}">Editar venta</a>@endif
            <form method="POST" action="{{ route('comercio.'.$tipo.'.cobrar',$registro) }}" class="reserva-formulario">
                @csrf<input type="hidden" name="clave_solicitud" value="{{ old('clave_solicitud',$clave) }}">
                <fieldset class="caja-metodo">
                    <legend>Registrar cobro</legend>
                    <div class="caja-campos">
                        <label class="field">Método de pago
                            <select class="control" name="cobros[0][metodo]" required>
                                <option value="">Selecciona el método</option>
                                @foreach (\App\Models\Pago::METODOS as $metodo)
                                    <option @selected(old('cobros.0.metodo') === $metodo) value="{{ $metodo }}">{{ ucfirst($metodo) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field">Monto total (L)
                            <input class="control" name="cobros[0][monto]" value="{{ $registro->total }}" readonly>
                        </label>
                    </div>
                </fieldset>
                <button class="button button-primary">{{ $esPedido ? 'Cobrar y entregar pedido' : 'Confirmar cobro' }}</button>
            </form>
        @endif
        @if (!$esPedido)
            @can('administrar', \App\Models\Venta::class)
                @if ($registro->estado==='borrador')
                    <form method="POST" action="{{ route('comercio.ventas.delete',$registro) }}" onsubmit="return confirm('¿Archivar esta venta sin cobrar?')">@csrf @method('DELETE')<button class="button button-outline">Archivar venta sin cobrar</button></form>
                @elseif ($registro->estado==='finalizada')
                    <details @if($errors->hasAny(['motivo','reversion_confirmada'])) open @endif><summary>Anular venta</summary>
                        <form method="POST" action="{{ route('comercio.ventas.anular',$registro) }}" class="reserva-formulario">@csrf
                            <label class="field">Motivo <input class="control" name="motivo" maxlength="255" value="{{ old('motivo') }}" required></label>
                            @if ($registro->detalles->contains(fn ($d) => $d->producto_id !== null))
                                <label><input type="checkbox" name="devolver" value="1"> Reintegrar al inventario todos los productos devueltos</label>
                            @endif
                            <label><input type="checkbox" name="reversion_confirmada" value="1" required> Confirmo la reversión de los cobros registrados</label>
                            <button class="button button-outline">Confirmar anulación</button>
                        </form>
                    </details>
                @endif
            @endcan
        @endif
    </section>
    @if ($miPedido)</div>@endif
</div>
@endsection
