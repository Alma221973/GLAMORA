@if ($paginas->hasPages())
    <nav class="clientes-acciones reserva-pasos" aria-label="Paginación">
        @if ($paginas->previousPageUrl())<a class="button button-outline" href="{{ $paginas->previousPageUrl() }}">Anterior</a>@endif
        <span>Página {{ $paginas->currentPage() }} de {{ $paginas->lastPage() }}</span>
        @if ($paginas->nextPageUrl())<a class="button button-outline" href="{{ $paginas->nextPageUrl() }}">Siguiente</a>@endif
    </nav>
@endif
