<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} · {{ $branch->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font: 11pt system-ui, sans-serif; color: #172126; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #aaa; padding: 4px; text-align: left; vertical-align: top; white-space: pre-line; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p>{{ $branch->name }} · {{ $overdue['currency'] }} · As of {{ $overdue['as_of'] }}</p>
    <dl>@foreach ($labels as $label => $value)<dt>{{ $label }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
    <p>Total overdue PKR {{ $format($overdue['total_minor']) }} · {{ $overdue['student_count'] }} students</p>
    <ul>@foreach ($overdue['by_class'] as $class)<li>{{ $class['class'] }} · PKR {{ $format($class['amount_minor']) }}</li>@endforeach</ul>
    @if ($rows)
        <table>
            <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
        </table>
    @else
        <p>No overdue balances.</p>
    @endif
</body>
</html>
