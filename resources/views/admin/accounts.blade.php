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
    <a class="skip-link" href="#admin-main">Ir para o conteúdo</a>
    <main id="admin-main" class="account-admin" tabindex="-1">
        <nav aria-label="Administração"><a href="/">Voltar ao workspace</a></nav>
        <h1>Administração da instância</h1>
        <p>Gerencie contas locais. O papel administrativo não concede acesso ao conteúdo dos cofres.</p>
        @if(session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div role="alert" class="error">
                <p>Não foi possível salvar. Revise os dados informados.</p>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <section aria-labelledby="create-account">
            <details><summary id="create-account">Nova conta</summary>
            <form method="post" action="{{ route('admin.accounts.store') }}" class="login-form account-form">
                @csrf
                <label for="new-name">Nome</label>
                <input id="new-name" name="name" required maxlength="255" autocomplete="off">
                <label for="new-email">E-mail</label>
                <input id="new-email" name="email" type="email" required maxlength="255" autocomplete="off">
                <label for="new-password">Senha inicial</label>
                <input id="new-password" name="password" type="password" minlength="12" required autocomplete="new-password">
                <label for="new-confirm">Confirmar senha</label>
                <input id="new-confirm" name="password_confirmation" type="password" required autocomplete="new-password">
                <button type="submit">Criar conta</button>
            </form></details>
        </section>
        <section aria-labelledby="account-list">
            <h2 id="account-list">Contas</h2>
            @forelse($accounts as $account)
                <article class="account-record" aria-labelledby="account-{{ $account->id }}">
                    <h3 id="account-{{ $account->id }}">{{ $account->name }}</h3><p class="helper">{{ $account->email }}</p>
                    <p>{{ $account->is_active ? 'Ativa' : 'Desativada' }} · {{ $account->is_instance_admin ? 'Administração da instância' : 'Usuário comum' }}</p>
                    <details><summary>Editar conta</summary><form method="post" action="{{ route('admin.accounts.update', $account->id) }}" class="login-form account-form">
                        @csrf
                        @method('PUT')
                        <label for="name-{{ $account->id }}">Nome</label>
                        <input id="name-{{ $account->id }}" name="name" value="{{ $account->name }}" required maxlength="255">
                        <label for="email-{{ $account->id }}">E-mail</label>
                        <input id="email-{{ $account->id }}" name="email" value="{{ $account->email }}" type="email" required maxlength="255">
                        <button type="submit">Salvar conta</button>
                    </form></details>
                    @if($account->id !== auth()->id())
                        <form method="post" action="{{ route($account->is_active ? 'admin.accounts.deactivate' : 'admin.accounts.reactivate', $account->id) }}">
                            @csrf
                            <button class="button-subtle" type="submit">{{ $account->is_active ? 'Desativar conta e revogar sessões' : 'Reativar conta' }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>Nenhuma conta encontrada.</p>
            @endforelse
            <nav aria-label="Páginas de contas">
                @if($accounts->previousPageUrl())<a href="{{ $accounts->previousPageUrl() }}">Página anterior</a>@endif
                <span>Página {{ $accounts->currentPage() }} de {{ $accounts->lastPage() }}</span>
                @if($accounts->nextPageUrl())<a href="{{ $accounts->nextPageUrl() }}">Próxima página</a>@endif
            </nav>
        </section>
        <section aria-labelledby="recovery-account">
            <h2 id="recovery-account">Recuperação de credenciais</h2>
            <p>Solicite a recuperação ao operador autorizado do servidor. O procedimento local revoga sessões anteriores e não envia senhas por e-mail.</p>
        </section>
        <form method="post" action="/logout">@csrf<button class="button-subtle" type="submit">Sair da conta</button></form>
    </main>
</body>
</html>
