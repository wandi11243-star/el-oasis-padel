<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReconcileEventFinance
{
    /** @param array<string,mixed> $data */
    public function handle(ClubEvent $event, array $data, User $by): void
    {
        abort_unless($by->can('event.post-finance'), 403);
        $d = Validator::make($data, ['confirmed' => ['accepted'], 'opening_income' => ['required', 'integer', 'between:0,1000000000000'], 'opening_expense' => ['required', 'integer', 'between:0,1000000000000'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']])->validate();
        DB::transaction(function () use ($event, $d, $by): void {
            $locked = ClubEvent::query()->lockForUpdate()->findOrFail($event->id);
            $old = $locked->transactions()->get();
            if ($old->isEmpty()) {
                throw ValidationException::withMessages(['event' => 'Tidak ada posting estimasi lama untuk direkonsiliasi.']);
            }
            activity('event')->performedOn($locked)->causedBy($by)->event('finance_reconciled')->withProperties(['previous_postings' => $old->toArray(), 'actual_income' => $d['opening_income'], 'actual_expense' => $d['opening_expense']])->log('Admin mengganti posting estimasi dengan saldo aktual terverifikasi.');
            app(FinancePostingService::class)->clear($locked);
            foreach (['income', 'expense'] as $type) {
                if ($d['opening_'.$type] > 0) {
                    app(RecordEventFinance::class)->handle($locked, ['type' => $type, 'amount' => $d['opening_'.$type], 'date' => $d['date'], 'description' => 'Saldo aktual hasil rekonsiliasi · '.$locked->name, 'method' => 'other', 'token' => (string) Str::uuid()], $by);
                }
            }
        });
    }
}
