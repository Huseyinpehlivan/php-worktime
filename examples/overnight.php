<?php
declare(strict_types=1);

use PehlivanCore\WorkTime\WorkTime;

require __DIR__ . '/../vendor/autoload.php';

$night = WorkTime::interval('20:00', '08:00');
$morning = WorkTime::interval('06:00', '10:00', 1);
$handover = WorkTime::interval('10:00', '11:00', 1);

printf("Night shift: %d min\n", WorkTime::duration($night));
printf("Morning overlap: %d min\n", WorkTime::overlap($night, $morning));
printf("Handover overlap: %d min\n", WorkTime::overlap($morning, $handover));
printf("Total covered: %d min\n", WorkTime::total([$night, $morning, $handover]));
