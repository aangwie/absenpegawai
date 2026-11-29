<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Geotag;
use App\Models\LeaveRequest;
use App\Models\OvertimeProgressPhoto;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus pegawai beserta **seluruh riwayatnya**:
 * absensi (beserta foto & geotag), pengajuan lembur (beserta foto bukti),
 * pengajuan ijin, pengaturan gaji, dan token perangkat.
 */
class EmployeeDataPurger
{
    /**
     * @return array<string, int> jumlah baris yang dihapus per kategori
     */
    public function purge(User $employee): array
    {
        $attendanceIds = Attendance::query()
            ->where('user_id', $employee->id)
            ->pluck('id')
            ->all();

        $overtimeIds = OvertimeRequest::query()
            ->where('user_id', $employee->id)
            ->pluck('id')
            ->all();

        $progressPhotoIds = OvertimeProgressPhoto::query()
            ->whereIn('overtime_request_id', $overtimeIds)
            ->pluck('id')
            ->all();

        // Kumpulkan berkas foto sebelum baris database dihapus.
        $photoPaths = $this->photoPaths($employee, $attendanceIds, $overtimeIds, $progressPhotoIds);

        $counts = DB::transaction(function () use (
            $employee,
            $attendanceIds,
            $overtimeIds,
            $progressPhotoIds,
            $photoPaths
        ): array {
            // Geotag bersifat polimorfik sehingga tidak ikut terhapus oleh
            // foreign key — harus dibersihkan manual.
            $geotags = $this->deleteGeotags($attendanceIds, $overtimeIds, $progressPhotoIds);

            $tokens = DB::table('personal_access_tokens')
                ->where('tokenable_type', User::class)
                ->where('tokenable_id', $employee->id)
                ->delete();

            $progressPhotos = OvertimeProgressPhoto::query()
                ->whereIn('id', $progressPhotoIds)
                ->delete();

            $attendances = Attendance::query()->whereKey($attendanceIds)->delete();
            $overtimes = OvertimeRequest::query()->whereKey($overtimeIds)->delete();

            $leaves = LeaveRequest::query()->where('user_id', $employee->id)->delete();

            $salary = $employee->salarySetting()->delete();

            $employee->delete();

            return [
                'geotags' => $geotags,
                'tokens' => $tokens,
                'attendances' => $attendances,
                'overtime_requests' => $overtimes,
                'overtime_progress_photos' => $progressPhotos,
                'leave_requests' => $leaves,
                'salary_settings' => $salary,
                'photos' => count($photoPaths),
            ];
        });

        // Hapus berkas setelah transaksi berhasil agar tidak ada berkas hilang
        // ketika penghapusan database di-rollback.
        if ($photoPaths !== []) {
            Storage::disk('public')->delete($photoPaths);
        }

        return $counts;
    }

    /**
     * @param  list<int>  $attendanceIds
     * @param  list<int>  $overtimeIds
     * @param  list<int>  $progressPhotoIds
     * @return list<string>
     */
    private function photoPaths(
        User $employee,
        array $attendanceIds,
        array $overtimeIds,
        array $progressPhotoIds
    ): array {
        $attendancePhotos = Attendance::query()
            ->whereKey($attendanceIds)
            ->get(['check_in_photo', 'check_out_photo'])
            ->flatMap(fn (Attendance $attendance) => [
                $attendance->check_in_photo,
                $attendance->check_out_photo,
            ]);

        $overtimePhotos = OvertimeRequest::query()
            ->whereKey($overtimeIds)
            ->pluck('overtime_photo');

        $progressPhotos = OvertimeProgressPhoto::query()
            ->whereKey($progressPhotoIds)
            ->pluck('photo');

        return $attendancePhotos
            ->merge($overtimePhotos)
            ->merge($progressPhotos)
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $attendanceIds
     * @param  list<int>  $overtimeIds
     * @param  list<int>  $progressPhotoIds
     */
    private function deleteGeotags(array $attendanceIds, array $overtimeIds, array $progressPhotoIds): int
    {
        $targets = [
            Attendance::class => $attendanceIds,
            OvertimeRequest::class => $overtimeIds,
            OvertimeProgressPhoto::class => $progressPhotoIds,
        ];

        $deleted = 0;

        foreach ($targets as $type => $ids) {
            if ($ids === []) {
                continue;
            }

            $deleted += Geotag::query()
                ->where('geotaggable_type', $type)
                ->whereIn('geotaggable_id', $ids)
                ->delete();
        }

        return $deleted;
    }
}
