<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@absen.test'],
            [
                'name' => 'Admin Absensi',
                'password' => 'password',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]
        );

        $employees = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@absen.test',
                'employee_code' => 'PGW-001',
                'phone' => '081234567890',
                'position' => 'Staff Operasional',
                'joined_at' => now()->subYears(2)->toDateString(),
                'salary' => [
                    'pay_mode' => SalarySetting::MODE_DAILY,
                    'monthly_rate' => 0,
                    'weekly_rate' => 0,
                    'daily_rate' => 200000,
                    'overtime_rate' => 30000,
                ],
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@absen.test',
                'employee_code' => 'PGW-002',
                'phone' => '081298765432',
                'position' => 'Administrasi',
                'joined_at' => now()->subYear()->toDateString(),
                'salary' => [
                    'pay_mode' => SalarySetting::MODE_WEEKLY,
                    'monthly_rate' => 0,
                    'weekly_rate' => 1000000,
                    'daily_rate' => 0,
                    'overtime_rate' => 45000,
                ],
            ],
            [
                'name' => 'Andi Pratama',
                'email' => 'andi@absen.test',
                'employee_code' => 'PGW-003',
                'phone' => '081211112222',
                'position' => 'Teknisi',
                'joined_at' => now()->subMonths(6)->toDateString(),
                'salary' => [
                    'pay_mode' => SalarySetting::MODE_MONTHLY,
                    'monthly_rate' => 5200000,
                    'weekly_rate' => 0,
                    'daily_rate' => 0,
                    'overtime_rate' => 35000,
                ],
            ],
        ];

        foreach ($employees as $data) {
            $employee = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'role' => User::ROLE_EMPLOYEE,
                    'employee_code' => $data['employee_code'],
                    'phone' => $data['phone'],
                    'position' => $data['position'],
                    'is_active' => true,
                    'joined_at' => $data['joined_at'],
                ]
            );

            $employee->salarySetting()->updateOrCreate([], $data['salary']);

            $this->seedAttendanceForCurrentMonth($employee);
        }
    }

    /**
     * Create demo attendance for every non-Sunday day before today so the
     * monthly recap screens have data to show.
     */
    private function seedAttendanceForCurrentMonth(User $employee): void
    {
        $cursor = Carbon::today()->startOfMonth();
        $yesterday = Carbon::yesterday();

        while ($cursor->lessThanOrEqualTo($yesterday)) {
            if (! $cursor->isSunday()) {
                $checkIn = $cursor->copy()->setTime(8, 0);
                $checkOut = $cursor->copy()->setTime(16, 30);

                if ($cursor->isWednesday()) {
                    $checkOut->setTime(17, 45);
                }

                if ($cursor->isSaturday()) {
                    $checkOut->setTime(13, 0);
                }

                Attendance::updateOrCreate(
                    [
                        'user_id' => $employee->id,
                        'work_date' => $cursor->toDateString(),
                    ],
                    [
                        'check_in_at' => $checkIn,
                        'check_out_at' => $checkOut,
                        'worked_minutes' => Attendance::calculateWorkedMinutes($checkIn, $checkOut),
                        'note' => null,
                    ]
                );
            }

            $cursor->addDay();
        }
    }
}
