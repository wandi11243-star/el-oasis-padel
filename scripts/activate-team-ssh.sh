#!/usr/bin/env bash
set -euo pipefail
[[ "${1:-}" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]
oasis_app=/home/howy8856/eloasis-team
oasis_public=/home/howy8856/public_html/team.eloasispadel.com
oasis_stage="$oasis_app/releases/$1"
[[ "$(realpath "$oasis_app")" == "$oasis_app" && "$(realpath "$oasis_public")" == "$oasis_public" && "$(realpath "$oasis_stage")" == "$oasis_stage" ]]
exec 9> "$oasis_app/releases/deploy.lock"
flock -n 9

# Validate the received release before maintenance or touching live code.
php /dev/stdin "$oasis_stage" <<'PHP'
<?php
require $argv[1].'/private/vendor/autoload.php';
(new App\Services\Deployment\FtpsReleaseUploader)->validate($argv[1]);
PHP
test -f "$oasis_stage/private/artisan"
test -f "$oasis_stage/public/build/manifest.json"

cd "$oasis_app"
if test -f storage/framework/down; then
    echo 'Aplikasi sudah dalam maintenance; periksa deploy sebelumnya dahulu.' >&2
    exit 1
fi
trap 'echo "Aktivasi gagal. Maintenance dipertahankan; periksa log workflow sebelum membuka aplikasi." >&2' ERR
php artisan down
php artisan optimize:clear
# No --delete: runtime, environment, uploads and existing assets are retained.
rsync -rlt --safe-links --no-perms --no-owner --no-group --exclude=/storage/ --exclude=/bootstrap/cache/ "$oasis_stage/private/" "$oasis_app/"
rsync -rlt --safe-links --no-perms --no-owner --no-group "$oasis_stage/public/" "$oasis_public/"
php artisan migrate --force
php artisan optimize
php artisan up
printf '%s\n' "$1" > "$oasis_app/releases/active-release"
