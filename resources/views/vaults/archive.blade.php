<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cianita</title><link rel="icon" type="image/svg+xml" href="/brand/cianita.svg">
    @vite(['resources/css/app.css'])</head>
<body class="management-screen">
    @include('partials.management-header')<main class="account-admin"><nav><a href="/"><svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4 M10 6l-6 6 6 6"/></svg> Meu espaço</a></nav><h1>Lixeira do cofre</h1><p>{{ $vaultName }}</p><p class="muted">Notas excluídas podem ser restauradas durante 30 dias. Para restaurar pastas e cofres, abra a lixeira do Meu espaço.</p>
@if(session('status'))<p role="status" class="status-success">{{ session('status') }}</p>@endif
@forelse($notes as $note)<article class="account-record"><h2>{{ $note->title }}</h2><p>Versão {{ $note->version }}</p>
@if(\App\Services\Identity\AccessResolver::scopeAllows($snapshot, 'restore', $note->folder_id))<form method="post" action="{{ route('archive.restore', [$vaultId, $note->id]) }}">@csrf<input type="hidden" name="version" value="{{ $note->version }}"><button class="button-primary">Restaurar nota</button></form>@else<p>Somente leitura</p>@endif</article>
@empty<p>Nenhuma nota disponível para restauração.</p>@endforelse
{{ $notes->links() }}</main></body></html>
