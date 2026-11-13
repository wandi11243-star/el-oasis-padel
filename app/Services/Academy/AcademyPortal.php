<?php

declare(strict_types=1);

namespace App\Services\Academy;

use Illuminate\Http\Request;

final class AcademyPortal
{
    public function accepts(Request $request): bool
    {
        return $request->getHost() === config('academy.host') || $this->isLocalPreview($request);
    }

    public function url(Request $request): string
    {
        if ($this->isLocalPreview($request)) {
            return $request->getSchemeAndHttpHost().'/academy';
        }

        return config('academy.url') ?: 'https://'.config('academy.host').'/academy';
    }

    private function isLocalPreview(Request $request): bool
    {
        return app()->environment(['local', 'testing', 'demo'])
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '::1'], true);
    }
}
