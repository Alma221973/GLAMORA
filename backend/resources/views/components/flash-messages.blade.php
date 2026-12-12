@if (session('exito'))
    <p class="notice notice-success" role="status">{{ session('exito') }}</p>
@endif
@if (session('error'))
    <p class="notice notice-error" role="alert">{{ session('error') }}</p>
@endif
