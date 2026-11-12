(
    set -e
    trap 'printf "Update berhenti. Kirim pesan error sebelum melanjutkan.\n" >&2' ERR

    oasis_app_dir=/home/howy8856/eloasis-team
    oasis_public_dir=/home/howy8856/public_html/team.eloasispadel.com
    oasis_release_dir="$oasis_app_dir/releases/2473bc0eda9a"

    cd "$oasis_release_dir"
    printf '%s  %s\n' '2473bc0eda9a97ae77b48571837ba6f9b364a88650d9a0de286aba9f1fb34f61' 'team-release.zip' | sha256sum -c -
    unzip -tq team-release.zip
    oasis_stage_dir=$(mktemp -d "$oasis_release_dir/extracted.XXXXXX")
    unzip -q team-release.zip -d "$oasis_stage_dir"
    test -f "$oasis_stage_dir/private/app/Services/Reservations/ScheduleService.php"
    test -f "$oasis_stage_dir/public/build/manifest.json"
    test -d "$oasis_public_dir"

    cd "$oasis_app_dir"
    php artisan down
    php artisan optimize:clear
    cp -R "$oasis_stage_dir/private/." "$oasis_app_dir/"
    cp -R "$oasis_stage_dir/public/." "$oasis_public_dir/"
    php artisan optimize
    php artisan up

    printf 'Update Jadwal Lapangan selesai. Buka https://team.eloasispadel.com/reservations/schedule\n'
)
