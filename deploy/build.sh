#!/usr/bin/env bash
# Membuat mauku-deploy.zip untuk upload lewat File Manager cPanel (tanpa SSH).
# Isi ZIP: mauku/ (aplikasi) + public_html/ (file publik + install.php). Ekstrak di folder home cPanel.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${1:-$ROOT/mauku-deploy.zip}"
PUB="${PUBLIC_DIR:-public_html}"   # folder publik domain, mis. PUBLIC_DIR=mauku.id untuk addon domain
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT

git -C "$ROOT" archive HEAD | tar -x -C "$TMP" && mv "$TMP" "$TMP.x" && mkdir -p "$TMP" && mv "$TMP.x" "$TMP/mauku"
cd "$TMP/mauku"
composer install --no-dev --optimize-autoloader --no-interaction --quiet
# buang riwayat git, tes & dokumentasi paket (tidak dibutuhkan di hosting)
find vendor -name .git -type d -prune -exec rm -rf {} +
find vendor -mindepth 3 -maxdepth 3 -type d \( -name tests -o -name Tests -o -name docs -o -name .github \) -prune -exec rm -rf {} +
rm -rf tests deploy .github .env database/*.sqlite* AGENTS.md CLAUDE.md
mkdir -p storage/app/public storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache

# public/ dipindah ke public_html/, index.php diarahkan ke ../mauku
mv public "$TMP/$PUB"
cat > "$TMP/$PUB/index.php" <<'PHP'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$base = is_file(__DIR__.'/../mauku/artisan') ? __DIR__.'/../mauku' : __DIR__.'/../../mauku';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
PHP
# Versi PHP khusus folder ini (cPanel CloudLinux/LiteSpeed), mis. PHP_HANDLER=application/x-httpd-alt-php83___lsphp
if [ -n "${PHP_HANDLER:-}" ]; then
  { printf '# PHP khusus website ini (tidak mengubah website lain di akun)\n<FilesMatch "\\.(php|phtml)$">\n    SetHandler %s\n</FilesMatch>\n\n' "$PHP_HANDLER"; cat "$TMP/$PUB/.htaccess"; } > "$TMP/htaccess.new"
  mv "$TMP/htaccess.new" "$TMP/$PUB/.htaccess"
fi
KEY="${INSTALL_KEY:-$(openssl rand -hex 12)}"
if [ -n "${UPDATE:-}" ]; then
  # Paket update: tanpa installer & tanpa folder storage (data, foto, .env di hosting tidak tersentuh)
  rm -rf "$TMP/mauku/storage"
  sed "s/__INSTALL_KEY__/$KEY/" "$ROOT/deploy/update.php" > "$TMP/$PUB/update.php"
  LINK="update.php"
else
  sed "s/__INSTALL_KEY__/$KEY/" "$ROOT/deploy/install.php" > "$TMP/$PUB/install.php"
  LINK="install.php"
fi

rm -f "$OUT"; (cd "$TMP" && zip -qr -X "$OUT" mauku "$PUB")
echo "ZIP: $OUT ($(du -h "$OUT" | cut -f1))"
echo "Kunci: $KEY  →  https://DOMAIN/$LINK?key=$KEY"
