@if ($errors->any())
    <ul class="notice notice-error" role="alert">
        @foreach ($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach
    </ul>
@endif
