<?php

declare(strict_types=1);

namespace Switchyard\Ui\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Switchyard\Ui\Chart\DayPulse;

final class DayPulseTest extends TestCase
{
    #[Test]
    public function itReadsUtcHoursIntoTheLocalDay(): void
    {
        $now = new \DateTimeImmutable('2026-12-06 14:20', new \DateTimeZone('Europe/Paris'));

        $pulse = DayPulse::fromUtcHours($now, [
            '2026-12-05 22' => 4,           // 23:00 the day before in Paris
            '2026-12-05 23' => [10, 1],     // 00:00 in Paris
            '2026-12-06 08' => [148, 3],    // 09:00
            '2026-12-06 13' => 20,          // 14:00, the current hour
            'not a date' => 99,
        ]);

        $hours = $pulse->hours();
        self::assertCount(24, $hours);
        self::assertSame(['hour' => 0, 'count' => 10, 'failed' => 1, 'planned' => 0, 'now' => false, 'later' => false], $hours[0]);
        self::assertSame(148, $hours[9]['count']);
        self::assertTrue($hours[14]['now']);
        self::assertSame(178, $pulse->total());
        self::assertSame(4, $pulse->failures());
        self::assertSame(['hour' => 9, 'count' => 148], $pulse->peak());
        self::assertSame(148, $pulse->max());
    }

    #[Test]
    public function itDrawsOnlyWhatIsPlannedAfterTheCurrentHour(): void
    {
        $now = new \DateTimeImmutable('2026-12-06 14:20');

        $pulse = new DayPulse($now, [3 => 5, 20 => 7], [3 => 9])->withPlanned([2 => 4, 14 => 4, 15 => 6, 23 => 300]);

        $hours = $pulse->hours();
        self::assertSame(5, $hours[3]['failed'], 'never more failures than things done');
        self::assertSame(0, $hours[2]['planned']);
        self::assertSame(0, $hours[14]['planned']);
        self::assertSame(0, $hours[20]['count'], 'nothing happens in an hour still to come');
        self::assertTrue($hours[15]['later']);
        self::assertSame(306, $pulse->plannedLater());
        self::assertSame(300, $pulse->max());
    }

    #[Test]
    public function aQuietDayHasNoPeakAndAScaleOfOne(): void
    {
        $pulse = new DayPulse(new \DateTimeImmutable('2026-12-06 03:00'), []);

        self::assertNull($pulse->peak());
        self::assertSame(1, $pulse->max());
        self::assertSame('2026-12-06 00:00:00', DayPulse::startOfDay($pulse->now)->format('Y-m-d H:i:s'));
    }
}
