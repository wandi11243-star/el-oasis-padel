<?php

declare(strict_types=1);

namespace App\Http\Controllers\Events;

use App\Actions\Partnerships\PostPartnershipFinance;
use App\Enums\PartnershipStatus;
use App\Enums\PartnershipType;
use App\Http\Controllers\Controller;
use App\Models\Partnership;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M6 — Promo & Partner (F2-05).
 */
class PartnershipController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['status' => ['nullable', Rule::enum(PartnershipStatus::class)]]);

        $user = $request->user();
        $canManage = (bool) $user?->can('partnership.manage');
        $canPost = (bool) $user?->can('partnership.post-finance');
        $canSeeFinance = $canManage || $canPost || ($user?->can('income.view') && $user->can('expense.view'));

        $programs = Partnership::query()
            ->withExists('transactions as posted')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (Partnership $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type->value,
                'partner_name' => $p->partner_name,
                'start_date' => $p->start_date->toDateString(),
                'end_date' => $p->end_date?->toDateString(),
                'contract_value' => $canSeeFinance ? $p->contract_value : null,
                'cost' => $canSeeFinance ? $p->cost : null,
                'description' => $p->description,
                'status' => $p->status->value,
                'posted' => (bool) $p->getAttribute('posted'),
            ]);

        return Inertia::render('partnerships/Index', [
            'programs' => $programs,
            'filters' => $filters,
            'today' => today()->toDateString(),
            'can' => [
                'manage' => $canManage,
                'post' => $canPost,
                'finance' => $canSeeFinance,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Partnership::query()->create($this->validated($request) + ['created_by' => $request->user()?->id]);

        return $this->toast(__('Program tersimpan.'));
    }

    public function update(Request $request, Partnership $partnership): RedirectResponse
    {
        $partnership->update($this->validated($request));

        return $this->toast(__('Program diperbarui.'));
    }

    public function destroy(Partnership $partnership, FinancePostingService $poster): RedirectResponse
    {
        $poster->clear($partnership); // BR-38
        $partnership->delete();

        return $this->toast(__('Program & entri keuangannya dihapus.'), 'info');
    }

    public function post(Request $request, Partnership $partnership, PostPartnershipFinance $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($partnership, $user);

        return $this->toast(__('Program terposting ke keuangan.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(PartnershipType::class)],
            'partner_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'contract_value' => ['required', 'integer', 'min:0'],
            'cost' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(PartnershipStatus::class)],
        ], [], ['name' => 'nama program', 'start_date' => 'tanggal mulai']);
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
