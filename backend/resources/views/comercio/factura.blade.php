@extends('layouts.public')
@section('title', 'Factura · GLAMORA')
@section('content')
<div class="container clientes-pagina factura">
    @if($venta->reservacion_id)
        <a class="clientes-volver" href="{{ route('reservaciones.mias', ['vista'=>'historial']) }}">← Historial de citas</a>
    @else
        <a class="clientes-volver" href="{{ route('comercio.mis-pedidos', ['grupo'=>'recogidos']) }}">← Mis pedidos</a>
    @endif
    <article class="card">
        <header>
            <div class="factura-marca"><x-brand-leaves /><span>GLAMORA<small>SALÓN DE BELLEZA</small></span></div>
            <h1>Factura</h1>
        </header>
        <div class="factura-datos">
            <div>
                <h2>{{ $venta->reservacion_id ? 'Cita en el salón' : 'Retiro en el salón' }}</h2>
                <small>{{ $venta->vendida_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }} · Honduras</small>
            </div>
            <strong>✓ Pagada</strong>
        </div>
        <table aria-label="Detalle de la compra">
            <thead><tr><th>Concepto</th><th>Cant.</th><th>Precio</th><th>Importe</th></tr></thead>
            <tbody>
                @foreach($venta->detalles as $linea)
                    <tr>
                        <td>{{ $linea->nombre_acordado }}</td>
                        <td>{{ $linea->cantidad }}</td>
                        <td>L {{ $linea->precio_unitario }}</td>
                        <td>L {{ \App\Actions\GestionarComercio::importe($linea->cantidad * \App\Actions\GestionarComercio::centavos($linea->precio_unitario)) }}</td>
                    </tr>
                @endforeach
                @foreach($venta->pagos as $pago)
                    <tr><td colspan="3">Cobro · {{ ucfirst(str_replace('_', ' ', $pago->metodo)) }}</td><td>L {{ $pago->monto }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="factura-total">Total pagado <strong>L {{ $venta->total }}</strong></div>
        <p>Gracias por elegir GLAMORA</p>
    </article>
    <footer class="pedido-enlaces">
            <a class="button button-primary" href="{{ route('comercio.comprobante', $venta) }}">Descargar PDF</a>
            <a class="button button-outline" target="_blank" rel="noopener" href="{{ route('comercio.comprobante', [$venta, 'imprimir'=>1]) }}">Imprimir PDF ↗</a>
    </footer>
</div>
@endsection
