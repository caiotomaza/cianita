"""Ensaio Docker descartável de fronteiras; não executa documentos nem conversores."""
import json
import subprocess
import uuid

IMAGE = "node:22-bookworm-slim@sha256:e9f565d32859f0cbfb52125eafe8be39390f24dac302dc3cdf566e8ba3ab21ee"
BASE = [
    "--network", "none", "--read-only", "--user", "1000:1000",
    "--cap-drop", "ALL", "--security-opt", "no-new-privileges",
    "--pids-limit", "32", "--memory", "128m", "--memory-swap", "128m",
    "--cpus", "0.5", "--tmpfs", "/tmp:rw,noexec,nosuid,nodev,size=1048576,mode=1777",
    "--log-driver", "none", "--entrypoint", "node",
]


def docker(*args, timeout=30):
    return subprocess.run(["docker", *args], check=True, timeout=timeout,
                          capture_output=True, text=True).stdout


def create(code):
    name = "cianita-preview-probe-" + uuid.uuid4().hex
    docker("create", "--name", name, *BASE, IMAGE, "-e", code)
    return name


def inspect(name):
    return json.loads(docker("inspect", name))[0]


def cleanup(name):
    docker("rm", "-f", name)


def main():
    docker("pull", IMAGE, timeout=180)
    probe = r"""
const fs = require('node:fs');
const os = require('node:os');
const net = require('node:net');
const assert = require('node:assert/strict');
assert.equal(process.getuid(), 1000);
assert.deepEqual(Object.keys(os.networkInterfaces()), ['lo']);
for (const path of ['/app/.env','/app/storage','/var/lib/postgresql/data','/var/run/docker.sock','/tmp/task-a']) {
  assert.equal(fs.existsSync(path), false);
}
for (const name of ['APP_KEY','DB_PASSWORD','REDIS_PASSWORD']) assert.equal(process.env[name], undefined);
const status = fs.readFileSync('/proc/self/status','utf8');
assert.match(status, /^CapEff:\s+0+$/m);
assert.match(status, /^NoNewPrivs:\s+1$/m);
assert.throws(() => fs.writeFileSync('/probe-write','x'), e => ['EROFS','EACCES'].includes(e.code));
fs.writeFileSync('/tmp/task-a','synthetic');
assert.throws(() => fs.writeFileSync('/tmp/oversize', Buffer.alloc(2*1024*1024)), {code:'ENOSPC'});
const s = net.connect({host:'192.0.2.1',port:80});
s.setTimeout(1000);
s.on('connect', () => process.exit(1));
s.on('timeout', () => { s.destroy(); process.exit(1); });
s.on('error', e => { assert.ok(['ENETUNREACH','EHOSTUNREACH'].includes(e.code)); });
"""
    name = create(probe)
    try:
        info = inspect(name)
        h = info["HostConfig"]
        assert h["NetworkMode"] == "none" and h["ReadonlyRootfs"]
        assert not h["Privileged"] and not h["Binds"]
        assert all(m["Type"] == "tmpfs" and m["Destination"] == "/tmp" for m in info["Mounts"])
        assert set(h["Tmpfs"]) == {"/tmp"}
        assert h["PidsLimit"] == 32 and h["Memory"] == 128 * 1024 * 1024
        assert h["NanoCpus"] == 500000000
        docker("start", "-a", name)
        assert inspect(name)["State"]["ExitCode"] == 0
    finally:
        cleanup(name)
    name = create("require('node:assert/strict').equal(require('node:fs').existsSync('/tmp/task-a'),false)")
    try:
        docker("start", "-a", name)
        assert inspect(name)["State"]["ExitCode"] == 0
    finally:
        cleanup(name)
    name = create("require('node:child_process').spawn(process.execPath,['-e','setInterval(()=>{},1000)']);setInterval(()=>{},1000)")
    try:
        docker("start", name)
        try:
            docker("wait", name, timeout=3)
        except subprocess.TimeoutExpired:
            docker("kill", name)
        else:
            raise AssertionError("processo terminou antes do timeout")
        assert docker("wait", name).strip() == "137"
        assert not inspect(name)["State"]["Running"]
    finally:
        cleanup(name)
    print("APROVADO: rede none, identidade, sem mounts/segredos, rootfs RO, tmpfs limitado, isolamento entre tarefas e kill do contêiner.")


if __name__ == "__main__":
    main()
