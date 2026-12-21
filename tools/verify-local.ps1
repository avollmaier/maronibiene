[CmdletBinding()]
param()
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
& docker compose exec -T wordpress sh -c 'find /var/www/html/wp-content/themes/maronibiene /var/www/html/wp-content/plugins/maronibiene-core /project/tools -name "*.php" -print0 | xargs -0 -n1 php -l'
if ($LASTEXITCODE -ne 0) { throw 'PHP lint failed' }
& docker compose run --rm -T cli eval-file /project/tools/verify-foundation.php
if ($LASTEXITCODE -ne 0) { throw 'Foundation tests failed' }
& docker compose run --rm -T cli --skip-plugins=woocommerce eval 'if (class_exists("WooCommerce")) { throw new Exception("WooCommerce unexpectedly loaded"); } echo "Core loads without WooCommerce.\n";'
if ($LASTEXITCODE -ne 0) { throw 'Missing WooCommerce check failed' }
$page = Invoke-WebRequest 'http://localhost:8080/'
if ($page.StatusCode -ne 200 -or $page.Content -notmatch 'Honig entdecken' -or $page.Content -notmatch 'Kastanien sammeln') { throw 'Front page failed' }
foreach ($route in @('cart/add-item', 'checkout')) {
    $response = Invoke-WebRequest "http://localhost:8080/wp-json/wc/store/v1/$route" -Method Post -ContentType 'application/json' -Body '{}' -SkipHttpErrorCheck
    if ($response.Content -match 'maronibiene_sales_closed') { throw "Removed sales gate still present: $route" }
}
Write-Host 'PASS: Front page; custom purchase restrictions removed'
