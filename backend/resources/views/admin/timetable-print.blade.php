<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Timetable · {{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { margin: 1rem; font: 14px system-ui, sans-serif; color: #17222e; }
        h1 { margin: 0 0 .25rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: .5rem; border: 1px solid #aab5bf; text-align: left; vertical-align: top; }
        thead, .break { background: #edf0f4; print-color-adjust: exact; }
        tr { break-inside: avoid; }
        small { display: block; }
        .slot + .slot { margin-top: .35rem; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body>
<h1>{{ $branch->name }}</h1>
<p>{{ $session }} · {{ $title }} · Printed {{ today()->format('j F Y') }}</p>
<table aria-label="Weekly timetable">
    <thead><tr><th scope="col">Period</th>
        @foreach($grid['school_days'] as $day)<th scope="col">{{ $weekdays[$day] }}</th>@endforeach
    </tr></thead>
    <tbody>
    @foreach($grid['periods'] as $period)
        <tr @class(['break' => $period['is_break']])>
            <th scope="row">{{ $period['name'] }}<small>{{ $period['starts_at'] }}–{{ $period['ends_at'] }}</small></th>
            @if($period['is_break'])
                <td colspan="{{ count($grid['school_days']) }}">Break</td>
            @else
                @foreach($grid['school_days'] as $day)
                    <td>
                        @foreach($cells->get($day.':'.$period['id'], []) as $slot)
                            <div class="slot"><strong>{{ $slot['subject_title'] }}</strong>
                                <small>{{ $teacher ? $slot['class_title'] : ($slot['teacher']['name'] ?? 'No teacher assigned') }}</small>
                                @if($slot['conflict'])<small>Teacher conflict</small>@endif
                            </div>
                        @endforeach
                    </td>
                @endforeach
            @endif
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
