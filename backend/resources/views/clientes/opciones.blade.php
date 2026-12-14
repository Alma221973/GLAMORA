@foreach ($clientes as $persona)
    @php($fotoSelector = $persona->fotoPerfilUrl())
    <option value="{{ $persona->id }}" @selected((int) old('cliente_id', $actual ?? null) === $persona->id)
            data-foto="{{ $fotoSelector }}" data-codigo="{{ $persona->referencia() }}" data-nombre="{{ $persona->nombre }}" data-telefono="{{ $persona->telefono ?? '' }}">
        {{ $persona->referencia() }} · {{ $persona->nombre }}{{ filled($persona->telefono ?? null) ? ' · '.$persona->telefono : '' }}
    </option>
@endforeach
