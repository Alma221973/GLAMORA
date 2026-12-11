<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="button button-outline" type="submit">Cerrar sesión</button>
</form>
