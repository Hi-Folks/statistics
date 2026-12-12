<?php

declare(strict_types=1);

namespace HiFolks\Statistics;

use HiFolks\Statistics\Exception\InvalidDataInputException;

/** Kaplan–Meier estimator for independent, right-censored observations. */
class KaplanMeier
{
    /** @var list<array{time: int|float, atRisk: int, events: int, censored: int, survival: float}> */
    private array $table = [];

    /**
     * @param array<mixed> $durations A list of nonnegative finite observation times.
     * @param array<mixed> $events A list of booleans: true for an event, false when right-censored.
     * @throws InvalidDataInputException If inputs are empty, mismatched, or invalid.
     */
    public function __construct(array $durations, array $events)
    {
        if (
            $durations === []
            || !array_is_list($durations)
            || !array_is_list($events)
            || count($durations) !== count($events)
        ) {
            throw new InvalidDataInputException("Durations and events must be nonempty lists of equal length.");
        }

        $observations = [];
        foreach ($durations as $index => $duration) {
            if (!is_int($duration) && !is_float($duration) || !is_finite($duration) || $duration < 0) {
                throw new InvalidDataInputException("Durations must be finite nonnegative numbers.");
            }
            if (!is_bool($events[$index])) {
                throw new InvalidDataInputException("Event indicators must be booleans.");
            }
            $observations[] = ["time" => $duration, "event" => $events[$index]];
        }

        usort($observations, static fn(array $a, array $b): int => $a["time"] <=> $b["time"]);
        $remaining = count($observations);
        $survival = 1.0;
        $index = 0;
        while ($index < count($observations)) {
            $time = $observations[$index]["time"];
            $eventCount = 0;
            $censoredCount = 0;
            while ($index < count($observations) && $observations[$index]["time"] == $time) {
                if ($observations[$index]["event"]) {
                    $eventCount++;
                } else {
                    $censoredCount++;
                }
                $index++;
            }

            // Subjects censored at this time remain at risk for events at this time.
            $survival *= 1.0 - ($eventCount / $remaining);
            $this->table[] = [
                "time" => $time,
                "atRisk" => $remaining,
                "events" => $eventCount,
                "censored" => $censoredCount,
                "survival" => $survival,
            ];
            $remaining -= $eventCount + $censoredCount;
        }
    }

    /**
     * One row for every distinct event or censoring time, in ascending order.
     *
     * @return list<array{time: int|float, atRisk: int, events: int, censored: int, survival: float}>
     */
    public function survivalTable(): array
    {
        return $this->table;
    }

    /** Return the first time survival is at most 0.5, or null if not reached. */
    public function median(): int|float|null
    {
        foreach ($this->table as $row) {
            if ($row["survival"] <= 0.5) {
                return $row["time"];
            }
        }

        return null;
    }
}
