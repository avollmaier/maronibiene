#!/usr/bin/env bash
# Dedicated disposable deployment; no existing shop or production database.
set -euo pipefail
export KG_DEPLOY_TEST_IMAGE="${1:-kastaniengold-railway:test}"
project="kg-media-check-$$"
compose=(docker compose -p "$project" -f compose.deploy-test.yaml)
cleanup() {
    status=$?
    if [[ "$status" != 0 ]]; then "${compose[@]}" logs wordpress; fi
    "${compose[@]}" down -v >/dev/null
}
trap cleanup EXIT
wp() { "${compose[@]}" exec -T wordpress wp --allow-root --path=/var/www/html "$@"; }
"${compose[@]}" up -d --wait --wait-timeout 180
wp eval '
    $media=get_option("kastaniengold_seed_media");
    update_option("kg_media_before_repair", $media);
    foreach (["geschenkbox-produkt", "logo-original"] as $key) {
        $id=$media[$key]; $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
        unlink($file);
        foreach ($meta["sizes"] ?? [] as $size) { $path=dirname($file)."/".$size["file"]; if (is_file($path)) { unlink($path); } }
    }
    $id=$media["honigduo-produkt"]; $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
    unlink(dirname($file)."/".$meta["sizes"]["thumbnail"]["file"]);
'
"${compose[@]}" up -d --force-recreate --renew-anon-volumes --wait --wait-timeout 180 wordpress
wp eval '
    $media=get_option("kastaniengold_seed_media");
    if ($media !== get_option("kg_media_before_repair")) { WP_CLI::error("Repair replaced attachment IDs"); }
    foreach ($media as $id) {
        $file=get_attached_file($id); $meta=wp_get_attachment_metadata($id);
        if (!is_file($file)) { WP_CLI::error("Missing original"); }
        foreach ($meta["sizes"] ?? [] as $size) { if (!is_file(dirname($file)."/".$size["file"])) { WP_CLI::error("Missing thumbnail"); } }
    }
    if (hash_file("sha256",get_attached_file($media["logo-original"])) !== hash_file("sha256","/opt/kastaniengold/assets/logo-original.png")) { WP_CLI::error("Logo changed"); }
    foreach (["kastanienhonig", "bluetenhonig", "honigduo", "geschenkbox"] as $slug) {
        if (wc_get_product(wc_get_product_id_by_sku("KG-V5-".$slug))->get_image_id() !== $media[$slug."-produkt"]) { WP_CLI::error("Product image assignment changed"); }
    }
    update_option("kg_media_snapshot", array_map("wp_get_attachment_metadata", $media));
    WP_CLI::success("Originals, thumbnails and unchanged logo restored; IDs and product assignments preserved.");
'
wp eval-file /opt/kastaniengold/deploy/repair-media.php
wp eval 'if (get_option("kg_media_snapshot") !== array_map("wp_get_attachment_metadata",get_option("kastaniengold_seed_media"))) { WP_CLI::error("Repeat repair changed healthy media"); } WP_CLI::success("Repeat repair leaves healthy media unchanged.");'
image_path=$(wp eval '$media=get_option("kastaniengold_seed_media"); echo wp_parse_url(wp_get_attachment_image_url($media["geschenkbox-produkt"], "thumbnail"), PHP_URL_PATH);')
"${compose[@]}" exec -T wordpress curl -fsS -o /dev/null "http://127.0.0.1$image_path"
