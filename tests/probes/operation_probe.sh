#!/usr/bin/env bash
set -Eeuo pipefail
[[ "$(printenv CI || true)" == true && "$(printenv CIANITA_OPERATION_LAB || true)" == 1 ]] || exit 2
phase=preflight
app="$(docker compose -p cianita ps -q app)"
db="$(docker compose -p cianita ps -q db)"
redis="$(docker compose -p cianita ps -q redis)"
test -n "$app"; test -n "$db"; test -n "$redis"
mkdir -p .artifacts
lab_dir="$(mktemp -d "$PWD/.artifacts/operation.XXXXXXXX")"
offline=''
tls=''
chmod 755 "$lab_dir"
cleanup() {
    rc=$?
    trap - EXIT
    if [ "$rc" -ne 0 ]; then printf 'Falha no ensaio: %s (exit %s)\n' "$phase" "$rc" >&2; fi
    docker compose -p cianita start db redis >/dev/null 2>&1 || true
    for container in "$offline" "$tls"; do
        if [[ "$container" =~ ^[a-f0-9]{64}$ ]]; then
            docker stop "$container" >/dev/null 2>&1 || true
        fi
    done
    rm -rf -- "$lab_dir"
    exit "$rc"
}
trap cleanup EXIT
test "$(docker compose -p cianita exec -T app id -u)" != 0
docker inspect -f '{{json .HostConfig.CapDrop}}' "$app" | grep -q '"ALL"'
docker inspect -f '{{json .HostConfig.SecurityOpt}}' "$app" | grep -q 'no-new-privileges'
docker compose -p cianita exec -T app cat /proc/1/status | grep -q '^CapEff:[[:space:]]*0000000000000000$'
docker compose -p cianita exec -T app cat /proc/1/status | grep -q '^NoNewPrivs:[[:space:]]*1$'
caps="$(docker compose -p cianita exec -T app getcap /usr/local/bin/frankenphp)"
test -z "$caps"
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$db")" = 0
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$redis")" = 0
test "$(docker inspect -f '{{(index (index .HostConfig.PortBindings "8080/tcp") 0).HostIp}}' "$app")" = 127.0.0.1
test "$(docker network inspect -f '{{.Internal}}' cianita_backend)" = true
docker compose -p cianita exec -T app php artisan cianita:ready
echo 'Privilégios mínimos, portas privadas e readiness: OK'
phase=http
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
echo 'Headers HTTP, origem remota e spoofing de proxy: OK'
for service in redis db; do
    phase="dependency-$service"
    docker compose -p cianita stop "$service"
    set +e
    output="$(timeout 25s docker compose -p cianita exec -T app php artisan cianita:ready 2>&1)"
    rc=$?
    set -e
    test "$rc" = 1
    if [[ "$service" == db ]]; then
        grep -qx 'database: unavailable' <<< "$output"
    else
        grep -qx 'redis: unavailable' <<< "$output"
    fi
    test "$(wc -l <<< "$output")" = 3
    docker compose -p cianita start "$service"
    ok=0
    for attempt in $(seq 1 30); do
        if timeout 10s docker compose -p cianita exec -T app php artisan cianita:ready >/dev/null 2>&1; then
            ok=1
            break
        fi
        sleep 2
    done
    test "$ok" = 1
    printf 'Falha e retorno de %s: OK\n' "$service"
done
phase=offline
probe=(docker compose -p cianita -f compose.yaml -f compose.local.yaml --profile operation run --rm --no-deps -d)
offline="$("${probe[@]}" operation)"
test "$(docker inspect -f '{{len .NetworkSettings.Networks}}' "$offline")" = 1
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$offline")" = 0
docker exec "$offline" php artisan cianita:ready
ok=0
for attempt in $(seq 1 30); do
    if docker exec "$offline" php -r 'exit(@file_get_contents("http://127.0.0.1:8080/login") !== false ? 0 : 1);'; then
        ok=1
        break
    fi
    sleep 2
done
test "$ok" = 1
docker exec "$offline" php -r '
$html = file_get_contents("http://127.0.0.1:8080/login");
if (!preg_match("~href=\"([^\"]*/build/assets/[^\" ]+\\.css)\"~", $html, $match)) { exit(1); }
$path = parse_url($match[1], PHP_URL_PATH);
exit(is_string($path) && strlen(file_get_contents("http://127.0.0.1:8080".$path)) > 0 ? 0 : 1);
'
echo 'Login e asset em rede interna sem egress: OK'
phase=storage
docker exec "$offline" chmod 0500 /app/storage/app/private
set +e
output="$(docker exec "$offline" php artisan cianita:ready 2>&1)"
rc=$?
set -e
test "$rc" = 1
grep -qx 'storage: unavailable' <<< "$output"
test "$(wc -l <<< "$output")" = 3
docker exec "$offline" chmod 0700 /app/storage/app/private
docker exec "$offline" php artisan cianita:ready
echo 'Falha e retorno do storage efêmero: OK'
phase=tls
cat > "$lab_dir/Caddyfile" <<'CADDY'
{
    frankenphp
    auto_https disable_redirects
    admin off
    skip_install_trust
}
https://localhost:8443 {
    tls internal
    root * /app/public
    php_server
}
CADDY
tls="$("${probe[@]}" -v "$lab_dir/Caddyfile:/etc/caddy/Caddyfile:ro" operation frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile)"
test "$(docker inspect -f '{{len .HostConfig.PortBindings}}' "$tls")" = 0
ok=0
for attempt in $(seq 1 30); do
    if docker exec "$tls" php -r '
        $ca = (getenv("XDG_DATA_HOME") ?: "/data")."/caddy/pki/authorities/local/root.crt";
        if (!is_readable($ca)) { exit(1); }
        $context = stream_context_create(["ssl" => ["cafile" => $ca, "verify_peer" => true, "verify_peer_name" => true], "http" => ["timeout" => 4]]);
        if (@file_get_contents("https://localhost:8443/login", false, $context) === false) { exit(1); }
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
echo 'TLS direto com CA local verificada e cookie Secure: OK'
echo 'Ensaio operacional concluído.'
