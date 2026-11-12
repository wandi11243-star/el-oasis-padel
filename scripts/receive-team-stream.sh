#!/usr/bin/env bash
set -euo pipefail
read -r oasis_release_id
[[ "$oasis_release_id" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]
oasis_stage="/home/howy8856/eloasis-team/releases/$oasis_release_id"
[[ "$(realpath "$oasis_stage")" == "$oasis_stage" ]]
test -d "$oasis_stage"
tar -xf - --no-same-owner --no-same-permissions -C "$oasis_stage"
