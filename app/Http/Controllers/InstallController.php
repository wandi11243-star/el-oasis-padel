<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PwaPortal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InstallController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $portal = PwaPortal::forRequest($request);
        abort_if($portal === null, 404);

        return Inertia::render('Install', [
            'appLabel' => $portal->label(),
            'icon' => '/images/brand/'.$portal->value.'/icon-192.png',
        ]);
    }
}
