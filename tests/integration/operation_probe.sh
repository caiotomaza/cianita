#!/usr/bin/env bash
set -Eeuo pipefail
[[ "${CI:-}" == true && "${CIANITA_OPERATION_LAB:-}" == 1 ]] || exit 2
app="$(docker compose ps -q app)"
db="$(docker compose ps -q db)"
redis="$(docker compose ps -q redis)"
[[ -n "$app" && -n "$db" && -n "$redis" ]]
test "$(docker compose exec -T app id -u)" != 0
docker inspect -f '{{json .HostConfig.CapDrop}}' "$app" | grep -Eqi '"(CAP_)?ALL"'
docker compose exec -T app cat /proc/self/status | grep -q '^CapEff:[[:space:]]*0000000000000000
docker inspect -f '{{json .HostConfig.SecurityOpt}}' "$app" | grep -q 'no-new-privileges'
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$db")" = 0
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$redis")" = 0
test "$(docker inspect -f '{{(index (index .HostConfig.PortBindings "8080/tcp") 0).HostIp}}' "$app")" = 127.0.0.1
test "$(docker network inspect -f '{{.Internal}}' cianita_backend)" = true
docker compose exec -T app php artisan cianita:ready
# Verificação de headers reais sem imprimir cookies ou conteúdo.
curl --silent --show-error --fail -o /dev/null -D - http://127.0.0.1:8080/login | awk '
  { line=tolower($0) }
  line ~ /^cache-control:/ && line ~ /no-store/ {cache=1}
  line ~ /^content-security-policy:/ && line ~ /frame-ancestors/ && line !~ /unsafe-inline|unsafe-eval/ {csp=1}
  line ~ /^set-cookie: cianita-session=/ && line ~ /httponly/ && line ~ /samesite=lax/ && line !~ /; secure/ {session=1}
  END {exit !(cache && csp && session)}
'
test "$(curl --silent --show-error -o /dev/null -w '%{http_code}' -H 'Host: remote.example.invalid' -H 'X-Forwarded-Proto: https' http://127.0.0.1:8080/login)" = 403
curl --silent --show-error --fail -o /dev/null -D - -H 'X-Forwarded-Proto: https' http://127.0.0.1:8080/login | awk '
  { line=tolower($0) }
  line ~ /^set-cookie: cianita-session=/ && line !~ /; secure/ {session=1}
  END {exit !session}
'

# Falhas reais exclusivamente no runner descartável. Preservar volumes.
lab_dir="$(mktemp -d)"
chmod 755 "$lab_dir"
trap 'docker compose start db redis >/dev/null 2>&1 || true; docker rm -f cianita-offline-lab cianita-tls-lab >/dev/null 2>&1 || true; rm -rf -- "$lab_dir"' EXIT
for service in redis db; do
  docker compose stop "$service"
  set +e
  output="$(timeout 25s docker compose exec -T app php artisan cianita:ready 2>&1)"
  rc=$?
  set -e
  [[ "$rc" == 1 ]]
  if [[ "$service" == db ]]; then
    grep -qx 'database: unavailable' <<< "$output"
  else
    grep -qx 'redis: unavailable' <<< "$output"
  fi
  [[ "$(wc -l <<< "$output")" == 3 ]]
  docker compose start "$service"
  ok=0
  for attempt in $(seq 1 30); do
    if docker compose exec -T app php artisan cianita:ready >/dev/null 2>&1; then
      ok=1
      break
    fi
    sleep 2
  done
  test "$ok" = 1
done

# Segunda instância efêmera: rede interna, sem porta publicada.
docker run --rm -d --name cianita-offline-lab --network cianita_backend \
  --env-file .env -e APP_DEBUG=false --cap-drop ALL --security-opt no-new-privileges \
  cianita:local >/dev/null
test "$(docker inspect -f '{{len .NetworkSettings.Networks}}' cianita-offline-lab)" = 1
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' cianita-offline-lab)" = 0
docker exec cianita-offline-lab php artisan cianita:ready
ok=0
for attempt in $(seq 1 30); do
  if docker exec cianita-offline-lab php -r 'exit(@file_get_contents("http://127.0.0.1:8080/login") !== false ? 0 : 1);'; then
    ok=1
    break
  fi
  sleep 2
done
test "$ok" = 1
docker exec cianita-offline-lab php -r '
$html = file_get_contents("http://127.0.0.1:8080/login");
if (!preg_match("~href=\"([^\"]*/build/assets/[^\" ]+\\.css)\"~", $html, $match)) { exit(1); }
$path = parse_url($match[1], PHP_URL_PATH);
exit(is_string($path) && strlen(file_get_contents("http://127.0.0.1:8080".$path)) > 0 ? 0 : 1);
'
# Falha real de acesso à pasta privada apenas no filesystem efêmero.
docker exec cianita-offline-lab chmod 0500 /app/storage/app/private
set +e
output="$(docker exec cianita-offline-lab php artisan cianita:ready 2>&1)"
rc=$?
set -e
test "$rc" = 1
grep -qx 'storage: unavailable' <<< "$output"
docker exec cianita-offline-lab chmod 0700 /app/storage/app/private
docker exec cianita-offline-lab php artisan cianita:ready

# TLS direto real com CA efêmera local do Caddy, sem proxy confiável,
# sem porta host e sem desabilitar verificação de certificado.
cat > "$lab_dir/Caddyfile" <<'CADDY'
{
    frankenphp
    auto_https disable_redirects
    admin off
}
https://localhost:8443 {
    tls internal
    root * /app/public
    php_server
}
CADDY
docker run --rm -d --name cianita-tls-lab --network cianita_backend \
  --env-file .env -e APP_DEBUG=false --cap-drop ALL --security-opt no-new-privileges \
  --mount "type=bind,source=$lab_dir/Caddyfile,target=/etc/caddy/Caddyfile,readonly" \
  cianita:local frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile >/dev/null
ok=0
for attempt in $(seq 1 30); do
  if docker exec cianita-tls-lab php -r '
    $ca = "/data/caddy/pki/authorities/local/root.crt";
    if (!is_readable($ca)) { exit(1); }
    $context = stream_context_create(["ssl" => ["cafile" => $ca, "verify_peer" => true, "verify_peer_name" => true], "http" => ["timeout" => 4]]);
    $body = @file_get_contents("https://localhost:8443/login", false, $context);
    if ($body === false) { exit(1); }
    foreach ($http_response_header ?? [] as $header) {
        $lower = strtolower($header);
        if (str_starts_with($lower, "set-cookie: cianita-session=") && str_contains($lower, "; secure") && str_contains($lower, "; httponly") && str_contains($lower, "; samesite=lax")) { exit(0); }
    }
    exit(1);
  '; then
    ok=1
    break
  fi
  sleep 2
done
test "$ok" = 1
echo "Readiness, falhas PG/Redis/storage, menor privilégio, rede interna, headers HTTP e TLS direto com CA local: OK"

docker compose exec -T app cat /proc/self/status | grep -q '^NoNewPrivs:[[:space:]]*1
docker inspect -f '{{json .HostConfig.SecurityOpt}}' "$app" | grep -q 'no-new-privileges'
test "$(docker inspect -f '{{json .NetworkSettings.Ports}}' "$db")" = '{"5432/tcp":null}'
test "$(docker inspect -f '{{json .NetworkSettings.Ports}}' "$redis")" = '{"6379/tcp":null}'
test "$(docker network inspect -f '{{.Internal}}' cianita_backend)" = true
docker compose exec -T app php artisan cianita:ready

# Falhas reais exclusivamente no runner descartável. Preservar volumes.
trap 'docker compose start db redis >/dev/null 2>&1 || true; docker rm -f cianita-offline-lab >/dev/null 2>&1 || true' EXIT
for service in redis db; do
  docker compose stop "$service"
  set +e
  output="$(docker compose exec -T app php artisan cianita:ready 2>&1)"
  rc=$?
  set -e
  [[ "$rc" == 1 ]]
  if [[ "$service" == db ]]; then
    grep -qx 'database: unavailable' <<< "$output"
  else
    grep -qx 'redis: unavailable' <<< "$output"
  fi
  [[ "$(wc -l <<< "$output")" == 3 ]]
  docker compose start "$service"
  ok=0
  for attempt in $(seq 1 30); do
    if docker compose exec -T app php artisan cianita:ready >/dev/null 2>&1; then
      ok=1
      break
    fi
    sleep 2
  done
  test "$ok" = 1
done

# Segunda instância efêmera: rede interna, sem porta publicada.
docker run --rm -d --name cianita-offline-lab --network cianita_backend \
  --env-file .env -e APP_DEBUG=false --cap-drop ALL --security-opt no-new-privileges \
  cianita:local >/dev/null
test "$(docker inspect -f '{{len .NetworkSettings.Networks}}' cianita-offline-lab)" = 1
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' cianita-offline-lab)" = 0
docker exec cianita-offline-lab php artisan cianita:ready
ok=0
for attempt in $(seq 1 30); do
  if docker exec cianita-offline-lab php -r 'exit(@file_get_contents("http://127.0.0.1:8080/login") !== false ? 0 : 1);'; then
    ok=1
    break
  fi
  sleep 2
done
test "$ok" = 1
docker exec cianita-offline-lab php -r '
$html = file_get_contents("http://127.0.0.1:8080/login");
if (!preg_match("~href=\"([^\"]*/build/assets/[^\" ]+\\.css)\"~", $html, $match)) { exit(1); }
$path = parse_url($match[1], PHP_URL_PATH);
exit(is_string($path) && strlen(file_get_contents("http://127.0.0.1:8080".$path)) > 0 ? 0 : 1);
'
echo "Readiness, falhas PostgreSQL/Redis, menor privilégio, rede privada e login/assets sem egress: OK"

docker inspect -f '{{json .HostConfig.SecurityOpt}}' "$app" | grep -q 'no-new-privileges'
test "$(docker inspect -f '{{json .NetworkSettings.Ports}}' "$db")" = '{"5432/tcp":null}'
test "$(docker inspect -f '{{json .NetworkSettings.Ports}}' "$redis")" = '{"6379/tcp":null}'
test "$(docker network inspect -f '{{.Internal}}' cianita_backend)" = true
docker compose exec -T app php artisan cianita:ready

# Falhas reais exclusivamente no runner descartável. Preservar volumes.
trap 'docker compose start db redis >/dev/null 2>&1 || true; docker rm -f cianita-offline-lab >/dev/null 2>&1 || true' EXIT
for service in redis db; do
  docker compose stop "$service"
  set +e
  output="$(docker compose exec -T app php artisan cianita:ready 2>&1)"
  rc=$?
  set -e
  [[ "$rc" == 1 ]]
  if [[ "$service" == db ]]; then
    grep -qx 'database: unavailable' <<< "$output"
  else
    grep -qx 'redis: unavailable' <<< "$output"
  fi
  [[ "$(wc -l <<< "$output")" == 3 ]]
  docker compose start "$service"
  ok=0
  for attempt in $(seq 1 30); do
    if docker compose exec -T app php artisan cianita:ready >/dev/null 2>&1; then
      ok=1
      break
    fi
    sleep 2
  done
  test "$ok" = 1
done

# Segunda instância efêmera: rede interna, sem porta publicada.
docker run --rm -d --name cianita-offline-lab --network cianita_backend \
  --env-file .env -e APP_DEBUG=false --cap-drop ALL --security-opt no-new-privileges \
  cianita:local >/dev/null
test "$(docker inspect -f '{{len .NetworkSettings.Networks}}' cianita-offline-lab)" = 1
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' cianita-offline-lab)" = 0
docker exec cianita-offline-lab php artisan cianita:ready
ok=0
for attempt in $(seq 1 30); do
  if docker exec cianita-offline-lab php -r 'exit(@file_get_contents("http://127.0.0.1:8080/login") !== false ? 0 : 1);'; then
    ok=1
    break
  fi
  sleep 2
done
test "$ok" = 1
docker exec cianita-offline-lab php -r '
$html = file_get_contents("http://127.0.0.1:8080/login");
if (!preg_match("~href=\"([^\"]*/build/assets/[^\" ]+\\.css)\"~", $html, $match)) { exit(1); }
$path = parse_url($match[1], PHP_URL_PATH);
exit(is_string($path) && strlen(file_get_contents("http://127.0.0.1:8080".$path)) > 0 ? 0 : 1);
'
echo "Readiness, falhas PostgreSQL/Redis, menor privilégio, rede privada e login/assets sem egress: OK"
