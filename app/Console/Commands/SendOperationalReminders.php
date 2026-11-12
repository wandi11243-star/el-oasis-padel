<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Notifications\SendOperationalReminders as SendReminders;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SendOperationalReminders extends Command
{
    protected $signature = 'eloasis:send-reminders {--date= : Tanggal acuan Y-m-d; default hari ini}';

    protected $description = 'Buat pengingat member tepat H-3 dan booking belum lunas di hari main.';

    public function handle(SendReminders $action): int
    {
        $date = $this->option('date') ?? CarbonImmutable::today('Asia/Jakarta')->toDateString();
        try {
            Validator::make(['date' => $date], ['date' => ['required', 'date_format:Y-m-d']])->validate();
        } catch (ValidationException) {
            $this->error('Tanggal acuan harus valid dengan format Y-m-d.');

            return self::FAILURE;
        }
        $counts = $action->handle(CarbonImmutable::parse((string) $date, 'Asia/Jakarta'));
        $this->info(sprintf('Pengingat member: %d; booking: %d; duplikat diabaikan: %d.', $counts['member'], $counts['reservation'], $counts['duplicate']));

        return self::SUCCESS;
    }
}
