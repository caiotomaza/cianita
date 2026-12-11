#!/bin/sh
# Exclusivo para o operador Docker confiável; não exposto ao HTTP.
set -eu
umask 077
case "$1" in capture|restore|migrate) ;; *) exit 2 ;; esac
lock=/app/storage/.cianita-writers.lock
marker=/app/storage/.cianita-restore-incomplete
if [ -L "$lock" ] || [ -e "$marker" ] || [ -L "$marker" ]; then
    exit 1
fi
exec flock --exclusive --nonblock --no-fork "$lock" /bin/sh -c '
    marker=/app/storage/.cianita-restore-incomplete
    [ ! -e "$marker" ] && [ ! -L "$marker" ] || exit 1
    migration=/app/storage/.cianita-migration-incomplete
    [ ! -L "$migration" ] || exit 1
    if [ "$1" != migrate ]; then
        [ ! -e "$migration" ] || exit 1
    fi
    if [ "$1" = restore ]; then
        (set -C; : > "$marker")
        sync -f /app/storage
    fi
    printf "%s" "$1" > /tmp/cianita-backup-ready
    exec sleep infinity
' cianita "$1"
