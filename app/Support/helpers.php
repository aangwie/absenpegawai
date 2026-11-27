<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format a number as Indonesian Rupiah, e.g. 200000 -> "Rp 200.000".
     */
    function rupiah(float|int|string|null $amount, bool $withDecimals = false): string
    {
        $amount = (float) ($amount ?? 0);

        return 'Rp '.number_format($amount, $withDecimals ? 2 : 0, ',', '.');
    }
}

if (! function_exists('duration_label')) {
    /**
     * Format minutes into a human readable duration, e.g. 510 -> "8 jam 30 mnt".
     */
    function duration_label(int|float|null $minutes): string
    {
        $minutes = max(0, (int) round($minutes ?? 0));

        if ($minutes === 0) {
            return '0 mnt';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest.' mnt';
        }

        return $rest === 0 ? $hours.' jam' : $hours.' jam '.$rest.' mnt';
    }
}

if (! function_exists('decimal_hours')) {
    /**
     * Convert minutes to decimal hours, e.g. 90 -> 1.5.
     */
    function decimal_hours(int|float|null $minutes): float
    {
        return round(max(0, (int) ($minutes ?? 0)) / 60, 2);
    }
}

if (! function_exists('tanggal_indonesia')) {
    /**
     * Format a date with Indonesian day/month names.
     */
    function tanggal_indonesia(CarbonInterface|string|null $date, string $format = 'l, j F Y'): string
    {
        if ($date === null) {
            return '-';
        }

        return Carbon::parse($date)->locale('id')->translatedFormat($format);
    }
}
