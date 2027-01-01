<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProportionTwoSampleTest extends TestCase
{
    #[DataProvider("references")]
    public function test_reference_results(
        int $a,
        int $nA,
        int $b,
        int $nB,
        string $method,
        Alternative $alternative,
        float $pValue,
        float $lower,
        float $upper,
    ): void {
        $result = Stat::proportionTestTwoSample($a, $nA, $b, $nB, $alternative, method: $method);
        self::assertEqualsWithDelta($a / $nA, $result["proportionA"], 1e-14);
        self::assertEqualsWithDelta($b / $nB, $result["proportionB"], 1e-14);
        self::assertEqualsWithDelta(($a / $nA) - ($b / $nB), $result["difference"], 1e-14);
        self::assertEqualsWithDelta($pValue, $result["pValue"], max(1e-30, $pValue * 1e-8));
        self::assertEqualsWithDelta($lower, $result["lower"], 1e-8);
        self::assertEqualsWithDelta($upper, $result["upper"], 1e-8);
        self::assertSame($method, $result["testMethod"]);
        self::assertSame("newcombe", $result["intervalMethod"]);
    }

    /** @return array<string, array{int, int, int, int, string, Alternative, float, float, float}> */
    public static function references(): array
    {
        // scipy 1.18.1 fisher_exact; statsmodels 0.15.0 proportions_ztest and
        // confint_proportions_2indep(method="newcomb", compare="diff").
        return [
            // Article example: the pooled z-test p-value also matches SciPy's
            // chi2_contingency([[30, 70], [20, 80]], correction=False).
            "article two-sided" => [
                30,
                100,
                20,
                100,
                "z-test",
                Alternative::TwoSided,
                0.10247043485974945,
                -0.020249362153013428,
                0.21673435401778593,
            ],
            "z two-sided" => [
                26,
                201,
                23,
                161,
                "z-test",
                Alternative::TwoSided,
                0.7089913388234956,
                -0.08735853732307432,
                0.05683071100850283,
            ],
            "z greater" => [
                26,
                201,
                23,
                161,
                "z-test",
                Alternative::Greater,
                0.6455043305882522,
                -0.08735853732307432,
                0.05683071100850283,
            ],
            "z less" => [
                26,
                201,
                23,
                161,
                "z-test",
                Alternative::Less,
                0.3544956694117478,
                -0.08735853732307432,
                0.05683071100850283,
            ],
            "z small p" => [
                47,
                144,
                2,
                218,
                "z-test",
                Alternative::TwoSided,
                5.888696752405387e-18,
                0.24218265000383557,
                0.39771832789968836,
            ],
            "fisher small p" => [
                47,
                144,
                2,
                218,
                "fisher",
                Alternative::TwoSided,
                4.133530813900999e-19,
                0.24218265000383557,
                0.39771832789968836,
            ],
            "fisher two-sided" => [
                3,
                4,
                1,
                4,
                "fisher",
                Alternative::TwoSided,
                0.48571428571428565,
                -0.13548840058295153,
                0.7890832680847557,
            ],
            "fisher greater" => [
                3,
                4,
                1,
                4,
                "fisher",
                Alternative::Greater,
                0.24285714285714283,
                -0.13548840058295153,
                0.7890832680847557,
            ],
            "fisher less" => [
                3,
                4,
                1,
                4,
                "fisher",
                Alternative::Less,
                0.9857142857142858,
                -0.13548840058295153,
                0.7890832680847557,
            ],
            "fisher all zero" => [
                0,
                10,
                0,
                10,
                "fisher",
                Alternative::TwoSided,
                1.0,
                -0.27753279986288926,
                0.27753279986288926,
            ],
        ];
    }

    public function test_reversing_groups_reverses_difference_and_interval(): void
    {
        $first = Stat::proportionTestTwoSample(3, 4, 1, 4, method: "fisher");
        $second = Stat::proportionTestTwoSample(1, 4, 3, 4, method: "fisher");
        self::assertEqualsWithDelta(-$first["difference"], $second["difference"], 1e-14);
        self::assertEqualsWithDelta(-$first["upper"], $second["lower"], 1e-14);
        self::assertEqualsWithDelta(-$first["lower"], $second["upper"], 1e-14);
        self::assertEqualsWithDelta($first["pValue"], $second["pValue"], 1e-14);
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(int $a, int $nA, int $b, int $nB, float $confidence, string $method): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::proportionTestTwoSample($a, $nA, $b, $nB, confidenceLevel: $confidence, method: $method);
    }

    /** @return array<string, array{int, int, int, int, float, string}> */
    public static function invalidInputs(): array
    {
        return [
            "empty group" => [0, 0, 1, 2, 0.95, "z-test"],
            "invalid successes" => [2, 1, 1, 2, 0.95, "z-test"],
            "invalid confidence" => [1, 2, 1, 2, NAN, "fisher"],
            "unknown method" => [1, 2, 1, 2, 0.95, "unknown"],
            "zero variance" => [0, 10, 0, 10, 0.95, "z-test"],
            "all successes" => [10, 10, 10, 10, 0.95, "z-test"],
            "fisher too large" => [1, 1000000, 1, 1, 0.95, "fisher"],
        ];
    }
}
