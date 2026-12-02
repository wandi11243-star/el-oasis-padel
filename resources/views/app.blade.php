<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="color-scheme: light">
    <head>
        <meta charset="utf-8">
        @php($portal = \App\Services\PwaPortal::forRequest(request()))
        <meta name="viewport" content="width=device-width, initial-scale=1{{ $portal?->value === 'hris' ? ', viewport-fit=cover' : '' }}">
        @if ($portal)
            <link rel="manifest" href="/{{ $portal->value }}.webmanifest">
            <meta name="apple-mobile-web-app-capable" content="yes">
        @endif

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f2f7f6;
            }

        </style>

        <link rel="icon" href="/favicon.ico?v=2" sizes="48x48">
        <link rel="icon" href="/favicon-32x32.png?v=2" type="image/png" sizes="32x32">
        <link rel="apple-touch-icon" href="{{ $portal ? '/images/brand/'.$portal->value.'/apple-touch-icon-180.png' : '/apple-touch-icon.png?v=2' }}">
        <meta name="theme-color" content="#0B2540">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
