<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#391423">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @viteReactRefresh
    @vite('resources/js/app.tsx')
    <x-inertia::head>
        <title>PrepAI</title>
    </x-inertia::head>
</head>
<body>
    <x-inertia::app />
</body>
</html>
