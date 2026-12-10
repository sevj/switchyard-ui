<?php

declare(strict_types=1);

namespace Switchyard\Ui\Chart;

/**
 * A product's day, hour by hour, from midnight to midnight in the time zone of `$now`: how many things happened in
 * each hour, how many of them failed and, for what runs on a schedule, how many are planned in the hours still to
 * come. Drawn by sy_pulse() on a product's home page.
 */
final readonly class DayPulse
{
    public const int HOURS = 24;

    /** @var array<int, int> */
    private array $counts;

    /** @var array<int, int> */
    private array $failed;

    /** @var array<int, int> */
    private array $planned;

    /**
     * @param array<int, int> $counts  what happened, by hour of the day (0 to 23)
     * @param array<int, int> $failed  how many of them failed, by hour; never more than the count
     * @param array<int, int> $planned what is planned, by hour; only the hours after the current one are drawn
     */
    public function __construct(
        public \DateTimeImmutable $now,
        array $counts,
        array $failed = [],
        array $planned = [],
    ) {
        $this->counts = self::clean($counts);
        $this->failed = self::clean($failed);
        $this->planned = self::clean($planned);
    }

    /**
     * From rows grouped by hour in UTC, the way a database groups a timestamp column: keys "Y-m-d H" (or any
     * prefix of a date and time PHP reads), values a count or [count, failed]. Hours outside the day of `$now`, in
     * its time zone, are left out.
     *
     * @param array<string, int|array{0: int, 1?: int}> $buckets
     */
    public static function fromUtcHours(\DateTimeImmutable $now, array $buckets): self
    {
        $utc = new \DateTimeZone('UTC');
        $day = $now->format('Y-m-d');
        $counts = [];
        $failed = [];

        foreach ($buckets as $key => $value) {
            $at = \DateTimeImmutable::createFromFormat('!Y-m-d H', (string) $key, $utc);
            if (false === $at) {
                continue;
            }
            $local = $at->setTimezone($now->getTimezone());
            if ($local->format('Y-m-d') !== $day) {
                continue;
            }
            $hour = (int) $local->format('G');
            [$count, $failures] = \is_array($value) ? [$value[0], $value[1] ?? 0] : [$value, 0];
            $counts[$hour] = ($counts[$hour] ?? 0) + $count;
            $failed[$hour] = ($failed[$hour] ?? 0) + $failures;
        }

        return new self($now, $counts, $failed);
    }

    /** Midnight of the day of `$now`, in its time zone: where a product starts reading the day. */
    public static function startOfDay(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->setTime(0, 0);
    }

    /**
     * @param array<int, int> $planned what is planned, by hour of the day
     */
    public function withPlanned(array $planned): self
    {
        return new self($this->now, $this->counts, $this->failed, $planned);
    }

    public function nowHour(): int
    {
        return (int) $this->now->format('G');
    }

    /**
     * Every hour of the day, the past and current ones with what happened, the later ones with what is planned.
     *
     * @return list<array{hour: int, count: int, failed: int, planned: int, now: bool, later: bool}>
     */
    public function hours(): array
    {
        $nowHour = $this->nowHour();
        $hours = [];
        for ($hour = 0; $hour < self::HOURS; ++$hour) {
            $later = $hour > $nowHour;
            $count = $later ? 0 : $this->counts[$hour] ?? 0;
            $hours[] = [
                'hour' => $hour,
                'count' => $count,
                'failed' => $later ? 0 : min($this->failed[$hour] ?? 0, $count),
                'planned' => $later ? $this->planned[$hour] ?? 0 : 0,
                'now' => $hour === $nowHour,
                'later' => $later,
            ];
        }

        return $hours;
    }

    /** The tallest bar, at least 1: the scale of the drawing. */
    public function max(): int
    {
        $max = 1;
        foreach ($this->hours() as $hour) {
            $max = max($max, $hour['count'], $hour['planned']);
        }

        return $max;
    }

    /** What happened since midnight. */
    public function total(): int
    {
        return array_sum(array_column($this->hours(), 'count'));
    }

    /** What failed since midnight. */
    public function failures(): int
    {
        return array_sum(array_column($this->hours(), 'failed'));
    }

    /** What is planned from the next hour to midnight. */
    public function plannedLater(): int
    {
        return array_sum(array_column($this->hours(), 'planned'));
    }

    /**
     * The busiest hour so far, the earliest on a tie; null on a day where nothing happened.
     *
     * @return ?array{hour: int, count: int}
     */
    public function peak(): ?array
    {
        $peak = null;
        foreach ($this->hours() as $hour) {
            if ($hour['count'] > 0 && (null === $peak || $hour['count'] > $peak['count'])) {
                $peak = ['hour' => $hour['hour'], 'count' => $hour['count']];
            }
        }

        return $peak;
    }

    /**
     * @param array<int, int> $values
     *
     * @return array<int, int>
     */
    private static function clean(array $values): array
    {
        $clean = [];
        foreach ($values as $hour => $value) {
            if ($hour >= 0 && $hour < self::HOURS) {
                $clean[$hour] = max(0, $value);
            }
        }

        return $clean;
    }
}
