<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;

/**
 * Sesudah login, tetap di host tempat login (BR-126). Sesi dipakai bersama
 * semua subdomain (SESSION_DOMAIN=.eloasispadel.com), sehingga `url.intended`
 * dari halaman login HRIS/Academy bisa terbawa ke login Team. Tujuan di host
 * lain diabaikan; user diarahkan ke beranda host ini, yang memilih halaman
 * pertama sesuai izinnya (HomeController).
 */
final class StayOnHostLoginResponse implements LoginResponse, TwoFactorLoginResponse
{
    /** @param  Request  $request */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $intended = $request->session()->pull('url.intended');

        return redirect()->to(is_string($intended) && $this->sameHost($intended, $request) ? $intended : Fortify::redirects('login'));
    }

    private function sameHost(string $url, Request $request): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return $host === null ? str_starts_with($url, '/') && ! str_starts_with($url, '//') : strcasecmp((string) $host, $request->getHost()) === 0;
    }
}
