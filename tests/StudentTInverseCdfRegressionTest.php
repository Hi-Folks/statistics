<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\StudentT;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StudentTInverseCdfRegressionTest extends TestCase
{
    #[DataProvider("referenceQuantiles")]
    public function test_quantile_against_scipy(float $degreesOfFreedom, float $probability, float $expected): void
    {
        $actual = (new StudentT($degreesOfFreedom))->invCdf($probability);
        self::assertEqualsWithDelta($expected, $actual, max(1e-12, abs($expected) * 1e-8));
    }

    /** @return array<string, array{float, float, float}> */
    public static function referenceQuantiles(): array
    {
        // scipy 1.18.1 scipy.stats.t.ppf(p, df).
        return [
            "fractional df lower tail" => [0.5, 0.001, -102849.11563017554],
            "fractional df upper" => [0.5, 0.975, 164.55767348048818],
            "cauchy lower extreme" => [1.0, 1e-12, -318309886183.7907],
            "cauchy upper extreme" => [1.0, 0.999999999, 318309895.1862093],
            "two df lower extreme" => [2.0, 1e-9, -22360.679741456875],
            "seven df lower" => [7.0, 0.025, -2.3646242515927844],
            "thirty df upper" => [30.0, 0.975, 2.0422724563012378],
            "large df" => [1000.0, 0.999, 3.098402163912923],
            "very large df" => [100000.0, 0.975, 1.9599877075346093],
        ];
    }

    public function test_extreme_representable_cauchy_quantile(): void
    {
        // For df=1, F^-1(p) approaches -1/(pi*p) as p approaches zero.
        $expected = -1.0 / (M_PI * 1e-200);
        self::assertEqualsWithDelta($expected, (new StudentT(1))->invCdf(1e-200), abs($expected) * 1e-12);
    }

    public function test_unrepresentable_quantile_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        (new StudentT(1))->invCdf(5e-324);
    }

    public function test_degrees_of_freedom_above_former_limit(): void
    {
        // SciPy 1.18.1 scipy.stats.t.ppf(0.975, 1000001).
        self::assertEqualsWithDelta(1.9599663568117345, (new StudentT(1000001))->invCdf(0.975), 1e-8);
    }

    #[DataProvider("invalidProbabilities")]
    public function test_nonfinite_probabilities_are_rejected(float $probability): void
    {
        $this->expectException(InvalidDataInputException::class);
        (new StudentT(5))->invCdf($probability);
    }

    /** @return array<string, array{float}> */
    public static function invalidProbabilities(): array
    {
        return ["nan" => [NAN], "positive infinity" => [INF], "negative infinity" => [-INF]];
    }
}
