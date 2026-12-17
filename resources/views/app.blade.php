<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="editor-style-nonce" content="{{ request()->attributes->get('editor_style_nonce') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="cianita-account" content="{{ auth()->id() }}">
    <meta name="cianita-name" content="{{ auth()->user()->name }}">
    <meta name="cianita-admin" content="{{ auth()->user()->is_instance_admin ? '1' : '0' }}">
    <meta name="cianita-avatar" content="{{ \App\Services\Identity\ProfileAvatar::exists(auth()->id()) ? '1' : '0' }}">
    <meta name="cianita-revision" content="{{ \App\Support\ProductIdentity::presentation()['revisionLabel'] }}">
    <meta name="cianita-required" content="{{ auth()->user()->password_required ? '1' : '0' }}">
    <meta name="cianita-email" content="{{ auth()->user()->email }}">
    <meta name="cianita-username" content="{{ auth()->user()->username }}">
    <meta name="cianita-site" content="{{ config('cianita.website_url') }}">
    <meta name="cianita-repo" content="{{ config('cianita.repository_url') }}">
    <meta name="cianita-feedback" content="{{ config('cianita.feedback') }}">
    @can('administer', \App\Models\User::class)
        <meta name="cianita-help-admin" content="{{ json_encode([
            ['Como configurar o Gmail?', 'Abra Configurações → E-mail. Ative o envio, informe seu endereço e uma senha de app do Google. Confirme com a senha da Cianita, salve e envie um teste. A conta Google precisa permitir senhas de app e ter a verificação em duas etapas ativada.'],
            ['Como solicitar a troca de senha?', 'Em Contas, abra o perfil com dois cliques ou Enter. Escolha Solicitar troca de senha e confirme. Somente o titular poderá definir a nova senha.'],
            ['Como renovar códigos de outra pessoa?', 'Abra a conta e escolha Solicitar novos códigos. O titular verá os códigos na própria sessão. A emissão invalida os anteriores.'],
            ['Como transferir a administração de um grupo?', 'Abra Grupos, escolha o grupo e promova um membro ou transfira a titularidade. Sempre mantenha pelo menos um administrador ativo.'],
        ], JSON_UNESCAPED_UNICODE) }}">
    @endcan
    <title>Cianita</title>
    <link rel="icon" type="image/svg+xml" href="/brand/cianita.svg">
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
</head>
<body class="cianita-app">
    <div id="app"></div>
</body>
</html>
