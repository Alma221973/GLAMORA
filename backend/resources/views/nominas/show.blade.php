@extends('layouts.admin')
@section('title','Nómina #'.$nomina->id.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>Nómina #{{ $nomina->id }}</h1><p><x-identidad-admin :registro="$nomina->empleado" /> · {{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</p>
        <span class="reserva-estado">{{ $nomina->estado === 'aprobada' && $nomina->total_neto === '0.00' ? 'Por cerrar sin saldo' : \App\Models\Nomina::ETIQUETAS[$nomina->estado] }}</span></div><a class="button button-outline" href="{{ route('nominas.index') }}">Volver</a></header>
    @include('reservaciones.mensajes')
    @if (session('exito'))<p class="notice" role="status">{{ session('exito') }}</p>@endif
    <a class="clientes-volver" href="{{ route('nominas.index', ['empleado_id' => $nomina->empleado_id]) }}">Ver nóminas de este empleado</a>
    @if (in_array($nomina->estado, ['pagada', 'sin_saldo'], true))
        @include('nominas.comprobante-ficha')
    @else
    <section class="card reserva-formulario">
        @if ($nomina->estado === 'borrador')
            <p class="field-help">Revisa el cálculo antes de aprobarlo. La aprobación fija los importes y deja pendiente el registro del pago.</p>
        @elseif ($nomina->estado === 'aprobada' && $nomina->total_neto !== '0.00')
            <p class="field-help">Registra el pago solo después de entregar el dinero. Esta acción no realiza una transferencia bancaria.</p>
        @endif
        <dl class="clientes-datos">
            <div><dt>Salario base</dt><dd>L {{ $nomina->salario_base }}</dd></div>
            <div><dt>Base comisionable</dt><dd>L {{ $nomina->base_comisionable }}</dd></div>
            <div><dt>Comisión ({{ $nomina->porcentaje_comision }} %)</dt><dd>L {{ $nomina->comision }}</dd></div>
            <div><dt>Deducciones</dt><dd>L {{ $nomina->deducciones }}</dd></div>
            @if ($nomina->motivo_deduccion)<div><dt>Motivo de deducción</dt><dd>{{ $nomina->motivo_deduccion }}</dd></div>@endif
            @if ($nomina->pagado_at)<div><dt>Pago registrado en Honduras</dt><dd>{{ $nomina->pagado_at->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }} · {{ $nomina->pagador?->name }}</dd></div>@endif
        </dl>
        <div class="caja-importe"><span>Total neto</span><strong class="comercio-total nomina-total">L {{ $nomina->total_neto }}</strong></div>
        <div class="clientes-acciones">
            @if ($nomina->periodo->estado === 'abierto')
                @if ($nomina->estado === 'borrador')
                    <a class="button button-outline" href="{{ route('nominas.edit',$nomina) }}">Editar borrador</a>
                    <form method="POST" action="{{ route('nominas.aprobar',$nomina) }}" onsubmit="return confirm('¿Aprobar el cálculo y fijar sus importes?')">@csrf<button class="button button-primary">Aprobar cálculo</button></form>
                @elseif ($nomina->estado === 'aprobada')
                    @if ($nomina->total_neto === '0.00')
                        <form method="POST" action="{{ route('nominas.sin-saldo',$nomina) }}">@csrf<button class="button button-primary">Cerrar sin saldo</button></form>
                    @else
                        <form method="POST" action="{{ route('nominas.pagar',$nomina) }}" onsubmit="return confirm('¿Confirmas que el pago ya fue realizado?')">
                            @csrf <input type="hidden" name="clave_pago" value="{{ old('clave_pago',$clavePago) }}"><button class="button button-primary">Registrar pago</button>
                        </form>
                    @endif
                @endif
                @if (in_array($nomina->estado,['borrador','aprobada'],true))
                    <form method="POST" action="{{ route('nominas.anular',$nomina) }}" onsubmit="return confirm('¿Anular esta nómina?')">@csrf<button class="button button-outline">Anular</button></form>
                @endif
            @endif
        </div>
    </section>
    @endif
</div>
@endsection
