<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Enums\EnumRegistry;

// Konsistensi katalog permission & enum (docs/02, docs/03)

it('setiap permission punya grup yang terdaftar', function () {
    foreach (Permissions::CATALOG as $name => [$group, $label]) {
        expect(array_key_exists($group, Permissions::GROUPS))
            ->toBeTrue("Grup '{$group}' untuk {$name} belum terdaftar");
        expect($label)->not->toBeEmpty();
    }
});

it('default setiap peran sistem hanya berisi permission yang ada', function () {
    foreach (array_keys(Permissions::SYSTEM_ROLES) as $role) {
        expect(array_diff(Permissions::defaultsFor($role), Permissions::all()))
            ->toBeEmpty("Peran {$role} memuat permission yang tidak ada di katalog");
    }
});

it('owner mendapat semua permission secara default', function () {
    expect(Permissions::defaultsFor('owner'))->toEqual(Permissions::all());
});

it('setiap enum punya label & warna untuk semua case', function () {
    foreach (EnumRegistry::all() as $key => $options) {
        expect($options)->not->toBeEmpty("Enum {$key} kosong");

        foreach ($options as $option) {
            expect($option['label'])->not->toBeEmpty()
                ->and($option['color'])->toBeIn(['success', 'warning', 'danger', 'muted', 'info']);
        }
    }
});

// ADR-014: kode aplikasi tidak boleh mengecek nama peran.
it('tidak ada pengecekan nama peran di luar User::isOwner', function () {
    $allowed = [
        str_replace('/', DIRECTORY_SEPARATOR, 'app/Models/User.php'),
    ];

    $offenders = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app')));

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $relative = ltrim(str_replace(base_path(), '', $file->getPathname()), DIRECTORY_SEPARATOR);

        if (in_array($relative, $allowed, true)) {
            continue;
        }

        if (preg_match('/->(hasRole|hasAnyRole|hasAllRoles|hasExactRoles)\(/', (string) file_get_contents($file->getPathname()))) {
            $offenders[] = $relative;
        }
    }

    expect($offenders)->toBeEmpty('Cek permission, bukan nama peran: '.implode(', ', $offenders));
});
