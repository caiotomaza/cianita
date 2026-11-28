#!/usr/bin/env bash
set -Eeuo pipefail
[[ "${CI:-}" == true && "${CIANITA_OPERATION_LAB:-}" == 1 ]] || exit 2
app="$(docker compose ps -q app)"
db="$(docker compose ps -q db)"
redis="$(docker compose ps -q redis)"
[[ -n "$app" && -n "$db" && -n "$redis" ]]
test "$(docker compose exec -T app id -u)" != 0
test "$(docker inspect -f '{{json .HostConfig.CapDrop}}' "$app")" = '["ALL"]'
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
