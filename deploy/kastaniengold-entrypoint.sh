#!/bin/sh
set -eu

if [ "${1:-}" = apache2-foreground ]; then
    # This image uses mod_php, whose Apache MPM is prefork. Disable only the
    # competing packaged MPMs; do not rewrite custom Apache configuration.
    a2dismod mpm_event mpm_worker
    a2enmod mpm_prefork
    printf 'ServerName localhost\n' > /etc/apache2/conf-available/kastaniengold-servername.conf
    a2enconf kastaniengold-servername
    apache2ctl -t
    # Let the upstream entrypoint prepare files/config without starting Apache.
    /usr/local/bin/docker-ensure-installed.sh
    if [ "${KG_AUTO_SETUP:-1}" = 1 ]; then
        php /opt/kastaniengold/deploy/bootstrap.php
        if [ "${KG_PAGE_CACHE:-1}" = 1 ]; then
            # Retain operator configuration and add the official cache drop-in.
            WORDPRESS_CONFIG_EXTRA="${WORDPRESS_CONFIG_EXTRA:-}
if (!defined('WP_CACHE')) { define('WP_CACHE', true); }
if (!defined('WPCACHEHOME')) { define('WPCACHEHOME', '/var/www/html/wp-content/plugins/wp-super-cache/'); }"
            export WORDPRESS_CONFIG_EXTRA
            php /opt/kastaniengold/deploy/prepare-cache.php
        fi
    fi
    exec apache2-foreground
fi

# Retain WordPress initialization, environment configuration and volume handling.
exec /usr/local/bin/docker-entrypoint.sh "$@"
