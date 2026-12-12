<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\StudentT;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StudentTLargeDegreesOfFreedomTest extends TestCase
{
    #[DataProvider("referenceQuantiles")]
    public function test_large_degree_quantiles_against_scipy(float $degreesOfFreedom, float $p, float $expected): void
    {
        $actual = (new StudentT($degreesOfFreedom))->invCdf($p);
        self::assertEqualsWithDelta($expected, $actual, max(1e-12, abs($expected) * 1e-8));
    }

    /** @return array<string, array{float, float, float}> */
    public static function referenceQuantiles(): array
    {
        // SciPy 1.18.1 scipy.stats.t.ppf(p, df).
        return [
            "just above the former limit" => [1000000.1, 0.975, 1.9599663568138692],
            "one above the former limit" => [1000001.0, 0.975, 1.9599663568117345],
            "extreme lower tail" => [1000001.0, 1e-250, -33.809250180683144],
            "ten million" => [1e7, 0.025, -1.9599642217672053],
            "ten billion lower tail" => [1e10, 1e-12, -7.034483834179348],
            "very large degrees of freedom" => [1e20, 0.975, 1.9599639845400538],
            "very large upper tail" => [1e100, 0.999999999, 5.9978070196016375],
        ];
    }

    public function test_rounding_and_median_with_large_degrees_of_freedom(): void
    {
        $distribution = new StudentT(2000000);
        self::assertSame(0.0, $distribution->invCdf(0.5));
        self::assertSame(1.96, $distribution->invCdfRounded(0.975, 2));
    }
}
