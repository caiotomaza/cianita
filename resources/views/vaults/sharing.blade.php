<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Compartilhamentos — Cianita</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <main class="account-admin" id="sharing-main" tabindex="-1">
        <nav aria-label="Compartilhamentos"><a href="{{ route('folders.index', $sharing['vault_id']) }}">Voltar às pastas</a></nav>
        <h1>Compartilhamentos — {{ $sharing['scope_name'] }}</h1>
        <p>Consulta de origens de acesso. Não permite alterar concessões nesta etapa.</p>
        @if($sharing['coverage'] === 'issued')
            <p>São exibidas somente concessões emitidas por você, dentro da sua delegação atual. Esta não é a audiência completa.</p>
        @else
            <p>São exibidas as origens diretas e herdadas do escopo selecionado, sem expandir membros de grupos.</p>
        @endif
        <p>Uma origem elegível não garante acesso efetivo a todos os recursos. Revogação não recupera cópias já entregues.</p>
        @forelse($sharing['entries'] as $entry)
            <article class="account-record">
                <h2>{{ $entry['name'] }} — {{ $entry['principal_type'] === 'user' ? 'Usuário' : 'Grupo' }} #{{ $entry['principal_id'] }}</h2>
                <p>{{ ['owner' => 'Proprietário', 'admin' => 'Administrador delegado', 'editor' => 'Editor', 'viewer' => 'Leitor'][$entry['role']] ?? 'Indisponível' }}</p>
                <p>{{ $entry['origin'] === 'direct' ? 'Direta' : 'Herdada' }} · {{ ['owner' => 'Titularidade', 'legacy' => 'Vínculo legado', 'explicit' => 'Concessão explícita'][$entry['source']] }}</p>
                <p>{{ $entry['eligible'] ? 'Origem elegível' : 'Origem inativa ou inválida' }}</p>
                @if($entry['delegated'])
                    <p>Capacidades adicionais: {{ implode(', ', array_map(fn ($ability) => ['import' => 'importar', 'export' => 'exportar', 'share' => 'compartilhar'][$ability], $entry['delegated'])) }}</p>
                @endif
            </article>
        @empty
            <p>Nenhuma concessão neste recorte.</p>
        @endforelse
    </main>
</body>
</html>
