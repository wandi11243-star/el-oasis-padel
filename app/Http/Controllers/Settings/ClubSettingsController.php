<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\UpdateClubSettings;
use App\Actions\Settings\UpdatePriceSlots;
use App\Enums\RevenueRecognition;
use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Holiday;
use App\Models\PriceSlot;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Settings\ClubSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M11 — Pengaturan klub: Operasional, Lapangan, Tarif, Hari Libur, Kategori,
 * Investasi & Target. Akses per tab lewat permission (docs/02).
 */
class ClubSettingsController extends Controller
{
    public function show(Request $request, ClubSettings $settings): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->canAny(['settings.operational', 'settings.investment']), 403);

        return Inertia::render('club-settings/Index', [
            'settings' => [
                'club_name' => $settings->club_name,
                'open_hour' => $settings->open_hour,
                'close_hour' => $settings->close_hour,
                'racket_price' => $settings->racket_price,
                'default_member_fee' => $settings->default_member_fee,
                'member_free_plays' => $settings->member_free_plays,
                'revenue_recognition' => $settings->revenue_recognition->value,
                ...($user->can('settings.investment') ? [
                    'investment_amount' => $settings->investment_amount,
                    'operation_start_date' => $settings->operation_start_date,
                    'target_monthly_revenue' => $settings->target_monthly_revenue,
                    'target_monthly_profit' => $settings->target_monthly_profit,
                ] : []),
            ],
            'courts' => Court::query()->ordered()->get(['id', 'name', 'type', 'is_active', 'sort_order']),
            'courtBlocks' => $user->can('settings.operational') ? CourtBlock::query()->orderByDesc('date')->orderBy('start_hour')->get()
                ->map(fn (CourtBlock $block): array => [
                    'id' => $block->id, 'court_id' => $block->court_id, 'date' => $block->date->toDateString(),
                    'start_hour' => $block->start_hour, 'end_hour' => $block->end_hour, 'reason' => $block->reason,
                ]) : [],
            'priceSlots' => PriceSlot::query()->orderBy('start_hour')
                ->get(['id', 'name', 'start_hour', 'end_hour', 'weekday_price', 'weekend_price']),
            'holidays' => Holiday::query()->orderBy('date')
                ->get(['id', 'date', 'name'])
                ->map(fn (Holiday $h) => ['id' => $h->id, 'date' => $h->date->toDateString(), 'name' => $h->name]),
            'categories' => TransactionCategory::query()->withCount('transactions')->orderBy('type')->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'type', 'is_system']),
            'can' => [
                'operational' => $user->can('settings.operational'),
                'investment' => $user->can('settings.investment'),
                'revenueRecognition' => $user->can('settings.revenue-recognition'),
            ],
        ]);
    }

    public function updateOperational(Request $request, UpdateClubSettings $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'club_name' => ['required', 'string', 'max:100'],
            'open_hour' => ['required', 'integer', 'between:0,23'],
            'close_hour' => ['required', 'integer', 'between:1,24', 'gt:open_hour'],
            'racket_price' => ['required', 'integer', 'min:0'],
            'default_member_fee' => ['required', 'integer', 'min:0'],
            'member_free_plays' => ['sometimes', 'integer', 'between:0,100'],
            'revenue_recognition' => ['sometimes', Rule::enum(RevenueRecognition::class)],
        ], [
            'close_hour.gt' => __('Jam tutup harus setelah jam buka.'),
        ]);

        if (array_key_exists('revenue_recognition', $data) && ! $user->can('settings.revenue-recognition')) {
            unset($data['revenue_recognition']);
        }

        $action->handle($data, $user);

        return $this->saved();
    }

    public function updateInvestment(Request $request, UpdateClubSettings $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'investment_amount' => ['required', 'integer', 'min:0'],
            'operation_start_date' => ['required', 'date_format:Y-m-d'],
            'target_monthly_revenue' => ['required', 'integer', 'min:0'],
            'target_monthly_profit' => ['required', 'integer', 'min:0'],
        ]);

        $action->handle($data, $user);

        return $this->saved();
    }

    public function updatePriceSlots(Request $request, UpdatePriceSlots $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{slots: list<array{name: string, start_hour: int, end_hour: int, weekday_price: int, weekend_price: int}>} $data */
        $data = $request->validate([
            'slots' => ['required', 'array', 'min:1', 'max:24'],
            'slots.*.name' => ['required', 'string', 'max:30'],
            'slots.*.start_hour' => ['required', 'integer', 'between:0,23'],
            'slots.*.end_hour' => ['required', 'integer', 'between:1,24'],
            'slots.*.weekday_price' => ['required', 'integer', 'min:0'],
            'slots.*.weekend_price' => ['required', 'integer', 'min:0'],
        ]);

        $action->handle($data['slots'], $user);

        return $this->saved(__('Slot tarif tersimpan.'));
    }

    private function saved(?string $message = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message ?? __('Pengaturan tersimpan.')]);

        return back();
    }
}
