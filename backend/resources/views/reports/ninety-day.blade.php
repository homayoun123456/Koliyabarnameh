{{--
    گزارش ۹۰ روزه بیمار برای PDF (dompdf).
    نکته: dompdf از bidi/شکل‌دهی فارسی پشتیبانی کامل ندارد؛
    برچسب‌ها انگلیسی هستند تا خروجی بالینی همیشه خوانا باشد (TODO: mpdf برای RTL کامل).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 0; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; }
        th { background: #f0fdfa; }
        .kpi { display: inline-block; margin: 8px 16px 8px 0; }
        .kpi b { font-size: 16px; }
        .achieved { color: #059669; }
        .missed { color: #dc2626; }
    </style>
</head>
<body>
    <h1>Post-ESWL 90-Day Report</h1>
    <p class="muted">
        Patient #{{ $report['patient']['id'] ?? '—' }}
        {{ $report['patient']['first_name'] ?? '' }} {{ $report['patient']['last_name'] ?? '' }}
        | Period: {{ $report['period']['from'] }} → {{ $report['period']['to'] }}
        | Generated: {{ now()->toDateString() }}
    </p>

    <div>
        <span class="kpi">Daily target: <b>{{ $report['urine_kpi']['target_ml'] }} ml</b></span>
        <span class="kpi">Days tracked: <b>{{ $report['urine_kpi']['days_tracked'] }}</b></span>
        <span class="kpi">Days achieved: <b>{{ $report['urine_kpi']['days_achieved'] }}
            ({{ $report['urine_kpi']['achievement_rate_pct'] }}%)</b></span>
        <span class="kpi">Avg output: <b>{{ $report['urine_kpi']['avg_daily_output_ml'] }} ml</b></span>
        <span class="kpi">Avg adherence: <b>{{ $report['adherence']['avg_percent'] }}%</b></span>
        <span class="kpi">Alerts: <b>{{ $report['alerts']['total'] }}</b>
            (high/critical: {{ $report['alerts']['high_or_critical'] }})</span>
        <span class="kpi">Stone passage:
            <b>{{ $report['outcome']['stone_passage_reported'] ? 'Reported' : 'Not reported' }}</b>
            @if ($report['outcome']['first_passage_at'])
                ({{ \Illuminate\Support\Carbon::parse($report['outcome']['first_passage_at'])->toDateString() }})
            @endif
        </span>
    </div>

    <table>
        <thead>
            <tr><th>Date</th><th>Urine output (ml)</th><th>Target met</th></tr>
        </thead>
        <tbody>
            @foreach ($report['urine_kpi']['daily_series'] as $day)
                <tr>
                    <td>{{ $day['date'] }}</td>
                    <td>{{ number_format($day['total_ml']) }}</td>
                    <td class="{{ $day['achieved'] ? 'achieved' : 'missed' }}">
                        {{ $day['achieved'] ? 'Yes' : 'No' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top:16px">
        This report contains recorded measurements and adherence only. It is not medical advice;
        all clinical instructions are defined by the treating physician.
    </p>
</body>
</html>
