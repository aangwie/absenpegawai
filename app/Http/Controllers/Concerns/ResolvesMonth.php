<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Carbon;

trait ResolvesMonth
{
    /**
     * Resolve a "YYYY-MM" query value into the first day of that month.
     */
    protected function resolveMonth(?string $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
        }

        return Carbon::today()->startOfMonth();
    }

    protected function monthInputValue(Carbon $month): string
    {
        return $month->format('Y-m');
    }
}
