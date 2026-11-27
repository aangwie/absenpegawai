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

    /**
     * Repository bawaan aplikasi. Pengguna hanya perlu mengisi token karena
     * alamat repository sudah otomatis terpasang.
     */
    public const DEFAULT_REPOSITORY = 'aangwie/absenpegawai';

    public const DEFAULT_BRANCH = 'main';

    public function __construct(protected UpdateLogger $logger) {}

    public function repository(): string
    {
        $repository = trim((string) Setting::get('github_repository', ''));

        return $repository !== '' ? $repository : self::DEFAULT_REPOSITORY;
    }

    public function branch(): string
    {
        $branch = trim((string) Setting::get('github_branch', ''));

        return $branch !== '' ? $branch : self::DEFAULT_BRANCH;
    }

    public function token(): string
    {
        return trim((string) Setting::get('github_token', ''));
    }

    public function hasToken(): bool
    {
        return $this->token() !== '';
    }

    /**
     * Update cukup membutuhkan repository + token. Repository sudah otomatis
     * terisi, jadi admin hanya perlu menyimpan token.
     */
    public function isConfigured(): bool
    {
        return preg_match('#^[\w.\-]+/[\w.\-]+$#', $this->repository()) === 1 && $this->hasToken();
    }

    public function remoteUrl(): string
    {
        return 'https://github.com/'.$this->repository().'.git';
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
        if (preg_match('#^[\w.\-]+/[\w.\-]+$#', $this->repository()) !== 1) {
            throw new RuntimeException('Format repository GitHub tidak valid. Gunakan format owner/repository.');
        }

        if (! $this->hasToken()) {
            throw new RuntimeException('Token GitHub belum diisi. Simpan personal access token pada pengaturan terlebih dahulu.');
        }
    }

    protected function errorMessage(Response $response): string
    {
        $message = $response->json('message');

        return match ($response->status()) {
            401 => 'Token GitHub tidak valid atau kedaluwarsa (401).',
            403 => 'Akses ditolak GitHub (403). Pastikan token memiliki izin Contents: Read and write.',
            404 => 'Repository atau branch tidak ditemukan (404). Periksa kembali owner/repository dan branch.',
            default => 'GitHub mengembalikan error '.$response->status().($message ? ': '.$message : '.'),
        };
    }

    /**
     * Unduh arsip branch terbaru dari GitHub (mendukung repository privat).
     */
    protected function downloadArchive(string $destination): void
    {
        $response = $this->client()->get(
            'https://api.github.com/repos/'.$this->repository().'/zipball/'.$this->branch()
        );

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        File::put($destination, $response->body());
    }

    /**
     * Unduh branch terbaru lalu timpa berkas aplikasi.
     *
     * @return array{success: bool, message: string, messages: list<string>}
     */
    public function update(bool $runComposer = false, bool $runMigrations = false, bool $clearCache = false): array
    {
        $messages = [];

        $log = function (string $message, string $level = 'info') use (&$messages): void {
            $messages[] = $message;
            $this->logger->log($message, $level);
        };

        try {
            $this->ensureConfigured();

            if (! class_exists(ZipArchive::class)) {
                throw new RuntimeException('Ekstensi PHP zip tidak tersedia pada server ini.');
            }

            if (! is_writable(base_path())) {
                throw new RuntimeException('Folder aplikasi tidak dapat ditulis. Periksa permission hosting.');
            }

            $log('Memulai update dari '.$this->repository().' ('.$this->branch().').');
            $log('Mengambil commit terbaru...');
            $commit = $this->latestCommit();
            $log('Commit terbaru: '.$commit['sha'].' — '.$commit['message']);

            $workspace = storage_path('app/updates/'.now()->format('YmdHis'));

            if (! File::isDirectory($workspace)) {
                File::makeDirectory($workspace, 0775, true);
            }

            $archive = $workspace.'/source.zip';
            $log('Mengunduh arsip repository...');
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
            $log('Menyalin berkas aplikasi...');
            $copied = $this->copyTree($root, base_path());
            $log($copied.' berkas diperbarui.');

            File::deleteDirectory($workspace);

            if ($runComposer) {
                $log('Menjalankan composer install...');
                $log($this->runComposerInstall());
            }

            if ($runMigrations) {
                Artisan::call('migrate', ['--force' => true]);
                $log('Migrasi database: '.$this->artisanOutput());
            }

            if ($clearCache) {
                Artisan::call('optimize:clear');
                $log('Cache aplikasi dibersihkan.');
            }

            Setting::put('github_last_update_at', now()->toDateTimeString());
            Setting::put('github_last_commit', $commit['sha']);

            $log('Update selesai. Aplikasi sekarang berada pada commit '.$commit['sha'].'.', 'success');

            return [
                'success' => true,
                'message' => 'Aplikasi berhasil diperbarui ke commit '.$commit['sha'].'.',
                'messages' => $messages,
            ];
        } catch (Throwable $e) {
            $log('Update gagal: '.$e->getMessage(), 'error');

            return [
                'success' => false,
                'message' => 'Update gagal: '.$e->getMessage(),
                'messages' => $messages,
            ];
        }
    }

    /**
     * Informasi repository Git lokal untuk ditampilkan pada halaman pengaturan.
     *
     * @return array{available: bool, installed: bool, branch: string, changes: int, last_commit: ?string, remote: string}
     */
    public function gitInfo(): array
    {
        $info = [
            'available' => function_exists('proc_open'),
            'installed' => false,
            'branch' => $this->branch(),
            'changes' => 0,
            'last_commit' => null,
            'remote' => $this->remoteUrl(),
        ];

        if (! $info['available'] || ! File::isDirectory(base_path('.git'))) {
            return $info;
        }

        $status = $this->git(['status', '--porcelain=v1', '-b']);

        if (! $status['successful']) {
            return $info;
        }

        $info['installed'] = true;
        $rows = array_values(array_filter(explode("\n", trim($status['output']))));

        if ($rows !== []) {
            $header = trim((string) array_shift($rows));
            $header = trim((string) preg_replace('/^#+\s*/', '', $header));
            $header = trim((string) preg_replace('/^No commits yet on\s+/', '', $header));
            $branch = (string) (preg_split('/[\s.]/', $header)[0] ?? '');

            if ($branch !== '' && $branch !== 'HEAD') {
                $info['branch'] = $branch;
            }

            $info['changes'] = count($rows);
        }

        $commit = $this->git(['log', '-1', '--pretty=format:%h %s']);

        if ($commit['successful'] && trim($commit['output']) !== '') {
            $info['last_commit'] = Str::limit(trim($commit['output']), 90);
        }

        return $info;
    }

    /**
     * Commit seluruh perubahan lokal lalu push ke branch repository GitHub.
     *
     * @return array{success: bool, message: string, messages: list<string>}
     */
    public function push(string $commitMessage = ''): array
    {
        $messages = [];

        $log = function (string $message, string $level = 'info') use (&$messages): void {
            $messages[] = $message;
            $this->logger->log($message, $level);
        };

        try {
            $this->ensureConfigured();

            if (! function_exists('proc_open')) {
                throw new RuntimeException('Fungsi proc_open dinonaktifkan pada server. Push ke GitHub tidak dapat dijalankan.');
            }

            if (! File::isDirectory(base_path('.git'))) {
                throw new RuntimeException('Folder .git tidak ditemukan. Inisialisasi repository Git terlebih dahulu.');
            }

            $branch = $this->branch();
            $message = trim($commitMessage) !== ''
                ? Str::limit(trim($commitMessage), 200)
                : 'Update aplikasi '.now()->format('d/m/Y H:i');

            $log('Memulai push ke '.$this->remoteUrl().' ('.$branch.').');

            $status = $this->git(['status', '--porcelain']);

            if (! $status['successful']) {
                throw new RuntimeException('Gagal membaca status Git: '.$status['output']);
            }

            $changed = array_values(array_filter(explode("\n", trim($status['output']))));
            $log($changed === [] ? 'Tidak ada perubahan berkas lokal.' : count($changed).' berkas berubah.');

            $add = $this->git(['add', '-A']);

            if (! $add['successful']) {
                throw new RuntimeException('Gagal menambahkan berkas ke Git: '.$add['output']);
            }

            if ($changed !== []) {
                $commit = $this->git([
                    '-c', 'user.name='.$this->gitAuthorName(),
                    '-c', 'user.email='.$this->gitAuthorEmail(),
                    'commit', '-m', $message,
                ]);

                if (! $commit['successful']) {
                    throw new RuntimeException('Gagal membuat commit: '.$commit['output']);
                }

                $log('Commit dibuat: '.$message);
            }

            $auth = base64_encode($this->gitUsername().':'.$this->token());

            $push = $this->git(
                ['push', $this->remoteUrl(), 'HEAD:'.$branch],
                [$this->token(), $auth],
                [
                    'GIT_TERMINAL_PROMPT' => '0',
                    'GIT_CONFIG_COUNT' => '1',
                    'GIT_CONFIG_KEY_0' => 'http.https://github.com/.extraheader',
                    'GIT_CONFIG_VALUE_0' => 'Authorization: Basic '.$auth,
                ]
            );

            if (! $push['successful']) {
                throw new RuntimeException('Push ditolak GitHub: '.$push['output']);
            }

            $log('Push berhasil ke '.$this->remoteUrl().' branch '.$branch.'.');

            Setting::put('github_last_push_at', now()->toDateTimeString());

            $head = $this->git(['rev-parse', '--short', 'HEAD']);

            if ($head['successful'] && trim($head['output']) !== '') {
                Setting::put('github_last_commit', trim($head['output']));
                $log('Commit terakhir: '.trim($head['output']).'.');
            }

            return [
                'success' => true,
                'message' => 'Perubahan berhasil di-push ke GitHub.',
                'messages' => $messages,
            ];
        } catch (Throwable $e) {
            $log('Push gagal: '.$e->getMessage(), 'error');

            return [
                'success' => false,
                'message' => 'Push gagal: '.$e->getMessage(),
                'messages' => $messages,
            ];
        }
    }

    /**
     * Jalankan perintah git pada folder aplikasi.
     *
     * @param  list<string>  $arguments
     * @param  string|list<string>|null  $secrets
     * @param  array<string, string>  $env
     * @return array{successful: bool, output: string}
     */
    protected function git(array $arguments, string|array|null $secrets = null, array $env = []): array
    {
        try {
            $process = Process::path(base_path())->timeout(300);

            if ($env !== []) {
                $process = $process->env($env);
            }

            $result = $process->run(array_merge(['git'], $arguments));

            $output = trim($result->output().$result->errorOutput());
        } catch (Throwable $e) {
            $output = 'Git gagal dijalankan: '.$e->getMessage();
            $result = null;
        }

        foreach ((array) $secrets as $secret) {
            $output = $this->logger->maskSecret($output, $secret);
        }

        return [
            'successful' => $result?->successful() ?? false,
            'output' => $output,
        ];
    }

    protected function gitUsername(): string
    {
        return (string) Str::before($this->repository(), '/');
    }

    protected function gitAuthorName(): string
    {
        return trim((string) Setting::get('github_author_name', '')) ?: (string) config('app.name', 'Absen Pegawai');
    }

    protected function gitAuthorEmail(): string
    {
        return trim((string) Setting::get('github_author_email', '')) ?: 'noreply@localhost';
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
