<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'DigiFix') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-swiss-text antialiased bg-swiss-bg">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10">
            <div class="text-center mb-6 max-w-md">
                <a href="/" class="inline-flex items-center justify-center mb-3">
                    <img src="{{ asset('images/LogoDigision-bgclear.png') }}" alt="Logo Digision" class="h-16 w-16 rounded-lg object-contain">
                </a>
                <h1 class="text-2xl font-bold text-swiss-text">DigiFix</h1>
                <p class="mt-1 text-sm text-swiss-muted">
                    Sistem Ticketing Perbaikan &amp; Pemeliharaan Fasilitas PT Digital Decision Indonesia
                </p>
            </div>

            <div class="w-full sm:max-w-md px-6 py-6 bg-swiss-surface border border-swiss-border rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
