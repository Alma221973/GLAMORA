<form class="clientes-filtros servicios-filtros {{ request()->routeIs('servicios.catalogo') ? 'filtros-publicos' : '' }}" method="get" action="{{ $rutaFiltros }}" aria-label="Filtrar servicios">
    @php
        $campos = ['q' => ['Buscar servicio', 'search'], 'precio_desde' => ['Precio mínimo (L)', 'number'], 'precio_hasta' => ['Precio máximo (L)', 'number']];
        $opciones = ['categoria' => ['Categoría', $categorias], 'per_page' => ['Por página', $cantidades]];
        if (request()->routeIs('servicios.catalogo')) unset($opciones['per_page']);
        if ($administrador) {
            $opciones['estado'] = ['Estado', \App\Models\Servicio::ESTADOS];
        }
    @endphp
    @foreach ($campos as $campo => [$etiqueta, $tipo])
        @php($valor = old($campo, $criterios[$campo] ?? ''))
        <div class="field {{ $campo === 'q' ? 'clientes-busqueda' : '' }}">
            <label for="{{ $campo }}">{{ $etiqueta }}</label>
            <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}" value="{{ is_scalar($valor) ? $valor : '' }}"
                   @if ($tipo === 'number') min="0" max="99999999.99" step="0.01" @else maxlength="100" placeholder="{{ request()->routeIs('servicios.catalogo') ? 'Nombre o categoría' : 'Código, nombre o categoría' }}" @endif
                   @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
            @error($campo)<span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>@enderror
        </div>
    @endforeach
    @foreach ($opciones as $campo => [$etiqueta, $valores])
        @php($actual = old($campo, $criterios[$campo] ?? ($campo === 'per_page' ? 10 : '')))
        <div class="field">
            <label for="{{ $campo }}">{{ $etiqueta }}</label>
            <select class="control" id="{{ $campo }}" name="{{ $campo }}"
                    @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
                @if ($campo !== 'per_page')<option value="">{{ $campo === 'categoria' ? 'Todas' : 'Todos' }}</option>@endif
                @foreach ($valores as $valor)
                    <option value="{{ $valor }}" @selected(is_scalar($actual) && (string) $actual === (string) $valor)>{{ $campo === 'estado' ? ucfirst($valor) : $valor }}</option>
                @endforeach
            </select>
            @error($campo)<span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>@enderror
        </div>
    @endforeach
    <div class="clientes-acciones">
        <button class="button button-primary" type="submit">Buscar</button>
        <a class="button button-outline" href="{{ $rutaFiltros }}">Limpiar filtros</a>
    </div>
    @error('page')<p class="notice notice-error clientes-error-filtros" role="alert">{{ $message }}</p>@enderror
</form>
