@extends('layouts.admin')
@section('title','Nómina #'.$nomina->id.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>Nómina #{{ $nomina->id }}</h1><p>{{ $nomina->empleado->nombre }} · {{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</p>
        <span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$nomina->estado)) }}</span></div><a class="button button-outline" href="{{ route('nominas.index') }}">Volver</a></header>
    @include('reservaciones.mensajes')
    <section class="card reserva-formulario">
        <dl class="clientes-datos">
            <div><dt>Salario base</dt><dd>L {{ $nomina->salario_base }}</dd></div>
            <div><dt>Base comisionable</dt><dd>L {{ $nomina->base_comisionable }}</dd></div>
            <div><dt>Comisión ({{ $nomina->porcentaje_comision }} %)</dt><dd>L {{ $nomina->comision }}</dd></div>
            <div><dt>Deducciones</dt><dd>L {{ $nomina->deducciones }}</dd></div>
            @if ($nomina->motivo_deduccion)<div><dt>Motivo de deducción</dt><dd>{{ $nomina->motivo_deduccion }}</dd></div>@endif
            @if ($nomina->pagado_at)<div><dt>Pago registrado en Honduras</dt><dd>{{ $nomina->pagado_at->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }} · {{ $nomina->pagador?->name }}</dd></div>@endif
        </dl>
        <div><span>Total neto</span><strong class="comercio-total nomina-total">L {{ $nomina->total_neto }}</strong></div>
        <div class="clientes-acciones">
            @if (in_array($nomina->estado,['pagada','sin_saldo'],true))
                <a class="button button-primary" href="{{ route('nominas.comprobante',$nomina) }}">Descargar comprobante PDF</a>
            @elseif ($nomina->periodo->estado === 'abierto')
                @if ($nomina->estado === 'borrador')
                    <a class="button button-outline" href="{{ route('nominas.edit',$nomina) }}">Editar borrador</a>
                    <form method="POST" action="{{ route('nominas.aprobar',$nomina) }}" onsubmit="return confirm('¿Aprobar el cálculo y fijar sus importes?')">@csrf<button class="button button-primary">Aprobar</button></form>
                    <form method="POST" action="{{ route('nominas.destroy',$nomina) }}" onsubmit="return confirm('¿Archivar el borrador?')">@csrf @method('DELETE')<button class="button button-outline">Archivar</button></form>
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
</div>
@endsection
