<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/** Konflik jadwal yang boleh dilewati saat membuat booking berulang. */
final class ReservationConflictException extends ValidationException {}
