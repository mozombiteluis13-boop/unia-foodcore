<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? 'UNIA FoodCore' }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/kiosco/logo-unia.png') }}">
        <link rel="shortcut icon" type="image/png" href="{{ asset('images/kiosco/logo-unia.png') }}">
        
        <!-- Tailwind CSS CDN -->
        <script src="https://cdn.tailwindcss.com"></script>

        <!-- Leaflet para mapa UNIA en Delivery -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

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