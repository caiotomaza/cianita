<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cianita</title>
    @vite(['resources/css/app.css'])
</head>
<body class="login-screen">
<main class="login-card">
    <div class="login-brand"><img src="/brand/cianita.svg" width="48" height="48" alt="">Cianita</div>
    <h1>Recuperar acesso</h1>
    <p>Use um dos seis códigos que você guardou. Cada código vale uma vez.</p>
    @if($errors->any())<p role="alert" class="error">{{ $errors->first() }}</p>@endif
    <form class="login-form" method="post" action="/recuperar">
        @csrf
        <label for="email">E-mail</label><input name="email" type="email" id="email" required autocomplete="username">
        <label for="code">Código de recuperação</label><input name="code" id="code" minlength="6" maxlength="6" autocomplete="off" required>
        <label for="password">Nova senha (mínimo de 12 caracteres)</label>
        <input name="password" id="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password">
        <label for="confirmation">Confirme a nova senha</label>
        <input name="password_confirmation" id="confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password">
        <button>Salvar nova senha</button>
    </form>
    <a href="/login">Voltar ao login</a>
</main>
</body>
</html>
