<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\CourtBlocks\DeleteCourtBlock;
use App\Http\Controllers\Controller;
use App\Models\CourtBlock;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CourtBlockController extends Controller
{
    public function store(Request $request, CreateCourtBlock $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->only(['court_id', 'date', 'start_hour', 'end_hour', 'reason']), $by);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lapangan berhasil diblokir.']);

        return back();
    }

    public function destroy(Request $request, CourtBlock $block, DeleteCourtBlock $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($block, $by);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Blokir dihapus. Jam lapangan tersedia kembali.']);

        return back();
    }
}
