<?php

declare(strict_types=1);

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Actions\Reservations\RecordReservationPayment;
use App\Actions\Reservations\UpdateReservation;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Enums\RevenueRecognition;
use App\Jobs\ResyncReservationPostings;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Finance\ReservationPostings;
use App\Settings\ClubSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

// docs/04 BR-06, BR-10..13, BR-20..23, BR-31, BR-31a, BR-38
// 2026-11-11 = Rabu (weekday). Malam = 250.000/jam, raket 35.000.

beforeEach(function () {
    $this->user = User::factory()->withRole('cashier')->create();
    $this->court = Court::query()->ordered()->firstOrFail();
    $this->court2 = Court::query()->ordered()->skip(1)->firstOrFail();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function book(array $overrides = []): Reservation
{
    return app(CreateReservation::class)->handle(array_merge([
        'date' => '2026-11-11',
        'court_id' => test()->court->id,
        'start_hour' => 18,
        'duration_hours' => 2,
        'customer_name' => 'Budi',
        'source' => 'whatsapp',
        'racket_qty' => 0,
        'discount_amount' => 0,
        'payment_mode' => 'full',
        'payment_method' => 'cash',
    ], $overrides), test()->user);
}

function setRevenueMode(RevenueRecognition $mode): void
{
    $settings = app(ClubSettings::class);
    $settings->revenue_recognition = $mode;
    $settings->save();
}

/** @return array<string, int> slug => total */
function incomeBySlug(Reservation $r): array
{
    return Transaction::query()->with('category')
        ->where('source_type', 'reservation')->where('source_id', $r->id)
        ->get()->groupBy('category.slug')->map->sum('amount')->all();
}

describe('jadwal & bentrok', function () {
    it('membuat reservasi lunas dengan kode, slot per jam, dan harga snapshot', function () {
        $r = book(['racket_qty' => 2]);

        expect($r->code)->toBe(sprintf('RSV-20261111-%04d', $r->id))
            ->and($r->total_amount)->toBe(570000)
            ->and($r->status)->toBe(ReservationStatus::Paid)
            ->and($r->slots()->pluck('hour')->all())->toBe([18, 19]);
    });

    it('menolak booking melewati jam tutup (BR-10)', function () {
        book(['start_hour' => 22, 'duration_hours' => 2]);
    })->throws(ValidationException::class, 'Melebihi jam tutup (23:00).');

    it('menolak booking bentrok di lapangan yang sama (BR-11/12)', function () {
        book();
        book(['start_hour' => 19, 'duration_hours' => 1]);
    })->throws(ValidationException::class, 'Jadwal bentrok');

    it('mengizinkan jam yang sama di lapangan berbeda', function () {
        book();
        $other = book(['court_id' => $this->court2->id]);

        expect($other->exists)->toBeTrue();
    });

    it('reservasi batal tidak memblokir jadwal (BR-13)', function () {
        $first = book();
        app(CancelReservation::class)->handle($first, 'Hujan', 0, $this->user);

        expect(book()->exists)->toBeTrue();
    });

    it('kunci database menolak slot ganda walau pengecekan aplikasi terlewati (BR-12)', function () {
        $r = book();

        // Simulasi race condition: request lain menulis slot yang sama langsung ke DB.
        ReservationSlot::query()->create([
            'reservation_id' => $r->id, 'court_id' => $r->court_id, 'date' => '2026-11-11', 'hour' => 18,
        ]);
    })->throws(UniqueConstraintViolationException::class);

    it('reservasi gagal tidak meninggalkan data setengah jadi', function () {
        book();
        $before = Reservation::query()->count();

        try {
            book(['start_hour' => 19, 'duration_hours' => 1]);
        } catch (ValidationException) {
        }

        expect(Reservation::query()->count())->toBe($before)
            ->and(Transaction::query()->count())->toBe(1);
    });

    it('edit menghitung ulang harga & memindahkan slot (BR-06)', function () {
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 0]);

        $updated = app(UpdateReservation::class)->handle($r, [
            'date' => '2026-11-14', // Sabtu
            'court_id' => $this->court2->id,
            'start_hour' => 8,
            'duration_hours' => 1,
            'customer_name' => 'Budi',
            'source' => 'whatsapp',
        ], $this->user);

        expect($updated->total_amount)->toBe(200000)
            ->and(ReservationSlot::query()->where('reservation_id', $r->id)->get(['court_id', 'hour'])->toArray())
            ->toBe([['court_id' => $this->court2->id, 'hour' => 8]]);
    });

    it('edit menolak total baru yang lebih kecil dari yang sudah dibayar', function () {
        $r = book(); // lunas 500.000

        app(UpdateReservation::class)->handle($r, [
            'date' => '2026-11-11', 'court_id' => $this->court->id, 'start_hour' => 18,
            'duration_hours' => 1, 'customer_name' => 'Budi', 'source' => 'whatsapp',
        ], $this->user);
    })->throws(ValidationException::class, 'lebih kecil dari yang sudah dibayar');
});

describe('pembayaran (BR-20..22)', function () {
    it('DP lalu pelunasan mengubah status ke Lunas', function () {
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 100000]);
        expect($r->status)->toBe(ReservationStatus::DownPayment)->and($r->paid_amount)->toBe(100000);

        $r = app(RecordReservationPayment::class)->handle($r, 400000, PaymentMethod::Qris, $this->user);

        expect($r->status)->toBe(ReservationStatus::Paid)->and($r->paid_amount)->toBe(500000);
    });

    it('menerima pembayaran bertahap berkali-kali dan menolak kelebihan bayar', function () {
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 100000]);
        $pay = app(RecordReservationPayment::class);

        $pay->handle($r, 150000, PaymentMethod::Transfer, $this->user);
        $r = $pay->handle($r, 150000, PaymentMethod::Cash, $this->user);
        expect($r->paid_amount)->toBe(400000)->and($r->payments()->count())->toBe(3);

        $pay->handle($r, 100001, PaymentMethod::Cash, $this->user);
    })->throws(ValidationException::class, 'sisa tagihan');

    it('menolak DP melebihi total', function () {
        book(['payment_mode' => 'dp', 'payment_amount' => 500001]);
    })->throws(ValidationException::class);
});

describe('pengakuan omset (BR-31, ADR-005)', function () {
    it('mode full: booking DP 0 tetap diakui penuh di tanggal main', function () {
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 0, 'racket_qty' => 2, 'discount_amount' => 50000]);

        expect(incomeBySlug($r))->toEqual(['court_rental' => 450000, 'racket_rental' => 70000])
            ->and(Transaction::query()->where('source_id', $r->id)->pluck('date')->map->toDateString()->unique()->all())
            ->toBe(['2026-11-11']);
    });

    it('mode paid: per pembayaran di tanggal bayar, raket dialokasikan proporsional', function () {
        setRevenueMode(RevenueRecognition::Paid);

        $this->travelTo('2026-11-01 10:00');
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 114000, 'racket_qty' => 2]); // total 570.000

        $this->travelTo('2026-11-05 10:00');
        app(RecordReservationPayment::class)->handle($r, 456000, PaymentMethod::Cash, $this->user);

        $rows = Transaction::query()->with('category')->where('source_id', $r->id)->orderBy('date')->orderBy('id')
            ->get()->map(fn (Transaction $t) => [$t->date->toDateString(), $t->category->slug, $t->amount])->all();

        expect($rows)->toBe([
            ['2026-11-01', 'court_rental', 100000],
            ['2026-11-01', 'racket_rental', 14000],
            ['2026-11-05', 'court_rental', 400000],
            ['2026-11-05', 'racket_rental', 56000],
        ]);
    });

    it('ganti mode full → paid → full: total omset kembali sama (BR-31a)', function () {
        $a = book(['payment_mode' => 'dp', 'payment_amount' => 200000]);
        book(['court_id' => $this->court2->id]);
        $totalFull = (int) Transaction::query()->sum('amount');
        expect($totalFull)->toBe(1000000);

        setRevenueMode(RevenueRecognition::Paid);
        (new ResyncReservationPostings)->handle(app(ReservationPostings::class));
        expect((int) Transaction::query()->sum('amount'))->toBe(700000);

        setRevenueMode(RevenueRecognition::Full);
        (new ResyncReservationPostings)->handle(app(ReservationPostings::class));
        expect((int) Transaction::query()->sum('amount'))->toBe($totalFull)
            ->and(Transaction::query()->where('source_id', $a->id)->count())->toBe(1);
    });
});

describe('pembatalan & hapus (BR-23, BR-38)', function () {
    it('batal dengan refund penuh: tanpa omset, jadwal bebas', function () {
        $r = book();
        $r = app(CancelReservation::class)->handle($r, 'Pelanggan sakit', 500000, $this->user);

        expect($r->status)->toBe(ReservationStatus::Cancelled)
            ->and($r->paid_amount)->toBe(0)
            ->and($r->forfeited_amount)->toBe(0)
            ->and($r->slots()->count())->toBe(0)
            ->and(Transaction::query()->count())->toBe(0);
    });

    it('batal hangus: sisa dana jadi pendapatan DP Hangus', function () {
        $this->travelTo('2026-11-10 09:00');
        $r = book(['payment_mode' => 'dp', 'payment_amount' => 200000]);

        $r = app(CancelReservation::class)->handle($r, 'Tidak datang', 50000, $this->user);

        expect($r->forfeited_amount)->toBe(150000)
            ->and(incomeBySlug($r))->toEqual(['forfeited_deposit' => 150000])
            ->and(Transaction::query()->where('source_id', $r->id)->value('date')->toDateString())->toBe('2026-11-10');
    });

    it('hapus reservasi membebaskan slot & menghapus transaksinya', function () {
        $r = book();
        app(DeleteReservation::class)->handle($r, $this->user);

        expect(Reservation::query()->count())->toBe(0)
            ->and(Reservation::withTrashed()->count())->toBe(1)
            ->and(ReservationSlot::query()->count())->toBe(0)
            ->and(Transaction::query()->count())->toBe(0);
    });

    it('mencatat activity log dengan deskripsi bermakna', function () {
        $r = book();

        $log = Activity::query()->where('log_name', 'reservation')->latest('id')->first();
        expect($log?->description)->toContain('Membuat reservasi '.$r->code)
            ->and($log?->causer_id)->toBe($this->user->id);
    });
});
