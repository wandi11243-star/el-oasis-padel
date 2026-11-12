<?php

declare(strict_types=1);

namespace App\Http\Controllers\Notifications;

use App\Actions\Notifications\MarkNotificationRead;
use App\Http\Controllers\Controller;
use App\Services\Notifications\NotificationInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class NotificationController extends Controller
{
    public function index(Request $request, NotificationInbox $inbox): JsonResponse
    {
        return response()->json($inbox->summary($request->user()))->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, string $notification, MarkNotificationRead $action): RedirectResponse
    {
        $action->handle($request->user(), $notification);

        return back(303);
    }

    public function readAll(Request $request, MarkNotificationRead $action): RedirectResponse
    {
        $action->handle($request->user(), null);

        return back(303);
    }
}
