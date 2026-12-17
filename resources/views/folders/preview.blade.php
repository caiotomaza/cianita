<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cianita</title>
    <link rel="icon" type="image/svg+xml" href="/brand/cianita.svg">
    @vite(['resources/css/app.css'])
</head>
<body class="management-screen">
    @include('partials.management-header')
    <main class="account-admin" id="folder-preview">
        <h1>Revisar alteração</h1>
        <p>De: {{ $impact['from'] }}</p><p>Para: {{ $impact['to'] }}</p>
        @isset($impact['changed_paths'])<p>Caminhos de pasta afetados: {{ $impact['changed_paths'] }}</p>@endisset
        <p role="status">{{ $impact['warning'] }}</p>
        <form method="post" action="{{ $url }}">
            @csrf
            @foreach($fields as $key => $value)
                @if($key !== 'confirm')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <input type="hidden" name="confirm" value="1"><button>Confirmar alteração</button>
        </form>
        <a href="{{ route('folders.index', $vault) }}">Cancelar</a>
    </main>
</body>
</html>
