<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class UpdateLogger
{
    /**
     * Jumlah baris maksimal yang disimpan pada berkas log.
     */
    public const MAX_LINES = 500;

    /**
     * Batas ukuran berkas (byte) sebelum log dipangkas otomatis.
     */
    protected const MAX_BYTES = 512000;

    public function path(): string
    {
        return storage_path('logs/update.log');
    }

    public function log(string $message, string $level = 'info'): void
    {
        $this->write($this->format($message, $level));
    }

    /**
     * @param  iterable<string>  $messages
     */
    public function logMany(iterable $messages, string $level = 'info'): void
    {
        foreach ($messages as $message) {
            $this->log($message, $level);
        }
    }

    public function clear(): void
    {
        File::ensureDirectoryExists(dirname($this->path()));
        File::put($this->path(), '');
    }

    /**
     * Ambil baris terakhir dari berkas log (paling baru di bawah).
     */
    public function tail(int $lines = 200): string
    {
        if (! File::exists($this->path())) {
            return '';
        }

        $content = (string) File::get($this->path());
        $content = rtrim(str_replace(["\r\n", "\r"], "\n", $content), "\n");

        if ($content === '') {
            return '';
        }

        $rows = explode("\n", $content);

        return implode(PHP_EOL, array_slice($rows, -max(1, $lines)));
    }

    public function isEmpty(): bool
    {
        return trim($this->tail(1)) === '';
    }

    public function lastModified(): ?string
    {
        if (! File::exists($this->path())) {
            return null;
        }

        return now()->setTimestamp((int) File::lastModified($this->path()))->toDateTimeString();
    }

    protected function format(string $message, string $level): string
    {
        return sprintf(
            '[%s] %-5s %s',
            now()->format('Y-m-d H:i:s'),
            strtoupper($level),
            rtrim($message)
        ).PHP_EOL;
    }

    protected function write(string $line): void
    {
        File::ensureDirectoryExists(dirname($this->path()));

        if (File::exists($this->path()) && File::size($this->path()) > self::MAX_BYTES) {
            $this->trim();
        }

        File::append($this->path(), $line);
    }

    /**
     * Pangkas berkas log agar tidak tumbuh tanpa batas.
     */
    protected function trim(): void
    {
        $rows = explode("\n", rtrim((string) File::get($this->path()), "\n"));
        $rows = array_slice($rows, -self::MAX_LINES);

        File::put($this->path(), implode(PHP_EOL, array_filter($rows, fn ($row) => $row !== '')).PHP_EOL);
    }

    /**
     * Samarkan token pada output perintah sebelum ditulis ke log.
     */
    public function maskSecret(string $output, ?string $secret, string $replacement = '***'): string
    {
        $secret = trim((string) $secret);

        return Str::length($secret) >= 6 ? str_replace($secret, $replacement, $output) : $output;
    }
}
