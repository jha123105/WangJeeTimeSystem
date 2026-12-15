<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceRuleEngine;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        if (class_exists(AttendanceRuleEngine::class)) {
            AttendanceRuleEngine::syncTodayAutoAbsents();
        }

        [$startDate, $endDate, $status, $period, $search] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status, $search)
            ->orderByDesc('date')
            ->orderByDesc('time_in')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $summaryQuery = $this->queryLogs($startDate, $endDate, $status, $search);

        $summary = [
            'total_logs'  => (clone $summaryQuery)->count(),
            'present'     => (clone $summaryQuery)->whereIn('status', ['present', 'unscheduled', 'undertime'])->count(),
            'late'        => (clone $summaryQuery)->where('status', 'late')->count(),
            'absent'      => (clone $summaryQuery)->where('status', 'absent')->count(),
            'total_hours' => round((float) (clone $summaryQuery)->sum('total_hours'), 2),
        ];

        return view('admin.reports.index', compact(
            'logs',
            'startDate',
            'endDate',
            'status',
            'period',
            'search',
            'summary'
        ));
    }

    public function exportCsv(Request $request)
    {
        if (class_exists(AttendanceRuleEngine::class)) {
            AttendanceRuleEngine::syncTodayAutoAbsents();
        }

        [$startDate, $endDate, $status, , $search] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status, $search)
            ->orderBy('date')
            ->orderBy('time_in')
            ->orderBy('id')
            ->get();

        $filename = "wangjeetime-attendance-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens columns and characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Employee Name', 'Position', 'Date', 'Time In', 'Time Out', 'Total Hours', 'Method', 'Status']);

            foreach ($logs as $log) {
                $statusText = $this->formatExportStatus($log);

                fputcsv($handle, [
                    $log->employee->full_name ?? 'N/A',
                    $log->employee->position ?? 'N/A',
                    $log->date ? Carbon::parse($log->date)->format('Y-m-d') : '-',
                    $log->time_in ? Carbon::parse($log->time_in)->format('h:i:s A') : '-',
                    $log->time_out ? Carbon::parse($log->time_out)->format('h:i:s A') : '-',
                    number_format((float) ($log->total_hours ?? 0), 2),
                    $log->method ? strtoupper((string) $log->method) : '-',
                    $statusText,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        if (class_exists(AttendanceRuleEngine::class)) {
            AttendanceRuleEngine::syncTodayAutoAbsents();
        }

        [$startDate, $endDate, $status, , $search] = $this->resolveFilters($request);

        $logs = $this->queryLogs($startDate, $endDate, $status, $search)
            ->orderBy('date')
            ->orderBy('time_in')
            ->orderBy('id')
            ->get();

        $summary = [
            'total_logs'  => $logs->count(),
            'present'     => $logs->whereIn('status', ['present', 'unscheduled', 'undertime'])->count(),
            'late'        => $logs->where('status', 'late')->count(),
            'absent'      => $logs->where('status', 'absent')->count(),
            'total_hours' => round((float) $logs->sum('total_hours'), 2),
        ];

        $pdf = Pdf::loadView('admin.reports.pdf', compact('logs', 'startDate', 'endDate', 'status', 'search', 'summary'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("wangjeetime-attendance-{$startDate}-to-{$endDate}.pdf");
    }

    private function resolveFilters(Request $request): array
    {
        $period = trim((string) ($request->input('period') ?? ''));
        $status = strtolower(trim((string) ($request->input('status') ?? '')));
        $search = trim((string) ($request->input('search') ?? ''));

        $allowedStatuses = ['present', 'unscheduled', 'late', 'undertime', 'absent'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        if ($period === 'daily') {
            $startDate = Carbon::today()->toDateString();
            $endDate   = Carbon::today()->toDateString();
        } elseif ($period === 'weekly') {
            $startDate = Carbon::now()->startOfWeek()->toDateString();
            $endDate   = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($period === 'monthly') {
            $startDate = Carbon::now()->startOfMonth()->toDateString();
            $endDate   = Carbon::now()->endOfMonth()->toDateString();
        } else {
            $period    = '';
            $startDate = $this->sanitizeDate($request->input('start_date'), Carbon::now()->startOfMonth()->toDateString());
            $endDate   = $this->sanitizeDate($request->input('end_date'), Carbon::today()->toDateString());

            if (Carbon::parse($startDate)->gt(Carbon::parse($endDate))) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
        }

        return [$startDate, $endDate, $status, $period, $search];
    }

    private function sanitizeDate(?string $value, string $fallback): string
    {
        if (!$value) {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    private function queryLogs(string $startDate, string $endDate, string $status = '', string $search = '')
    {
        $hasUndertimeCol = Schema::hasColumn('attendances', 'undertime_minutes');

        return Attendance::with(['employee' => function ($q) {
                $q->withTrashed();
            }])
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->when($status !== '', function ($q) use ($status, $hasUndertimeCol) {
                if ($status === 'undertime' && $hasUndertimeCol) {
                    $q->where(function ($sub) {
                        $sub->where('status', 'undertime')
                            ->orWhere('undertime_minutes', '>', 0);
                    });
                } else {
                    $q->where('status', $status);
                }
            })
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $q->whereHas('employee', function ($eq) use ($term) {
                    $eq->withTrashed()->where(function ($sub) use ($term) {
                        $sub->whereRaw('LOWER(full_name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(position) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(qr_code) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(pin_code) LIKE ?', [$term]);
                    });
                });
            });
    }

    private function formatExportStatus($log): string
    {
        $st = strtolower((string) ($log->status ?? ''));
        $label = match ($st) {
            'present'     => 'ON TIME',
            'unscheduled' => 'UNSCHEDULED',
            ''            => '-',
            default       => strtoupper($st),
        };

        $ut = (int) ($log->undertime_minutes ?? 0);
        if ($ut > 0) {
            $label .= " (-{$ut}m UT)";
        }

        return $label;
    }
}