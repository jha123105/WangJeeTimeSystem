<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();

        $now          = Carbon::now();
        $userColumns  = Schema::getColumnListing('users');
        $empColumns   = Schema::getColumnListing('employees');
        $passwordHash = Hash::make('password');

        $filterColumns = static function (array $data, array $columns): array {
            return array_intersect_key($data, array_flip($columns));
        };

        // =================================================================
        // 1. SEED 1 ADMIN ACCOUNT
        // =================================================================
        $adminData = [
            'name'              => 'Wangjee Admin',
            'email'             => 'admin@wangjee.com',
            'password'          => $passwordHash,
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
            ['email' => 'admin@wangjee.com'],
            $filterColumns($adminData, $userColumns)
        );

        // =================================================================
        // 2. SEED 20 EMPLOYEES (USERS + PROFILES + SCHEDULES + LOGS)
        // =================================================================
        $staffRoster = [
            ['name' => 'Maria Clara Santos',      'email' => 'maria.santos@wangjee.com',      'position' => 'Operations Supervisor',   'contact' => '0917 101 2001', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Jose Rizalino Reyes',     'email' => 'jose.reyes@wangjee.com',        'position' => 'Senior Agronomist',       'contact' => '0917 101 2002', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Andres Bonifacio Cruz',   'email' => 'andres.cruz@wangjee.com',       'position' => 'Field Technician',        'contact' => '0917 101 2003', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Gabriela Silang Mendoza', 'email' => 'gabriela.mendoza@wangjee.com',  'position' => 'Quality Control Analyst', 'contact' => '0917 101 2004', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Juan Miguel Dela Cruz',   'email' => 'juan.delacruz@wangjee.com',     'position' => 'Warehouse Coordinator',   'contact' => '0917 101 2005', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Teresa Magbanua Bautista','email' => 'teresa.bautista@wangjee.com',   'position' => 'Lab Specialist',          'contact' => '0917 101 2006', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Emilio Aguinaldo Torres', 'email' => 'emilio.torres@wangjee.com',     'position' => 'Logistics Officer',       'contact' => '0917 101 2007', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Melchora Aquino Ramos',   'email' => 'melchora.ramos@wangjee.com',    'position' => 'HR & Payroll Clerk',      'contact' => '0917 101 2008', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Antonio Luna Navarro',    'email' => 'antonio.navarro@wangjee.com',   'position' => 'Plantation Foreman',      'contact' => '0917 101 2009', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Corazon Fernandez Lim',   'email' => 'corazon.lim@wangjee.com',       'position' => 'Accounting Associate',    'contact' => '0917 101 2010', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Rafael Palma Villanueva', 'email' => 'rafael.villanueva@wangjee.com', 'position' => 'Field Technician',        'contact' => '0917 101 2011', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Luzviminda Ocampo Garcia','email' => 'luz.garcia@wangjee.com',        'position' => 'Packaging Lead',          'contact' => '0917 101 2012', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Gregorio Del Pilar Tan',  'email' => 'gregorio.tan@wangjee.com',      'position' => 'Equipment Operator',      'contact' => '0917 101 2013', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Natividad Lopez Castro',  'email' => 'natividad.castro@wangjee.com',  'position' => 'Inventory Specialist',    'contact' => '0917 101 2014', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Marcelo Delos Reyes Ong', 'email' => 'marcelo.ong@wangjee.com',       'position' => 'Soil & Crop Technician',  'contact' => '0917 101 2015', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Trinidad Tecson Soriano', 'email' => 'trinidad.soriano@wangjee.com',  'position' => 'Procurement Officer',     'contact' => '0917 101 2016', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Apolinario Mabini Perez', 'email' => 'apolinario.perez@wangjee.com',  'position' => 'Compliance Officer',      'contact' => '0917 101 2017', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Marcela Agoncillo Chua',  'email' => 'marcela.chua@wangjee.com',      'position' => 'Sales Coordinator',       'contact' => '0917 101 2018', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
            ['name' => 'Diego Silang Mercado',    'email' => 'diego.mercado@wangjee.com',     'position' => 'Delivery Driver',         'contact' => '0917 101 2019', 'sat' => true,  'shift' => ['07:00:00', '16:30:00']],
            ['name' => 'Rosario Magno Domingo',   'email' => 'rosario.domingo@wangjee.com',   'position' => 'Research Assistant',      'contact' => '0917 101 2020', 'sat' => false, 'shift' => ['08:00:00', '17:00:00']],
        ];

        $scheduleTable = Schema::hasTable('employee_schedules')
            ? 'employee_schedules'
            : (Schema::hasTable('schedules') ? 'schedules' : null);
        $scheduleColumns   = $scheduleTable ? Schema::getColumnListing($scheduleTable) : [];
        $hasAttendances    = Schema::hasTable('attendances');
        $attendanceColumns = $hasAttendances ? Schema::getColumnListing('attendances') : [];
        $usesSoftDeletes   = in_array(SoftDeletes::class, class_uses_recursive(Employee::class), true);

        foreach ($staffRoster as $index => $staff) {
            $num      = $index + 1;
            $fullName = trim($staff['name']);
            $qrCode   = sprintf('WJ-2026-EMP%03d', $num);
            $pinCode  = str_pad((string) (100000 + ($num * 4327) % 899999), 6, '0', STR_PAD_LEFT);
            $hiredAt  = $now->copy()->subMonths(2 + ($num % 18))->subDays($num * 2)->toDateString();

            $userData = [
                'name'              => $fullName,
                'email'             => $staff['email'],
                'password'          => $passwordHash,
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
                'full_name'      => $fullName,
                'position'       => $staff['position'],
                'email'          => $staff['email'],
                'contact_number' => $staff['contact'],
                'qr_code'        => $qrCode,
                'pin_code'       => $pinCode,
                'date_hired'     => $hiredAt,
            ];

            $empQuery = $usesSoftDeletes ? Employee::withTrashed() : Employee::query();
            $employee = $empQuery->updateOrCreate(
                ['user_id' => $user->id],
                $filterColumns($empData, $empColumns)
            );

            if ($usesSoftDeletes && method_exists($employee, 'trashed') && $employee->trashed()) {
                $employee->restore();
            }

            // Seed Mon–Fri (and Sat where applicable) schedules
            if ($scheduleTable) {
                $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                if ($staff['sat']) {
                    $days[] = 'Saturday';
                }

                [$startTime, $endTime] = $staff['shift'];

                foreach ($days as $dayName) {
                    $schedRow = [
                        'employee_id'   => $employee->id,
                        'day_of_week'   => $dayName,
                        'day'           => $dayName,
                        'start_time'    => $startTime,
                        'end_time'      => $endTime,
                        'time_in'       => $startTime,
                        'time_out'      => $endTime,
                        'grace_minutes' => 15,
                        'grace_period'  => 15,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];

                    DB::table($scheduleTable)->insert($filterColumns($schedRow, $scheduleColumns));
                }
            }

            // Seed realistic attendance logs for the past 7 working days up to today
            if ($hasAttendances) {
                [$shiftStart, $shiftEnd] = $staff['shift'];

                for ($d = 7; $d >= 0; $d--) {
                    $logDate = $now->copy()->subDays($d);
                    if ($logDate->isSunday()) {
                        continue;
                    }
                    if ($logDate->isSaturday() && !$staff['sat']) {
                        continue;
                    }

                    $dateStr  = $logDate->toDateString();
                    $isToday  = $d === 0;
                    $isLate   = (($num + $d) % 7 === 0);
                    $inOffset = $isLate ? (18 + ($num % 15)) : -(5 + ($num % 10));

                    $timeIn  = Carbon::parse($dateStr . ' ' . $shiftStart)->addMinutes($inOffset);
                    $timeOut = ($isToday && $num <= 14)
                        ? null
                        : Carbon::parse($dateStr . ' ' . $shiftEnd)->addMinutes($num % 12);

                    $totalHours = $timeOut
                        ? round($timeIn->diffInMinutes($timeOut) / 60, 2)
                        : 0;

                    $attRow = [
                        'employee_id'       => $employee->id,
                        'date'              => $dateStr,
                        'time_in'           => $timeIn->toDateTimeString(),
                        'time_out'          => $timeOut?->toDateTimeString(),
                        'total_hours'       => $totalHours,
                        'status'            => $isLate ? 'late' : 'present',
                        'method'            => ($num % 3 === 0) ? 'PIN' : 'QR',
                        'undertime_minutes' => 0,
                        'created_at'        => $timeIn->toDateTimeString(),
                        'updated_at'        => ($timeOut ?? $timeIn)->toDateTimeString(),
                    ];

                    DB::table('attendances')->insert($filterColumns($attRow, $attendanceColumns));
                }
            }
        }
    }
}
