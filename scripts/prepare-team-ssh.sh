#!/usr/bin/env bash
set -euo pipefail
[[ "${1:-}" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]
oasis_app=/home/howy8856/eloasis-team
oasis_public=/home/howy8856/public_html/team.eloasispadel.com
[[ "$(id -un)" == howy8856 ]]
[[ "$(realpath "$oasis_app")" == "$oasis_app" && "$(realpath "$oasis_public")" == "$oasis_public" ]]
test -f "$oasis_app/.env"
test -f "$oasis_app/artisan"
test -w "$oasis_app" && test -w "$oasis_public"
command -v cp > /dev/null
command -v tar > /dev/null
command -v flock > /dev/null
php -r 'exit(PHP_VERSION_ID >= 80400 && PHP_INT_SIZE === 8 ? 0 : 1);'
mkdir -p "$oasis_app/releases"
[[ "$(realpath "$oasis_app/releases")" == "$oasis_app/releases" ]]
mkdir "$oasis_app/releases/$1"
