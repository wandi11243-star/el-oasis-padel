#!/usr/bin/env bash
set -euo pipefail
[[ "${1:-}" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]
oasis_app=/home/howy8856/eloasis-team
oasis_public=/home/howy8856/public_html/team.eloasispadel.com
oasis_stage="$oasis_app/releases/$1"
[[ "$(realpath "$oasis_app")" == "$oasis_app" && "$(realpath "$oasis_public")" == "$oasis_public" && "$(realpath "$oasis_stage")" == "$oasis_stage" ]]
oasis_academy_public=/home/howy8856/public_html/academy.eloasispadel.com
oasis_academy_enabled=false
if test -f "$oasis_app/storage/app/academy-enabled"; then
    [[ "$(realpath "$oasis_academy_public")" == "$oasis_academy_public" ]]
    test -d "$oasis_academy_public" && test -w "$oasis_academy_public"
    oasis_academy_enabled=true
fi
oasis_website_public=/home/howy8856/public_html/eloasispadel.com
oasis_website_enabled=false
if test -f "$oasis_app/storage/app/public-website-enabled"; then
    [[ "$(realpath "$oasis_website_public")" == "$oasis_website_public" ]]
    test -d "$oasis_website_public" && test -w "$oasis_website_public"
    oasis_website_enabled=true
fi
oasis_hris_public=/home/howy8856/public_html/hris.eloasispadel.com
oasis_hris_enabled=false
if test -f "$oasis_app/storage/app/hris-enabled"; then
    [[ "$(realpath "$oasis_hris_public")" == "$oasis_hris_public" ]]
    test -d "$oasis_hris_public" && test -w "$oasis_hris_public"
    # Face models and ORT WASM are installed once by install-hris-assets-ssh.sh, never by a release.
    for oasis_hris_asset in models/face_detection_yunet_2026may.onnx models/face_recognition_sface_2021dec_int8.onnx ort/ort-wasm-simd-threaded.wasm ort/ort-wasm-simd-threaded.mjs; do
        test -s "$oasis_hris_public/hris-assets/$oasis_hris_asset"
    done
    oasis_hris_enabled=true
fi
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
# Copy the validated release without deleting persistent files or old assets.
cp -R "$oasis_stage/private/." "$oasis_app/"
cp -R "$oasis_stage/public/." "$oasis_public/"
if "$oasis_academy_enabled"; then
    cp -R "$oasis_stage/public/." "$oasis_academy_public/"
fi
if "$oasis_website_enabled"; then
    # Keep a private copy of the original entrypoint before the first replacement.
    if test -f "$oasis_website_public/index.html" && ! test -f "$oasis_app/storage/app/public-website-original-index.html"; then
        cp -p "$oasis_website_public/index.html" "$oasis_app/storage/app/public-website-original-index.html"
    fi
    cp -R "$oasis_stage/public/." "$oasis_website_public/"
fi
if "$oasis_hris_enabled"; then
    # Keep the cPanel placeholder and .htaccess once, before the first replacement.
    for oasis_hris_file in index.html .htaccess; do
        if test -f "$oasis_hris_public/$oasis_hris_file" && ! test -f "$oasis_app/storage/app/hris-original-$oasis_hris_file"; then
            cp -p "$oasis_hris_public/$oasis_hris_file" "$oasis_app/storage/app/hris-original-$oasis_hris_file"
        fi
    done
    cp -R "$oasis_stage/public/." "$oasis_hris_public/"
fi
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan db:seed --class=AcademyDefaultsSeeder --force
php artisan optimize
php artisan up
printf '%s\n' "$1" > "$oasis_app/releases/active-release"
