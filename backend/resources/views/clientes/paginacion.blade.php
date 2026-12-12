@if ($paginator->hasPages())
    <nav class="clientes-paginacion" aria-label="{{ $etiqueta ?? 'Páginas del directorio' }}">
        @if ($paginator->previousPageUrl())
            <a class="button button-outline" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $pagina => $url)
                    @if ($pagina === $paginator->currentPage())
                        <span class="button button-primary" aria-current="page" aria-label="Página {{ $pagina }}">{{ $pagina }}</span>
                    @else
                        <a class="button button-outline" href="{{ $url }}" aria-label="Página {{ $pagina }}">{{ $pagina }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->nextPageUrl())
            <a class="button button-outline" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
        @endif
    </nav>
@endif
