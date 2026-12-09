<?php

namespace App\Support;

use Carbon\Carbon;

final class Schedule
{
    public static function date(string|Carbon $date): Carbon
    {
        return ($date instanceof Carbon ? $date->copy() : Carbon::parse($date))->startOfDay();
    }

    public static function open(string|Carbon $date): Carbon
    {
        return self::date($date)->setTimeFromTimeString((string) config('salon.working_hours.start'));
    }

    public static function close(string|Carbon $date): Carbon
    {
        return self::date($date)->setTimeFromTimeString((string) config('salon.working_hours.end'));
    }

    public static function at(string|Carbon $date, string $time): Carbon
    {
        return self::date($date)->setTimeFromTimeString($time);
    }

    public static function stepMinutes(): int
    {
        return (int) config('salon.slot_step_minutes');
    }
}
