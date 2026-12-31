#!/usr/bin/env bash
# Only disposable containers/database created by this test; never the local shop.
set -euo pipefail
export KG_DEPLOY_TEST_IMAGE="${1:-maronibiene-railway:test}"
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
for message in 'Die Maronibiene |' "Switched to 'Die Maronibiene' theme." 'Die Maronibiene setup: complete' 'Die Maronibiene cache:'; do
    if ! grep -Fq "$message" /tmp/"$project"-startup.log; then
        echo "Unexpected startup log. Missing: $message"; exit 1
    fi
done
if rg -q 'PHP Warning|PHP Fatal|WordPress database error|trying to do a URL redirect|AH00558' /tmp/"$project"-startup.log; then
    echo 'Startup emitted PHP/SQL/redirect/ServerName errors.'; exit 1
fi
wp eval '
    $secret="/var/lib/maronibiene/initial-admin-password";
    if (!is_file($secret) || (fileperms($secret) & 0777) !== 0600 || !wp_check_password(trim(file_get_contents($secret)), get_user_by("login", "maronibiene")->user_pass)) { WP_CLI::error("Private automatic credentials missing"); }
    if (get_option("home") !== "https://deploy-test.example.invalid" || get_option("stylesheet") !== "maronibiene" || !class_exists("WooCommerce") || get_option("woocommerce_custom_orders_table_enabled") !== "yes") { WP_CLI::error("Initial shop configuration missing"); }
    $pages = get_option("maronibiene_seed_pages");
    if (!\Maronibiene\Core\Analytics\ready() || !wp_next_scheduled("mb_visits_prune")) { WP_CLI::error("Visit schema or scheduled cleanup missing"); }
    global $wpdb;
    if ($wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mb_visits") !== "0" || $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}mb_events") !== "0") { WP_CLI::error("Unexpected activity without consent"); }
    if (count($pages) !== 3 || get_option("page_on_front") != $pages["honig"]) { WP_CLI::error("Native pages missing"); }
    foreach ($pages as $id) { if (get_post_status($id) !== "publish") { WP_CLI::error("Unpublished page"); } }
    if (!has_block("woocommerce/checkout", get_post(wc_get_page_id("checkout"))) || !has_block("maronibiene/gift-message", get_post(wc_get_page_id("checkout")))) { WP_CLI::error("Checkout blocks missing"); }
    $media = get_option("maronibiene_seed_media");
    if (count($media) !== 10 || empty($media["ernte"])) { WP_CLI::error("Image import missing"); }
    foreach ($media as $id) { if (!is_file(get_attached_file($id)) || fileowner(get_attached_file($id)) !== 33) { WP_CLI::error("Image file missing or not owned by the webserver"); } }
    foreach (["kastanienhonig", "bluetenhonig", "honigduo", "geschenkbox"] as $slug) { $p = wc_get_product(wc_get_product_id_by_sku("MB-".$slug)); if (!$p || !$p->is_in_stock()) { WP_CLI::error("Missing product or requested opening stock"); } }
    foreach (["kastanienhonig", "bluetenhonig"] as $slug) { $p=wc_get_product(wc_get_product_id_by_sku("MB-".$slug)); if (!$p->managing_stock() || $p->get_stock_quantity() !== 50 || $p->backorders_allowed()) { WP_CLI::error("Expected 50 jars per variety, without backorders"); } }
    foreach (["honigduo", "geschenkbox"] as $slug) { $p=wc_get_product(wc_get_product_id_by_sku("MB-".$slug)); if ($p->managing_stock() || count(\Maronibiene\Core\Bundles::components($p)) !== 2) { WP_CLI::error("Shared set inventory missing"); } }
    foreach (["kastanienhonig"=>8, "bluetenhonig"=>8, "honigduo"=>16] as $slug=>$price) {
        $p=wc_get_product(wc_get_product_id_by_sku("MB-".$slug));
        if ((float)$p->get_regular_price() !== (float)$price || (float)$p->get_price() / (float)$p->get_meta("_maronibiene_net_kg") !== 16.0) { WP_CLI::error("Approved initial price or EUR 16/kg unit price missing: ".$slug); }
    }
    if ((float)wc_get_product(wc_get_product_id_by_sku("MB-geschenkbox"))->get_regular_price() !== 25.0) { WP_CLI::error("Initial gift box price missing"); }
    if (get_option("woocommerce_specific_ship_to_countries") !== \Maronibiene\Core\Post_Shipping::countries()) { WP_CLI::error("EU delivery countries missing"); }
    if (get_option("woocommerce_calc_taxes") !== "yes" || get_option("woocommerce_prices_include_tax") !== "yes" || get_option("woocommerce_tax_based_on") !== "base" || (float)array_values(WC_Tax::get_base_tax_rates())[0]["rate"] !== 10.0) { WP_CLI::error("Confirmed agricultural VAT missing"); }
    wc_load_cart();
    WC()->cart->add_to_cart(wc_get_product_id_by_sku("MB-kastanienhonig"), 1);
    foreach (["AT"=>5.21,"DE"=>12.62,"FR"=>16.54] as $country=>$cost) {
        WC()->customer->set_shipping_country($country);
        WC()->customer->set_shipping_postcode($country === "AT" ? "8455" : ($country === "DE" ? "10115" : "75001"));
        WC()->customer->set_calculated_shipping(true);
        WC()->cart->calculate_totals();
        if (abs((float)round(WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax(), 2) - $cost) > 0.001 || abs((float)WC()->cart->get_total("edit") - 8 - $cost) > 0.001) { WP_CLI::error("Native shipping/total mismatch for ".$country." ".wp_json_encode(WC()->cart->get_totals())); }
    }
    WC()->cart->empty_cart();
    if (is_plugin_active("woocommerce-payments/woocommerce-payments.php") || is_plugin_active("woocommerce-paypal-payments/woocommerce-paypal-payments.php")) { WP_CLI::error("Payment activation unexpected"); }
    WP_CLI::success("Fresh database configured with approved prices, 50 jars per variety, shared sets and HPOS; payment gateways remain inactive.");
'
"${compose[@]}" cp tools/verify-post-shipping.php wordpress:/tmp/kg-verify-post-shipping.php
wp eval-file /tmp/kg-verify-post-shipping.php
wp eval 'if (!get_option("kg_post_shipping_verified")) { WP_CLI::error("Post shipping integration check did not execute"); }'
# Exercise an upgrade of a completed installation, not only the fresh seeder.
wp eval '
    require_once "/opt/maronibiene/tools/live-release-copy.php";
    $pages=get_option("maronibiene_seed_pages"); $home=get_post($pages["honig"]);
    $copy=kg_live_release_copy(); $old=array_key_first($copy); $new=$copy[$old];
    if (!str_contains($home->post_content,$new)) { WP_CLI::error("EU FAQ missing on fresh installation"); }
    wp_update_post(["ID"=>$home->ID,"post_content"=>wp_slash(str_replace($new,$old,$home->post_content)."<!-- merchant FAQ note -->")]);
    $privacy=get_page_by_path("datenschutz");
    wp_update_post(["ID"=>$privacy->ID,"post_content"=>wp_slash($privacy->post_content."<!-- merchant privacy note -->")]);
    update_option("kg_live_fix_privacy_expected",get_post($privacy->ID)->post_content);
    update_option("wp_page_for_privacy_policy",0);
    $sample=get_page_by_path("sample-page");
    if (!$sample || $sample->post_status !== "draft") { WP_CLI::error("Installation example not unpublished"); }
    wp_update_post(["ID"=>$sample->ID,"post_status"=>"publish"]);
    delete_option("maronibiene_live_fixes_version");
    delete_option("maronibiene_live_translations_version");
'
# The earlier deployed bootstrap enabled HPOS before creating its tables. An
# empty missing order table is repaired additively, without reimporting content.
wp eval 'global $wpdb; if (wc_orders_count("pending") || wc_orders_count("processing")) { WP_CLI::error("Unexpected orders in isolated fresh fixture"); } $wpdb->query("DROP TABLE `".$wpdb->prefix."wc_orders`");'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval 'global $wpdb; if (!in_array($wpdb->prefix."wc_orders", $wpdb->get_col("SHOW TABLES"), true)) { WP_CLI::error("Missing HPOS table not repaired"); } WP_CLI::success("Earlier incomplete HPOS schema repaired automatically.");'
wp eval '
    $pages=get_option("maronibiene_seed_pages"); $home=get_post($pages["honig"]); $privacy=get_page_by_path("datenschutz");
    if (!str_contains($home->post_content,"unterstützten EU-Länder") || str_contains($home->post_content,"Wir liefern nach Österreich und Deutschland") || !str_contains($home->post_content,"<!-- merchant FAQ note -->")) { WP_CLI::error("Existing FAQ upgrade lost content or failed"); }
    if (!str_contains(get_post_meta($home->ID,"_kg_before_live_fixes_20261008",true),"Wir liefern nach Österreich und Deutschland")) { WP_CLI::error("Previous FAQ content not saved"); }
    if (get_post($privacy->ID)->post_content !== get_option("kg_live_fix_privacy_expected") || (int)get_option("wp_page_for_privacy_policy") !== $privacy->ID || get_page_by_path("sample-page")->post_status !== "draft") { WP_CLI::error("Privacy or sample-page upgrade failed"); }
    if (get_option("maronibiene_live_fixes_version") !== "2026-10-08.2" || get_option("maronibiene_live_translations_version") !== "2026-10-08.2") { WP_CLI::error("Upgrade not completed"); }
    WP_CLI::success("Completed installation upgrades FAQ, privacy link and sample publication; custom edits and previous content preserved.");
'
# Interrupted content setup resumes once; media/pages are not duplicated.
# Missing originals and thumbnails must recover on a completed shop's restart.
wp eval '
    $media=get_option("maronibiene_seed_media");
    $id=$media["geschenkbox-produkt"]; $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
    unlink($file);
    foreach ($meta["sizes"] as $size) { $path=dirname($file)."/".$size["file"]; if (is_file($path)) { unlink($path); } }
    $id=$media["honigduo-produkt"]; $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
    unlink(dirname($file)."/".$meta["sizes"]["thumbnail"]["file"]);
    update_option("kg_media_before_repair", $media);
'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval '
    $media=get_option("maronibiene_seed_media");
    if ($media !== get_option("kg_media_before_repair")) { WP_CLI::error("Repair replaced attachment IDs"); }
    foreach ($media as $id) {
        $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
        if (!is_file($file)) { WP_CLI::error("Missing seed original"); }
        foreach ($meta["sizes"] ?? [] as $size) { if (!is_file(dirname($file)."/".$size["file"])) { WP_CLI::error("Missing seed thumbnail"); } }
    }
    update_option("kg_media_repair_snapshot", array_map("wp_get_attachment_metadata", $media));
    WP_CLI::success("Missing original and thumbnails restored with stable attachment IDs.");
'
wp eval-file /opt/maronibiene/deploy/repair-media.php
wp eval 'if (get_option("kg_media_repair_snapshot") !== array_map("wp_get_attachment_metadata", get_option("maronibiene_seed_media"))) { WP_CLI::error("Healthy media changed on repeat repair"); }'
before=$(wp eval 'echo count(get_option("maronibiene_seed_media")).":".wp_count_posts("attachment")->inherit.":".wp_count_posts("product")->publish;')
wp eval '$p=wc_get_product(wc_get_product_id_by_sku("MB-bluetenhonig")); $p->set_regular_price("9.25"); $p->set_stock_quantity(43); $p->save();'
wp eval 'global $wpdb; $wpdb->update($wpdb->prefix."maronibiene_deploy_bootstrap", ["state"=>"pending"], ["id"=>1]);'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
after=$(wp eval 'echo count(get_option("maronibiene_seed_media")).":".wp_count_posts("attachment")->inherit.":".wp_count_posts("product")->publish;')
[[ "$before" == "$after" ]]
wp eval '$p=wc_get_product(wc_get_product_id_by_sku("MB-bluetenhonig")); if ($p->get_regular_price() !== "9.25" || $p->get_stock_quantity() !== 43) { WP_CLI::error("Resumed bootstrap replaced backend price/stock"); } WP_CLI::success("Resumed bootstrap preserves backend prices and stock.");'
wp eval 'if (get_page_by_path("datenschutz")->post_content !== get_option("kg_live_fix_privacy_expected")) { WP_CLI::error("Resumed legal seed overwrote custom privacy content"); } WP_CLI::success("Repeated initialization preserves custom legal copy after live upgrade.");'
wp eval '
    $pages=get_option("maronibiene_seed_pages"); wp_update_post(["ID"=>$pages["geschichte"],"post_content"=>"Backend edit preserved"]);
    $p=wc_get_product(wc_get_product_id_by_sku("MB-kastanienhonig")); $p->set_regular_price("17.23"); $p->set_stock_quantity(7); $p->save();
    foreach (WC_Shipping_Zones::get_zones() as $zone) { foreach ($zone["shipping_methods"] as $method) { $settings=get_option("woocommerce_maronibiene_post_".$method->instance_id."_settings"); $settings["pm45"]="19.99"; update_option("woocommerce_maronibiene_post_".$method->instance_id."_settings",$settings); } }
    update_option("timezone_string","UTC");
    $order=wc_create_order(); $order->update_meta_data("_kg_test_preservation","preserve"); $order->save(); update_option("kg_deploy_test_order",$order->get_id());
'
"${compose[@]}" exec -T wordpress curl -sS -D /tmp/changed-headers -o /tmp/changed-page -H 'Host: deploy-test.example.invalid' -H 'X-Forwarded-Proto: https' http://127.0.0.1/
"${compose[@]}" exec -T wordpress sh -ec '! grep -qi "X-WP-Super-Cache:" /tmp/changed-headers; grep -q "17,23" /tmp/changed-page'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval '
    $pages=get_option("maronibiene_seed_pages"); $p=wc_get_product(wc_get_product_id_by_sku("MB-kastanienhonig")); $order=wc_get_order(get_option("kg_deploy_test_order"));
    if (get_post($pages["geschichte"])->post_content !== "Backend edit preserved" || $p->get_price() !== "17.23" || $p->get_stock_quantity() !== 7 || get_option("timezone_string") !== "UTC" || !$order || $order->get_meta("_kg_test_preservation") !== "preserve") { WP_CLI::error("Redeploy modified merchant data"); }
    $zones=WC_Shipping_Zones::get_zones(); if (count($zones) !== 3) { WP_CLI::error("Redeploy added shipping zones"); }
    foreach ($zones as $zone) { foreach ($zone["shipping_methods"] as $method) { if (get_option("woocommerce_maronibiene_post_".$method->instance_id."_settings")["pm45"] !== "19.99") { WP_CLI::error("Redeploy replaced shipping price"); } } }
    WP_CLI::success("Redeploy preserves backend edits, price, stock, settings and HPOS order.");
'
"${compose[@]}" cp tools/verify-sales.php wordpress:/tmp/mb-verify-sales.php
wp eval-file /tmp/mb-verify-sales.php
if "${compose[@]}" run --rm -T -e WORDPRESS_TABLE_PREFIX=wrong_ wordpress >/tmp/"$project"-wrong-prefix.log 2>&1; then
    echo 'Wrong prefix unexpectedly installed a second shop.'; exit 1
fi
rg -q 'Database contains tables' /tmp/"$project"-wrong-prefix.log
echo 'Wrong prefix refused without modifying existing data.'
# Simulate an existing WordPress shop that does not belong to this deployment.
# Only the disposable test database is used here.
wp eval 'global $wpdb; $wpdb->query("RENAME TABLE `".$wpdb->prefix."maronibiene_deploy_bootstrap` TO `".$wpdb->prefix."fixture_owner`");'
if "${compose[@]}" exec -T wordpress php /opt/maronibiene/deploy/bootstrap.php > /tmp/"$project"-owner.log 2>&1; then
    echo 'Unexpectedly accepted a database from another installation.'; exit 1
fi
grep -Fq 'This database belongs to another installation.' /tmp/"$project"-owner.log
echo 'Database from another installation refused.'
# Core content still exists after the rejected startup.
wp eval 'if (!wc_get_order(get_option("kg_deploy_test_order"))) { WP_CLI::error("Order lost"); }'
"${compose[@]}" stop db
code=$("${compose[@]}" exec -T wordpress curl -sS -o /tmp/health-response -w '%{http_code}' http://127.0.0.1/railway-health.php)
[[ "$code" == 500 || "$code" == 503 ]]
echo 'Healthcheck rejects an unavailable database.'
