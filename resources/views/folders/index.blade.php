<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pastas — Cianita</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <main class="account-admin" id="folders-main" tabindex="-1">
        <nav aria-label="Organização"><a href="/">Voltar ao workspace</a></nav>
        <h1>Pastas — {{ $tree['vault_name'] }}</h1>
        <p>Organização lógica, sem movimentar arquivos Markdown. As permissões são resolvidas no servidor para cada escopo.</p>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if($tree['can_share'])<p><a href="{{ route('vaults.sharing', $tree['vault_id']) }}">Consultar compartilhamentos do cofre</a></p>@endif
        @if($tree['can_manage'])
            <section aria-labelledby="rename-vault-heading">
                <h2 id="rename-vault-heading">Renomear cofre</h2>
                <form class="login-form account-form" method="post" action="{{ route('folders.rename-vault', $tree['vault_id']) }}">
                    @csrf
                    <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}">
                    <label for="vault-name">Nome do cofre</label><input id="vault-name" name="name" value="{{ $tree['vault_name'] }}" maxlength="120" required>
                    <button>Renomear cofre</button>
                </form>
            </section>
            <section aria-labelledby="new-folder-heading">
                <h2 id="new-folder-heading">Criar pasta</h2>
                <form class="login-form account-form" action="{{ route('folders.store', $tree['vault_id']) }}" method="post">
                    @csrf
                    <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}">
                    <label for="folder-name">Nome</label><input id="folder-name" name="folder_name" maxlength="240" required>
                    <label for="folder-parent">Pasta superior</label>
                    <select id="folder-parent" name="parent_id"><option value="">Raiz</option>@foreach($tree['folders'] as $parent)@unless($parent['archived'])<option value="{{ $parent['id'] }}">{{ $parent['path'] }}</option>@endunless @endforeach</select>
                    <button>Criar pasta</button>
                </form>
            </section>
        @endif
        <section aria-labelledby="tree-heading">
            <h2 id="tree-heading">Árvore de pastas</h2>
            <p>Raiz</p>
            @forelse($tree['folders'] as $folder)
                <article class="account-record" data-folder-id="{{ $folder['id'] }}">
                    <h3>{{ $folder['path'] }}{{ $folder['archived'] ? ' · Arquivada' : '' }}</h3>
                    @if($folder['can_share'])<p><a href="{{ route('vaults.sharing', [$tree['vault_id'], $folder['id']]) }}">Consultar compartilhamentos da pasta</a></p>@endif
                    @if($tree['can_manage'])
                        @if(!$folder['archived'])
                            <form class="login-form account-form" action="{{ route('folders.action', [$tree['vault_id'], $folder['id'], 'rename']) }}" method="post">
                                @csrf
                                <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}"><input type="hidden" name="version" value="{{ $folder['version'] }}">
                                <label for="rename-{{ $folder['id'] }}">Novo nome</label><input id="rename-{{ $folder['id'] }}" name="folder_name" value="{{ $folder['name'] }}" required maxlength="240">
                                <button>Revisar renomeação</button>
                            </form>
                            <form class="login-form account-form" action="{{ route('folders.action', [$tree['vault_id'], $folder['id'], 'move']) }}" method="post">
                                @csrf
                                <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}"><input type="hidden" name="version" value="{{ $folder['version'] }}">
                                <label for="move-{{ $folder['id'] }}">Destino</label>
                                <select id="move-{{ $folder['id'] }}" name="parent_id"><option value="">Raiz</option>@foreach($tree['folders'] as $parent)@if(!$parent['archived'] && $parent['id'] !== $folder['id'] && !str_starts_with($parent['path'], $folder['path'].'/'))<option value="{{ $parent['id'] }}" @selected($folder['parent_id'] === $parent['id'])>{{ $parent['path'] }}</option>@endif @endforeach</select>
                                <button>Revisar movimento</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('folders.action', [$tree['vault_id'], $folder['id'], $folder['archived'] ? 'restore' : 'archive']) }}">
                            @csrf
                            <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}"><input type="hidden" name="version" value="{{ $folder['version'] }}">
                            <button>{{ $folder['archived'] ? 'Restaurar pasta' : 'Arquivar pasta' }}</button>
                        </form>
                    @endif
                </article>
            @empty<p>Nenhuma pasta.</p>@endforelse
        </section>
        <section aria-labelledby="folder-notes">
            <h2 id="folder-notes">Notas</h2>
            @php($paths = array_column($tree['folders'], 'path', 'id'))
            @forelse($tree['notes'] as $note)
                <article class="account-record">
                    <p>{{ $note->title }} — {{ $note->folder_id === null ? 'Raiz' : ($paths[$note->folder_id] ?? 'Indisponível') }}</p>
                    @if($tree['can_manage'])
                        <form class="login-form account-form" action="{{ route('folders.note', [$tree['vault_id'], $note->id]) }}" method="post">
                            @csrf
                            <input type="hidden" name="tree_version" value="{{ $tree['tree_version'] }}"><input type="hidden" name="version" value="{{ $note->version }}">
                            <label for="note-dest-{{ $note->id }}">Destino da nota</label>
                            <select id="note-dest-{{ $note->id }}" name="parent_id"><option value="">Raiz</option>@foreach($tree['folders'] as $parent)@unless($parent['archived'])<option value="{{ $parent['id'] }}" @selected($note->folder_id === $parent['id'])>{{ $parent['path'] }}</option>@endunless @endforeach</select>
                            <button>Revisar movimento da nota</button>
                        </form>
                    @endif
                </article>
            @empty<p>Nenhuma nota ativa.</p>@endforelse
        </section>
    </main>
</body>
</html>
