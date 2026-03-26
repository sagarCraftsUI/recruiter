<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assessment Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 20px; margin-bottom: 6px; }
        .meta { margin-bottom: 16px; color: #374151; }
        .stats { margin-bottom: 16px; }
        .stats td { padding: 4px 12px 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <h1>Assessment Report</h1>
    <div class="meta">
        Invitation ID: {{ $report['invitation_id'] }}
        <br>
        Status: {{ strtoupper($report['status']) }}
    </div>

    <table class="stats">
        <tr>
            <td><strong>Overall Score</strong></td>
            <td>{{ $report['percentage'] }}%</td>
            <td><strong>Marks</strong></td>
            <td>{{ $report['obtained_marks'] }} / {{ $report['total_marks'] }}</td>
        </tr>
    </table>

    <h3>Section Breakdown</h3>
    <table>
        <thead>
            <tr>
                <th>Section</th>
                <th>Obtained</th>
                <th>Total</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['sections'] as $section)
                <tr>
                    <td>{{ $section['title'] }}</td>
                    <td>{{ $section['obtained'] }}</td>
                    <td>{{ $section['total'] }}</td>
                    <td>{{ $section['percentage'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3 style="margin-top: 16px;">Question Details</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 16%;">Section</th>
                <th style="width: 30%;">Question</th>
                <th style="width: 10%;">Type</th>
                <th style="width: 18%;">Answer</th>
                <th style="width: 10%;">Result</th>
                <th style="width: 8%;">Score</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['questions'] as $question)
                <tr>
                    <td>{{ $question['section_title'] }}</td>
                    <td>{{ $question['body'] }}</td>
                    <td>{{ strtoupper($question['type']) }}</td>
                    <td>{{ $question['answer'] ?? '—' }}</td>
                    <td>
                        @if ($question['type'] === 'mcq')
                            {{ $question['correct'] ? 'Correct' : 'Wrong' }}
                        @elseif ($question['needs_manual_review'])
                            Manual
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $question['awarded_marks'] }}/{{ $question['total_marks'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
