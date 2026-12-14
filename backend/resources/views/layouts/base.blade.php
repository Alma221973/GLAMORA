<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/svg+xml" href="{{ asset('glamora-icon.svg') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'GLAMORA · Salón de belleza')</title>
    <script>
        try {
            const savedTheme = localStorage.getItem('glamora-theme');
            if (['light', 'dark'].includes(savedTheme)) document.documentElement.dataset.theme = savedTheme;
        } catch {}
    </script>
    <link rel="stylesheet" href="{{ asset('glamora.css') }}">
    <script src="{{ asset('glamora.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#contenido">Saltar al contenido</a>
    @yield('shell')
</body>
</html>
