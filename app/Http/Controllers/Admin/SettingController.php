<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\FcmService;
use App\Services\GithubUpdater;
use App\Services\UpdateLogger;
use App\Support\AttendanceSchedule;
use App\Support\Geofence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;
use ZipArchive;

class SettingController extends Controller
{
    public function index(GithubUpdater $github, UpdateLogger $logger, FcmService $fcm): View
    {
        $attendanceSchedule = [];

        foreach (array_keys(AttendanceSchedule::defaults()) as $key) {
            $attendanceSchedule[$key] = AttendanceSchedule::get($key);
        }

        return view('admin.settings.index', [
            'repository' => $github->repository(),
            'branch' => $github->branch(),
            'hasToken' => $github->hasToken(),
            'lastUpdateAt' => Setting::get('github_last_update_at'),
            'lastCommit' => Setting::get('github_last_commit'),
            'configured' => $github->isConfigured(),
            'system' => $this->systemInfo(),
            'excludedPaths' => GithubUpdater::EXCLUDED_PATHS,
            'git' => $github->gitInfo(),
            'log' => $logger->tail(200),
            'logPath' => $logger->path(),
            'logUpdatedAt' => $logger->lastModified(),
            'attendanceSchedule' => $attendanceSchedule,
            'geofence' => Geofence::summary(),
            'fcm' => [
                'configured' => $fcm->isConfigured(),
                'project_id' => $fcm->projectId(),
                'credentials_path' => $fcm->credentialsPath(),
            ],
        ]);
    }

    public function update(Request $request, UpdateLogger $logger): RedirectResponse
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

        $logger->log('Pengaturan GitHub disimpan (repository: '.($repository !== '' ? $repository : GithubUpdater::DEFAULT_REPOSITORY).', branch: '.($branch !== '' ? $branch : GithubUpdater::DEFAULT_BRANCH).').');

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan GitHub berhasil disimpan.');
    }

    /**
     * Simpan jam absen masuk dan pulang yang berlaku untuk semua pegawai.
     */
    public function updateAttendance(Request $request): RedirectResponse
    {
        $rules = [
            AttendanceSchedule::KEY_CHECK_IN_START => ['required', 'date_format:H:i'],
            AttendanceSchedule::KEY_CHECK_IN_END => ['required', 'date_format:H:i'],
            AttendanceSchedule::KEY_CHECK_OUT_START => ['required', 'date_format:H:i'],
            AttendanceSchedule::KEY_CHECK_OUT_END => ['required', 'date_format:H:i'],
        ];

        $messages = [
            '*.required' => 'Jam absensi wajib diisi.',
            '*.date_format' => 'Format jam harus HH:MM.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request): void {
            $start = (string) $request->input(AttendanceSchedule::KEY_CHECK_IN_START);
            $end = (string) $request->input(AttendanceSchedule::KEY_CHECK_IN_END);

            if ($start !== '' && $end !== '' && $start >= $end) {
                $validator->errors()->add(
                    AttendanceSchedule::KEY_CHECK_IN_END,
                    'Jam selesai absen masuk harus setelah jam mulai.'
                );
            }
        });

        $data = $validator->validate();

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Jam absen masuk dan pulang berhasil disimpan.');
    }

    /**
     * Simpan area absensi (geofence): koordinat pusat + radius maksimal 30 km.
     */
    public function updateGeofence(Request $request): RedirectResponse
    {
        $data = $request->validate([
            Geofence::KEY_ENABLED => ['nullable', 'boolean'],
            Geofence::KEY_LATITUDE => ['nullable', 'required_if:'.Geofence::KEY_ENABLED.',1', 'numeric', 'between:-90,90'],
            Geofence::KEY_LONGITUDE => ['nullable', 'required_if:'.Geofence::KEY_ENABLED.',1', 'numeric', 'between:-180,180'],
            Geofence::KEY_RADIUS_KM => ['required', 'numeric', 'min:0.1', 'max:'.Geofence::MAX_RADIUS_KM],
        ], [
            Geofence::KEY_LATITUDE.'.required_if' => 'Koordinat lintang pusat wajib diisi saat area absensi diaktifkan.',
            Geofence::KEY_LATITUDE.'.numeric' => 'Koordinat lintang harus berupa angka.',
            Geofence::KEY_LATITUDE.'.between' => 'Koordinat lintang harus antara -90 sampai 90.',
            Geofence::KEY_LONGITUDE.'.required_if' => 'Koordinat bujur pusat wajib diisi saat area absensi diaktifkan.',
            Geofence::KEY_LONGITUDE.'.numeric' => 'Koordinat bujur harus berupa angka.',
            Geofence::KEY_LONGITUDE.'.between' => 'Koordinat bujur harus antara -180 sampai 180.',
            Geofence::KEY_RADIUS_KM.'.required' => 'Radius area absensi wajib diisi.',
            Geofence::KEY_RADIUS_KM.'.numeric' => 'Radius harus berupa angka.',
            Geofence::KEY_RADIUS_KM.'.min' => 'Radius minimal 0,1 km.',
            Geofence::KEY_RADIUS_KM.'.max' => 'Radius maksimal '.Geofence::MAX_RADIUS_KM.' km.',
        ]);

        Setting::put(Geofence::KEY_ENABLED, $request->boolean(Geofence::KEY_ENABLED) ? '1' : '0');
        Setting::put(Geofence::KEY_RADIUS_KM, (string) (float) $data[Geofence::KEY_RADIUS_KM]);

        foreach ([Geofence::KEY_LATITUDE, Geofence::KEY_LONGITUDE] as $key) {
            $value = trim((string) ($data[$key] ?? ''));

            if ($value === '') {
                Setting::forget($key);
            } else {
                Setting::put($key, (string) (float) $value);
            }
        }

        $message = $request->boolean(Geofence::KEY_ENABLED)
            ? 'Area absensi disimpan (radius '.Geofence::radiusLabel().').'
            : 'Area absensi dinonaktifkan — pegawai dapat absen dari lokasi mana pun.';

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', $message);
    }

    public function testGithub(GithubUpdater $github, UpdateLogger $logger): RedirectResponse
    {
        try {
            $commit = $github->latestCommit();
            Setting::put('github_last_commit', $commit['sha']);

            $logger->log('Tes koneksi GitHub berhasil. Commit terbaru '.$commit['sha'].' oleh '.$commit['author'].'.', 'success');

            return back()->with('success', sprintf(
                'Koneksi GitHub berhasil. Commit terbaru %s oleh %s: %s',
                $commit['sha'],
                $commit['author'],
                $commit['message']
            ));
        } catch (Throwable $e) {
            $logger->log('Tes koneksi GitHub gagal: '.$e->getMessage(), 'error');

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

    /**
     * Endpoint JSON untuk terminal log pada halaman pengaturan.
     */
    public function log(UpdateLogger $logger): JsonResponse
    {
        return response()
            ->json([
                'log' => $logger->tail(200),
                'updated_at' => $logger->lastModified(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function clearLog(UpdateLogger $logger): RedirectResponse
    {
        $logger->clear();
        $logger->log('Log terminal dibersihkan oleh '.auth()->user()?->name.'.');

        return back()->with('success', 'Log terminal berhasil dibersihkan.');
    }

    public function migrate(UpdateLogger $logger): RedirectResponse
    {
        return $this->runArtisanAction(
            'migrate',
            ['--force' => true],
            'Migrasi database berhasil dijalankan.',
            $logger
        );
    }

    public function clearCache(UpdateLogger $logger): RedirectResponse
    {
        return $this->runArtisanAction(
            'optimize:clear',
            [],
            'Cache aplikasi (config, route, view, dan cache data) berhasil dibersihkan.',
            $logger
        );
    }

    public function storageLink(UpdateLogger $logger): RedirectResponse
    {
        $link = public_path('storage');
        $exists = file_exists($link) || is_link($link);

        return $this->runArtisanAction(
            'storage:link',
            $exists ? ['--force' => true] : [],
            $exists
                ? 'Symlink storage berhasil dibuat ulang (public/storage).'
                : 'Symlink storage berhasil dibuat (public/storage).',
            $logger
        );
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function runArtisanAction(string $command, array $arguments, string $successMessage, UpdateLogger $logger): RedirectResponse
    {
        $logger->log('Menjalankan perintah: php artisan '.$command);

        try {
            Artisan::call($command, $arguments);
            $output = trim((string) Artisan::output());
            $output = $output !== '' ? $output : 'Perintah '.$command.' selesai tanpa output.';

            $logger->log($output, 'success');

            return back()
                ->with('success', $successMessage)
                ->with('command_output', $output);
        } catch (Throwable $e) {
            $logger->log('Perintah '.$command.' gagal: '.$e->getMessage(), 'error');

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
            'fileinfo' => class_exists(\finfo::class),
            'process' => function_exists('proc_open'),
            'base_writable' => is_writable(base_path()),
            'storage_writable' => is_writable(storage_path()),
        ];
    }
}
