#!/usr/bin/env bash
set -euo pipefail
: "${SSH_HOST:?SSH_HOST belum tersedia}"
: "${SSH_PORT:?SSH_PORT belum tersedia}"
: "${SSH_USERNAME:?SSH_USERNAME belum tersedia}"
: "${SSH_PRIVATE_KEY:?SSH_PRIVATE_KEY belum tersedia}"
: "${SSH_KNOWN_HOSTS:?SSH_KNOWN_HOSTS belum tersedia}"
[[ "$SSH_HOST" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]]
[[ "$SSH_PORT" =~ ^[0-9]{1,5}$ ]] && (( 10#$SSH_PORT > 0 && 10#$SSH_PORT < 65536 ))
[[ "$SSH_USERNAME" == howy8856 ]]
oasis_ssh_dir=$(mktemp -d)
trap 'rm -f "$oasis_ssh_dir/key" "$oasis_ssh_dir/known_hosts"; rmdir "$oasis_ssh_dir"' EXIT
umask 077
printf '%s\n' "$SSH_PRIVATE_KEY" > "$oasis_ssh_dir/key"
printf '%s\n' "$SSH_KNOWN_HOSTS" > "$oasis_ssh_dir/known_hosts"
unset SSH_PRIVATE_KEY SSH_KNOWN_HOSTS
oasis_options=(-i "$oasis_ssh_dir/key" -o BatchMode=yes -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$oasis_ssh_dir/known_hosts" -o ConnectTimeout=20)
ssh -p "$SSH_PORT" "${oasis_options[@]}" "$SSH_USERNAME@$SSH_HOST" 'php -v && command -v cp && command -v tar && command -v flock && test -f /home/howy8856/eloasis-team/.env && test -d /home/howy8856/public_html/team.eloasispadel.com'
printf 'pwd\n' | sftp -b - -P "$SSH_PORT" "${oasis_options[@]}" "$SSH_USERNAME@$SSH_HOST"
printf 'Koneksi SSH/SFTP dan folder berhasil diperiksa; tidak ada file hosting diubah.\n'
