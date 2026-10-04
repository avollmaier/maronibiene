#!/bin/sh
set -eu

if [ "${1:-}" = apache2-foreground ]; then
    # This image uses mod_php, whose Apache MPM is prefork. Disable only the
    # competing packaged MPMs; do not rewrite custom Apache configuration.
    a2dismod mpm_event mpm_worker
    a2enmod mpm_prefork
    apache2ctl -t
fi

# Retain WordPress initialization, environment configuration and volume handling.
exec /usr/local/bin/docker-entrypoint.sh "$@"
