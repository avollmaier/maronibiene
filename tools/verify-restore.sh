#!/usr/bin/env bash
# Back up the known local shop; restore only into a new disposable Compose project.
set -euo pipefail
umask 077
cd "$(dirname "$0")/.."
test -f .env
if test "${1:-}" != '' && test "${1:-}" != '--checkout'; then echo 'Usage: bash tools/verify-restore.sh [--checkout]' >&2; exit 1; fi
docker compose run --rm -T cli eval 'if (wp_get_environment_type() !== "local" || DB_NAME !== "kastaniengold_local" || DB_HOST !== "db" || get_option("home") !== "http://localhost:8080") { WP_CLI::error("Unexpected source; backup refused."); } WP_CLI::success("Local source verified.");'
mkdir -p .local
kg_restore_backup=$(mktemp -d "$PWD/.local/restore-XXXXXX")
kg_restore_project="kastaniengold-restore-$(basename "$kg_restore_backup" | tr '[:upper:]' '[:lower:]')"
kg_restore_compose=(docker compose --env-file .env -f compose.restore.yaml -p "$kg_restore_project")
if test -n "$("${kg_restore_compose[@]}" ps -aq)"; then
    echo 'Restore project already contains containers; refusing reuse.' >&2
    exit 1
fi
kg_restore_started=false
kg_restore_fixture=''
cleanup() {
    if "$kg_restore_started"; then
        "${kg_restore_compose[@]}" logs --no-color > "$kg_restore_backup/restore.log" 2>&1 || true
        # Only the unique project created above is removed, never the live project.
        "${kg_restore_compose[@]}" down --volumes --remove-orphans || true
    fi
    if test -n "$kg_restore_fixture"; then
        docker compose run --rm -T cli eval-file /project/tools/restore-order-fixture.php delete "$kg_restore_fixture" || true
    fi
    echo "Backup and verification artifacts retained in $kg_restore_backup"
}
trap cleanup EXIT
kg_restore_fixture=$(docker compose run --rm -T cli eval-file /project/tools/restore-order-fixture.php create)
[[ "$kg_restore_fixture" =~ ^[0-9]+$ ]] || { echo 'Invalid fixture identity.' >&2; exit 1; }
docker compose run --rm -T cli eval-file /project/tools/verify-restore.php > "$kg_restore_backup/source.json"
docker compose exec -T db sh -c 'exec mariadb-dump --single-transaction --skip-comments -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > "$kg_restore_backup/database.sql"
docker compose exec -T wordpress tar -czf - -C /var/www/html/wp-content . > "$kg_restore_backup/wp-content.tar.gz"
kg_restore_started=true
"${kg_restore_compose[@]}" up -d --wait db mailpit
"${kg_restore_compose[@]}" exec -T db sh -c 'test "$MARIADB_DATABASE" = kastaniengold_restore && exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "$kg_restore_backup/database.sql"
"${kg_restore_compose[@]}" up -d wordpress
kg_restore_ready=false
for kg_restore_attempt in {1..20}; do
    if "${kg_restore_compose[@]}" run --rm -T cli core is-installed >/dev/null 2>&1; then kg_restore_ready=true; break; fi
    sleep 1
done
"$kg_restore_ready" || { echo 'Restore WordPress did not become ready.' >&2; exit 1; }
"${kg_restore_compose[@]}" exec -T -u root wordpress tar -xzf - -C /var/www/html/wp-content < "$kg_restore_backup/wp-content.tar.gz"
"${kg_restore_compose[@]}" run --rm -T cli eval 'if (wp_get_environment_type() !== "staging" || DB_NAME !== "kastaniengold_restore" || DB_HOST !== "db" || get_option("home") !== "http://localhost:8080") { WP_CLI::error("Unexpected target; URL migration refused."); } WP_CLI::success("Isolated restore database verified.");'
"${kg_restore_compose[@]}" run --rm -T cli search-replace http://localhost:8080 http://localhost:8091 --all-tables-with-prefix --skip-columns=guid --quiet
"${kg_restore_compose[@]}" run --rm -T cli eval-file /project/tools/verify-restore.php > "$kg_restore_backup/restored.json"
diff -u "$kg_restore_backup/source.json" "$kg_restore_backup/restored.json"
docker compose run --rm -T cli eval-file /project/tools/verify-restore.php > "$kg_restore_backup/source-after.json"
diff -u "$kg_restore_backup/source.json" "$kg_restore_backup/source-after.json"
node tools/verify-restore-http.cjs > "$kg_restore_backup/http.json"
if test "${1:-}" = '--checkout'; then
    export KG_RESTORE_PROJECT="$kg_restore_project"
    node tools/verify-checkout-browser.cjs > "$kg_restore_backup/checkout.json"
fi
echo 'Recovery verified: content, HPOS orders, upload bytes, shop settings and HTTP pages match; source unchanged.'
