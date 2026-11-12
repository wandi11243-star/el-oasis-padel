<?php

declare(strict_types=1);

use App\Actions\Events\PostEventFinance;
use App\Actions\Partnerships\PostPartnershipFinance;
use App\Models\ClubEvent;
use App\Models\Partnership;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

// M5/M6 — BR-30 (idempoten), BR-33, BR-34

function slugTotals(string $type): array
{
    return Transaction::query()->with('category')->where('source_type', $type)->get()
        ->mapWithKeys(fn (Transaction $t) => [$t->category->slug => $t->amount])->all();
}

it('posting event: pendaftar × biaya & biaya budget bila realisasi kosong (BR-33)', function () {
    $user = User::factory()->withRole('manager')->create();
    $event = ClubEvent::factory()->create(['registered_count' => 24, 'registration_fee' => 1500000, 'budget' => 12000000]);

    app(PostEventFinance::class)->handle($event, $user);
    expect(slugTotals('club_event'))->toEqual(['event_registration' => 36000000, 'event_cost' => 12000000]);

    // Posting ulang dengan realisasi → tidak dobel, memakai realisasi.
    $event->update(['actual_cost' => 12500000, 'registered_count' => 26]);
    app(PostEventFinance::class)->handle($event, $user);
    expect(slugTotals('club_event'))->toEqual(['event_registration' => 39000000, 'event_cost' => 12500000])
        ->and(Transaction::query()->where('source_type', 'club_event')->count())->toBe(2)
        ->and(Transaction::query()->where('source_type', 'club_event')->value('date')->toDateString())->toBe('2026-12-05');
});

it('menolak posting event tanpa pendaftar & biaya', function () {
    $event = ClubEvent::factory()->create(['registered_count' => 0, 'budget' => 0]);
    app(PostEventFinance::class)->handle($event, User::factory()->create());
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
