<?php

declare(strict_types=1);

use App\Actions\Events\PostEventFinance;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Partnerships\PostPartnershipFinance;
use App\Models\ClubEvent;
use App\Models\Partnership;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// M5/M6 — BR-30 (idempoten), BR-33, BR-34

function slugTotals(string $type): array
{
    return Transaction::query()->with('category')->where('source_type', $type)->get()
        ->mapWithKeys(fn (Transaction $t) => [$t->category->slug => $t->amount])->all();
}

it('event hanya memposting penerimaan dan biaya aktual, bukan pendaftar atau anggaran', function () {
    $user = User::factory()->withRole('manager')->create();
    $event = ClubEvent::factory()->create(['registered_count' => 24, 'registration_fee' => 1500000, 'budget' => 12000000]);
    expect(fn () => app(PostEventFinance::class)->handle($event, $user))->toThrow(ValidationException::class);
    foreach ([['income', 300000], ['expense', 100000]] as [$type,$amount]) {
        app(RecordEventFinance::class)->handle($event, ['type' => $type, 'amount' => $amount, 'date' => today()->toDateString(), 'description' => 'Aktual', 'method' => 'cash', 'token' => (string) Str::uuid()], $user);
    }
    app(PostEventFinance::class)->handle($event, $user);
    $event->update(['registered_count' => 26, 'budget' => 19000000]);
    app(PostEventFinance::class)->handle($event, $user);
    expect(slugTotals('event_finance_entry'))->toEqual(['event_registration' => 300000, 'event_cost' => 100000])->and(Transaction::query()->count())->toBe(2);
});
it('menolak posting event tanpa transaksi aktual', function () {
    app(PostEventFinance::class)->handle(ClubEvent::factory()->create(), User::factory()->withRole('manager')->create());
})->throws(ValidationException::class);

it('posting partnership: kontrak → Sponsorship, biaya → Marketing (BR-34)', function () {
    $program = Partnership::factory()->create(['name' => 'Court Branding', 'partner_name' => 'Brand X']);

    app(PostPartnershipFinance::class)->handle($program, User::factory()->create());

    expect(slugTotals('partnership'))->toEqual(['sponsorship' => 60000000, 'marketing' => 5000000])
        ->and(Transaction::query()->where('source_type', 'partnership')->income()->value('description'))
        ->toBe('Court Branding — Brand X');
});

it('promo diskon tanpa nilai masuk hanya mencatat biaya', function () {
    $program = Partnership::factory()->create(['contract_value' => 0, 'cost' => 500000]);
    app(PostPartnershipFinance::class)->handle($program, User::factory()->create());

    expect(slugTotals('partnership'))->toEqual(['marketing' => 500000]);
});
