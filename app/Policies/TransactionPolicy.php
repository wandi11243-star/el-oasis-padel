<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;

/**
 * Pendapatan & pengeluaran manual (M8, docs/02, BR-37).
 *
 * - income.manage   : semua kategori pendapatan manual
 * - income.create-basic : hanya F&B / Kiosk & Pro Shop (kasir), boleh ubah/hapus entri sendiri
 * - expense.manage  : semua pengeluaran manual
 * Transaksi otomatis (punya source) TIDAK pernah boleh diubah di sini.
 */
class TransactionPolicy
{
    public function viewAny(User $user, TransactionType $type): bool
    {
        return $type === TransactionType::Income
            ? $user->canAny(['income.view', 'income.create-basic'])
            : $user->can('expense.view');
    }

    /** Boleh melihat semua kategori (bukan hanya F&B/Pro Shop). */
    public function viewAll(User $user, TransactionType $type): bool
    {
        return $type === TransactionType::Income
            ? $user->can('income.view')
            : $user->can('expense.view');
    }

    public function create(User $user, TransactionType $type, ?TransactionCategory $category = null): bool
    {
        if ($category && ($category->type !== $type || $category->is_system)) {
            return false;
        }

        if ($type === TransactionType::Expense) {
            return $user->can('expense.manage');
        }

        if ($user->can('income.manage')) {
            return true;
        }

        return $user->can('income.create-basic')
            && ($category === null || in_array($category->slug, TransactionCategory::BASIC_INCOME, true));
    }

    public function update(User $user, Transaction $transaction): bool
    {
        if ($transaction->isAutomatic()) {
            return false;
        }

        if ($transaction->type === TransactionType::Expense) {
            return $user->can('expense.manage');
        }

        $transaction->loadMissing('category');

        return $user->can('income.manage')
            || ($user->can('income.create-basic')
                && $transaction->created_by === $user->id
                && in_array($transaction->category->slug, TransactionCategory::BASIC_INCOME, true));
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->update($user, $transaction);
    }
}
