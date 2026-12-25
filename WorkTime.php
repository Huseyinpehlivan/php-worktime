<?php
declare(strict_types=1);

namespace PehlivanCore\WorkTime;

use InvalidArgumentException;

/**
 * Clock-time arithmetic with explicit day offsets.
 *
 * An interval is half-open: [start, end). Values are integer minutes
 * since an arbitrary day zero. This class does not apply employment law,
 * calendars, time zones or daylight-saving-time adjustments.
 */
final class WorkTime
{
    private const DAY = 1440;

    /**
     * Convert a clock interval to absolute minutes.
     * An earlier end rolls into the next day; equal clocks mean zero minutes.
     * 24:00 is valid only as an end time.
     *
     * @return array{start:int,end:int}
     */
    public static function interval(string $start, string $end, int $day = 0): array
    {
        if ($day < 0 || $day > intdiv(PHP_INT_MAX - 2 * self::DAY, self::DAY)) {
            throw new InvalidArgumentException('Day offset is out of range.');
        }

        $from = self::clock($start, false);
        $to = self::clock($end, true);
        if ($to < $from) {
            $to += self::DAY;
        }
        $base = $day * self::DAY;
        return ['start' => $base + $from, 'end' => $base + $to];
    }

    /** @param array{start:int,end:int} $interval */
    public static function duration(array $interval): int
    {
        self::validate($interval);
        return $interval['end'] - $interval['start'];
    }

    /**
     * Touching intervals have zero overlapping minutes.
     * @param array{start:int,end:int} $a
     * @param array{start:int,end:int} $b
     */
    public static function overlap(array $a, array $b): int
    {
        self::validate($a);
        self::validate($b);
        return max(0, min($a['end'], $b['end']) - max($a['start'], $b['start']));
    }

    /**
     * Total covered minutes across any overlapping or touching intervals.
     * Input order does not affect the result.
     *
     * @param list<array{start:int,end:int}> $intervals
     */
    public static function total(array $intervals): int
    {
        foreach ($intervals as $item) {
            self::validate($item);
        }
        if ($intervals === []) {
            return 0;
        }

        usort($intervals, static fn(array $a, array $b): int =>
            $a['start'] <=> $b['start'] ?: $a['end'] <=> $b['end']);

        $start = $intervals[0]['start'];
        $end = $intervals[0]['end'];
        $total = 0;
        foreach (array_slice($intervals, 1) as $next) {
            if ($next['start'] <= $end) {
                $end = max($end, $next['end']);
                continue;
            }
            $total += $end - $start;
            $start = $next['start'];
            $end = $next['end'];
        }
        return $total + ($end - $start);
    }

    private static function clock(string $value, bool $allowMidnightEnd): int
    {
        if ($value === '24:00' && $allowMidnightEnd) {
            return self::DAY;
        }
        if (!preg_match('/\A(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $value)) {
            throw new InvalidArgumentException('Use HH:MM; 24:00 is allowed only as an end.');
        }
        return (int) substr($value, 0, 2) * 60 + (int) substr($value, 3, 2);
    }

    private static function validate(array $item): void
    {
        $start = $item['start'] ?? null;
        $end = $item['end'] ?? null;
        if (!is_int($start) || !is_int($end) || $start < 0 || $end < $start) {
            throw new InvalidArgumentException('Invalid interval: expected nonnegative start <= end.');
        }
    }
}
