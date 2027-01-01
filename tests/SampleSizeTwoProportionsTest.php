<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SampleSizeTwoProportionsTest extends TestCase
{
    #[DataProvider("referenceExamples")]
    public function test_sample_sizes_match_statsmodels(
        float $a,
        float $b,
        float $alpha,
        float $power,
        Alternative $alternative,
        int $expected,
    ): void {
        self::assertSame($expected, Stat::sampleSizeTwoProportions($a, $b, $alpha, $power, $alternative));
    }

    /** @return array<string, array{float, float, float, float, Alternative, int}> */
    public static function referenceExamples(): array
    {
        // statsmodels 0.15.0 power_proportions_2indep, ratio=1; SciPy 1.18.1
        // brentq solves the requested power, then the result is rounded up.
        return [
            "article 20 versus 30 percent" => [0.20, 0.30, 0.05, 0.8, Alternative::TwoSided, 294],
            "article 20 versus 25 percent" => [0.20, 0.25, 0.05, 0.8, Alternative::TwoSided, 1094],
            "30 versus 45 percent" => [0.30, 0.45, 0.05, 0.8, Alternative::TwoSided, 163],
            "13 versus 15 percent" => [0.13, 0.15, 0.05, 0.8, Alternative::TwoSided, 4724],
            "greater" => [0.45, 0.30, 0.05, 0.8, Alternative::Greater, 128],
            "less" => [0.30, 0.45, 0.05, 0.8, Alternative::Less, 128],
            "99 percent and 90 percent power" => [0.30, 0.45, 0.01, 0.9, Alternative::TwoSided, 308],
            "50 versus 40 percent" => [0.5, 0.4, 0.05, 0.8, Alternative::TwoSided, 388],
            "10 versus 20 percent" => [0.1, 0.2, 0.05, 0.8, Alternative::TwoSided, 199],
        ];
    }

    public function test_two_sided_is_symmetric(): void
    {
        self::assertSame(Stat::sampleSizeTwoProportions(0.3, 0.45), Stat::sampleSizeTwoProportions(0.45, 0.3));
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_parameters_throw(
        float $a,
        float $b,
        float $alpha,
        float $power,
        Alternative $alternative,
    ): void {
        $this->expectException(InvalidDataInputException::class);
        Stat::sampleSizeTwoProportions($a, $b, $alpha, $power, $alternative);
    }

    /** @return array<string, array{float, float, float, float, Alternative}> */
    public static function invalidInputs(): array
    {
        return [
            "equal proportions" => [0.5, 0.5, 0.05, 0.8, Alternative::TwoSided],
            "zero proportion" => [0.0, 0.5, 0.05, 0.8, Alternative::TwoSided],
            "one proportion" => [0.5, 1.0, 0.05, 0.8, Alternative::TwoSided],
            "negative proportion" => [-0.1, 0.5, 0.05, 0.8, Alternative::TwoSided],
            "nan proportion" => [NAN, 0.5, 0.05, 0.8, Alternative::TwoSided],
            "infinite proportion" => [0.5, INF, 0.05, 0.8, Alternative::TwoSided],
            "alpha zero" => [0.3, 0.4, 0.0, 0.8, Alternative::TwoSided],
            "alpha too large" => [0.3, 0.4, 0.5, 0.8, Alternative::TwoSided],
            "nan alpha" => [0.3, 0.4, NAN, 0.8, Alternative::TwoSided],
            "power not above alpha" => [0.3, 0.4, 0.05, 0.05, Alternative::TwoSided],
            "power one" => [0.3, 0.4, 0.05, 1.0, Alternative::TwoSided],
            "nan power" => [0.3, 0.4, 0.05, NAN, Alternative::TwoSided],
            "wrong greater direction" => [0.3, 0.4, 0.05, 0.8, Alternative::Greater],
            "wrong less direction" => [0.4, 0.3, 0.05, 0.8, Alternative::Less],
            "exceeds limit" => [0.5, 0.500001, 0.05, 0.8, Alternative::TwoSided],
        ];
    }
}
