#!/usr/bin/env bash
set -euo pipefail

# Runs on the GitHub runner, never in the web document root.
: "${SSH_HOST:?Tambahkan repository secret SSH_HOST}"
: "${SSH_PORT:?Tambahkan repository secret SSH_PORT}"
: "${SSH_USERNAME:?Tambahkan repository secret SSH_USERNAME}"
: "${SSH_PRIVATE_KEY:?Tambahkan repository secret SSH_PRIVATE_KEY}"
: "${SSH_KNOWN_HOSTS:?Tambahkan repository secret SSH_KNOWN_HOSTS}"
: "${GITHUB_SHA:?Commit release tidak tersedia}"
: "${GITHUB_RUN_ID:?Run ID tidak tersedia}"
: "${GITHUB_RUN_ATTEMPT:?Run attempt tidak tersedia}"

[[ "$SSH_HOST" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]]
[[ "$SSH_PORT" =~ ^[0-9]{1,5}$ ]] && (( 10#$SSH_PORT > 0 && 10#$SSH_PORT < 65536 ))
[[ "$SSH_USERNAME" == howy8856 ]]
[[ "$GITHUB_SHA" =~ ^[a-f0-9]{40}$ ]]
[[ "$GITHUB_RUN_ID" =~ ^[0-9]+$ && "$GITHUB_RUN_ATTEMPT" =~ ^[0-9]+$ ]]

oasis_ssh_dir=$(mktemp -d)
trap 'rm -f "$oasis_ssh_dir/key" "$oasis_ssh_dir/known_hosts"; rmdir "$oasis_ssh_dir"' EXIT
umask 077
printf '%s\n' "$SSH_PRIVATE_KEY" > "$oasis_ssh_dir/key"
printf '%s\n' "$SSH_KNOWN_HOSTS" > "$oasis_ssh_dir/known_hosts"
unset SSH_PRIVATE_KEY SSH_KNOWN_HOSTS
ssh-keygen -y -P '' -f "$oasis_ssh_dir/key" > /dev/null

oasis_ssh_args=(-p "$SSH_PORT" -i "$oasis_ssh_dir/key" -o BatchMode=yes -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$oasis_ssh_dir/known_hosts" -o ConnectTimeout=20 -o ServerAliveInterval=15 -o ServerAliveCountMax=4)
oasis_remote="$SSH_USERNAME@$SSH_HOST"
oasis_release_id="$GITHUB_SHA-$GITHUB_RUN_ID-$GITHUB_RUN_ATTEMPT"
oasis_stage="/home/howy8856/eloasis-team/releases/$oasis_release_id"

# Validate the allowlist and hashes before sending any file.
php -r 'require "vendor/autoload.php"; (new App\Services\Deployment\FtpsReleaseUploader)->validate("dist/team-release");'
oasis_remote_script() {
    { printf "set -- '%s'\n" "$oasis_release_id"; cat "$1"; } | ssh "${oasis_ssh_args[@]}" "$oasis_remote" 'bash -s'
}
oasis_remote_script scripts/prepare-team-ssh.sh
oasis_scp_args=(-P "$SSH_PORT" "${oasis_ssh_args[@]:2}")
scp -r "${oasis_scp_args[@]}" dist/team-release/private dist/team-release/public dist/team-release/release.json "$oasis_remote:$oasis_stage/"
oasis_remote_script scripts/activate-team-ssh.sh

curl --fail --silent --show-error --retry 3 --retry-delay 5 --max-time 30 -o /dev/null https://team.eloasispadel.com/login
printf 'Deploy berhasil: %s\n' "$GITHUB_SHA"
