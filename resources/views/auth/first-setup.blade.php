<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cianita</title>
    <link rel="icon" type="image/svg+xml" href="/brand/cianita.svg">
    @vite(['resources/css/app.css'])
</head>
<body class="login-screen">
    <main class="login-card">
        <div class="login-brand"><img src="/brand/cianita.svg" width="48" height="48" alt=""><span>Cianita</span></div>
        <div class="login-intro"><h1>Configuração inicial</h1><p class="muted">Crie a primeira conta de administrador da instância.</p></div>
        <form method="POST" action="{{ route('inicializacao.store') }}" class="login-form">
            @csrf
            <label for="name">Nome de exibição</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')
                <p id="name-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="username">Nome de usuário</label>
            <input id="username" type="text" name="username" value="{{ old('username') }}" autocomplete="username" required @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
            <p class="helper small" id="username-helper">Use letras, números, hífen ou sublinhado.</p>
            @error('username')
                <p id="username-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Senha (mínimo 12 caracteres)</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p id="password-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password_confirmation">Confirme a senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror>
            @error('password_confirmation')
                <p id="password-confirmation-error" class="error" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit">Criar conta</button>
        </form>
        <div class="login-foot"><span class="local-badge"><span aria-hidden="true" class="local-dot"></span>{{ $revisionLabel }} · {{ $environmentLabel }}</span></div>
    </main>
    <footer class="login-links" aria-label="Links do projeto">
        <a href="{{ config('cianita.website_url') }}" target="_blank" rel="noopener noreferrer" aria-label="Site oficial (nova aba)" title="Site oficial">
            <svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18 M12 3c3 3 4.5 6 4.5 9s-1.5 6-4.5 9c-3-3-4.5-6-4.5-9S9 6 12 3z"/></svg>
        </a>
        <a href="{{ config('cianita.repository_url') }}" target="_blank" rel="noopener noreferrer" aria-label="Repositório (nova aba)" title="Repositório">
            <svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 20c0-2 0-3 1-4-4-1-6-3-6-6 0-2 .8-3.6 2-4.7-.2-1.4 0-2.5 .5-3.3C7 2 8.6 3 9.5 4a10 10 0 0 1 5 0C15.4 3 17 2 18.5 2c.5.8.7 1.9.5 3.3A6 6 0 0 1 21 10c0 3-2 5-6 6 1 1 1 2 1 4v2 M8 20C5 20 5 17 3 17 M8 20v2"/></svg>
        </a>
    </footer>
</body>
</html>
