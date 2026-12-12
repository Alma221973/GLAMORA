@php
    $cliente=auth()->user()->role === \App\Enums\UserRole::Cliente;
    $esPedido=$tipo==='pedidos';
    $pendiente=$esPedido && in_array($registro->estado,['pendiente_retiro','listo_retiro'],true);
@endphp
@extends($cliente ? 'layouts.public' : 'layouts.admin')
@section('title',($esPedido ? 'Pedido' : 'Venta').' #'.$registro->id.' · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera"><div><h1>{{ $esPedido ? 'Pedido' : 'Venta' }} #{{ $registro->id }}</h1>
        <p><span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$registro->estado)) }}</span></p>
        <a href="{{ route($cliente ? 'comercio.mis-pedidos' : 'comercio.'.$tipo) }}">Volver</a></div></header>
    @include('reservaciones.mensajes')
    <section class="card reserva-formulario">
        <ul>@foreach ($registro->detalles as $d)<li>{{ $d->cantidad }} × {{ $d->nombre_acordado }} · L {{ $d->precio_unitario }}</li>@endforeach</ul>
        <strong class="comercio-total">L {{ $registro->total }}</strong>
        @if ($esPedido && $pendiente)<p>Pago pendiente al recoger</p>@endif
        @if (! $esPedido && $registro->pagos->isNotEmpty())
            <h2>Pagos registrados</h2><ul>@foreach ($registro->pagos as $p)<li>{{ ucfirst($p->tipo) }} · {{ ucfirst($p->metodo) }} · L {{ $p->monto }}</li>@endforeach</ul>
        @endif
        @if (($esPedido && $registro->venta && auth()->user()->can('view',$registro->venta)) || (! $esPedido && $registro->estado!=='borrador'))
            <a class="button button-outline" href="{{ route('comercio.comprobante',$esPedido ? $registro->venta : $registro) }}">Descargar comprobante PDF</a>
        @endif
        @php($ventaBeneficio = $esPedido ? $registro->venta : $registro)
        @if ($ventaBeneficio?->cliente_id && in_array($ventaBeneficio->estado, ['finalizada', 'anulada'], true))
            @can('confirmarBeneficios', [\App\Models\ValoracionServicio::class, $ventaBeneficio])
                <a class="button button-outline" href="{{ route('fidelidad.caja', $ventaBeneficio) }}">Beneficios de fidelidad</a>
            @endcan
        @endif
        @if ($pendiente)
            @if (!$cliente && $registro->estado==='pendiente_retiro')
                <form method="POST" action="{{ route('comercio.pedidos.preparar',$registro) }}">@csrf<button class="button button-outline">Listo para retirar</button></form>
            @endif
            <form method="POST" action="{{ route($cliente?'comercio.mis-pedidos.cancelar':'comercio.pedidos.cancelar',$registro) }}" onsubmit="return confirm('¿Cancelar el pedido y liberar las unidades apartadas?')">@csrf<button class="button button-outline">Cancelar pedido</button></form>
        @endif
        @if (!$cliente && ($pendiente || (!$esPedido && $registro->estado==='borrador')))
            @if (!$esPedido)<a class="button button-outline" href="{{ route('comercio.ventas.edit',$registro) }}">Editar borrador</a>@endif
            <form method="POST" action="{{ route('comercio.'.$tipo.'.cobrar',$registro) }}" class="reserva-formulario">
                @csrf<input type="hidden" name="clave_solicitud" value="{{ old('clave_solicitud',$clave) }}">
                <fieldset><legend>Registrar cobro</legend>
                    @for($i=0;$i<2;$i++)
                        <div class="reserva-filtros">
                            <label class="field">Método {{ $i+1 }} <select class="control" name="cobros[{{ $i }}][metodo]" @required($i===0)>
                                <option value="">{{ $i===0?'Selecciona':'Segundo método (opcional)' }}</option>
                                @foreach (\App\Models\Pago::METODOS as $metodo)<option @selected(old("cobros.$i.metodo")===$metodo) value="{{ $metodo }}">{{ ucfirst($metodo) }}</option>@endforeach
                            </select></label>
                            <label class="field">Monto (L) <input class="control" name="cobros[{{ $i }}][monto]" type="number" min="0.01" step="0.01" @required($i===0) value="{{ old("cobros.$i.monto",$i===0?$registro->total:null) }}"></label>
                        </div>
                    @endfor
                </fieldset>
                <button class="button button-primary">Confirmar cobro</button>
            </form>
        @endif
        @if (!$esPedido)
            @can('administrar', \App\Models\Venta::class)
                @if ($registro->estado==='borrador')
                    <form method="POST" action="{{ route('comercio.ventas.delete',$registro) }}" onsubmit="return confirm('¿Archivar este borrador?')">@csrf @method('DELETE')<button class="button button-outline">Archivar borrador</button></form>
                @elseif ($registro->estado==='finalizada')
                    <details><summary>Anular venta</summary>
                        <form method="POST" action="{{ route('comercio.ventas.anular',$registro) }}" class="reserva-formulario">@csrf
                            <label class="field">Motivo <input class="control" name="motivo" maxlength="255" required></label>
                            <label><input type="checkbox" name="devolver" value="1"> Las unidades fueron devueltas al inventario</label>
                            <label><input type="checkbox" name="reversion_confirmada" value="1" required> Confirmo la reversión de los cobros registrados</label>
                            <button class="button button-outline">Confirmar anulación</button>
                        </form>
                    </details>
                @endif
            @endcan
        @endif
    </section>
</div>
@endsection
