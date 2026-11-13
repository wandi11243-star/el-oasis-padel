<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Academy\AcademyPortal;
use App\Services\Academy\PublicAcademyCatalogue;
use Inertia\Inertia;
use Inertia\Response;

final class PublicWebsiteController extends Controller
{
    public function __invoke(PublicAcademyCatalogue $catalogue): Response
    {
        return Inertia::render('website/Home', [
            ...$catalogue->data(),
            'websiteUrl' => rtrim((string) config('website.url'), '/'),
            'academyLoginUrl' => app(AcademyPortal::class)->url(request()),
            'bookingUrl' => config('website.booking_url'),
            'preview' => request()->routeIs('website.preview'),
        ]);
    }
}
