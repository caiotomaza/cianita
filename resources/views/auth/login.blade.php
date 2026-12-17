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
        <div class="login-intro"><h1>Entrar na sua conta</h1><p class="muted">Acesse seu espaço de conhecimento.</p></div>
        @if($setup)<p><a href="/inicializacao">Configurar a primeira conta de administrador</a></p>@endif
        @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if(session('setup-ok'))<p role="status">{{ session('setup-ok') }}</p>@endif
        <form method="POST"  action="{{ route('login') }}" class="login-form">
            @csrf
            <label for="login">E-mail ou nome de usuário</label>
            <input id="login" type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
            <label for="password">Senha</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('login')
                <p id="login-error" class="error" role="alert">{{ $message }}</p>
            @enderror
            @error('password')
                <p id="password-error" class="error" role="alert">{{ $message }}</p>
            @enderror
            <input type="hidden" name="remember" value="0">
            <label for="remember" class="login-remember">
                <input id="remember" type="checkbox" name="remember" value="1" aria-describedby="remember-help" @checked(in_array(old('remember', '1'), ['1', 1, true], true))>
                <span>Relembrar</span>
            </label>
            <p id="remember-help" class="login-remember-help muted small">Até 30 dias neste dispositivo. Evite em computadores compartilhados.</p>
            @error('remember')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
            <button type="submit">Entrar <span aria-hidden="true"><svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16 M14 6l6 6-6 6"/></svg></span></button>
        </form>
        <a href="/recuperar">Esqueci minha senha</a>
        <div class="login-foot"><span class="local-badge"><span aria-hidden="true" class="local-dot"></span>{{ $revisionLabel }} · {{ $environmentLabel }}</span></div>
    </main>
    <footer class="login-links" aria-label="Links do projeto">
        <a href="{{ $websiteUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $websiteLabel }} (nova aba)" title="{{ $websiteLabel }}">
            <svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18 M12 3c3 3 4.5 6 4.5 9s-1.5 6-4.5 9c-3-3-4.5-6-4.5-9S9 6 12 3z"/></svg>
        </a>
        <a href="{{ $repositoryUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Repositório da Cianita no GitHub (nova aba)" title="GitHub">
            <svg class="app-icon" viewBox="0 0 24 24" width="18" height="18" preserveAspectRatio="xMidYMid meet" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 20c0-2 0-3 1-4-4-1-6-3-6-6 0-2 .8-3.6 2-4.7-.2-1.4 0-2.5.5-3.3C7 2 8.6 3 9.5 4a10 10 0 0 1 5 0C15.4 3 17 2 18.5 2c.5.8.7 1.9.5 3.3A6 6 0 0 1 21 10c0 3-2 5-6 6 1 1 1 2 1 4v2 M8 20C5 20 5 17 3 17 M8 20v2"/></svg>
        </a>
    </footer>
</body>
</html>
