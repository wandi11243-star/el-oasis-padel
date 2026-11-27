<?php

declare(strict_types=1);

namespace App\Services\Hris;

use Illuminate\Http\Request;

/** Host HRIS (docs/25 §4), meniru AcademyPortal. */
final class HrisPortal
{
    public function accepts(Request $request): bool
    {
        return $request->getHost() === config('hris.host') || $this->isLocalPreview($request);
    }

    public function isHrisHost(Request $request): bool
    {
        return $request->getHost() === config('hris.host');
    }

    public function url(Request $request): string
    {
        if ($this->isLocalPreview($request)) {
            return $request->getSchemeAndHttpHost().'/hris';
        }

        return config('hris.url') ?: 'https://'.config('hris.host').'/hris';
    }

    private function isLocalPreview(Request $request): bool
    {
        return app()->environment(['local', 'testing', 'demo'])
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true);
    }
}
