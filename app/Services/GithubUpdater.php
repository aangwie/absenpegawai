<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class GithubUpdater
{
    /**
     * Berkas/folder yang tidak boleh ditimpa saat update agar konfigurasi
     * dan data hosting tetap aman.
     *
     * @var list<string>
     */
    public const EXCLUDED_PATHS = [
        '.git',
        '.env',
        '.env.backup',
        'node_modules',
        'vendor',
        'storage',
        'public/storage',
        'database/database.sqlite',
    ];

    public function repository(): string
    {
        return trim((string) Setting::get('github_repository', ''));
    }

    public function branch(): string
    {
        $branch = trim((string) Setting::get('github_branch', ''));

        return $branch !== '' ? $branch : 'main';
    }

    public function token(): string
    {
        return trim((string) Setting::get('github_token', ''));
    }

    public function isConfigured(): bool
    {
        return preg_match('#^[\w.\-]+/[\w.\-]+$#', $this->repository()) === 1;
    }

    protected function client(): PendingRequest
    {
        $client = Http::accept('application/vnd.github+json')
            ->withHeaders(['User-Agent' => config('app.name', 'Absen Pegawai')])
            ->timeout(60);

        return $this->token() !== '' ? $client->withToken($this->token()) : $client;
    }

    /**
     * Ambil informasi commit terakhir dari branch yang dikonfigurasi.
     *
     * @return array{sha: string, message: string, author: string, date: ?string, url: ?string}
     */
    public function latestCommit(): array
    {
        $this->ensureConfigured();

        $response = $this->client()->get($this->apiUrl('commits/'.$this->branch()));

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $data = $response->json();

        return [
            'sha' => substr((string) ($data['sha'] ?? ''), 0, 7),
            'message' => Str::limit(trim(Str::before((string) ($data['commit']['message'] ?? ''), "\n")), 120),
            'author' => (string) ($data['commit']['author']['name'] ?? $data['author']['login'] ?? '—'),
            'date' => $data['commit']['author']['date'] ?? null,
            'url' => $data['html_url'] ?? null,
        ];
    }

    protected function apiUrl(string $path): string
    {
        return 'https://api.github.com/repos/'.$this->repository().'/'.ltrim($path, '/');
    }

    protected function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Repository GitHub belum diatur. Isi format owner/repository pada pengaturan.');
        }
    }

    protected function errorMessage(Response $response): string
    {
        $message = $response->json('message');

        return match ($response->status()) {
            401 => 'Token GitHub tidak valid atau kedaluwarsa (401).',
            403 => 'Akses ditolak GitHub (403). Pastikan token memiliki izin Contents: Read.',
            404 => 'Repository atau branch tidak ditemukan (404). Periksa kembali owner/repository dan branch.',
            default => 'GitHub mengembalikan error '.$response->status().($message ? ': '.$message : '.'),
        };
    }

    /**
     * Unduh branch terbaru lalu timpa berkas aplikasi.
     *
     * @return array{success: bool, message: string, messages: list<string>}
     */
    public function update(bool $runComposer = false, bool $runMigrations = false, bool $clearCache = false): array
    {
        $messages = [];

        try {
            $this->ensureConfigured();

            if (! class_exists(ZipArchive::class)) {
                throw new RuntimeException('Ekstensi PHP zip tidak tersedia pada server ini.');
            }

            if (! is_writable(base_path())) {
                throw new RuntimeException('Folder aplikasi tidak dapat ditulis. Periksa permission hosting.');
            }

            $messages[] = 'Mengambil commit terbaru dari '.$this->repository().' ('.$this->branch().')...';
            $commit = $this->latestCommit();
            $messages[] = 'Commit: '.$commit['sha'].' — '.$commit['message'];

            $workspace = storage_path('app/updates/'.now()->format('YmdHis'));

            if (! File::isDirectory($workspace)) {
                File::makeDirectory($workspace, 0775, true);
            }

            $archive = $workspace.'/source.zip';
            $messages[] = 'Mengunduh arsip repository...';
            $this->downloadArchive($archive);

            $extracted = $workspace.'/extracted';
            File::makeDirectory($extracted, 0775, true);

            $zip = new ZipArchive;

            if ($zip->open($archive) !== true) {
                throw new RuntimeException('Arsip repository tidak dapat dibuka.');
            }

            $zip->extractTo($extracted);
            $zip->close();

            $root = $this->extractRoot($extracted);
            $messages[] = 'Menyalin berkas aplikasi...';
            $copied = $this->copyTree($root, base_path());
            $messages[] = $copied.' berkas diperbarui.';

            File::deleteDirectory($workspace);

            if ($runComposer) {
                $messages[] = $this->runComposerInstall();
            }

            if ($runMigrations) {
                Artisan::call('migrate', ['--force' => true]);
                $messages[] = 'Migrasi database: '.$this->artisanOutput();
            }

            if ($clearCache) {
                Artisan::call('optimize:clear');
                $messages[] = 'Cache aplikasi dibersihkan.';
            }

            Setting::put('github_last_update_at', now()->toDateTimeString());
            Setting::put('github_last_commit', $commit['sha']);

            return [
                'success' => true,
                'message' => 'Aplikasi berhasil diperbarui ke commit '.$commit['sha'].'.',
                'messages' => $messages,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Update gagal: '.$e->getMessage(),
                'messages' => $messages,
            ];
        }
    }

    protected function extractRoot(string $directory): string
    {
        $items = File::directories($directory);

        if ($items === []) {
            throw new RuntimeException('Struktur arsip repository tidak dikenali.');
        }

        return $items[0];
    }

    protected function copyTree(string $source, string $destination): int
    {
        $copied = 0;
        $source = rtrim(str_replace('\\', '/', $source), '/');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relative = ltrim(str_replace('\\', '/', substr($item->getPathname(), strlen($source))), '/');

            if ($relative === '' || $this->isExcluded($relative)) {
                continue;
            }

            $target = $destination.'/'.$relative;

            if ($item->isDir()) {
                if (! File::isDirectory($target)) {
                    File::makeDirectory($target, 0775, true);
                }

                continue;
            }

            if (! File::isDirectory(dirname($target))) {
                File::makeDirectory(dirname($target), 0775, true);
            }

            File::copy($item->getPathname(), $target);
            $copied++;
        }

        return $copied;
    }

    protected function isExcluded(string $relative): bool
    {
        foreach (self::EXCLUDED_PATHS as $excluded) {
            if ($relative === $excluded || str_starts_with($relative, $excluded.'/')) {
                return true;
            }
        }

        return false;
    }

    protected function runComposerInstall(): string
    {
        if (! function_exists('proc_open')) {
            return 'Composer dilewati: fungsi proc_open dinonaktifkan pada server.';
        }

        try {
            $result = Process::path(base_path())
                ->timeout(600)
                ->run('composer install --no-dev --optimize-autoloader 2>&1');

            $output = Str::limit(trim($result->output().$result->errorOutput()), 500);

            return 'Composer: '.($result->successful() ? 'berhasil' : 'gagal').($output !== '' ? ' — '.$output : '');
        } catch (Throwable $e) {
            return 'Composer gagal dijalankan: '.$e->getMessage();
        }
    }

    protected function artisanOutput(): string
    {
        $output = trim((string) Artisan::output());

        return $output !== '' ? Str::limit($output, 500) : 'selesai';
    }
}
