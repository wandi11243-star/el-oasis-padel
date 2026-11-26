<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Contracts\PostsToLedger;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinanceOverviewService;
use App\Services\Finance\LedgerSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M8 — Pendapatan & Pengeluaran. Satu controller untuk dua jenis; jenis
 * ditentukan route (finance/income | finance/expenses). Tulis HANYA transaksi
 * manual (source = null); transaksi otomatis read-only (BR-37).
 */
class TransactionController extends Controller
{
    public function index(Request $request, string $kind, FinanceOverviewService $overview, LedgerSourceService $sources): Response
    {
        $type = $this->type($kind);
        Gate::authorize('viewAny', [Transaction::class, $type]);

        /** @var User $user */
        $user = $request->user();
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'category' => ['nullable', 'integer'],
        ]);
        $filters['month'] ??= today()->format('Y-m');
        // Query string selalu teks; halaman membandingkannya dengan id angka.
        $filters['category'] = isset($filters['category']) ? (int) $filters['category'] : null;
        [$year, $month] = array_map('intval', explode('-', $filters['month']));

        $restricted = ! $user->can('viewAll', [Transaction::class, $type]);

        $query = Transaction::query()
            ->where('type', $type)
            ->whereYear('date', $year)->whereMonth('date', $month)
            ->when($restricted, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', TransactionCategory::BASIC_INCOME)));

        // Ringkasan menggambarkan satu bulan, sebelum filter kategori.
        $summary = $overview->overview($query);
        $query->when($filters['category'], fn ($q, $id) => $q->where('category_id', $id));

        $total = (int) (clone $query)->sum('amount');

        $transactions = $query->with(['category', 'source'])
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(30)->withQueryString()
            ->through(fn (Transaction $t): array => [
                'id' => $t->id,
                'date' => $t->date->toDateString(),
                'category_id' => $t->category_id,
                'category' => $t->category->name,
                'category_slug' => $t->category->slug,
                'description' => $t->description,
                'amount' => $t->amount,
                'automatic' => $t->isAutomatic(),
                'source_label' => $t->source instanceof PostsToLedger ? $t->source->financialSourceLabel() : null,
                'source' => $sources->describe($t, $user, $request),
                // Owner lolos Gate::before; BR-37 tetap berlaku untuknya.
                'can_edit' => ! $t->isAutomatic() && $user->can('update', $t),
            ]);

        $categories = TransactionCategory::query()->where('type', $type)->orderBy('sort_order')->get();

        return Inertia::render('finance/Index', [
            'kind' => $kind,
            'transactions' => $transactions,
            'filters' => $filters,
            'total' => $total,
            'overview' => $summary,
            'restricted' => $restricted,
            'today' => today()->toDateString(),
            'filterCategories' => $categories
                ->when($restricted, fn ($c) => $c->whereIn('slug', TransactionCategory::BASIC_INCOME))
                ->map(fn (TransactionCategory $c) => ['id' => $c->id, 'name' => $c->name])->values(),
            'formCategories' => $categories
                ->filter(fn (TransactionCategory $c) => ! $c->is_system && $user->can('create', [Transaction::class, $type, $c]))
                ->map(fn (TransactionCategory $c) => ['id' => $c->id, 'name' => $c->name])->values(),
        ]);
    }

    public function store(Request $request, string $kind): RedirectResponse
    {
        $type = $this->type($kind);
        $data = $this->validated($request, $type);
        $category = TransactionCategory::query()->findOrFail($data['category_id']);
        Gate::authorize('create', [Transaction::class, $type, $category]);

        Transaction::query()->create($data + ['type' => $type, 'created_by' => $request->user()?->id]);

        return $this->toast($type === TransactionType::Income ? __('Pendapatan tersimpan.') : __('Pengeluaran tersimpan.'));
    }

    public function update(Request $request, string $kind, Transaction $transaction): RedirectResponse
    {
        $type = $this->type($kind);
        abort_unless($transaction->type === $type, 404);
        $this->ensureManual($transaction);
        Gate::authorize('update', $transaction);

        $data = $this->validated($request, $type);
        $category = TransactionCategory::query()->findOrFail($data['category_id']);
        Gate::authorize('create', [Transaction::class, $type, $category]);

        $transaction->update($data);

        return $this->toast(__('Data diperbarui.'));
    }

    public function destroy(string $kind, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->type === $this->type($kind), 404);
        $this->ensureManual($transaction);
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return $this->toast(__('Data dihapus.'), 'info');
    }

    /**
     * BR-37 berlaku untuk SEMUA peran (termasuk Owner yang lolos Gate::before).
     */
    private function ensureManual(Transaction $transaction): void
    {
        if ($transaction->isAutomatic()) {
            throw ValidationException::withMessages([
                'transaction' => __('Transaksi otomatis hanya bisa diubah dari modul sumbernya.'),
            ]);
        }
    }

    private function type(string $kind): TransactionType
    {
        return match ($kind) {
            'income' => TransactionType::Income,
            'expenses' => TransactionType::Expense,
            default => abort(404),
        };
    }

    /**
     * @return array{date: string, category_id: int, description: string, amount: int}
     */
    private function validated(Request $request, TransactionType $type): array
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'category_id' => ['required', 'integer', Rule::exists('transaction_categories', 'id')->where('type', $type->value)->where('is_system', false)],
            'description' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
        ], [], ['category_id' => 'kategori', 'amount' => 'jumlah', 'date' => 'tanggal']);

        return [
            'date' => $request->string('date')->toString(),
            'category_id' => $request->integer('category_id'),
            'description' => $request->string('description')->trim()->toString() ?: '-',
            'amount' => $request->integer('amount'),
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
