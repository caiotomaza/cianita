#!/bin/sh
# Todos os processos normais do runtime compartilham o lock por toda a vida.
# O operador de backup adquire lock exclusivo pelo mesmo inode.
set -eu
umask 077
lock=/app/storage/.cianita-writers.lock
marker=/app/storage/.cianita-restore-incomplete
if [ -L "$lock" ] || [ -L "$marker" ]; then
    echo 'Controle de storage inválido.' >&2
    exit 1
fi
exec flock --shared --nonblock --no-fork "$lock" /bin/sh -c '
    if [ -e /app/storage/.cianita-restore-incomplete ] || [ -L /app/storage/.cianita-restore-incomplete ] || [ -e /app/storage/.cianita-migration-incomplete ] || [ -L /app/storage/.cianita-migration-incomplete ]; then
        echo "Restauração incompleta: serviço bloqueado." >&2
        exit 1
    fi
    exec "$@"
' cianita "$@"
