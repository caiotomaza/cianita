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
    <main class="account-admin">
        <nav aria-label="Titularidade"><a href="/">Voltar ao workspace</a></nav>
        <h1>Transferir titularidade</h1>
        <p>Cofre: {{ $vault->name }}</p>
        <p>O destinatário deve ser um editor ativo já vinculado ao cofre. Você deixa de ser titular e poderá perder acesso. Os vínculos existentes, notas e identificadores são preservados.</p>
        @if($errors->any())
            <div role="alert" class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="post" action="{{ route('vaults.transfer.store', $vault) }}" class="login-form account-form">
            @csrf
            <label for="recipient-email">E-mail do editor destinatário</label>
            <input id="recipient-email" name="recipient_email" type="email" required maxlength="255" autocomplete="off">
            <label for="transfer-password">Sua senha atual</label>
            <input id="transfer-password" name="password" type="password" required autocomplete="current-password">
            <label><input name="confirm_transfer" type="checkbox" value="1" required> Confirmo a transferência de titularidade.</label>
            <button type="submit">Transferir titularidade</button>
        </form>
    </main>
</body>
</html>
