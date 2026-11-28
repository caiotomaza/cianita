"""Reservas sintéticas, não fila Laravel; sem persistência ou acesso à rede."""
import json
import os
import subprocess
import time
import uuid

IMAGE = "redis:7-alpine@sha256:7f7d30b7fdd09467bac58198a1f166dd69789d348d4fe859cccb20e0cf287fbe"
ADMIT = """
local key = KEYS[1]
local token = ARGV[1]
local incoming = tonumber(ARGV[2])
if not incoming or incoming < 1 or incoming > 100 or redis.call('HEXISTS', key, token) == 1 then return 0 end
if redis.call('HLEN', key) >= 2 then return 0 end
local total = 0
for _, value in ipairs(redis.call('HVALS', key)) do total = total + tonumber(value) end
if incoming > 100 - total then return 0 end
redis.call('HSET', key, token, incoming)
return 1
"""


def run(*args):
    result = subprocess.run(args, stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                            timeout=20, check=False, text=True)
    if result.returncode != 0:
        raise RuntimeError("Ensaio Redis falhou: exit=" + str(result.returncode))
    return result.stdout.strip()


def main():
    if os.environ.get("CI") != "true" or os.environ.get("GITHUB_ACTIONS") != "true" or os.environ.get("CIANITA_DOCUMENT_LAB") != "1":
        raise SystemExit("Somente CI descartável")
    name = "cianita-doc-queue-" + uuid.uuid4().hex
    run("docker", "run", "-d", "--name", name, "--network", "none", "--read-only",
        "--tmpfs", "/data:rw,noexec,nosuid,nodev,size=1048576,mode=1777",
        "--user", "999:999", "--cap-drop", "ALL", "--security-opt", "no-new-privileges",
        "--memory", "64m", "--pids-limit", "32", "--log-driver", "none", IMAGE,
        "redis-server", "--save", "", "--appendonly", "no", "--bind", "127.0.0.1")
    try:
        info = json.loads(run("docker", "inspect", name))[0]
        host = info["HostConfig"]
        assert host["NetworkMode"] == "none" and host["ReadonlyRootfs"] and not host["Binds"]
        assert all(m["Type"] == "tmpfs" for m in info["Mounts"])
        def redis(*args):
            return run("docker", "exec", name, "redis-cli", "--raw", *args)
        for _ in range(30):
            try:
                if redis("PING") == "PONG":
                    break
            except RuntimeError:
                time.sleep(0.2)
        else:
            raise RuntimeError("Redis não ficou pronto")
        def reserve(token, amount):
            return redis("EVAL", ADMIT, "1", "reservations", token, str(amount))
        tokens = [uuid.uuid4().hex for _ in range(6)]
        # Uma sessão OCI, seis clientes Redis concorrentes no mesmo contêiner.
        # Capturar somente códigos de admissão, sem imprimir tokens ou argumentos.
        script = """
set -eu
admit="$1"
shift
i=0
pids=""
for token in "$@"; do
    i=$((i + 1))
    redis-cli --raw EVAL "$admit" 1 reservations "$token" 50 > "/data/result-$i" &
    pids="$pids $!"
done
for pid in $pids; do wait "$pid"; done
for i in 1 2 3 4 5 6; do cat "/data/result-$i"; done
"""
        results = run("docker", "exec", name, "sh", "-c", script, "probe", ADMIT, *tokens).splitlines()
        assert results.count("1") == 2 and results.count("0") == 4
        assert redis("HLEN", "reservations") == "2"
        assert sum(map(int, redis("HVALS", "reservations").splitlines())) == 100
        admitted = [token for token, result in zip(tokens, results) if result == "1"]
        assert reserve(admitted[0], 1) == "0"
        assert redis("HDEL", "reservations", admitted[0]) == "1"
        assert reserve(uuid.uuid4().hex, 51) == "0"
        assert reserve(uuid.uuid4().hex, 50) == "1"
        assert redis("HLEN", "reservations") == "2"
        print("APROVADO: Redis isolado, 6 reservas concorrentes, 2 admitidas, 4 recusadas; teto de bytes e liberação.")
    finally:
        run("docker", "rm", "-f", name)


if __name__ == "__main__":
    main()
