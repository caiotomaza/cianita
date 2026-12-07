<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar — Cianita</title>
    @vite(['resources/css/app.css'])
</head>
<body class="login-screen">
    <main class="login-card">
        <div class="brand-mark" aria-hidden="true">◆</div>
        <h1>Cianita</h1>
        <p class="muted">Seu conhecimento, sob seu controle.</p>
        <form method="POST" action="{{ route('login') }}" class="login-form">
            @csrf
            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <label for="password">Senha</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('email')
                <p id="email-error" class="error" role="alert">{{ $message }}</p>
            @enderror
            @error('password')
                <p id="password-error" class="error" role="alert">{{ $message }}</p>
            @enderror
            <button type="submit">Entrar</button>
        </form>
        <p class="muted small">Contas são criadas pelo administrador da instância.</p>
    </main>
</body>
</html>
