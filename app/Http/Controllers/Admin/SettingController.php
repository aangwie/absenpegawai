<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\GithubUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Throwable;
use ZipArchive;

class SettingController extends Controller
{
    public function index(GithubUpdater $github): View
    {
        return view('admin.settings.index', [
            'repository' => $github->repository(),
            'branch' => $github->branch(),
            'hasToken' => $github->token() !== '',
            'lastUpdateAt' => Setting::get('github_last_update_at'),
            'lastCommit' => Setting::get('github_last_commit'),
            'configured' => $github->isConfigured(),
            'system' => $this->systemInfo(),
            'excludedPaths' => GithubUpdater::EXCLUDED_PATHS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'github_repository' => ['nullable', 'string', 'max:150', 'regex:#^[\w.\-]+/[\w.\-]+$#'],
            'github_branch' => ['nullable', 'string', 'max:100'],
            'github_token' => ['nullable', 'string', 'max:255', 'regex:/^(github_pat_[A-Za-z0-9_]+|ghp_[A-Za-z0-9]+)$/'],
            'remove_token' => ['nullable', 'boolean'],
        ], [
            'github_repository.regex' => 'Format repository harus owner/repository, contoh: akun/absenpegawai.',
            'github_token.regex' => 'Token tidak valid. Gunakan personal access token GitHub (diawali github_pat_ atau ghp_).',
        ]);

        $repository = trim((string) ($data['github_repository'] ?? ''));
        $branch = trim((string) ($data['github_branch'] ?? ''));
        $token = trim((string) ($data['github_token'] ?? ''));

        if ($repository !== '') {
            Setting::put('github_repository', $repository);
        } else {
            Setting::forget('github_repository');
        }

        Setting::put('github_branch', $branch !== '' ? $branch : 'main');

        if ($request->boolean('remove_token')) {
            Setting::forget('github_token');
        } elseif ($token !== '') {
            Setting::put('github_token', $token, encrypted: true);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan GitHub berhasil disimpan.');
    }

    public function testGithub(GithubUpdater $github): RedirectResponse
    {
        try {
            $commit = $github->latestCommit();
            Setting::put('github_last_commit', $commit['sha']);

            return back()->with('success', sprintf(
                'Koneksi GitHub berhasil. Commit terbaru %s oleh %s: %s',
                $commit['sha'],
                $commit['author'],
                $commit['message']
            ));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateGithub(Request $request, GithubUpdater $github): RedirectResponse
    {
        @set_time_limit(300);

        $result = $github->update(
            $request->boolean('run_composer'),
            $request->boolean('run_migrations'),
            $request->boolean('clear_cache'),
        );

        return back()
            ->with($result['success'] ? 'success' : 'error', $result['message'])
            ->with('command_output', implode(PHP_EOL, $result['messages']));
    }

    public function migrate(): RedirectResponse
    {
        return $this->runArtisanAction(
            'migrate',
            ['--force' => true],
            'Migrasi database berhasil dijalankan.'
        );
    }

    public function clearCache(): RedirectResponse
    {
        return $this->runArtisanAction(
            'optimize:clear',
            [],
            'Cache aplikasi (config, route, view, dan cache data) berhasil dibersihkan.'
        );
    }

    public function storageLink(): RedirectResponse
    {
        $link = public_path('storage');
        $exists = file_exists($link) || is_link($link);

        return $this->runArtisanAction(
            'storage:link',
            $exists ? ['--force' => true] : [],
            $exists
                ? 'Symlink storage berhasil dibuat ulang (public/storage).'
                : 'Symlink storage berhasil dibuat (public/storage).'
        );
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function runArtisanAction(string $command, array $arguments, string $successMessage): RedirectResponse
    {
        try {
            Artisan::call($command, $arguments);
            $output = trim((string) Artisan::output());

            return back()
                ->with('success', $successMessage)
                ->with('command_output', $output !== '' ? $output : 'Perintah '.$command.' selesai tanpa output.');
        } catch (Throwable $e) {
            return back()
                ->with('error', 'Perintah gagal dijalankan: '.$e->getMessage())
                ->with('command_output', $e->getMessage());
        }
    }

    /**
     * @return array<string, string|bool>
     */
    private function systemInfo(): array
    {
        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'environment' => app()->environment(),
            'timezone' => (string) config('app.timezone'),
            'storage_link' => file_exists(public_path('storage')) || is_link(public_path('storage')),
            'zip' => class_exists(ZipArchive::class),
            'process' => function_exists('proc_open'),
            'base_writable' => is_writable(base_path()),
            'storage_writable' => is_writable(storage_path()),
        ];
    }
}
