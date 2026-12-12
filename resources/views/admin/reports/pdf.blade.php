<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>WangjeeTime Attendance Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h2 { margin: 0 0 4px 0; color: #166534; }
        .meta { margin-bottom: 14px; font-size: 10px; color: #4b5563; }
        .summary { margin-bottom: 14px; }
        .summary span { display: inline-block; margin-right: 18px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; font-size: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h2>Wangjee Agribiotech — Attendance Report</h2>
    <div class="meta">
        Period: <strong>{{ $startDate }}</strong> to <strong>{{ $endDate }}</strong>
        @if(!empty($status)) | Status: <strong>{{ strtoupper($status) }}</strong> @endif
        @if(!empty($search)) | Filter: <strong>{{ $search }}</strong> @endif
        | Generated: {{ now()->format('M d, Y h:i A') }}
    </div>

    <div class="summary">
        <span>Total Logs: {{ $summary['total_logs'] }}</span>
        <span>On Time: {{ $summary['present'] }}</span>
        <span>Late: {{ $summary['late'] }}</span>
        <span>Absent: {{ $summary['absent'] ?? 0 }}</span>
        <span>Total Hours: {{ number_format($summary['total_hours'], 2) }} hrs</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Position</th>
                <th>Date</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Hours</th>
                <th>Method</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                @php
                    $st = strtolower((string) ($log->status ?? ''));
                    $statusLabel = match ($st) {
                        'present'     => 'ON TIME',
                        'unscheduled' => 'UNSCHEDULED',
                        ''            => '-',
                        default       => strtoupper($st),
                    };
                    if (($log->undertime_minutes ?? 0) > 0) {
                        $statusLabel .= ' (-' . $log->undertime_minutes . 'm UT)';
                    }
                @endphp
                <tr>
                    <td>{{ $log->employee->full_name ?? 'N/A' }}</td>
                    <td>{{ $log->employee->position ?? 'N/A' }}</td>
                    <td>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('Y-m-d') : '-' }}</td>
                    <td>{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i:s A') : '-' }}</td>
                    <td>{{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i:s A') : '-' }}</td>
                    <td>{{ number_format((float) ($log->total_hours ?? 0), 2) }}</td>
                    <td>{{ $log->method ? strtoupper((string) $log->method) : '-' }}</td>
                    <td>{{ $statusLabel }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">No attendance records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
