<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Daftar — Toko Baju Online')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700;800&family=Roboto+Slab:wght@700&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/register.css') }}">
    </head>
    <body class="register-body">
        <a class="skip-link" href="#register-form">Lompat ke formulir pendaftaran</a>

        <main class="register-page">
            @yield('content')
        </main>

        <script src="{{ asset('js/register.js') }}" defer></script>
    </body>
</html>
