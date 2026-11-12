<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** @return list<string> */
function listTeamFtpsDirectory(CurlHandle $curl, string $host, string $username, string $password, string $path): array
{
    curl_reset($curl);
    $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
    curl_setopt_array($curl, [
        CURLOPT_URL => 'ftp://'.$host.':21//'.$encoded.($path === '' ? '' : '/'),
        CURLOPT_USERPWD => $username.':'.$password,
        CURLOPT_USE_SSL => CURLUSESSL_ALL,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FTPSSLAUTH => CURLFTPAUTH_TLS,
        CURLOPT_DIRLISTONLY => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 45,
    ]);
    $listing = curl_exec($curl);
    if (! is_string($listing)) {
        throw new RuntimeException('Pemeriksaan FTPS gagal (cURL '.curl_errno($curl).'). Periksa secret, TLS dan akses FTP.');
    }

    return array_values(array_filter(array_map(
        static fn (string $entry): string => basename(rtrim(trim($entry), '/')),
        explode("\n", $listing),
    )));
}

$curl = null;
try {
    $host = (string) getenv('FTP_HOST');
    $username = (string) getenv('FTP_USERNAME');
    $password = (string) getenv('FTP_PASSWORD');
    if (! preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || $username === '' || $password === '') {
        throw new RuntimeException('Tiga repository secrets FTPS belum lengkap atau hostname tidak valid.');
    }
    $curl = curl_init();
    if ($curl === false) {
        throw new RuntimeException('cURL tidak tersedia.');
    }
    $home = listTeamFtpsDirectory($curl, $host, $username, $password, '');
    if (! in_array('eloasis-team', $home, true) || ! in_array('public_html', $home, true)) {
        throw new RuntimeException('Root FTP tidak sesuai. Akun harus mengarah ke home yang berisi eloasis-team dan public_html.');
    }
    echo 'TLS dan login FTPS berhasil; root akun sesuai.'.PHP_EOL;
    listTeamFtpsDirectory($curl, $host, $username, $password, 'eloasis-team');
    listTeamFtpsDirectory($curl, $host, $username, $password, 'public_html/team.eloasispadel.com');
    echo 'Folder privat dan publik dapat dibaca. Tidak ada file yang diunggah, diubah atau dihapus.'.PHP_EOL;
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
} catch (Throwable) {
    fwrite(STDERR, 'Pemeriksaan FTPS gagal; detail kredensial tidak ditampilkan.'.PHP_EOL);
    exit(1);
} finally {
    if ($curl instanceof CurlHandle) {
        curl_close($curl);
    }
}
