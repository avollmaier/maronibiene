#!/usr/bin/env bash
set -euo pipefail
image="${1:-kastaniengold-railway:test}"
container_id=''
cleanup() {
    if [[ -n "$container_id" ]]; then docker rm -f "$container_id" >/dev/null; fi
}
trap cleanup EXIT

for scenario in clean conflicting-mpm; do
    if [[ "$scenario" == conflicting-mpm ]]; then
        # Reproduce the reported AH00534 without touching a running shop.
        container_id=$(docker run -d -e KG_AUTO_SETUP=0 --entrypoint sh "$image" -ec '
            ln -s ../mods-available/mpm_event.load /etc/apache2/mods-enabled/mpm_event.load
            if apache2ctl -t >/tmp/apache-conflict.txt 2>&1; then exit 41; fi
            grep -q "More than one MPM loaded" /tmp/apache-conflict.txt
            exec /usr/local/bin/kastaniengold-entrypoint apache2-foreground
        ')
    else
        container_id=$(docker run -d -e KG_AUTO_SETUP=0 "$image")
    fi
    ready=false
    for attempt in {1..30}; do
        if [[ "$(docker exec "$container_id" curl --max-time 3 -fsS http://127.0.0.1/railway-health.php 2>/dev/null || true)" == ok ]]; then ready=true; break; fi
        if [[ "$(docker inspect --format '{{.State.Running}}' "$container_id")" != true ]]; then break; fi
        sleep 1
    done
    if [[ "$ready" != true ]]; then docker logs "$container_id"; exit 1; fi
    modules=$(docker exec "$container_id" apache2ctl -M 2>/dev/null)
    [[ "$(printf '%s\n' "$modules" | grep -c 'mpm_.*_module')" == 1 ]]
    [[ "$modules" == *mpm_prefork_module* ]]
    docker exec "$container_id" apache2ctl -t
    printf '%s: PHP healthcheck responds; exactly one prefork MPM loaded.\n' "$scenario"
    cleanup
    container_id=''
done
