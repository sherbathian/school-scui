<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fee challan {{ $reference }} · {{ $branch->name }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { background: #f0f5f3; color: #142c26; font: 14px/1.5 system-ui, sans-serif; margin: 0; }
        main { max-width: 960px; margin: 24px auto; padding: 0 16px; }
        .toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        button { background: #205748; color: #fff; border: 1px solid #205748; border-radius: 8px; padding: 9px 14px; font: inherit; font-weight: 600; cursor: pointer; }
        article { background: white; border: 1px solid #cdded6; border-radius: 14px; }
        header { text-align: center; padding: 24px; }
        h1, h2, p { margin: 0; }
        header p, dt { color: #425e54; }
        .reference { background: #e4f0ea; border-block: 1px solid #cdded6; padding: 14px 24px; display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 16px; }
        h1 { font-size: 1.25rem; }
        .details { padding: 20px 24px 24px; }
        dl { margin: 0; }
        dt { font-size: .87em; font-weight: 600; }
        dd { margin: 0; overflow-wrap: anywhere; font-weight: 600; }
        .student { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 8px; margin-bottom: 20px; }
        .student div { border: 1px solid #d9e5df; border-radius: 8px; padding: 9px 12px; }
        .fee-table { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; font-variant-numeric: tabular-nums; }
        caption { text-align: left; font-weight: 700; padding-bottom: 6px; }
        th, td { border-bottom: 1px solid #cdded6; padding: 8px; text-align: right; }
        th { background: #eef5f1; }
        th:first-child, td:first-child { text-align: left; }
        td:not(:first-child) { white-space: nowrap; }
        tr { break-inside: avoid; }
        .totals { max-width: 340px; margin: 16px 0 0 auto; border: 1px solid #cdded6; border-radius: 8px; break-inside: avoid; }
        .totals div { display: flex; justify-content: space-between; gap: 16px; padding: 8px 12px; }
        .totals div + div { border-top: 1px solid #cdded6; }
        .totals div:last-child { background: #e4f0ea; border-radius: 0 0 7px 7px; }
        .signature { border-top: 1px solid; margin-top: 42px; padding-top: 6px; max-width: 58mm; break-inside: avoid; }

        @media print {
            body { background: white; font-size: 10pt; }
            main { margin: 0; padding: 0; max-width: none; }
            .toolbar { display: none; }
            article { border: 0; }
            header, .reference, .details { padding-inline: 0; }
            header { padding-top: 0; }
            .student { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .fee-table { overflow: visible; }
            th, td { padding: 5px; }
        }
    </style>
</head>
<body>
    <main>
        <div class="toolbar">
            <button type="button" onclick="window.print()">Print or save PDF</button>
        </div>
        <article>
            <header>
                <h2>{{ $branch->name }}</h2>
                @if ($branch->branch_name && $branch->branch_name !== $branch->name)
                    <p>{{ $branch->branch_name }}</p>
                @endif
            </header>
            <div class="reference">
                <h1>Fee challan #{{ $reference }}</h1>
                <p>Billing month {{ $month }}</p>
            </div>
            <div class="details">
                <dl class="student">
                    <div><dt>Student</dt><dd>{{ trim($pupil->first_name.' '.$pupil->last_name) }}</dd></div>
                    <div><dt>Guardian</dt><dd>{{ $guardian ?: '—' }}</dd></div>
                    <div><dt>Admission number</dt><dd>{{ $pupil->admission_number ?: '—' }}</dd></div>
                    <div><dt>Class and section</dt><dd>{{ $enrollment?->grade?->title ?? '—' }} · {{ $enrollment?->section?->title ?? '—' }}</dd></div>
                    <div><dt>Print date</dt><dd>{{ $printDate }}</dd></div>
                </dl>
                @php($hasDueDates = $rows->contains(fn ($row) => $row['due'] !== null))
                <div class="fee-table">
                    <table>
                        <caption>Fee breakdown</caption>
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
                    </table>
                </div>
                <dl class="totals" aria-label="Challan totals">
                    <div><dt>Total net</dt><dd>{{ $format($rows->sum('net')) }}</dd></div>
                    @if ($showPayments)
                        <div><dt>Paid</dt><dd>{{ $format($rows->sum('paid')) }}</dd></div>
                        <div><dt>Remaining</dt><dd>{{ $format($rows->sum('remaining')) }}</dd></div>
                    @endif
                </dl>
                <p class="signature">Signature and stamp</p>
            </div>
        </article>
    </main>
</body>
</html>
