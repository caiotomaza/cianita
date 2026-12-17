# Ambiente local permanente da Cianita.
param([switch]$SemNavegador)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$root = $PSScriptRoot
$utf8 = New-Object System.Text.UTF8Encoding($false)
$id = (Get-Date -Format 'yyyy-MM-dd_HH-mm-ss') + '__iniciar__local__' + ([Guid]::NewGuid().ToString('N').Substring(0,8))
$stage = 'preflight'
$logDir = Join-Path $root '.artifacts\logs'
$reportDir = Join-Path $root '.artifacts\relatorios'
$evidenceDir = Join-Path $root '.artifacts\evidencias'
New-Item -ItemType Directory -Force -Path $logDir,$reportDir,$evidenceDir | Out-Null
$log = Join-Path $logDir "$id.log"
$statePath = Join-Path $root '.cianita-local.json'
$accessPath = Join-Path $root 'ACESSO_LOCAL.txt'
$envPath = Join-Path $root '.env'
$lock = $null
$project = 'cianita'
$tag = 'local'
$port = 8080
$success = $false

function Say([string]$Message) {
    $line = ('[{0}] {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss zzz'),$Message)
    Write-Host $line -ForegroundColor Cyan
    Add-Content -LiteralPath $log -Value $line -Encoding UTF8
}
function Invoke-Docker {
    & docker @args
    if ($LASTEXITCODE -ne 0) { throw "[CIANITA] Docker falhou na etapa $stage (codigo $LASTEXITCODE)." }
}
function DC {
    Invoke-Docker compose -p $project --env-file .env -f compose.yaml -f compose.local.yaml @args
}
function Random-Hex([int]$Count) {
    $bytes = New-Object byte[] $Count
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes); return [BitConverter]::ToString($bytes).Replace('-','').ToLowerInvariant() }
    finally { $rng.Dispose() }
}
function Random-Key {
    $bytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes); return 'base64:' + [Convert]::ToBase64String($bytes) }
    finally { $rng.Dispose() }
}
function Write-PrivateNew([string]$Path,[string]$Content) {
    # Publica arquivo exclusivo; não sobrescreve uma configuração anterior.
    $stream = [IO.File]::Open($Path,[IO.FileMode]::CreateNew,[IO.FileAccess]::Write,[IO.FileShare]::None)
    $stream.Dispose()
    $sid = [System.Security.Principal.WindowsIdentity]::GetCurrent().User
    $acl = New-Object System.Security.AccessControl.FileSecurity
    $acl.SetOwner($sid)
    $acl.SetAccessRuleProtection($true,$false)
    $acl.AddAccessRule(([System.Security.AccessControl.FileSystemAccessRule]::new($sid,[System.Security.AccessControl.FileSystemRights]::FullControl,[System.Security.AccessControl.AccessControlType]::Allow)))
    Set-Acl -LiteralPath $Path -AclObject $acl
    [IO.File]::WriteAllText($Path,$Content,$utf8)
}
function Assert-PlainFile([string]$Path) {
    $item = Get-Item -LiteralPath $Path -Force
    if ($item.PSIsContainer -or ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) { throw '[CIANITA] Arquivo local inesperado ou link. Interrompido.' }
}
function Assert-NoGlobalPrune {
    # O iniciador nunca executa docker system prune, volume prune, image prune nem down -v.
    $null = $null
}
try {
    $lock = [IO.File]::Open((Join-Path $root '.artifacts\local-start.lock'),[IO.FileMode]::OpenOrCreate,[IO.FileAccess]::ReadWrite,[IO.FileShare]::None)
    Say '[1/8] Verificando Docker Desktop e pacote local.'
    foreach ($file in @('compose.yaml','compose.local.yaml','Dockerfile','.env.example','artisan','VERSAO_LOCAL.txt')) { Assert-PlainFile (Join-Path $root $file) }
    if ((Invoke-Docker info --format '{{.OSType}}') -ne 'linux') { throw '[CIANITA] Docker Desktop deve estar no modo Linux containers.' }
    Invoke-Docker compose version
    if ($env:DOCKER_HOST) { throw '[CIANITA] DOCKER_HOST personalizado nao e suportado pelo iniciador local.' }
    $endpoint = Invoke-Docker context inspect --format '{{.Endpoints.docker.Host}}'
    if ($endpoint -notmatch '^npipe://') { throw '[CIANITA] O iniciador exige o daemon local do Docker Desktop, nao um contexto remoto.' }
    foreach ($name in @('COMPOSE_FILE','COMPOSE_ENV_FILES','COMPOSE_DISABLE_ENV_FILE','COMPOSE_PROJECT_NAME','COMPOSE_PROFILES','CIANITA_PORT','CIANITA_LOCAL_IMAGE_TAG','DB_DATABASE','DB_USERNAME','DB_PASSWORD','APP_KEY')) {
        if ([Environment]::GetEnvironmentVariable($name,'Process')) { throw "[CIANITA] Variavel de ambiente conflitante: $name. Nenhuma configuracao foi sobrescrita." }
    }
    Assert-NoGlobalPrune
    $version = [IO.File]::ReadAllText((Join-Path $root 'VERSAO_LOCAL.txt')).Trim()
    $stage = 'configuracao'
    Say '[2/8] Preparando ambiente local e credenciais.'
    if (Test-Path -LiteralPath $statePath) {
        Assert-PlainFile $statePath
        $state = Get-Content -LiteralPath $statePath -Raw | ConvertFrom-Json
        if ($state.project -ne $project -or !(Test-Path -LiteralPath $envPath)) { throw '[CIANITA] Estado de outra instalacao ou configuracao ausente. Preserve os dados.' }
    }
    $volumes = @(Invoke-Docker volume ls --format '{{.Name}}' | Where-Object { $_ -like "${project}_*" })
    $owned = @(Invoke-Docker volume ls -q --filter "label=com.docker.compose.project=$project")
    $expected = @('cianita_pgdata','cianita_storage','cianita_redisdata') | ForEach-Object { "${project}_$_" }
    $present = @($expected | Where-Object { $_ -in $volumes })
    if ($owned.Count -ne $present.Count) { throw '[CIANITA] Conjunto de volumes divergente.' }
    if ($present.Count -and ($present.Count -ne 3 -or @($present | Where-Object { $_ -notin $owned }).Count)) { throw '[CIANITA] Volumes incompletos ou de outro projeto.' }
    if (!(Test-Path -LiteralPath $envPath)) {
        if ($volumes.Count -or $owned.Count -or (Test-Path -LiteralPath $accessPath) -or (Invoke-Docker ps -aq --filter "label=com.docker.compose.project=$project")) { throw '[CIANITA] Recupere o .env original.' }
        $key = Random-Key
        $dbPassword = Random-Hex 32
        $template = [IO.File]::ReadAllText((Join-Path $root '.env.example'))
        if (($template -notmatch '(?m)^APP_KEY=\r?$') -or ($template -notmatch '(?m)^DB_PASSWORD=\r?$')) { throw '[CIANITA] Template de configuracao inesperado.' }
        $template = $template -replace '(?m)^APP_KEY=\r?$', "APP_KEY=$key"
        $template = $template -replace '(?m)^DB_PASSWORD=\r?$', "DB_PASSWORD=$dbPassword"
        $template = $template -replace '(?m)^CIANITA_PORT=\d+\r?$', "CIANITA_PORT=$port"
        $template = $template -replace '(?m)^APP_URL=.*$', "APP_URL=http://localhost:$port"
        Write-PrivateNew $envPath $template
    }
    Assert-PlainFile $envPath
    if (Select-String -LiteralPath $envPath -Pattern '^\s*(export\s+)?COMPOSE_' -Quiet) { throw '[CIANITA] Diretiva Compose no .env.' }
    $stage = 'topologia'
    $cfg = (DC --profile workers config --format json | Out-String) | ConvertFrom-Json
    if ($cfg.name -ne $project -or $cfg.services.app.image -ne "cianita:$tag" -or $cfg.services.worker.image -ne "cianita:$tag") { throw '[CIANITA] Projeto ou imagem efetiva divergente.' }
    if ($cfg.services.db.ports -or $cfg.services.redis.ports -or $cfg.services.worker.ports) { throw '[CIANITA] Portas privadas indevidamente publicadas.' }
    $binding = @($cfg.services.app.ports)
    if ($binding.Count -ne 1 -or $binding[0].host_ip -ne '127.0.0.1' -or [int]$binding[0].target -ne 8080 -or [int]$binding[0].published -ne $port) { throw '[CIANITA] Binding publico ou porta incorreta.' }
    $appEnv = $cfg.services.app.environment
    if ($appEnv.DB_CONNECTION -ne 'pgsql' -or $appEnv.DB_HOST -ne 'db' -or $appEnv.REDIS_HOST -ne 'redis' -or $appEnv.FILESYSTEM_DISK -ne 'local' -or $appEnv.DB_PASSWORD -ne $cfg.services.db.environment.POSTGRES_PASSWORD -or $appEnv.DB_USERNAME -ne $cfg.services.db.environment.POSTGRES_USER -or $appEnv.DB_DATABASE -ne $cfg.services.db.environment.POSTGRES_DB) { throw '[CIANITA] Topologia de dados divergente.' }
    foreach ($name in @('cianita_storage','cianita_pgdata','cianita_redisdata')) {
        if ($cfg.volumes.$name.name -ne "${project}_$name" -or $cfg.volumes.$name.external) { throw '[CIANITA] Volume fora do projeto local.' }
    }
    if (!$appEnv.APP_KEY -or !$appEnv.DB_PASSWORD) { throw '[CIANITA] Configuracao incompleta.' }
    $cfg = $null; $appEnv = $null; $template = $null; $key = $null; $dbPassword = $null
    $envHash = (Get-FileHash -LiteralPath $envPath).Hash
    $stage = 'build'
    Say '[3/8] Validando build da imagem local.'
    DC build app
    $stage = 'dependencias'
    Say '[4/8] Iniciando PostgreSQL e Redis.'
    DC up -d --wait --wait-timeout 240 db redis
    $stage = 'schema'
    Say '[5/8] Conferindo estado da instalacao e migrations.'
    $probe = (DC run --rm --no-deps -T app php artisan cianita:bootstrap | Out-String)
    if ($probe -match '(?m)^estado: nova\s*$') {
        DC run --rm --no-deps -T app php artisan cianita:bootstrap --initial
    } elseif ($probe -notmatch '(?m)^estado: existente\s*$') { throw '[CIANITA] Estado do banco desconhecido ou inconsistente.' }
    DC run --rm --no-deps -T app php artisan migrate --force --no-interaction
    $stage = 'validacao'
    Say '[6/8] Subindo a aplicacao e verificando prontidao.'
    DC --profile workers up -d --wait --wait-timeout 300 app worker
    DC exec -T app php artisan cianita:ready
    $url = "http://127.0.0.1:$port/login"
    $check = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 30
    if ($check.StatusCode -ne 200) { throw '[CIANITA] A pagina de acesso nao retornou HTTP 200.' }
    $localHash = (Get-FileHash -LiteralPath 'VERSAO_LOCAL.txt').Hash
    $runtimeHash = (DC exec -T app sha256sum VERSAO_LOCAL.txt).Split(' ')[0]
    if ($localHash -ne $runtimeHash) { throw '[CIANITA] Versao em execucao divergente.' }
    if ($envHash -ne (Get-FileHash -LiteralPath $envPath).Hash) { throw '[CIANITA] Configuracao alterada durante a atualizacao.' }
    DC --profile workers ps
    $success = $true
    Say 'Aplicacao local pronta; HTTP 200 e readiness aprovados.'
    Write-Host "Acesso: $url"
    if (!$SemNavegador) { Start-Process $url }
} catch {
    Say "FALHA na etapa $stage. Nenhum volume sera apagado nem a APP_KEY regenerada."
    if ($_.Exception.Message -like '[[]CIANITA]*') { Write-Host $_.Exception.Message -ForegroundColor Red }
    Write-Host "Verifique a saida do Docker e o registro $log." -ForegroundColor Red
} finally {
    $result = if ($success) { 'SUCESSO' } else { 'FALHA' }
    $report = "# Execucao local ($version)`n`nID: $id`n`nProjeto: $project`n`nEtapa: $stage`n`nResultado: $result`n`nSomente laboratorio; nenhum gate de release foi declarado.`n"
    [IO.File]::WriteAllText((Join-Path $reportDir "$id.relatorio.md"),$report,$utf8)
    [IO.File]::WriteAllText((Join-Path $evidenceDir "$id.evidencias.json"),(@{id=$id; project=$project; timestamp=(Get-Date -Format o); stage=$stage; result=$result; port=$port; host_validation=$success} | ConvertTo-Json),$utf8)
    if ($null -ne $lock) { $lock.Dispose() }
}
if (!$success) { exit 1 }
