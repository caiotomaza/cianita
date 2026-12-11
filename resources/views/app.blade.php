<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="cianita-account" content="{{ auth()->id() }}">
    <meta name="cianita-admin" content="{{ auth()->user()->is_instance_admin ? '1' : '0' }}">
    <title>Cianita — Cofres e notas</title>
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
</head>
<body>
    <div id="app"></div>
</body>
</html>
