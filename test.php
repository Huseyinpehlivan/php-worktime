<?php
declare(strict_types=1);

require __DIR__ . '/WorkTime.php';

use PehlivanCore\WorkTime\WorkTime as W;

$count = 0;
function expect(int $actual, int $expected, string $label): void
{
    global $count;
    if ($actual !== $expected) {
        throw new RuntimeException("$label: expected $expected, got $actual");
    }
    ++$count;
}

expect(W::duration(W::interval('08:00', '16:00')), 480, 'day shift');
expect(W::duration(W::interval('20:00', '08:00')), 720, 'overnight');
expect(W::duration(W::interval('16:00', '24:00')), 480, 'end of day');
expect(W::duration(W::interval('08:00', '08:00')), 0, 'equal clocks');
expect(W::duration(W::interval('00:00', '24:00')), 1440, 'explicit full day');
expect(W::overlap(W::interval('08:00', '12:00'), W::interval('12:00', '16:00')), 0, 'touching');
expect(W::overlap(W::interval('20:00', '08:00'), W::interval('06:00', '10:00', 1)), 120, 'next day overlap');
expect(W::overlap(W::interval('08:00', '12:00'), W::interval('13:00', '14:00')), 0, 'disjoint');
expect(W::total([]), 0, 'empty');
expect(W::total([['start' => 0, 'end' => 10], ['start' => PHP_INT_MAX - 5, 'end' => PHP_INT_MAX]]), 15, 'integer limit');
expect(W::total([W::interval('08:00', '12:00'), W::interval('10:00', '16:00')]), 480, 'merged');
expect(W::total([W::interval('13:00', '15:00'), W::interval('08:00', '10:00')]), 240, 'unordered disjoint');
expect(W::total([W::interval('08:00', '12:00'), W::interval('08:00', '12:00')]), 240, 'duplicate');
expect(W::total([W::interval('20:00', '08:00'), W::interval('06:00', '10:00', 1)]), 840, 'overnight union');

foreach ([['24:00', '08:00'], ['08:00', '24:01'], ['8:00', '16:00'], ['08:00', '12:60']] as [$start, $end]) {
    try {
        W::interval($start, $end);
        throw new RuntimeException('Expected invalid clock rejection');
    } catch (InvalidArgumentException) {
        ++$count;
    }
}

try {
    W::interval('08:00', '16:00', -1);
    throw new RuntimeException('Expected negative day rejection');
} catch (InvalidArgumentException) {
    ++$count;
}

try {
    W::total([['start' => 10, 'end' => 5]]);
    throw new RuntimeException('Expected invalid interval rejection');
} catch (InvalidArgumentException) {
    ++$count;
}

$lastMinute = W::interval('23:59', '24:00');
$firstMinute = W::interval('00:00', '00:01', 1);
$acrossMidnight = W::interval('23:59', '00:01');
expect(W::duration(W::interval('23:59', '00:00')), 1, 'implicit midnight');
expect(W::overlap($lastMinute, $firstMinute), 0, 'touching at midnight');
expect(W::total([$firstMinute, $lastMinute]), 2, 'adjacent minutes across days');
expect(W::overlap($acrossMidnight, $firstMinute), 1, 'one minute after midnight');
expect(W::overlap($acrossMidnight, W::interval('00:00', '00:01')), 0, 'wrong day');
expect(W::total([$firstMinute, $acrossMidnight, $lastMinute]), 2, 'midnight containment');
expect(W::total([W::interval('10:00', '11:00', 1), W::interval('20:00', '08:00'),
    W::interval('06:00', '10:00', 1)]), 900, 'overnight example in reverse start order');

try {
    W::interval('23:59', '00:01', PHP_INT_MAX);
    throw new RuntimeException('Expected overflowing day rejection');
} catch (InvalidArgumentException) {
    ++$count;
}

// Deterministic reference check: covered minutes count exactly once.
mt_srand(125);
for ($case = 0; $case < 100; ++$case) {
    $intervals = [];
    $covered = [];
    for ($i = 0; $i < 8; ++$i) {
        $start = mt_rand(0, 120);
        $end = $start + mt_rand(0, 35);
        $intervals[] = ['start' => $start, 'end' => $end];
        for ($minute = $start; $minute < $end; ++$minute) {
            $covered[$minute] = true;
        }
    }
    expect(W::total($intervals), count($covered), 'reference union ' . $case);
}

echo "Passed $count checks.\n";
