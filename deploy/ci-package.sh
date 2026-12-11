#!/usr/bin/env bash
# Dipakai GitHub Actions: membuat out/app.zip (folder mauku) dan out/public.zip (folder publik).
# Hanya file yang berubah sejak versi di hosting, kecuali FULL=true atau versi hosting tidak diketahui.
set -euo pipefail
ROOT="$(pwd)"
rm -rf build out && mkdir -p build/app out
git archive HEAD | tar -x -C build/app
cd build/app
composer install --no-dev --optimize-autoloader --no-interaction --quiet
find vendor -name .git -type d -prune -exec rm -rf {} +
find vendor -mindepth 3 -maxdepth 3 -type d \( -name tests -o -name Tests -o -name docs -o -name .github \) -prune -exec rm -rf {} +
rm -rf tests deploy .github .env database/*.sqlite* AGENTS.md CLAUDE.md storage bootstrap/cache
echo "$GITHUB_SHA" > .deploy_version
mv public ../public
cp "$ROOT/deploy/index.php" ../public/index.php
rm -f ../public/.htaccess   # .htaccess di hosting berisi pengaturan PHP dari cPanel, jangan ditimpa
cd "$ROOT"

# Versi yang terpasang di hosting (ditulis oleh paket sebelumnya)
PREV=""
if [ "${FULL:-false}" != "true" ] && [ -n "${FTP_SERVER:-}" ]; then
  PREV=$(curl -s --ssl-reqd --insecure --max-time 30 --user "$FTP_USER:$FTP_PASS" "ftp://$FTP_SERVER/${APP_DIR:-mauku}/.deploy_version" | tr -dc 0-9a-f | head -c 40 || true)
  git cat-file -e "$PREV^{commit}" 2>/dev/null || PREV=""
  [ -n "$PREV" ] && ! git diff --quiet "$PREV" HEAD -- composer.lock && PREV=""   # paket PHP berubah: kirim semua
fi

if [ -z "$PREV" ]; then
  echo "Paket lengkap"
  (cd build/app && zip -qr -X "$ROOT/out/app.zip" .)
  (cd build/public && zip -qr -X "$ROOT/out/public.zip" .)
else
  echo "Hanya file yang berubah sejak $PREV"
  mapfile -t CHANGED < <(git diff --name-only --diff-filter=ACMR "$PREV" HEAD)
  APPF=(.deploy_version vendor/composer vendor/autoload.php) PUBF=(index.php)
  for f in "${CHANGED[@]}"; do
    if [[ $f == public/* ]]; then [ -e "build/public/${f#public/}" ] && PUBF+=("${f#public/}")
    elif [ -e "build/app/$f" ]; then APPF+=("$f"); fi
  done
  (cd build/app && zip -qr -X "$ROOT/out/app.zip" "${APPF[@]}")
  (cd build/public && zip -qr -X "$ROOT/out/public.zip" "${PUBF[@]}")
fi
ls -la out
