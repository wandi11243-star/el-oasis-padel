<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Inventory\RecordInventoryMovement;
use App\Actions\Inventory\SaveInventoryItem;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', InventoryItem::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:150'], 'status' => ['nullable', Rule::in(['all', 'low', 'damaged', 'inactive'])], 'item' => ['nullable', 'integer', 'exists:inventory_items,id']]);
        $status = $filters['status'] ?? 'all';
        $search = $filters['search'] ?? '';
        $items = InventoryItem::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('category', 'like', '%'.$search.'%')->orWhere('location', 'like', '%'.$search.'%')))
            ->when($status === 'low', fn ($q) => $q->where('is_active', true)->whereColumn('available_quantity', '<=', 'minimum_quantity'))
            ->when($status === 'damaged', fn ($q) => $q->where('damaged_quantity', '>', 0))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->paginate(25)->withQueryString();
        $active = InventoryItem::query()->where('is_active', true);

        return Inertia::render('inventory/Index', [
            'items' => $items,
            'filters' => ['search' => $search, 'status' => $status, 'item' => $request->integer('item') ?: null],
            'historyItem' => $request->filled('item') ? InventoryItem::query()->findOrFail($request->integer('item')) : null,
            'movements' => InventoryMovement::query()->with(['item:id,name,unit', 'creator:id,name'])
                ->when($request->filled('item'), fn ($q) => $q->where('inventory_item_id', $request->integer('item')))
                ->orderByDesc('id')->paginate(20, ['*'], 'history_page')->withQueryString(),
            'summary' => ['active' => (clone $active)->count(), 'low' => (clone $active)->whereColumn('available_quantity', '<=', 'minimum_quantity')->count(), 'damaged' => (clone $active)->where('damaged_quantity', '>', 0)->count()],
            'kinds' => RecordInventoryMovement::KINDS,
            'today' => today()->toDateString(),
            'can' => ['manage' => (bool) $request->user()?->can('inventory.manage'), 'move' => (bool) $request->user()?->can('inventory.move')],
        ]);
    }

    public function store(Request $request, SaveInventoryItem $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->all(), $by);

        return $this->saved('Barang ditambahkan. Catat barang masuk untuk mengisi stok awal.');
    }

    public function update(Request $request, InventoryItem $item, SaveInventoryItem $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->all(), $by, $item);

        return $this->saved('Data barang diperbarui.');
    }

    public function movement(Request $request, InventoryItem $item, RecordInventoryMovement $action): RedirectResponse
    {
        $request->validate(['kind' => ['required', 'string'], 'quantity' => ['required', 'integer'], 'date' => ['required', 'string'], 'notes' => ['required', 'string']]);
        /** @var User $by */
        $by = $request->user();
        $action->handle($item, $request->string('kind')->toString(), $request->integer('quantity'), $request->string('date')->toString(), $request->string('notes')->toString(), $by);

        return $this->saved('Pergerakan barang dicatat.');
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
