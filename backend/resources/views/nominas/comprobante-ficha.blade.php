<section class="factura nomina-comprobante" aria-label="Comprobante de nómina">
    <article class="card">
        <header>
            <div class="factura-marca"><x-brand-leaves /><span>GLAMORA<small>SALÓN DE BELLEZA</small></span></div>
            <h2>Comprobante de nómina</h2>
        </header>
        <div class="factura-datos">
            <div><x-identidad-admin :registro="$nomina->empleado" />
                <div>{{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</div>
            </div>
            <strong>{{ $nomina->estado === 'sin_saldo' ? 'Cerrada sin saldo' : 'Pagada' }}</strong>
        </div>
        <table aria-label="Desglose de nómina">
            <thead><tr><th scope="col">Concepto</th><th scope="col">Importe</th></tr></thead>
            <tbody>
                <tr><td>Salario base</td><td>L {{ $nomina->salario_base }}</td></tr>
                <tr><td>Base comisionable</td><td>L {{ $nomina->base_comisionable }}</td></tr>
                <tr><td>Comisión ({{ $nomina->porcentaje_comision }} %)</td><td>L {{ $nomina->comision }}</td></tr>
                <tr><td>Deducciones</td><td>L {{ $nomina->deducciones }}</td></tr>
            </tbody>
        </table>
        <div class="factura-total"><span>Total neto</span><strong>L {{ $nomina->total_neto }}</strong></div>
        @if ($nomina->estado === 'sin_saldo')
            <p>{{ $nomina->explicacionSinSaldo() }}</p>
        @elseif ($nomina->motivo_deduccion)
            <p>Motivo de deducción · {{ $nomina->motivo_deduccion }}</p>
        @endif
        @if ($nomina->pagado_at)
            <div class="factura-datos"><small>Pago registrado el {{ $nomina->pagado_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }} · Honduras</small></div>
        @endif
        <footer class="clientes-acciones">
            <a class="button button-primary" href="{{ route('nominas.comprobante', $nomina) }}">Descargar PDF</a>
            <a class="button button-outline" href="{{ route('nominas.comprobante', [$nomina, 'vista'=>'imprimir']) }}" target="_blank" rel="noopener">Imprimir PDF ↗</a>
        </footer>
    </article>
</section>
