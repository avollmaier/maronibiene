[CmdletBinding()]
param()
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
if (-not (Test-Path -LiteralPath '.env')) {
    $lines = @('DB_PASSWORD', 'DB_ROOT_PASSWORD', 'ADMIN_PASSWORD') | ForEach-Object {
        $bytes = [System.Security.Cryptography.RandomNumberGenerator]::GetBytes(32)
        "$_=$([Convert]::ToHexString($bytes).ToLowerInvariant())"
    }
    [System.IO.File]::WriteAllLines((Join-Path (Get-Location) '.env'), $lines)
}
function Invoke-Compose {
    param([string[]]$Arguments)
    & docker compose @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $($Arguments[0])" }
}
Invoke-Compose @('config', '--quiet')
Invoke-Compose @('up', '-d', '--wait', 'db', 'wordpress', 'mailpit')
# This PHP script verifies the local environment and database before all writes.
Invoke-Compose @('exec', '-T', 'wordpress', 'php', '/project/tools/bootstrap-local.php')
& docker compose run --rm -T cli plugin is-installed woocommerce
if ($LASTEXITCODE -ne 0) {
    Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'install', 'woocommerce', '--version=11.1.2')
} else {
    $installedVersion = & docker compose run --rm -T cli plugin get woocommerce --field=version
    if ($LASTEXITCODE -ne 0 -or $installedVersion.Trim() -ne '11.1.2') {
        throw 'Existing WooCommerce version differs from 11.1.2. Review before updating.'
    }
}
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', 'woocommerce')
& docker compose run --rm -T cli plugin is-installed autodescription
if ($LASTEXITCODE -ne 0) { Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'install', 'autodescription', '--version=5.1.4') }
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', 'autodescription')
& docker compose run --rm -T cli plugin is-installed blocks-animation
if ($LASTEXITCODE -ne 0) {
    Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'install', 'blocks-animation', '--version=3.2.7')
} else {
    $installedVersion = & docker compose run --rm -T cli plugin get blocks-animation --field=version
    if ($LASTEXITCODE -ne 0 -or $installedVersion.Trim() -ne '3.2.7') { throw 'Existing Blocks Animation version differs. Review before updating.' }
}
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'verify-checksums', 'blocks-animation', '--strict')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', 'blocks-animation')
& docker compose run --rm -T cli plugin is-installed translatepress-multilingual
if ($LASTEXITCODE -ne 0) {
    Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'install', 'translatepress-multilingual', '--version=3.3.7')
} else {
    $installedVersion = & docker compose run --rm -T cli plugin get translatepress-multilingual --field=version
    if ($LASTEXITCODE -ne 0 -or $installedVersion.Trim() -ne '3.3.7') { throw 'Existing TranslatePress version differs. Review before updating.' }
}
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'verify-checksums', 'translatepress-multilingual', '--strict')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', 'translatepress-multilingual')
foreach ($paymentPlugin in @(@('woocommerce-payments', '11.1.0'), @('woocommerce-paypal-payments', '4.1.3'))) {
    & docker compose run --rm -T cli plugin is-installed $paymentPlugin[0]
    if ($LASTEXITCODE -ne 0) {
        Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'install', $paymentPlugin[0], "--version=$($paymentPlugin[1])")
    } else {
        $installedVersion = & docker compose run --rm -T cli plugin get $paymentPlugin[0] --field=version
        if ($LASTEXITCODE -ne 0 -or $installedVersion.Trim() -ne $paymentPlugin[1]) {
            throw "Existing $($paymentPlugin[0]) version differs. Review before updating."
        }
    }
    Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', $paymentPlugin[0])
}
Invoke-Compose @('run', '--rm', '-T', 'cli', 'plugin', 'activate', 'kastaniengold-core')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'theme', 'activate', 'kastaniengold')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'language', 'core', 'install', 'de_AT', '--activate')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'language', 'plugin', 'install', 'woocommerce', 'de_DE')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/configure-local.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-site.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-commerce.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-approved-stock.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refactor-content.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-copy.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-navigation.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-about.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-faq.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-media-labels.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-legal.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-imprint.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-checkout.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-search-branding.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/refine-seo-copy.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-animations.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/configure-languages.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/seed-translations.php')
Invoke-Compose @('run', '--rm', '-T', 'cli', 'eval-file', '/project/tools/configure-payment-preview.php')
Write-Host 'Website: http://localhost:8080 | Mailpit: http://localhost:8025'
Write-Host 'Admin: kastaniengold-local | Passwort: ADMIN_PASSWORD in der ignorierten .env'
