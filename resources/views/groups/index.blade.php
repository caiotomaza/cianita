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
    <a class="skip-link" href="#groups-main">Ir para o conteúdo</a>
    <main class="account-admin" id="groups-main" tabindex="-1">
        <nav aria-label="Grupos"><a href="/">Voltar ao workspace</a> <a href="{{ route('groups.index') }}">Grupos e convites</a></nav>
        <h1>Grupos e espaços coletivos</h1>
        <p>Participar de um grupo não concede acesso automaticamente. O acesso depende das permissões efetivas de cada cofre ou pasta.</p>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(!$selected)
        <section class="group-create-panel" aria-labelledby="group-create">
            <details><summary id="group-create">+ Novo grupo</summary>
            <form class="login-form account-form" method="post" action="{{ route('groups.store') }}">
                @csrf
                <label for="group-name">Nome do grupo</label>
                <input id="group-name" name="name" required maxlength="120">
                <button type="submit">Criar grupo</button>
            </form></details>
        </section>
        <section class="group-invitations-panel" aria-labelledby="group-inbox">
            <h2 id="group-inbox">Meus convites</h2>
            @forelse($invitations as $invitation)
                <article class="account-record">
                    <p>{{ $invitation->name }} — válido até {{ $invitation->expires_at }}</p>
                    <form method="post" action="{{ route('groups.action', [$invitation->group_id, 'respond']) }}">
                        @csrf
                        <input type="hidden" name="invitation_id" value="{{ $invitation->id }}">
                        <button name="decision" value="accept">Aceitar convite</button>
                        <button name="decision" value="decline">Recusar convite</button>
                    </form>
                </article>
            @empty<p>Nenhum convite válido.</p>@endforelse
        </section>
        <section class="group-directory" aria-labelledby="my-groups">
            <h2 id="my-groups">Meus grupos</h2>
            <div class="group-card-grid">
                @forelse($data as $group)
                    @include('groups.card', ['group' => $group, 'inspection' => false])
                @empty<p class="group-empty">Nenhum grupo. Crie um grupo ou aceite um convite.</p>@endforelse
            </div>
        </section>
        @if(count($admin_data ?? []))
            <section class="group-directory" aria-labelledby="all-groups"><h2 id="all-groups">Todos os grupos da instância</h2><p class="helper">Consulta administrativa de membros e papéis. Não concede acesso aos cofres.</p><div class="group-card-grid">@foreach($admin_data as $group)@include('groups.card', ['group' => $group, 'inspection' => true])@endforeach</div></section>
        @endif
        @endif
        @if($selected)
            <section class="group-detail-panel" aria-labelledby="selected-group">
                <a class="group-back-link" href="{{ route('groups.index') }}"><svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 5l-7 7 7 7"/></svg> Todos os grupos</a>
                <h2 id="selected-group">{{ $selected['name'] }}</h2>
                @if($selected['inspection'] ?? false)<p class="helper">Consulta administrativa · somente leitura. Nenhum vínculo ou permissão de cofre será criado.</p>@endif
                @if($selected['archived'])
                    <p>Grupo arquivado. Dados e histórico preservados.</p>
                    @if($selected['role'] === 'owner')<form method="post" action="{{ route('groups.action', [$selected['id'], 'restore']) }}">@csrf<button>Restaurar grupo</button></form>@endif
                @endif
                @if(!$selected['archived'] || ($selected['inspection'] ?? false))
                    @if(in_array($selected['role'], ['owner','manager'], true))
                        <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'rename']) }}">
                            @csrf<label for="rename-group">Editar nome</label><input id="rename-group" name="name" value="{{ $selected['name'] }}" required maxlength="120"><button>Salvar nome</button>
                        </form>
                    @endif
                    @if(($selected['role'] === 'owner' || $selected['co_admin']) && !$selected['archived'])
                        <form class="group-invite-form" method="post" action="{{ route('groups.action', [$selected['id'], 'invite']) }}">
                            @csrf<label for="group-email">Adicionar participante</label><div class="group-invite-row"><input id="group-email" name="email" type="email" placeholder="E-mail de uma conta existente" required maxlength="255"><button>Convidar</button></div>
                        </form>
                    @endif
                    <h3>Pessoas com acesso ao grupo</h3>
                    <div class="group-member-list">
                    @foreach($selected['members'] as $member)
                        <article class="group-member-row">
                            <span class="member-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}@if($member->has_avatar)<img alt="" src="{{ url('/groups/'.$selected['id'].'/members/'.$member->user_id.'/avatar') }}">@endif</span>
                            <span class="group-member-name"><strong>{{ $member->name }}</strong><small>{{ $member->co_admin ? 'Administrador' : ['owner'=>'Administrador titular','manager'=>'Gestor','member'=>'Membro'][$member->role] }}</small></span>
                            @if($selected['role'] === 'owner' && $member->role !== 'owner' && !$selected['archived'])
                                <form class="group-role-form" method="post" action="{{ route('groups.action', [$selected['id'], 'change-role']) }}">
                                    @csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}"><label class="sr-only" for="role-{{ $member->user_id }}">Papel de {{ $member->name }}</label><select id="role-{{ $member->user_id }}" name="role"><option value="member" @selected($member->role==='member')>Membro</option><option value="manager" @selected($member->role==='manager')>Gestor</option></select><button>Aplicar</button>
                                </form>
                                <details class="group-member-options"><summary>Mais opções</summary>
                                    <form method="post" action="{{ route('groups.action', [$selected['id'], 'remove']) }}">@csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}"><label><input type="checkbox" required> Confirmar remoção de {{ $member->name }}</label><button>Remover membro</button></form>
                                    <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'transfer']) }}">@csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}"><label for="group-password-{{ $member->user_id }}">Sua senha atual</label><input id="group-password-{{ $member->user_id }}" name="password" type="password" required autocomplete="current-password"><label><input type="checkbox" name="confirm_transfer" value="1" required> Confirmo que deixarei de ser proprietário.</label><button>Transferir titularidade</button></form>
                                </details>
                            @elseif($selected['co_admin'] && !$member->co_admin && $member->role !== 'owner' && !$selected['archived'])
                                <form method="post" action="{{ route('groups.action', [$selected['id'], 'remove']) }}">@csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}"><button>Remover</button></form>
                            @else<span class="group-role-badge">{{ $member->co_admin ? 'Administrador' : ['owner'=>'Administrador titular','manager'=>'Gestor','member'=>'Membro'][$member->role] }}</span>@endif
                        </article>
                    @endforeach
                    </div>
                    @if(($selected['role'] === 'owner' || $selected['co_admin']) && !$selected['archived'])
                        <h3>Convites</h3>
                        @foreach($selected['invitations'] as $invitation)
                            <article class="account-record">
                                <p>Conta #{{ $invitation->recipient_id }} — {{ ['pending'=>'Pendente','accepted'=>'Aceito','declined'=>'Recusado','expired'=>'Expirado','revoked'=>'Revogado'][$invitation->state] }}</p>
                                @if($invitation->state === 'pending')
                                    <form method="post" action="{{ route('groups.action', [$selected['id'], 'revoke-invite']) }}">@csrf<input type="hidden" name="invitation_id" value="{{ $invitation->id }}"><button>Revogar convite</button></form>
                                @endif
                            </article>
                        @endforeach
                        <h3>Associar cofre próprio</h3>
                        <p>A associação não altera a titularidade ou concessões diretas do cofre.</p>
                        @if(count($selected['available_vaults']))
                            <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'associate']) }}">
                                @csrf<label for="collective-vault">Cofre</label><select id="collective-vault" name="vault_id" required>@foreach($selected['available_vaults'] as $vault)<option value="{{ $vault->id }}">{{ $vault->name }}</option>@endforeach</select><button>Associar</button>
                            </form>
                        @else<p>Nenhum cofre próprio disponível.</p>@endif
                        @if($selected['role'] === 'owner')
                            <form method="post" action="{{ route('groups.action', [$selected['id'], 'archive']) }}">@csrf<button>Arquivar grupo</button></form>
                        @else
                            <form method="post" action="{{ route('groups.action', [$selected['id'], 'leave']) }}">@csrf<button>Sair do grupo</button></form>
                        @endif
                    @elseif(in_array($selected['role'], ['member','manager'], true) && !$selected['archived'])
                        <form method="post" action="{{ route('groups.action', [$selected['id'], 'leave']) }}">@csrf<button>Sair do grupo</button></form>
                    @endif
                @endif
                @if(!($selected['inspection'] ?? false))
                <h3>Cofres associados com acesso direto</h3>
                @forelse($selected['vaults'] as $vault)<p>{{ $vault->name }}</p>@empty<p>Nenhum cofre acessível neste espaço.</p>@endforelse
                @endif
                @if($selected['role'] === 'owner')
                    <h3>Histórico recente</h3>
                    @forelse($selected['events'] as $event)<p>{{ $event->created_at }} · {{ $event->action }} · conta #{{ $event->actor_id }}</p>@empty<p>Nenhum evento.</p>@endforelse
                @endif
            </section>
        @endif
        <form method="post" action="/logout">@csrf<button>Sair da conta</button></form>
    </main>
</body>
</html>
