<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait InteractsWithTables
{
    /**
     * Pilihan jumlah baris per halaman yang diizinkan (slice data).
     *
     * @var list<int>
     */
    protected array $perPageOptions = [10, 25, 50, 100];

    protected function resolvePerPage(Request $request, int $default = 10): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, $this->perPageOptions, true) ? $perPage : $default;
    }

    protected function resolveSearch(Request $request): string
    {
        return trim((string) $request->query('search'));
    }

    /**
     * @return list<int>
     */
    protected function perPageOptions(): array
    {
        return $this->perPageOptions;
    }
}
