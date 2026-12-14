@if ($fotoPerfil = $cliente->fotoPerfilUrl())
    <img class="clientes-inicial" src="{{ $fotoPerfil }}" loading="lazy" alt="">
@else
    <x-retrato :persona="$cliente" />
@endif
