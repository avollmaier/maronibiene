FROM docker.io/library/wordpress:cli-php8.3@sha256:36243da432a0f0a3b56dc3240ecee9b159108d71305e7c064d987a20a465bfde AS cli
FROM docker.io/library/wordpress:7.1.2-php8.3-apache@sha256:4abf7a450ee477dde967584f8174d7e03221d224c4971a0c38d84e7254426e64

RUN set -eux; \
    apt-get update; apt-get install -y --no-install-recommends unzip; \
    a2enmod headers expires rewrite; \
    curl -fsSL -o /tmp/woocommerce.zip https://downloads.wordpress.org/plugin/woocommerce.11.1.2.zip; \
    curl -fsSL -o /tmp/woopayments.zip https://downloads.wordpress.org/plugin/woocommerce-payments.11.1.0.zip; \
    curl -fsSL -o /tmp/paypal.zip https://downloads.wordpress.org/plugin/woocommerce-paypal-payments.4.1.3.zip; \
    curl -fsSL -o /tmp/seo.zip https://downloads.wordpress.org/plugin/autodescription.5.1.4.zip; \
    curl -fsSL -o /tmp/animation.zip https://downloads.wordpress.org/plugin/blocks-animation.3.2.7.zip; \
    curl -fsSL -o /tmp/translation.zip https://downloads.wordpress.org/plugin/translatepress-multilingual.3.3.7.zip; \
    curl -fsSL -o /tmp/cache.zip https://downloads.wordpress.org/plugin/wp-super-cache.3.1.4.zip; \
    curl -fsSL -o /tmp/core-language.zip https://downloads.wordpress.org/translation/core/7.1.2/de_AT.zip; \
    curl -fsSL -o /tmp/woo-language.zip https://downloads.wordpress.org/translation/plugin/woocommerce/11.1.2/de_DE.zip; \
    mkdir -p /usr/src/wordpress/wp-content/languages/plugins; \
    unzip -q /tmp/core-language.zip -d /usr/src/wordpress/wp-content/languages; \
    unzip -q /tmp/woo-language.zip -d /usr/src/wordpress/wp-content/languages/plugins; \
    unzip -q /tmp/seo.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/animation.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/translation.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/cache.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/woopayments.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/paypal.zip -d /usr/src/wordpress/wp-content/plugins; \
    unzip -q /tmp/woocommerce.zip -d /usr/src/wordpress/wp-content/plugins; \
    rm -f /tmp/woopayments.zip /tmp/paypal.zip /tmp/woocommerce.zip /tmp/seo.zip /tmp/animation.zip /tmp/translation.zip /tmp/cache.zip /tmp/core-language.zip /tmp/woo-language.zip; \
    apt-get purge -y --auto-remove unzip; rm -rf /var/lib/apt/lists/*

# Offline country lookup. Keep the data and the writable update directory outside the web root.
COPY deploy/geoip/ /opt/maronibiene/geoip/
RUN set -eu; cd /opt/maronibiene/geoip; \
    gzip -dc dbip-country-lite-2026-12.mmdb.gz > country.mmdb; \
    install -d -o www-data -g www-data -m 0750 /var/cache/maronibiene

COPY --chown=www-data:www-data wp-content/themes/maronibiene /usr/src/wordpress/wp-content/themes/maronibiene
COPY --chown=www-data:www-data wp-content/plugins/maronibiene-core /usr/src/wordpress/wp-content/plugins/maronibiene-core
COPY --chown=www-data:www-data deploy/railway-health.php /usr/src/wordpress/railway-health.php
COPY --chmod=755 deploy/maronibiene-entrypoint.sh /usr/local/bin/maronibiene-entrypoint
COPY --from=cli /usr/local/bin/wp /usr/local/bin/wp
COPY deploy/performance.ini /usr/local/etc/php/conf.d/maronibiene-performance.ini
COPY deploy/apache-performance.conf /etc/apache2/conf-available/maronibiene-performance.conf
RUN a2enconf maronibiene-performance
COPY deploy/prepare-cache.php /opt/maronibiene/deploy/
COPY deploy/repair-media.php deploy/repair-live.php deploy/search-visibility.php /opt/maronibiene/deploy/
COPY tools/repair-seed-media.php /opt/maronibiene/tools/
COPY deploy/bootstrap.php deploy/bootstrap-plugins.php deploy/bootstrap-schema.php deploy/bootstrap-content.php /opt/maronibiene/deploy/
COPY tools/initial-prices.php tools/seed-initial-tax.php /opt/maronibiene/tools/
COPY tools/initial-shipping.php tools/seed-initial-shipping.php /opt/maronibiene/tools/
COPY tools/apply-live-fixes.php tools/live-release-copy.php /opt/maronibiene/tools/
COPY tools/seed-site.php tools/refine-copy.php tools/refine-navigation.php tools/refine-about.php tools/refine-faq.php tools/refine-media-labels.php tools/seed-legal.php tools/refine-imprint.php tools/seed-checkout.php tools/seed-search-branding.php tools/refine-seo-copy.php tools/seed-animations.php tools/configure-languages.php tools/seed-translations.php tools/site-content.php tools/media-labels.php tools/faq-copy.php tools/legal-layout.php tools/legal-withdrawal-content.php tools/english-translations.json /opt/maronibiene/tools/
COPY project-files/assets/bienenzeichen.png project-files/assets/ernte.png project-files/assets/logo-original.png project-files/assets/honigduo-produkt.png project-files/assets/geschenkbox-produkt.png project-files/assets/kastanienhonig-produkt.png project-files/assets/bluetenhonig-produkt.png project-files/assets/kastanien.png project-files/assets/alois.jpg project-files/assets/nina.jpg project-files/assets/bienenwabe.jpg /opt/maronibiene/assets/

ENTRYPOINT ["/usr/local/bin/maronibiene-entrypoint"]
CMD ["apache2-foreground"]

ENV WORDPRESS_CONFIG_EXTRA="define('WP_ENVIRONMENT_TYPE', getenv('WP_ENVIRONMENT_TYPE') ?: 'production'); define('DISALLOW_FILE_EDIT', true); define('FORCE_SSL_ADMIN', true); if (isset(\$_SERVER['HTTP_X_FORWARDED_PROTO']) && \$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') { \$_SERVER['HTTPS']='on'; }"

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=5 CMD curl -fsS http://127.0.0.1/railway-health.php || exit 1
