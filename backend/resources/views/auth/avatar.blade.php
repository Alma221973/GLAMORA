<span class="perfil-avatar">
    @if ($conFoto)<img src="{{ route('perfil.foto') }}" alt="Foto de perfil">
    @else {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }} @endif
</span>
