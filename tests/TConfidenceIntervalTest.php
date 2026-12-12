<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TConfidenceIntervalTest extends TestCase
{
    /** @param list<int|float> $data */
    #[DataProvider("referenceExamples")]
    public function test_matches_scipy(array $data, float $confidence, float $lower, float $upper): void
    {
        $result = Stat::tConfidenceInterval($data, $confidence);
        self::assertEqualsWithDelta($lower, $result[0], max(1e-9, abs($lower) * 1e-9));
        self::assertEqualsWithDelta($upper, $result[1], max(1e-9, abs($upper) * 1e-9));
    }

    /** @return array<string, array{list<int>, float, float, float}> */
    public static function referenceExamples(): array
    {
        // SciPy 1.18.1 scipy.stats.t.interval and t.isf, with sample SEM.
        return [
            "95 percent" => [[2, 4, 4, 4, 5, 5, 7, 9], 0.95, 3.21251208176379, 6.787487918236209],
            "two observations" => [[1, 2], 0.95, -4.853102368087347, 7.853102368087347],
            "90 percent" => [[10, 12, 16, 20, 22], 0.9, 11.13864136830756, 20.861358631692436],
            "extreme tail with one degree of freedom" => [[1, 2], 0.999999998, -159154937.25823054, 159154940.25823054],
        ];
    }

    public function test_rounding_constant_values_and_instance_wrapper(): void
    {
        $data = [2, 4, 4, 4, 5, 5, 7, 9];
        self::assertSame([3.21, 6.79], Stat::tConfidenceInterval($data, round: 2));
        self::assertSame([3.0, 3.0], Stat::tConfidenceInterval([3, 3, 3]));
        self::assertSame(
            Stat::tConfidenceInterval($data, 0.9, 3),
            (new Statistics($data))->tConfidenceInterval(0.9, 3),
        );
        self::assertNotSame(Stat::confidenceInterval($data), Stat::tConfidenceInterval($data));
    }

    public function test_low_confidence_does_not_collapse_from_subtraction(): void
    {
        // For one degree of freedom, the two-sided critical value is tan(pi*c/2).
        $confidence = 1e-9;
        $margin = tan((M_PI * $confidence) / 2.0) / 2.0;
        [$lower, $upper] = Stat::tConfidenceInterval([1, 2], $confidence);
        self::assertLessThan(1.5, $lower);
        self::assertGreaterThan(1.5, $upper);
        self::assertEqualsWithDelta(1.5 - $margin, $lower, 1e-15);
        self::assertEqualsWithDelta(1.5 + $margin, $upper, 1e-15);
    }

    /** @param array<mixed> $data */
    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(array $data, float $confidence): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::tConfidenceInterval($data, $confidence);
    }

    /** @return array<string, array{array<mixed>, float}> */
    public static function invalidInputs(): array
    {
        return [
            "empty" => [[], 0.95],
            "one observation" => [[1], 0.95],
            "string" => [[1, "2"], 0.95],
            "boolean" => [[1, true], 0.95],
            "nan observation" => [[1, NAN], 0.95],
            "infinite observation" => [[1, INF], 0.95],
            "zero confidence" => [[1, 2], 0.0],
            "one confidence" => [[1, 2], 1.0],
            "nan confidence" => [[1, 2], NAN],
            "infinite confidence" => [[1, 2], INF],
            "confidence below supported range" => [[1, 2], 1e-13],
            "confidence above supported range" => [[1, 2], 1.0 - 1e-13],
            "non-finite sample mean" => [[PHP_FLOAT_MAX, PHP_FLOAT_MAX], 0.95],
            "variation underflows" => [[0, 1e-300], 0.95],
        ];
    }
}
