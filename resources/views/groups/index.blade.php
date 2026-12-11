<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Grupos — Cianita</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    <a class="skip-link" href="#groups-main">Ir para o conteúdo</a>
    <main class="account-admin" id="groups-main" tabindex="-1">
        <nav aria-label="Grupos"><a href="/">Voltar ao workspace</a> <a href="{{ route('groups.index') }}">Grupos e convites</a></nav>
        <h1>Grupos e espaços coletivos</h1>
        <p>Participar de um grupo não concede acesso às notas de um cofre. Até a ACL coletiva, os acessos diretos continuam sendo a única autorização de conteúdo.</p>
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div role="alert" class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <section aria-labelledby="group-create">
            <h2 id="group-create">Criar grupo</h2>
            <form class="login-form account-form" method="post" action="{{ route('groups.store') }}">
                @csrf
                <label for="group-name">Nome do grupo</label>
                <input id="group-name" name="name" required maxlength="120">
                <button type="submit">Criar grupo</button>
            </form>
        </section>
        <section aria-labelledby="group-inbox">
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
        <section aria-labelledby="my-groups">
            <h2 id="my-groups">Meus grupos</h2>
            @forelse($data as $group)
                <p><a href="{{ route('groups.show', $group->id) }}">{{ $group->name }}</a> — {{ ['owner'=>'Proprietário','manager'=>'Gestor','member'=>'Membro'][$group->role] }}{{ $group->archived_at ? ' · Arquivado' : '' }}</p>
            @empty<p>Nenhum grupo.</p>@endforelse
        </section>
        @if($selected)
            <section aria-labelledby="selected-group">
                <h2 id="selected-group">{{ $selected['name'] }}</h2>
                @if($selected['archived'])
                    <p>Grupo arquivado. Dados e histórico preservados.</p>
                    <form method="post" action="{{ route('groups.action', [$selected['id'], 'restore']) }}">@csrf<button>Restaurar grupo</button></form>
                @else
                    @if(in_array($selected['role'], ['owner','manager'], true))
                        <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'rename']) }}">
                            @csrf<label for="rename-group">Editar nome</label><input id="rename-group" name="name" value="{{ $selected['name'] }}" required maxlength="120"><button>Salvar nome</button>
                        </form>
                    @endif
                    <h3>Membros ativos</h3>
                    @foreach($selected['members'] as $member)
                        <article class="account-record">
                            <p>{{ $member->name }} — {{ ['owner'=>'Proprietário','manager'=>'Gestor','member'=>'Membro'][$member->role] }}</p>
                            @if($selected['role'] === 'owner' && $member->role !== 'owner')
                                <form method="post" action="{{ route('groups.action', [$selected['id'], 'change-role']) }}" class="login-form account-form">
                                    @csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}">
                                    <label for="role-{{ $member->user_id }}">Papel</label>
                                    <select id="role-{{ $member->user_id }}" name="role"><option value="member" @selected($member->role==='member')>Membro</option><option value="manager" @selected($member->role==='manager')>Gestor</option></select>
                                    <button>Alterar papel</button>
                                </form>
                                <form method="post" action="{{ route('groups.action', [$selected['id'], 'remove']) }}">
                                    @csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}"><button>Remover membro</button>
                                </form>
                                <details>
                                    <summary>Transferir titularidade</summary>
                                    <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'transfer']) }}">
                                        @csrf<input type="hidden" name="target_id" value="{{ $member->user_id }}">
                                        <label for="group-password-{{ $member->user_id }}">Sua senha atual</label>
                                        <input id="group-password-{{ $member->user_id }}" name="password" type="password" required autocomplete="current-password">
                                        <label><input type="checkbox" name="confirm_transfer" value="1" required> Confirmo que deixarei de ser proprietário.</label>
                                        <button>Transferir</button>
                                    </form>
                                </details>
                            @endif
                        </article>
                    @endforeach
                    @if($selected['role'] === 'owner')
                        <h3>Convidar conta existente</h3>
                        <form class="login-form account-form" method="post" action="{{ route('groups.action', [$selected['id'], 'invite']) }}">
                            @csrf<label for="group-email">E-mail da conta</label><input id="group-email" name="email" type="email" required maxlength="255"><button>Convidar</button>
                        </form>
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
                        <form method="post" action="{{ route('groups.action', [$selected['id'], 'archive']) }}">@csrf<button>Arquivar grupo</button></form>
                    @else
                        <form method="post" action="{{ route('groups.action', [$selected['id'], 'leave']) }}">@csrf<button>Sair do grupo</button></form>
                    @endif
                @endif
                <h3>Cofres associados com acesso direto</h3>
                @forelse($selected['vaults'] as $vault)<p>{{ $vault->name }}</p>@empty<p>Nenhum cofre acessível neste espaço.</p>@endforelse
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
