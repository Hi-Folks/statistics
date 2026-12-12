<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\KaplanMeier;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class KaplanMeierTest extends TestCase
{
    public function test_gehan_treated_group_against_scipy(): void
    {
        // Gehan (1965) treated group, as reproduced by Cox (1972), Table 1.
        // Survival reference: scipy 1.18.1 scipy.stats.ecdf(CensoredData(...)).sf.
        $durations = [6, 6, 6, 6, 7, 9, 10, 10, 11, 13, 16, 17, 19, 20, 22, 23, 25, 32, 32, 34, 35];
        $events = [
            false,
            true,
            true,
            true,
            true,
            false,
            false,
            true,
            false,
            true,
            true,
            false,
            false,
            false,
            true,
            true,
            false,
            false,
            false,
            false,
            false,
        ];
        $expected = [
            [6,  21, 3, 1, 0.8571428571428571],
            [7,  17, 1, 0, 0.8067226890756302],
            [9,  16, 0, 1, 0.8067226890756302],
            [10, 15, 1, 1, 0.7529411764705881],
            [11, 13, 0, 1, 0.7529411764705881],
            [13, 12, 1, 0, 0.6901960784313724],
            [16, 11, 1, 0, 0.6274509803921567],
            [17, 10, 0, 1, 0.6274509803921567],
            [19, 9,  0, 1, 0.6274509803921567],
            [20, 8,  0, 1, 0.6274509803921567],
            [22, 7,  1, 0, 0.53781512605042],
            [23, 6,  1, 0, 0.4481792717086834],
            [25, 5,  0, 1, 0.4481792717086834],
            [32, 4,  0, 2, 0.4481792717086834],
            [34, 2,  0, 1, 0.4481792717086834],
            [35, 1,  0, 1, 0.4481792717086834],
        ];
        $estimate = new KaplanMeier($durations, $events);
        $table = $estimate->survivalTable();
        self::assertCount(count($expected), $table);
        foreach ($expected as $index => [$time, $atRisk, $eventCount, $censored, $survival]) {
            self::assertSame($time, $table[$index]["time"]);
            self::assertSame($atRisk, $table[$index]["atRisk"]);
            self::assertSame($eventCount, $table[$index]["events"]);
            self::assertSame($censored, $table[$index]["censored"]);
            self::assertEqualsWithDelta($survival, $table[$index]["survival"], 1e-14);
        }
        self::assertSame(23, $estimate->median());
    }

    public function test_unsorted_tied_and_zero_times(): void
    {
        $estimate = new KaplanMeier([2, 0, 2.0, 1], [false, true, true, false]);
        self::assertSame(
            [
                ["time" => 0, "atRisk" => 4, "events" => 1, "censored" => 0, "survival" => 0.75],
                ["time" => 1, "atRisk" => 3, "events" => 0, "censored" => 1, "survival" => 0.75],
                ["time" => 2, "atRisk" => 2, "events" => 1, "censored" => 1, "survival" => 0.375],
            ],
            $estimate->survivalTable(),
        );
        self::assertEquals(2, $estimate->median());
    }

    public function test_all_censored_and_median_not_reached(): void
    {
        $estimate = new KaplanMeier([1, 2, 3], [false, false, false]);
        self::assertNull($estimate->median());
        self::assertSame(1.0, $estimate->survivalTable()[2]["survival"]);
        self::assertNull((new KaplanMeier([1, 2, 3], [true, false, false]))->median());
    }

    public function test_median_when_survival_is_exactly_one_half(): void
    {
        self::assertSame(0, (new KaplanMeier([0, 1], [true, true]))->median());
        self::assertSame(0.0, (new KaplanMeier([0.0], [true]))->survivalTable()[0]["survival"]);
    }

    public function test_static_method_returns_the_same_table_and_median(): void
    {
        $durations = [1, 2, 2, 3];
        $events = [true, true, false, false];
        $estimate = new KaplanMeier($durations, $events);
        self::assertSame(
            [
                "table" => $estimate->survivalTable(),
                "median" => $estimate->median(),
            ],
            Stat::kaplanMeier($durations, $events),
        );
        self::assertNull(Stat::kaplanMeier([1], [false])["median"]);
    }

    public function test_static_method_rejects_invalid_input(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::kaplanMeier([], []);
    }

    /**
     * @param array<mixed> $durations
     * @param array<mixed> $events
     */
    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(array $durations, array $events): void
    {
        $this->expectException(InvalidDataInputException::class);
        new KaplanMeier($durations, $events);
    }

    /** @return array<string, array{array<mixed>, array<mixed>}> */
    public static function invalidInputs(): array
    {
        return [
            "empty" => [[], []],
            "mismatched lengths" => [[1, 2], [true]],
            "non-list durations" => [[1 => 1], [true]],
            "non-list events" => [[1], [1 => true]],
            "negative duration" => [[-1], [true]],
            "nan duration" => [[NAN], [true]],
            "infinite duration" => [[INF], [true]],
            "string duration" => [["1"], [true]],
            "boolean duration" => [[true], [true]],
            "integer indicator" => [[1], [1]],
            "string indicator" => [[1], ["false"]],
        ];
    }
}
