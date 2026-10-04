#!/usr/bin/env bash
# Only disposable containers/database created by this test; never the local shop.
set -euo pipefail
export KG_DEPLOY_TEST_IMAGE="${1:-kastaniengold-railway:test}"
project="kg-deploy-check-$$"
compose=(docker compose -p "$project" -f compose.deploy-test.yaml)
cleanup() {
    status=$?
    if [[ "$status" != 0 ]]; then "${compose[@]}" logs wordpress; fi
    "${compose[@]}" down -v >/dev/null
}
trap cleanup EXIT
"${compose[@]}" up -d --wait --wait-timeout 180
wp() { "${compose[@]}" exec -T wordpress wp --allow-root --path=/var/www/html "$@"; }
"${compose[@]}" exec -T wordpress curl -fsS http://127.0.0.1/railway-health.php
for path in / /geschichte/ /kastanien/ /en/ /wp-json/wc/store/v1/products; do
    code=$("${compose[@]}" exec -T wordpress curl -sS -o /tmp/deploy-response -w '%{http_code}' -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' "http://127.0.0.1$path")
    [[ "$code" == 200 ]] || { echo "Page $path returned $code"; exit 1; }
done
# An anonymous catalogue page is cached; session/query/form pages bypass it.
"${compose[@]}" exec -T wordpress curl -sS -D /tmp/cache-headers -o /tmp/cache-page -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' http://127.0.0.1/
"${compose[@]}" exec -T wordpress sh -ec 'grep -qi "X-WP-Super-Cache:" /tmp/cache-headers; ! grep -q "id=\"wp-skip-link\"" /tmp/cache-page'
for path in /cart/ /checkout/ /wp-json/wc/store/v1/products '/?add-to-cart=999999'; do
    "${compose[@]}" exec -T wordpress curl -sS -D /tmp/bypass-headers -o /dev/null -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' "http://127.0.0.1$path"
    "${compose[@]}" exec -T wordpress sh -ec '! grep -qi "X-WP-Super-Cache:" /tmp/bypass-headers'
done
"${compose[@]}" exec -T wordpress curl -sS -D /tmp/bypass-headers -o /dev/null -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' -H 'Cookie: woocommerce_items_in_cart=1' http://127.0.0.1/
"${compose[@]}" exec -T wordpress sh -ec '! grep -qi "X-WP-Super-Cache:" /tmp/bypass-headers'
"${compose[@]}" exec -T wordpress curl -sS -o /dev/null -w 'Cached homepage: TTFB=%{time_starttransfer}s total=%{time_total}s\n' -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' http://127.0.0.1/
"${compose[@]}" logs wordpress > /tmp/"$project"-startup.log
if rg -q 'PHP Warning|PHP Fatal|WordPress database error|trying to do a URL redirect|AH00558' /tmp/"$project"-startup.log; then
    echo 'Startup emitted PHP/SQL/redirect/ServerName errors.'; exit 1
fi
wp eval '
    $secret="/var/lib/kastaniengold/initial-admin-password";
    if (!is_file($secret) || (fileperms($secret) & 0777) !== 0600 || !wp_check_password(trim(file_get_contents($secret)), get_user_by("login", "kastaniengold")->user_pass)) { WP_CLI::error("Private automatic credentials missing"); }
    if (get_option("home") !== "https://deploy-test.example.invalid" || get_option("stylesheet") !== "kastaniengold" || !class_exists("WooCommerce") || get_option("woocommerce_custom_orders_table_enabled") !== "yes") { WP_CLI::error("Initial shop configuration missing"); }
    $pages = get_option("kastaniengold_seed_pages");
    if (count($pages) !== 3 || get_option("page_on_front") != $pages["honig"]) { WP_CLI::error("Native pages missing"); }
    foreach ($pages as $id) { if (get_post_status($id) !== "publish") { WP_CLI::error("Unpublished page"); } }
    if (!has_block("woocommerce/checkout", get_post(wc_get_page_id("checkout"))) || !has_block("kastaniengold/gift-message", get_post(wc_get_page_id("checkout")))) { WP_CLI::error("Checkout blocks missing"); }
    $media = get_option("kastaniengold_seed_media");
    if (count($media) !== 9) { WP_CLI::error("Image import missing"); }
    foreach ($media as $id) { if (!is_file(get_attached_file($id)) || fileowner(get_attached_file($id)) !== 33) { WP_CLI::error("Image file missing or not owned by the webserver"); } }
    foreach (["kastanienhonig", "bluetenhonig", "honigduo", "geschenkbox"] as $slug) { $p = wc_get_product(wc_get_product_id_by_sku("KG-V5-".$slug)); if (!$p || $p->is_purchasable()) { WP_CLI::error("Missing product or public sale accidentally enabled"); } }
    if (is_plugin_active("woocommerce-payments/woocommerce-payments.php") || is_plugin_active("woocommerce-paypal-payments/woocommerce-paypal-payments.php")) { WP_CLI::error("Payment activation unexpected"); }
    WP_CLI::success("Fresh database automatically configured, images and gift checkout present, HPOS enabled, no real sales enabled.");
'
# The earlier deployed bootstrap enabled HPOS before creating its tables. An
# empty missing order table is repaired additively, without reimporting content.
wp eval 'global $wpdb; if (wc_orders_count("pending") || wc_orders_count("processing")) { WP_CLI::error("Unexpected orders in isolated fresh fixture"); } $wpdb->query("DROP TABLE `".$wpdb->prefix."wc_orders`");'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval 'global $wpdb; if (!in_array($wpdb->prefix."wc_orders", $wpdb->get_col("SHOW TABLES"), true)) { WP_CLI::error("Missing HPOS table not repaired"); } WP_CLI::success("Earlier incomplete HPOS schema repaired automatically.");'
# Interrupted content setup resumes once; media/pages are not duplicated.
before=$(wp eval 'echo count(get_option("kastaniengold_seed_media")).":".wp_count_posts("attachment")->inherit.":".wp_count_posts("product")->publish;')
wp eval 'global $wpdb; $wpdb->update($wpdb->prefix."kg_deploy_bootstrap", ["state"=>"pending"], ["id"=>1]);'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
after=$(wp eval 'echo count(get_option("kastaniengold_seed_media")).":".wp_count_posts("attachment")->inherit.":".wp_count_posts("product")->publish;')
[[ "$before" == "$after" ]]
wp eval '
    $pages=get_option("kastaniengold_seed_pages"); wp_update_post(["ID"=>$pages["geschichte"],"post_content"=>"Backend edit preserved"]);
    $p=wc_get_product(wc_get_product_id_by_sku("KG-V5-kastanienhonig")); $p->set_regular_price("17.23"); $p->set_stock_quantity(7); $p->save();
    update_option("timezone_string","UTC");
    $order=wc_create_order(); $order->update_meta_data("_kg_test_preservation","preserve"); $order->save(); update_option("kg_deploy_test_order",$order->get_id());
'
"${compose[@]}" exec -T wordpress curl -sS -D /tmp/changed-headers -o /tmp/changed-page -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' http://127.0.0.1/
"${compose[@]}" exec -T wordpress sh -ec '! grep -qi "X-WP-Super-Cache:" /tmp/changed-headers; grep -q "17,23" /tmp/changed-page'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval '
    $pages=get_option("kastaniengold_seed_pages"); $p=wc_get_product(wc_get_product_id_by_sku("KG-V5-kastanienhonig")); $order=wc_get_order(get_option("kg_deploy_test_order"));
    if (get_post($pages["geschichte"])->post_content !== "Backend edit preserved" || $p->get_price() !== "17.23" || $p->get_stock_quantity() !== 7 || get_option("timezone_string") !== "UTC" || !$order || $order->get_meta("_kg_test_preservation") !== "preserve") { WP_CLI::error("Redeploy modified merchant data"); }
    WP_CLI::success("Redeploy preserves backend edits, price, stock, settings and HPOS order.");
'
if "${compose[@]}" run --rm -T -e WORDPRESS_TABLE_PREFIX=wrong_ wordpress >/tmp/"$project"-wrong-prefix.log 2>&1; then
    echo 'Wrong prefix unexpectedly installed a second shop.'; exit 1
fi
rg -q 'Database contains tables' /tmp/"$project"-wrong-prefix.log
echo 'Wrong prefix refused without modifying existing data.'
# Core content still exists after the rejected startup.
wp eval 'if (!wc_get_order(get_option("kg_deploy_test_order"))) { WP_CLI::error("Order lost"); }'
"${compose[@]}" stop db
code=$("${compose[@]}" exec -T wordpress curl -sS -o /tmp/health-response -w '%{http_code}' http://127.0.0.1/railway-health.php)
[[ "$code" == 500 || "$code" == 503 ]]
echo 'Healthcheck rejects an unavailable database.'
