<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Admin — Toko Baju Online</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=Roboto+Slab:wght@700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
        @stack('styles')
    </head>
    <body class="admin-body">
        <div class="admin-shell">
            @include('layouts.navigation')

            @isset($header)
                <header class="admin-pagehead">
                    <div class="admin-pagehead__inner">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="admin-content">
                {{ $slot }}
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
