<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Kostopia') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="homey-shell">
        <div class="min-h-screen">
            @include('layouts.navigation')
            @isset($header)
                <header class="border-b border-[var(--border)] bg-[var(--paper)]">
                    <div class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">{{ $header }}</div>
                </header>
            @endisset
            <main>{{ $slot }}</main>
        </div>
    </body>
</html>