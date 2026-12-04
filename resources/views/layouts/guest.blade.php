<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <title>{{ isset($title) ? $title.' — QuestBoard' : 'QuestBoard — Gamified Productivity' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full overflow-x-hidden bg-[#0b1120] text-slate-100 antialiased selection:bg-blue-500/30 selection:text-blue-100">
    {{ $slot }}
    <x-companion />
</body>
</html>
