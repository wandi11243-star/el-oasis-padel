#!/usr/bin/env bash
set -euo pipefail

# HRIS H6 (docs/25 §13): pasang model wajah + WASM onnxruntime-web ke document root
# hris.eloasispadel.com. Dijalankan operator dari komputer lokal, sekali per perubahan
# model atau versi onnxruntime-web, hanya atas perintah pengguna. Rilis biasa tidak
# membawa file ini (ReleaseBuilder mengecualikan public/hris-assets).
#
# Pemakaian: npm run hris:assets && bash scripts/install-hris-assets-ssh.sh
# Env: SSH_PORT (bawaan 2223), SSH_KEY (bawaan ~/.ssh/eloasis_actions),
#      SSH_TARGET (bawaan howy8856@masiwang.iixcp.rumahweb.net)

oasis_port="${SSH_PORT:-2223}"
oasis_key="${SSH_KEY:-$HOME/.ssh/eloasis_actions}"
oasis_target="${SSH_TARGET:-howy8856@masiwang.iixcp.rumahweb.net}"
oasis_remote_dir=/home/howy8856/public_html/hris.eloasispadel.com/hris-assets
oasis_local=public/hris-assets
oasis_files=(
    models/face_detection_yunet_2026may.onnx
    models/face_recognition_sface_2021dec_int8.onnx
    ort/ort-wasm-simd-threaded.wasm
    ort/ort-wasm-simd-threaded.mjs
)

[[ "$oasis_port" =~ ^[0-9]{1,5}$ ]]
test -f "$oasis_key"
for f in "${oasis_files[@]}"; do
    test -s "$oasis_local/$f" || { echo "Tidak ada $oasis_local/$f; jalankan npm run hris:assets dahulu." >&2; exit 1; }
done

oasis_ssh=(ssh -p "$oasis_port" -i "$oasis_key" -o BatchMode=yes -o IdentitiesOnly=yes)
oasis_sums=$(cd "$oasis_local" && sha256sum "${oasis_files[@]}")

# Unggah ke folder sementara lalu pindahkan setelah sha256 cocok, agar HP tidak
# pernah memuat model yang setengah terunggah.
"${oasis_ssh[@]}" "$oasis_target" "test -d '${oasis_remote_dir%/*}' && rm -rf '$oasis_remote_dir.new' && mkdir -p '$oasis_remote_dir.new/models' '$oasis_remote_dir.new/ort'"
tar -cf - -C "$oasis_local" "${oasis_files[@]}" | "${oasis_ssh[@]}" "$oasis_target" "tar -xf - -C '$oasis_remote_dir.new'"
printf '%s\n' "$oasis_sums" | "${oasis_ssh[@]}" "$oasis_target" "cd '$oasis_remote_dir.new' && sha256sum -c --quiet - && rm -rf '$oasis_remote_dir.old' && { test ! -d '$oasis_remote_dir' || mv '$oasis_remote_dir' '$oasis_remote_dir.old'; } && mv '$oasis_remote_dir.new' '$oasis_remote_dir' && rm -rf '$oasis_remote_dir.old'"
echo 'Aset HRIS terpasang dan sha256 cocok.'
