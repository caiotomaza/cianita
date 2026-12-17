<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Cianita</title><link rel="icon" type="image/svg+xml" href="/brand/cianita.svg">
    @vite(['resources/css/app.css'])</head>
<body class="management-screen">
    @include('partials.management-header')<main class="account-admin">
<nav><a href="/"><svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4 M10 6l-6 6 6 6"/></svg> Workspace</a><a href="{{ route('folders.index', $vaultId) }}">Pastas</a></nav>
<h1>Compartilhamentos</h1><p>{{ $vaultName }} · Acesso restrito</p>
<p class="muted">Os acessos se somam. Revogar uma origem não remove outras concessões independentes. Administrar a instância não concede acesso aos cofres.</p>
@if(session('status'))<p role="status" class="status-success">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<section class="management-card"><h2>Conceder acesso</h2>
<form method="post" action="{{ route('sharing.store', $vaultId) }}" class="login-form account-form">
@csrf
<label for="scope">Escopo</label><select id="scope" name="folder_id">
@if($rootAllowed)<option value="">Cofre inteiro</option>@endif
@foreach($folders as $folder)<option value="{{ $folder['id'] }}" @selected((string) old('folder_id', $selectedFolder) === (string) $folder['id'])>{{ $folder['path'] }}</option>@endforeach
</select>
<label for="email">E-mail de conta existente</label><input id="email" name="email" type="email" maxlength="255" autocomplete="off">
<label for="group">Ou grupo do qual você participa</label><select id="group" name="group_id"><option value="">Nenhum</option>@foreach($groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select>
<label for="role">Papel</label><select id="role" name="role"><option value="viewer">Leitor</option><option value="editor">Editor</option><option value="admin">Administrador delegado</option></select>
<fieldset><legend>Permissões adicionais (somente administrador delegado)</legend>
<label><input type="checkbox" name="abilities[]" value="import"> Importar</label>
<label><input type="checkbox" name="abilities[]" value="export"> Exportar cofre inteiro</label>
@if($owner)<label><input type="checkbox" name="abilities[]" value="share"> Conceder acesso (sem redelegação)</label>@endif
</fieldset><button type="submit">Conceder acesso</button></form></section>
<section><h2>Pessoas e grupos com acesso</h2><p>Identificadores e origem preservados; concessões revogadas continuam no histórico.</p>
@if($truncated)<p class="helper">Exibindo até 200 concessões recentes.</p>@endif
@forelse($grants as $grant)<article class="account-record"><h3>Concessão #{{ $grant->id }} · {{ ['viewer'=>'Leitor','editor'=>'Editor','admin'=>'Administrador'][$grant->role] ?? 'Desconhecido' }}</h3>
<p>Escopo: {{ $grant->folder_id === null ? 'Cofre inteiro' : 'Pasta #'.$grant->folder_id }} · {{ $grant->user_id === null ? 'Grupo #'.$grant->group_id : 'Conta #'.$grant->user_id }}</p>
<p>Emissor #{{ $grant->issuer_id }} · {{ $grant->delegated_from_id === null ? 'Direta' : 'Derivada de #'.$grant->delegated_from_id }} · {{ $grant->revoked_at ? 'Revogada em '.$grant->revoked_at : 'Não revogada (efetividade depende dos vínculos)' }}</p>
@if(!$grant->revoked_at)<form method="post" action="{{ route('sharing.revoke', [$vaultId, $grant->id]) }}">@csrf<button class="button-subtle">Revogar concessão</button></form>@endif</article>
@empty<p>Nenhuma concessão gerenciável.</p>@endforelse</section>
@if($owner)<section><h2>Vínculos diretos históricos</h2>@forelse($legacy as $member)<article class="account-record"><p>{{ $member->name }} · {{ $member->email }} · {{ $member->pivot->role }}</p><form method="post" action="{{ route('sharing.legacy.revoke', [$vaultId, $member->id]) }}">@csrf<button class="button-subtle">Remover vínculo direto</button></form></article>@empty<p>Nenhum vínculo histórico.</p>@endforelse</section>@endif
</main></body></html>
