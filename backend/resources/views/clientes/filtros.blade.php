<form class="clientes-filtros" method="GET" action="{{ route($papelera ? 'clientes.papelera' : 'clientes.index') }}" aria-label="Buscar y filtrar clientes">
    @php
        $busqueda = old('q', $criterios['q'] ?? '');
        $porPagina = old('per_page', $criterios['per_page'] ?? 10);
    @endphp
    <div class="field clientes-busqueda">
        <label for="q">Buscar cliente</label>
        <input class="control" id="q" name="q" type="search" maxlength="100"
               placeholder="Nombre, teléfono o correo" value="{{ is_string($busqueda) ? $busqueda : '' }}"
               @error('q') aria-invalid="true" aria-describedby="busqueda-error" @enderror>
        @error('q')
            <span class="field-error" id="busqueda-error">{{ $message }}</span>
        @enderror
    </div>

    @foreach (['fecha_desde' => 'Registrado desde', 'fecha_hasta' => 'Registrado hasta'] as $campo => $etiqueta)
        @php($fecha = old($campo, $criterios[$campo] ?? ''))
        <div class="field">
            <label for="{{ $campo }}">{{ $etiqueta }}</label>
            <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="date"
                   value="{{ is_string($fecha) ? $fecha : '' }}"
                   @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
            @error($campo)
                <span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>
            @enderror
        </div>
    @endforeach

    <div class="field">
        <label for="per_page">Por página</label>
        <select class="control" id="per_page" name="per_page"
                @error('per_page') aria-invalid="true" aria-describedby="cantidad-error" @enderror>
            @foreach ($cantidades as $cantidad)
                <option value="{{ $cantidad }}" @selected(is_scalar($porPagina) && (string) $porPagina === (string) $cantidad)>{{ $cantidad }}</option>
            @endforeach
        </select>
        @error('per_page')
            <span class="field-error" id="cantidad-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="clientes-acciones">
        <button class="button button-primary" type="submit">Aplicar</button>
        <a class="button button-outline" href="{{ route($papelera ? 'clientes.papelera' : 'clientes.index') }}">Limpiar filtros</a>
    </div>

    @error('page')
        <p class="notice notice-error clientes-error-filtros" role="alert">{{ $message }}</p>
    @enderror
</form>
