<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;

class TicketClock
{
    public static function fromRequest(Request $request): ?string
    {
        return self::format($request->header('X-POS-Local-DateTime'));
    }

    public static function format(?string $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) {
            return null;
        }

        // A PC wall-clock value is formatted as-is, without applying the server's time zone.
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));

        return $date && $date->format('Y-m-d H:i:s') === $value ? $date->format('d/m/Y H:i:s') : null;
    }
}
