<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\GithubUpdater;
use App\Services\UpdateLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GithubUpdaterTest extends TestCase
{
    use RefreshDatabase;

    private function configure(): void
    {
        Setting::put('github_repository', 'akun/absenpegawai');
        Setting::put('github_branch', 'main');
        Setting::put('github_token', 'github_pat_abc123', encrypted: true);
    }

    public function test_repository_defaults_to_bundled_repository(): void
    {
        $updater = app(GithubUpdater::class);

        $this->assertSame('aangwie/absenpegawai', $updater->repository());
        $this->assertSame('main', $updater->branch());
        $this->assertSame('https://github.com/aangwie/absenpegawai.git', $updater->remoteUrl());
    }

    public function test_is_configured_requires_valid_repository_and_token(): void
    {
        $updater = app(GithubUpdater::class);

        // Repository sudah otomatis, tetapi token belum diisi.
        $this->assertFalse($updater->isConfigured());

        Setting::put('github_repository', 'tanpa-slash');
        Setting::put('github_token', 'github_pat_abc123', encrypted: true);
        $this->assertFalse($updater->isConfigured());

        Setting::put('github_repository', 'akun/absenpegawai');
        $this->assertTrue($updater->isConfigured());
        $this->assertSame('main', $updater->branch());
    }

    public function test_latest_commit_returns_parsed_commit_data(): void
    {
        $this->configure();

        Http::fake([
            'api.github.com/repos/akun/absenpegawai/commits/main' => Http::response([
                'sha' => '1234567890abcdef',
                'commit' => [
                    'message' => "Judul commit\n\nIsi detail",
                    'author' => ['name' => 'Developer', 'date' => '2026-11-27T10:00:00Z'],
                ],
                'html_url' => 'https://github.com/akun/absenpegawai/commit/1234567',
            ]),
        ]);

        $commit = app(GithubUpdater::class)->latestCommit();

        $this->assertSame('1234567', $commit['sha']);
        $this->assertSame('Judul commit', $commit['message']);
        $this->assertSame('Developer', $commit['author']);
        $this->assertSame('2026-11-27T10:00:00Z', $commit['date']);
    }

    public function test_latest_commit_sends_bearer_token(): void
    {
        $this->configure();

        Http::fake([
            'api.github.com/*' => Http::response(['sha' => 'abcdef1234567', 'commit' => ['message' => 'x']]),
        ]);

        app(GithubUpdater::class)->latestCommit();

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Bearer github_pat_abc123')
                && $request->hasHeader('Accept', 'application/vnd.github+json');
        });
    }

    public function test_latest_commit_throws_when_token_is_missing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Token GitHub belum diisi');

        app(GithubUpdater::class)->latestCommit();
    }

    public function test_latest_commit_reports_unauthorized_response(): void
    {
        $this->configure();

        Http::fake([
            'api.github.com/*' => Http::response(['message' => 'Bad credentials'], 401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Token GitHub tidak valid');

        app(GithubUpdater::class)->latestCommit();
    }

    public function test_latest_commit_reports_missing_repository(): void
    {
        $this->configure();

        Http::fake([
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak ditemukan');

        app(GithubUpdater::class)->latestCommit();
    }

    public function test_update_returns_failure_when_token_is_missing(): void
    {
        $result = app(GithubUpdater::class)->update();

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Token GitHub belum diisi', $result['message']);
    }

    public function test_update_writes_progress_to_update_log(): void
    {
        $logger = app(UpdateLogger::class);
        $logger->clear();

        app(GithubUpdater::class)->update();

        $this->assertStringContainsString('Update gagal', $logger->tail(20));
        $this->assertFileExists($logger->path());
    }

    public function test_push_returns_failure_when_token_is_missing(): void
    {
        $result = app(GithubUpdater::class)->push('Percobaan push');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Token GitHub belum diisi', $result['message']);
    }
}
