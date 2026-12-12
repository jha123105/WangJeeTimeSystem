<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();

        $now = Carbon::now();

        $filterColumns = static function (array $data, array $columns): array {
            return array_intersect_key($data, array_flip($columns));
        };

        // =====================================================================
        // 1. DEFAULT SYSTEM SETTINGS
        // =====================================================================
        if (class_exists(Setting::class) && Schema::hasTable('settings')) {
            Setting::setValue('company_name', 'Wangjee Agribiotech');
            Setting::setValue('grace_period_minutes', 15);
            Setting::setValue('scan_cooldown_seconds', 60);
            Setting::setValue('timezone', 'Asia/Manila');
        }

        // =====================================================================
        // 2. SEED 1 ADMIN ACCOUNT
        // =====================================================================
        $userColumns = Schema::getColumnListing('users');
        $adminData   = [
            'name'              => 'Wangjee Admin',
            'email'             => 'wangjeeagritech@gmail.com',
            'password'          => Hash::make('wjadmin@543-'),
            'email_verified_at' => $now,
        ];

        if (in_array('role', $userColumns, true)) {
            $adminData['role'] = 'admin';
        }
        if (in_array('usertype', $userColumns, true)) {
            $adminData['usertype'] = 'admin';
        }
        if (in_array('is_admin', $userColumns, true)) {
            $adminData['is_admin'] = true;
        }

        User::updateOrCreate(
            ['email' => 'wangjeeagritech@gmail.com'],
            $filterColumns($adminData, $userColumns)
        );

        // =====================================================================
        // 3. SEED 5 EMPLOYEES + WEEKLY SCHEDULES (MON–SAT ONLY, NO SUNDAY)
        // =====================================================================
        $empColumns      = Schema::getColumnListing('employees');
        $scheduleTable   = Schema::hasTable('schedules')
            ? 'schedules'
            : (Schema::hasTable('employee_schedules') ? 'employee_schedules' : null);
        $scheduleColumns = $scheduleTable ? Schema::getColumnListing($scheduleTable) : [];
        $empPasswordHash = Hash::make('password');

        $staffRoster = [
            [
                'name'     => 'Maria Clara Santos',
                'email'    => 'maria.santos@wangjee.com',
                'position' => 'Operations Supervisor',
                'contact'  => '0917 101 2001',
                'qr_code'  => 'WJ-2026-EMP001',
                'pin_code' => '100001',
                'days'     => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'shift'    => ['08:00:00', '17:00:00'],
            ],
            [
                'name'     => 'Jose Rizalino Reyes',
                'email'    => 'jose.reyes@wangjee.com',
                'position' => 'Senior Agronomist',
                'contact'  => '0917 101 2002',
                'qr_code'  => 'WJ-2026-EMP002',
                'pin_code' => '100002',
                'days'     => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'shift'    => ['08:00:00', '17:00:00'],
            ],
            [
                'name'     => 'Andres Bonifacio Cruz',
                'email'    => 'andres.cruz@wangjee.com',
                'position' => 'Field Technician',
                'contact'  => '0917 101 2003',
                'qr_code'  => 'WJ-2026-EMP003',
                'pin_code' => '100003',
                'days'     => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'shift'    => ['07:00:00', '16:00:00'],
            ],
            [
                'name'     => 'Gabriela Silang Mendoza',
                'email'    => 'gabriela.mendoza@wangjee.com',
                'position' => 'Quality Control Analyst',
                'contact'  => '0917 101 2004',
                'qr_code'  => 'WJ-2026-EMP004',
                'pin_code' => '100004',
                'days'     => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'shift'    => ['08:00:00', '17:00:00'],
            ],
            [
                'name'     => 'Juan Miguel Dela Cruz',
                'email'    => 'juan.delacruz@wangjee.com',
                'position' => 'Warehouse Coordinator',
                'contact'  => '0917 101 2005',
                'qr_code'  => 'WJ-2026-EMP005',
                'pin_code' => '100005',
                'days'     => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'shift'    => ['08:00:00', '17:00:00'],
            ],
        ];

        foreach ($staffRoster as $index => $staff) {
            $userData = [
                'name'              => $staff['name'],
                'email'             => $staff['email'],
                'password'          => $empPasswordHash,
                'email_verified_at' => $now,
            ];

            if (in_array('role', $userColumns, true)) {
                $userData['role'] = 'employee';
            }
            if (in_array('usertype', $userColumns, true)) {
                $userData['usertype'] = 'employee';
            }
            if (in_array('is_admin', $userColumns, true)) {
                $userData['is_admin'] = false;
            }

            $user = User::updateOrCreate(
                ['email' => $staff['email']],
                $filterColumns($userData, $userColumns)
            );

            $empData = [
                'user_id'        => $user->id,
                'full_name'      => $staff['name'],
                'position'       => $staff['position'],
                'email'          => $staff['email'],
                'contact_number' => $staff['contact'],
                'qr_code'        => $staff['qr_code'],
                'pin_code'       => $staff['pin_code'],
                'date_hired'     => $now->copy()->subMonths($index + 3)->toDateString(),
            ];

            $employee = Employee::updateOrCreate(
                ['user_id' => $user->id],
                $filterColumns($empData, $empColumns)
            );

            if ($scheduleTable) {
                [$startTime, $endTime] = $staff['shift'];

                DB::table($scheduleTable)
                    ->where('employee_id', $employee->id)
                    ->delete();

                foreach ($staff['days'] as $dayName) {
                    $schedRow = [
                        'employee_id'          => $employee->id,
                        'day_of_week'          => $dayName,
                        'start_time'           => $startTime,
                        'end_time'             => $endTime,
                        'grace_period_minutes' => 15,
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ];

                    DB::table($scheduleTable)->insert($filterColumns($schedRow, $scheduleColumns));
                }
            }
        }
    }
}
