<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? 'UNIA Comedor' }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/kiosco/logo-unia.png') }}">
        <link rel="shortcut icon" type="image/png" href="{{ asset('images/kiosco/logo-unia.png') }}">
        <meta name="description" content="UNIA Comedor - Haz tu pedido de comedor y kiosco en línea para estudiantes de la UNIA.">
        <meta name="robots" content="index, follow">
        <meta name="google-site-verification" content="kN7n5i30mGUDbJ4jzGJp9O1ruEnL99ud-XcwEShp86w" />
        
        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>

        <!-- Obligatorio para que Livewire funcione -->
        @livewireStyles
    </head>
    <body class="bg-gray-100 text-gray-900">
        {{ $slot }}

        <!-- Obligatorio para que Livewire procese los clics -->
        @livewireScripts

        @auth
            @if (!request()->is('estudiante/*', 'registro', 'historial-estudiante', 'login'))
                @include('partials.alerta-cocina')
            @endif
        @endauth
    </body>
</html>