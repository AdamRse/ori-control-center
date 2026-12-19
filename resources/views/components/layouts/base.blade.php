{{-- Base HTML document: head (meta, anti-flash theme, Vite assets) + body slot. Shared by every page. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        {{-- Real-time config for resources/js/core/echo.js (null port = same origin, through the host NGINX) --}}
        <meta name="occ-live" content="{{ json_encode(['key' => config('broadcasting.connections.reverb.key'), 'port' => config('occ.live.client_port'), 'hiddenTimeout' => config('occ.live.hidden_timeout')]) }}">
    @endauth
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @include('partials.theme-init')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->class('min-h-dvh bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100') }}>
    {{ $slot }}
</body>
</html>
