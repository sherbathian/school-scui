<?php

namespace App\Services;

final class CalculateExamGrade
{
    // Values are hundredths of a percentage point, in descending order.
    public const DEFAULT_SCALE = [
        'bands' => ['A+' => 9000, 'A' => 8000, 'B' => 7000, 'C' => 6000, 'D' => 5000, 'E' => 4000, 'F' => 0],
        'pass_percent' => 4000,
    ];

    public static function subject(?string $marks, bool $absent, int $maximum, array $scale = self::DEFAULT_SCALE): array
    {
        if ($absent || $marks === null) {
            return ['state' => $absent ? 'absent' : 'not_entered', 'percentage' => null, 'grade' => null, 'passed' => $absent ? false : null];
        }

        $percentage = self::percentage(self::hundredths($marks), $maximum);

        return ['state' => 'scored', 'percentage' => self::format($percentage), 'grade' => self::band($percentage, $scale),
            'passed' => $percentage >= $scale['pass_percent']];
    }

    public static function overall(iterable $subjects, array $scale = self::DEFAULT_SCALE): array
    {
        $total = $maximum = 0;
        $incomplete = false;
        $passed = true;
        foreach ($subjects as $subject) {
            if ($subject['state'] === 'not_entered') {
                $incomplete = true;
                continue;
            }
            $maximum += $subject['max_marks'];
            if ($subject['state'] === 'absent') {
                $passed = false;
                continue;
            }
            $marks = self::hundredths($subject['marks']);
            $total += $marks;
            $passed = $passed && self::percentage($marks, $subject['max_marks']) >= $scale['pass_percent'];
        }
        $incomplete = $incomplete || $maximum === 0;
        $percentage = $incomplete ? null : self::percentage($total, $maximum);

        return [
            'total_marks' => self::format($total), 'total_maximum' => $maximum,
            'percentage' => $percentage === null ? null : self::format($percentage),
            'grade' => $percentage === null ? null : self::band($percentage, $scale),
            'result' => $incomplete ? 'incomplete' : ($passed ? 'pass' : 'fail'),
            'provisional' => $incomplete,
        ];
    }

    public static function legend(array $scale = self::DEFAULT_SCALE): array
    {
        return ['bands' => array_map(self::format(...), $scale['bands']), 'pass_percent' => self::format($scale['pass_percent'])];
    }

    private static function percentage(int $marks, int $maximum): int
    {
        return intdiv($marks * 100 + intdiv($maximum, 2), $maximum);
    }

    private static function hundredths(string $marks): int
    {
        [$whole, $fraction] = array_pad(explode('.', $marks, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private static function format(int $hundredths): string
    {
        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    private static function band(int $percentage, array $scale): ?string
    {
        foreach ($scale['bands'] as $grade => $minimum) {
            if ($percentage >= $minimum) {
                return $grade;
            }
        }

        return null;
    }
}
