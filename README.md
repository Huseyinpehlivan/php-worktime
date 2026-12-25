# php-worktime

[![MIT License](https://img.shields.io/badge/license-MIT-0F766E?style=flat-square)](LICENSE)
[![PHP tests](https://github.com/Huseyinpehlivan/php-worktime/actions/workflows/tests.yml/badge.svg)](https://github.com/Huseyinpehlivan/php-worktime/actions/workflows/tests.yml)

A small dependency-free PHP toolkit for clock intervals, overnight shifts, overlap detection and union duration. It represents time as integer minutes with explicit day offsets, so calculations are deterministic and straightforward to test.

**Requirements:** PHP 8.2 or newer. No runtime dependencies.

## Quick start

Clone the repository and include the class.

```bash
git clone https://github.com/Huseyinpehlivan/php-worktime.git
cd php-worktime
php test.php
```

```php
<?php
require __DIR__ . '/WorkTime.php';

use PehlivanCore\WorkTime\WorkTime;

$night = WorkTime::interval('20:00', '08:00');
$nextMorning = WorkTime::interval('06:00', '10:00', 1);

echo WorkTime::duration($night);                   // 720
echo WorkTime::overlap($night, $nextMorning);      // 120
echo WorkTime::total([$night, $nextMorning]);      // 840
```

Composer users can run `composer install` in the checkout and load `vendor/autoload.php`. Package metadata is included; a public registry release is not yet available.

## API

| Method | Return value |
| --- | --- |
| `interval(start, end, day = 0)` | Array with absolute `start` and `end` minutes |
| `duration(interval)` | Interval length in minutes |
| `overlap(a, b)` | Shared minutes, or zero when disjoint |
| `total(intervals)` | Union duration, counting shared minutes only once |

### Clock semantics

- Both clock strings use `HH:MM`.
- An end earlier than the start rolls into the next day.
- Equal clock values have zero duration; use `00:00–24:00` for a full day.
- `24:00` is allowed only as an end.
- A day offset of 1 puts an interval on the day after day zero.
- Intervals are half-open. A shift ending at 16:00 and another starting at 16:00 have zero overlap.
- Inputs with invalid clocks or negative day offsets are rejected.

The library deliberately handles clock arithmetic only. It does not determine legal working time, statutory breaks, holidays, time zones or daylight-saving transitions. Applications should handle them separately according to their own requirements.

## Tests

```bash
php -l WorkTime.php
php -l test.php
php test.php
```

The test suite covers daytime and overnight intervals, boundary values, invalid inputs, duplicate and intersecting intervals, plus 100 deterministic comparisons against a minute-by-minute reference implementation.

GitHub Actions runs the suite against PHP 8.2, 8.3 and 8.4.

## Turkish / Türkçe

PHP ile çalışma sürelerini dakikaya dönüştürmek, gece yarısını aşan saat aralıklarını hesaplamak ve çakışan aralıkları yalnızca bir kez saymak için bağımsız bir kütüphane.

Kullanım örneği:

```php
$interval = WorkTime::interval('08:00', '16:00');
echo WorkTime::duration($interval); // 480 dakika
```

Bu proje, genel amaçlı saat hesaplamasıdır. İş hukuku, kurum kuralları, özel iş süreçleri ve kişisel veriler içermez.

## Contributing

Issues and pull requests are welcome. Include a small reproducible example and add a test for any proposed calculation change. Run `php test.php` before submitting a pull request.

## License

[MIT](LICENSE) © Hüseyin Pehlivan, 2026.

Maintainer: [Huseyinpehlivan](https://github.com/Huseyinpehlivan)
