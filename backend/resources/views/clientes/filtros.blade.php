<form class="clientes-filtros" method="GET" action="{{ route($papelera ? 'clientes.papelera' : 'clientes.index') }}" aria-label="Buscar y filtrar clientes">
    @php
        $busqueda = old('q', $criterios['q'] ?? '');
        $porPagina = old('per_page', $criterios['per_page'] ?? 10);
    @endphp
    <div class="field clientes-busqueda">
        <label for="q">Buscar cliente</label>
        <input class="control" id="q" name="q" type="search" maxlength="100"
               placeholder="Código, nombre, teléfono o correo" value="{{ is_string($busqueda) ? $busqueda : '' }}"
               @error('q') aria-invalid="true" aria-describedby="busqueda-error" @enderror>
        @error('q')
            <span class="field-error" id="busqueda-error">{{ $message }}</span>
        @enderror
    </div>

    <div class="field">
        <label for="fecha">Fecha de registro</label>
        @php($fecha = old('fecha', $criterios['fecha'] ?? ''))
        <input class="control" id="fecha" name="fecha" type="date" value="{{ is_string($fecha) ? $fecha : '' }}">
        @error('fecha')<span class="field-error" role="alert">{{ $message }}</span>@enderror
    </div>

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
        <x-acciones-filtros :limpiar="route($papelera ? 'clientes.papelera' : 'clientes.index')" etiqueta="Limpiar filtros" />
    </div>

    @error('page')
        <p class="notice notice-error clientes-error-filtros" role="alert">{{ $message }}</p>
    @enderror
</form>
