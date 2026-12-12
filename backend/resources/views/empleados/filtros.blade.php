@php
    $ruta = route($papelera ? 'empleados.papelera' : 'empleados.index');
    $campos = ['q' => ['Buscar empleado', 'search']];
    if ($administrador) {
        $campos += ['fecha_desde' => ['Ingresó desde', 'date'], 'fecha_hasta' => ['Ingresó hasta', 'date']];
    }
@endphp

<form class="clientes-filtros" method="GET" action="{{ $ruta }}" aria-label="Buscar y filtrar empleados">
    @foreach ($campos as $campo => [$etiqueta, $tipo])
        @php($valor = old($campo, $criterios[$campo] ?? ''))
        <div class="field {{ $campo === 'q' ? 'clientes-busqueda' : '' }}">
            <label for="{{ $campo }}">{{ $etiqueta }}</label>
            <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}"
                   value="{{ is_scalar($valor) ? $valor : '' }}"
                   @if ($campo === 'q') placeholder="Nombre o cargo" maxlength="100" @endif
                   @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
            @error($campo)
                <span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>
            @enderror
        </div>
    @endforeach

    @if ($administrador)
        <div class="field">
            <label for="estado">Estado laboral</label>
            <select class="control" id="estado" name="estado">
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado }}" @selected(old('estado', $criterios['estado'] ?? '') === $estado)>{{ ucfirst($estado) }}</option>
                @endforeach
            </select>
            @error('estado')<span class="field-error" role="alert">{{ $message }}</span>@enderror
        </div>
    @endif

    <div class="field">
        <label for="per_page">Por página</label>
        <select class="control" id="per_page" name="per_page">
            @foreach ($cantidades as $cantidad)
                <option value="{{ $cantidad }}" @selected((string) $cantidad === (string) ($criterios['per_page'] ?? 10))>{{ $cantidad }}</option>
            @endforeach
        </select>
        @error('per_page')<span class="field-error" role="alert">{{ $message }}</span>@enderror
    </div>

    <div class="clientes-acciones">
        <button class="button button-primary" type="submit">Aplicar</button>
        <a class="button button-outline" href="{{ $ruta }}">Limpiar filtros</a>
    </div>

    @error('page')<p class="notice notice-error clientes-error-filtros" role="alert">{{ $message }}</p>@enderror
</form>
