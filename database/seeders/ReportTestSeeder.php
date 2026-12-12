<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReportTestSeeder extends Seeder
{
    public function run(): void
    {
        if (Employee::count() === 0) {
            $this->call(DatabaseSeeder::class);
        }

        if (Schema::hasTable('schedules')) {
            Schedule::whereRaw('LOWER(day_of_week) = ?', ['sunday'])->delete();
        }

        Attendance::query()->delete();

        $employees  = Employee::with('schedules')->orderBy('id')->get();
        $attCols    = Schema::getColumnListing('attendances');
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $absentMethod = 'pin';
        if (in_array('method', $attCols, true)) {
            try {
                $colInfo = DB::selectOne("SHOW COLUMNS FROM `attendances` WHERE Field = 'method'");
                if ($colInfo) {
                    if (!is_null($colInfo->Default) && $colInfo->Default !== '') {
                        $absentMethod = $colInfo->Default;
                    } elseif (str_contains(strtolower((string) $colInfo->Type), "'system'")) {
                        $absentMethod = 'system';
                    }
                }
            } catch (\Throwable $e) {
                $absentMethod = 'pin';
            }
        }

        // Collect up to 6 Monday–Saturday operating days from the current month up to today (strictly excluding Sundays)
        $operatingDates = collect();
        $cursor = $today->copy();
        while ($cursor->gte($monthStart) && $operatingDates->count() < 6) {
            if (!$cursor->isSunday()) {
                $operatingDates->push($cursor->copy());
            }
            $cursor->subDay();
        }
        $operatingDates = $operatingDates->reverse()->values();

        $scheduledPatterns = [
            'on_time',
            'late',
            'undertime',
            'on_time',
            'absent',
            'late_undertime',
        ];

        $seededCount = 0;

        foreach ($operatingDates as $dIdx => $dateObj) {
            $dateStr = $dateObj->toDateString();
            $dayName = strtolower($dateObj->format('l'));

            foreach ($employees as $eIdx => $emp) {
                $schedule = $emp->schedules->first(
                    fn ($s) => strtolower((string) $s->day_of_week) === $dayName
                );

                if (!$schedule) {
                    if ($dayName === 'saturday' && $eIdx % 2 === 1) {
                        $timeIn  = Carbon::parse("{$dateStr} 08:30:00");
                        $timeOut = Carbon::parse("{$dateStr} 12:30:00");
                        $hours   = round($timeIn->diffInMinutes($timeOut) / 60, 2);

                        $this->insertLog($attCols, [
                            'employee_id'       => $emp->id,
                            'date'              => $dateStr,
                            'time_in'           => $timeIn,
                            'time_out'          => $timeOut,
                            'total_hours'       => $hours,
                            'late_minutes'      => 0,
                            'undertime_minutes' => 0,
                            'method'            => 'pin',
                            'status'            => 'unscheduled',
                            'remarks'           => 'Seeded schedule-aware record (UNSCHEDULED)',
                        ]);
                        $seededCount++;
                    }
                    continue;
                }

                $shiftStart = Carbon::parse("{$dateStr} " . Carbon::parse($schedule->start_time)->format('H:i:s'));
                $shiftEnd   = Carbon::parse("{$dateStr} " . Carbon::parse($schedule->end_time)->format('H:i:s'));
                $graceMins  = (int) ($schedule->grace_period_minutes ?? 15);

                $pattern = $scheduledPatterns[($dIdx + $eIdx) % count($scheduledPatterns)];

                if ($pattern === 'on_time') {
                    $timeIn   = $shiftStart->copy()->subMinutes(8);
                    $timeOut  = $shiftEnd->copy()->addMinutes(3);
                    $lateMins = 0;
                    $utMins   = 0;
                    $hours    = round(max(0, $shiftStart->diffInMinutes($shiftEnd) - 60) / 60, 2);
                    $method   = $eIdx % 2 === 0 ? 'qr' : 'pin';
                    $status   = 'present';
                } elseif ($pattern === 'late') {
                    $lateMins = $graceMins + 12;
                    $timeIn   = $shiftStart->copy()->addMinutes($lateMins);
                    $timeOut  = $shiftEnd->copy()->addMinutes(2);
                    $utMins   = 0;
                    $hours    = round(max(0, $timeIn->diffInMinutes($shiftEnd) - 60) / 60, 2);
                    $method   = 'pin';
                    $status   = 'late';
                } elseif ($pattern === 'undertime') {
                    $utMins   = 90;
                    $timeIn   = $shiftStart->copy()->subMinutes(5);
                    $timeOut  = $shiftEnd->copy()->subMinutes($utMins);
                    $lateMins = 0;
                    $hours    = round(max(0, $shiftStart->diffInMinutes($timeOut) - 60) / 60, 2);
                    $method   = 'qr';
                    $status   = 'undertime';
                } elseif ($pattern === 'late_undertime') {
                    $lateMins = $graceMins + 7;
                    $utMins   = 30;
                    $timeIn   = $shiftStart->copy()->addMinutes($lateMins);
                    $timeOut  = $shiftEnd->copy()->subMinutes($utMins);
                    $hours    = round(max(0, $timeIn->diffInMinutes($timeOut) - 60) / 60, 2);
                    $method   = 'qr';
                    $status   = 'late';
                } else {
                    $timeIn   = null;
                    $timeOut  = null;
                    $lateMins = 0;
                    $utMins   = 0;
                    $hours    = 0.00;
                    $method   = $absentMethod;
                    $status   = 'absent';
                }

                $this->insertLog($attCols, [
                    'employee_id'       => $emp->id,
                    'date'              => $dateStr,
                    'time_in'           => $timeIn,
                    'time_out'          => $timeOut,
                    'total_hours'       => $hours,
                    'late_minutes'      => $lateMins,
                    'undertime_minutes' => $utMins,
                    'method'            => $method,
                    'status'            => $status,
                    'remarks'           => 'Seeded schedule-aware record (' . Str::upper($status) . ')',
                ]);

                $seededCount++;
            }
        }

        $this->command?->info("Seeded {$seededCount} schedule-accurate Mon–Sat attendance records across {$operatingDates->count()} operating days.");
    }

    private function insertLog(array $attCols, array $raw): void
    {
        $recordTimestamp = $raw['time_out'] ?? $raw['time_in'] ?? Carbon::parse($raw['date'] . ' 17:05:00');

        $payload = [
            'employee_id' => $raw['employee_id'],
            'time_in'     => $raw['time_in'],
            'time_out'    => $raw['time_out'],
            'status'      => $raw['status'],
            'created_at'  => $recordTimestamp,
            'updated_at'  => $recordTimestamp,
        ];

        if (in_array('date', $attCols, true)) {
            $payload['date'] = $raw['date'];
        }
        if (in_array('method', $attCols, true)) {
            $payload['method'] = $raw['method'];
        } elseif (in_array('scan_method', $attCols, true)) {
            $payload['scan_method'] = $raw['method'];
        }
        if (in_array('late_minutes', $attCols, true)) {
            $payload['late_minutes'] = $raw['late_minutes'];
        }
        if (in_array('undertime_minutes', $attCols, true)) {
            $payload['undertime_minutes'] = $raw['undertime_minutes'];
        }
        if (in_array('total_hours', $attCols, true)) {
            $payload['total_hours'] = $raw['total_hours'];
        }
        if (in_array('remarks', $attCols, true)) {
            $payload['remarks'] = $raw['remarks'];
        }

        Attendance::create($payload);
    }
}
