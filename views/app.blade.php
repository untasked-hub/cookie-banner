<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'CookieBanner') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <meta name="description" content="CookieBanner — add a GDPR-ready cookie consent banner to any site with one script tag.">

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
