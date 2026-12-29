<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('employees.partials.profile-meta-tags', [
        'meta' => $meta ?? null,
        'fallbackTitle' => $title ?? 'Employee Profile — Waldo Kamkaj',
    ])
    <x-favicon />
    <x-brand-theme-head />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100;200;300;400;500;600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    @filamentStyles
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/welcome-3d.js', 'resources/css/filament/kamkaj/theme.css'])
</head>
<body class="min-h-screen antialiased selection:bg-orange-500/20">
    {{ $slot }}

    @livewire('notifications')
    @filamentScripts
    @livewireScripts
    @include('components.id-photo-upload-guard')
    @include('components.deploy-maintenance-wall', ['standalonePolling' => true])
</body>
</html>
