<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report cards · {{ $exam->name }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #182725; font: 10pt/1.4 system-ui, "Noto Sans Arabic", sans-serif; }
        h1, h2, h3, p { margin: 0 0 5px; overflow-wrap: anywhere; }
        h1 { font-size: 21pt; }
        h2 { font-size: 14pt; }
        .report-card { width: 100%; }
        .notice { border: 1px solid currentColor; padding: 5px 8px; font-weight: 700; text-align: center; }
        header { margin: 11px 0; }
        dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 5px 12px; margin: 10px 0; }
        dt { color: #405551; font-size: 9pt; }
        dd { margin: 0; font-weight: 650; overflow-wrap: anywhere; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 10px 0; }
        th, td { padding: 3px 4px; text-align: start; border: 1px solid #788783; overflow-wrap: anywhere; }
        th:first-child { width: 32%; }
        tr { break-inside: avoid; }
        .closing { break-inside: avoid; }
        .legend { margin: 7px 0; }
        .legend span { display: inline-block; margin-inline-end: 8px; }
        .signatures { display: flex; gap: 25px; margin-top: 26px; }
        .signatures p { flex: 1; border-top: 1px solid; padding-top: 3px; }
        footer { margin-top: 10px; }
        @media screen {
            body { background: #edf2ef; padding: 16px; }
            .report-card { max-width: 210mm; margin: 0 auto 16px; padding: clamp(12px, 4vw, 12mm); background: white; border: 1px solid #d0dad6; }
        }
        @media print {
            .report-card + .report-card { break-before: page; page-break-before: always; }
        }
    </style>
</head>
<body>
@forelse ($students as $student)
    @php
        $guardian = $pupils->get($student['student_id'])?->guardian;
        $overall = $student['overall'];
        $missing = $student['subjects']->where('state', 'not_entered')->pluck('name');
    @endphp
    <article class="report-card">
        @if ($provisionalBanner)<p class="notice">{{ $provisionalBanner }}</p>@endif
        <header>
            <h1>{{ $branch->name }}</h1>
            @if (filled($branch->branch_code))<p>Branch code {{ $branch->branch_code }}</p>@endif
            <h2>{{ $exam->name }} · Report card</h2>
            <p>{{ $session }} · Printed {{ $printedOn }}</p>
        </header>
        <dl>
            <div><dt>Student</dt><dd dir="auto">{{ $student['name'] }}</dd></div>
            <div><dt>Admission number</dt><dd>{{ $student['admission_number'] }}</dd></div>
            <div><dt>Class and section</dt><dd>{{ $grade }} · {{ $section }}</dd></div>
            <div><dt>Guardian</dt><dd dir="auto">{{ $guardian?->guardian_name ?: ($guardian?->father_name ?: ($guardian?->mother_name ?: '—')) }}</dd></div>
        </dl>
        <table aria-label="Subject results">
            <thead><tr><th scope="col">Subject</th><th scope="col">Maximum</th><th scope="col">Marks</th><th scope="col">Percent</th><th scope="col">Grade</th><th scope="col">Result</th></tr></thead>
            <tbody>
            @foreach ($student['subjects'] as $subject)
                <tr>
                    <th scope="row" dir="auto">{{ $subject['name'] }}</th><td>{{ $subject['max_marks'] }}</td>
                    <td>{{ $subject['marks'] ?? '—' }}</td>
                    <td>{{ $subject['percentage'] === null ? '—' : $subject['percentage'].'%' }}</td>
                    <td>{{ match ($subject['state']) { 'absent' => 'Absent', 'not_entered' => 'Not entered', default => $subject['grade'] } }}</td>
                    <td>{{ $subject['passed'] === null ? '—' : ($subject['passed'] ? 'Pass' : 'Fail') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="closing">
            <h3>Overall · {{ strtoupper($overall['result']) }}</h3>
            <p>{{ $overall['provisional'] ? 'Provisional total' : 'Total' }} {{ $overall['total_marks'] }} / {{ $overall['total_maximum'] }}
                @unless ($overall['provisional']) · {{ $overall['percentage'] }}% · Grade {{ $overall['grade'] }} @endunless
            </p>
            @if ($missing->isNotEmpty())<p>Missing subjects: {{ $missing->implode(', ') }}</p>@endif
            <p class="legend"><strong>Grade scale</strong>
                @foreach ($scale['bands'] as $band => $minimum)<span>{{ $band }} ≥ {{ $minimum }}%</span>@endforeach
                <span>Pass mark {{ $scale['pass_percent'] }}% per subject</span>
            </p>
            <div class="signatures"><p>Class teacher</p><p>Principal</p></div>
            <footer>@if ($provisionalBanner)<p class="notice">{{ $provisionalBanner }}</p>@endif</footer>
        </div>
    </article>
@empty
    <p>No eligible students in this section.</p>
@endforelse
</body>
</html>
