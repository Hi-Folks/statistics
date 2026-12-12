<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BootstrapConfidenceIntervalTest extends TestCase
{
    public function test_seeded_mean_against_numpy_percentiles(): void
    {
        // SciPy 1.18.1 bootstrap(method="percentile", n_resamples=0), with
        // a bootstrap distribution from PHP Randomizer/Mt19937 seed 42.
        // NumPy 2.5.5 quantile(method="linear") gives the same endpoints.
        // The fixed RNG stream is PHP's, not NumPy's.
        $result = Stat::bootstrapConfidenceInterval([1, 2, 4, 8, 16], Stat::mean(...), resamples: 100, seed: 42);
        self::assertEqualsWithDelta(6.2, $result["estimate"], 1e-14);
        self::assertEqualsWithDelta(2.685, $result["lower"], 1e-12);
        self::assertEqualsWithDelta(11.03, $result["upper"], 1e-12);
    }

    public function test_seed_reproducibility_and_nondefault_confidence(): void
    {
        $a = Stat::bootstrapConfidenceInterval([1, 2, 4, 8, 16], Stat::mean(...), 1000, 0.9, 42);
        $b = Stat::bootstrapConfidenceInterval([1, 2, 4, 8, 16], Stat::mean(...), 1000, 0.9, 42);
        self::assertSame($a, $b);
        // NumPy 2.5.5 linear quantiles on the corresponding resample statistics.
        self::assertEqualsWithDelta(2.6, $a["lower"], 1e-12);
        self::assertEqualsWithDelta(10.6, $a["upper"], 1e-12);
    }

    public function test_median_and_categorical_custom_statistic(): void
    {
        $median = Stat::bootstrapConfidenceInterval([3, 3, 3], Stat::median(...), 20, seed: 3);
        self::assertSame(["estimate" => 3.0, "lower" => 3.0, "upper" => 3.0], $median);

        $statistic = static fn(array $sample): float => (
            count(array_filter($sample, static fn($value): bool => $value === "yes")) / count($sample)
        );
        $result = Stat::bootstrapConfidenceInterval(["yes", "no", "yes"], $statistic, 50, seed: 7);
        self::assertEqualsWithDelta(2 / 3, $result["estimate"], 1e-14);
        self::assertGreaterThanOrEqual(0.0, $result["lower"]);
        self::assertLessThanOrEqual(1.0, $result["upper"]);
    }

    public function test_does_not_change_global_random_state(): void
    {
        mt_srand(1234);
        $expected = mt_rand();
        mt_srand(1234);
        Stat::bootstrapConfidenceInterval([1, 2, 3], Stat::mean(...), 10, seed: 42);
        self::assertSame($expected, mt_rand());
    }

    /** @param list<int> $data */
    #[DataProvider("invalidConfiguration")]
    public function test_invalid_configuration_throws(array $data, int $resamples, float $confidence): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::bootstrapConfidenceInterval($data, Stat::mean(...), $resamples, $confidence, 42);
    }

    /** @return array<string, array{list<int>, int, float}> */
    public static function invalidConfiguration(): array
    {
        return [
            "empty" => [[], 100, 0.95],
            "one observation" => [[1], 100, 0.95],
            "one resample" => [[1, 2], 1, 0.95],
            "negative resamples" => [[1, 2], -1, 0.95],
            "zero confidence" => [[1, 2], 100, 0.0],
            "one confidence" => [[1, 2], 100, 1.0],
            "nan confidence" => [[1, 2], 100, NAN],
            "infinite confidence" => [[1, 2], 100, INF],
        ];
    }

    #[DataProvider("invalidResults")]
    public function test_invalid_statistic_result_throws(mixed $value): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::bootstrapConfidenceInterval([1, 2], static fn(array $sample): mixed => $value, 10, seed: 1);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidResults(): array
    {
        return ["nan" => [NAN], "infinite" => [INF], "string" => ["2"], "null" => [null], "boolean" => [true]];
    }

    public function test_invalid_resample_result_throws(): void
    {
        $calls = 0;
        $statistic = static function (array $sample) use (&$calls): float {
            $calls++;

            return $calls === 1 ? 1.0 : NAN;
        };
        $this->expectException(InvalidDataInputException::class);
        Stat::bootstrapConfidenceInterval([1, 2], $statistic, 10, seed: 1);
    }
}
