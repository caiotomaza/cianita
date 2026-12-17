#!/usr/bin/env python3
"""Amostra observacional do núcleo já inicializado, apenas no runner descartável."""
import json
import os
import platform
import re
import statistics
import subprocess
import time
from urllib.request import urlopen


def command(*args):
    return subprocess.run(args, check=True, stdout=subprocess.PIPE,
                          stderr=subprocess.PIPE, text=True, timeout=30).stdout.strip()


def main():
    if not (os.environ.get("CI") == "true"
            and os.environ.get("GITHUB_ACTIONS") == "true"
            and os.environ.get("CIANITA_HOMOLOGATION_LAB") == "1"):
        raise SystemExit("Ensaio restrito ao CI descartável")
    cpu = os.cpu_count()
    with open("/proc/meminfo", encoding="utf-8") as source:
        ram = int(next(line.split()[1] for line in source if line.startswith("MemTotal:"))) * 1024
    hardware = {"architecture": platform.machine(), "kernel": platform.release(),
                "logical_cpus": cpu, "ram_bytes": ram}
    assert hardware["architecture"] == "x86_64"
    samples = []
    for _ in range(20):
        start = time.monotonic_ns()
        with urlopen("http://127.0.0.1:8080/up", timeout=5) as response:
            assert response.status == 200
            response.read()
        samples.append((time.monotonic_ns() - start) / 1e6)
    ids = {service: command("docker", "compose", "-p", "cianita", "ps", "-q", service)
           for service in ("app", "db", "redis")}
    assert all(re.fullmatch("[0-9a-f]{12,64}", value) for value in ids.values())
    usage = {}
    for service, cid in ids.items():
        sample = json.loads(command("docker", "stats", "--no-stream", "--format", "{{json .}}", cid))
        for field in ("CPUPerc", "MemUsage", "MemPerc"):
            assert re.fullmatch(r"[0-9.]+(?:%|[a-zA-Z]+)(?: / [0-9.]+[a-zA-Z]+)?", sample[field])
        usage[service] = {field: sample[field] for field in ("CPUPerc", "MemUsage", "MemPerc")}
    space = command("docker", "compose", "-p", "cianita", "exec", "-T", "app", "df", "-Pk", "/app/storage/app/private")
    available = int(space.splitlines()[-1].split()[3]) * 1024
    assert available > 0
    # Usar a conexão e fila configuradas pelo Laravel, não supor prefixo Redis.
    counters = json.loads(command("docker", "compose", "-p", "cianita", "exec", "-T", "app", "php", "-r", r'''
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo json_encode([
    "redis_default_queue_size" => (int) Illuminate\Support\Facades\Queue::connection("redis")->size(config("queue.connections.redis.queue")),
    "failed_jobs" => Illuminate\Support\Facades\DB::table("failed_jobs")->count(),
    "notes_including_archived" => Illuminate\Support\Facades\DB::table("notes")->count(),
    "revisions" => Illuminate\Support\Facades\DB::table("note_revisions")->count(),
], JSON_THROW_ON_ERROR);
'''))
    assert all(type(value) is int and value >= 0 for value in counters.values())
    print(json.dumps({"hardware": hardware, "corpus": "fixture sintética dos smokes existentes; 20 GET /up sequenciais",
                      "up_ms": {"n": len(samples), "median": round(statistics.median(samples), 3),
                                "max": round(max(samples), 3)},
                      "containers": usage, "storage_free_bytes": available, "counts": counters,
                      "limits": "amostra, não benchmark, não RPO/RTO, não metas"},
                     ensure_ascii=False))
    print("Amostra observacional de laboratório: OK")


if __name__ == "__main__":
    main()
