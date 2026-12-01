<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fee challan {{ $reference }} · {{ $branch->name }}</title>
    <style>
        @page { size: A4; margin: 16mm; }
        body { color: #161616; font: 14px/1.45 system-ui, sans-serif; margin: 24px auto; max-width: 180mm; padding: 0 12px; }
        h1, h2, p { margin: 0 0 8px; }
        dl { display: grid; grid-template-columns: max-content 1fr; gap: 4px 16px; margin: 20px 0; }
        dt { font-weight: 600; }
        dd { margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #b5b5b5; padding: 7px; text-align: right; }
        th:first-child, td:first-child { text-align: left; }
        tr { break-inside: avoid; }
        tfoot { font-weight: 700; }
        .signature { border-top: 1px solid; margin-top: 50px; padding-top: 6px; width: 58mm; break-inside: avoid; }
        @media print { body { margin: 0; max-width: none; padding: 0; } }
    </style>
</head>
<body>
    <h1>Fee challan</h1>
    <h2>{{ $branch->name }}</h2>
    <p>{{ $branch->branch_name ?: $branch->name }}</p>
    <dl>
        <dt>Student</dt><dd>{{ trim($pupil->first_name.' '.$pupil->last_name) }}</dd>
        <dt>Admission number</dt><dd>{{ $pupil->admission_number ?: '—' }}</dd>
        <dt>Class and section</dt><dd>{{ $enrollment?->grade?->title ?? '—' }} · {{ $enrollment?->section?->title ?? '—' }}</dd>
        <dt>Guardian</dt><dd>{{ $guardian ?: '—' }}</dd>
        <dt>Reference</dt><dd>{{ $reference }}</dd>
        <dt>Billing month</dt><dd>{{ $month }}</dd>
        <dt>Print date</dt><dd>{{ $printDate }}</dd>
    </dl>
    @php($hasDueDates = $rows->contains(fn ($row) => $row['due'] !== null))
    <table>
        <thead><tr>
            <th scope="col">Fee type</th>
            @if ($hasDueDates)<th scope="col">Due date</th>@endif
            <th scope="col">Gross</th><th scope="col">Discount</th><th scope="col">Net</th>
            @if ($showPayments)<th scope="col">Paid</th><th scope="col">Remaining</th>@endif
        </tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['type'] }}</td>
                    @if ($hasDueDates)<td>{{ $row['due'] ?? '—' }}</td>@endif
                    <td>{{ $format($row['gross']) }}</td><td>{{ $format($row['discount']) }}</td><td>{{ $format($row['net']) }}</td>
                    @if ($showPayments)<td>{{ $format($row['paid']) }}</td><td>{{ $format($row['remaining']) }}</td>@endif
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr>
            <th scope="row" colspan="{{ $hasDueDates ? 4 : 3 }}">Total net</th><td>{{ $format($rows->sum('net')) }}</td>
            @if ($showPayments)<td>{{ $format($rows->sum('paid')) }}</td><td>{{ $format($rows->sum('remaining')) }}</td>@endif
        </tr></tfoot>
    </table>
    <p class="signature">Signature and stamp</p>
</body>
</html>
