<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MannWhitneyUTest extends TestCase
{
    /**
     * @param list<int|float> $a
     * @param list<int|float> $b
     */
    #[DataProvider("referenceExamples")]
    public function test_matches_scipy(
        array $a,
        array $b,
        Alternative $alternative,
        string $method,
        float $u,
        float $p,
        string $selected,
    ): void {
        $result = Stat::mannWhitneyU($a, $b, $alternative, $method);
        self::assertEqualsWithDelta($u, $result["uStatistic"], 1e-12);
        self::assertEqualsWithDelta($p, $result["pValue"], max(1e-14, $p * 1e-10));
        self::assertSame($selected, $result["method"]);
    }

    /** @return array<string, array{list<int>, list<int>, Alternative, string, float, float, string}> */
    public static function referenceExamples(): array
    {
        // SciPy 1.18.1 scipy.stats.mannwhitneyu, continuity correction enabled.
        return [
            "exact two-sided" => [[1, 2, 3], [4, 5, 6], Alternative::TwoSided, "auto", 0.0, 0.1, "exact"],
            "exact less" => [[1, 2, 3], [4, 5, 6], Alternative::Less, "exact", 0.0, 0.05, "exact"],
            "exact greater" => [[1, 2, 3], [4, 5, 6], Alternative::Greater, "exact", 0.0, 1.0, "exact"],
            "asymptotic two-sided" => [
                [1, 2, 3],
                [4, 5, 6],
                Alternative::TwoSided,
                "asymptotic",
                0.0,
                0.08085559837005224,
                "asymptotic",
            ],
            "asymptotic less" => [
                [1, 2, 3],
                [4, 5, 6],
                Alternative::Less,
                "asymptotic",
                0.0,
                0.04042779918502612,
                "asymptotic",
            ],
            "asymptotic greater" => [
                [1, 2, 3],
                [4, 5, 6],
                Alternative::Greater,
                "asymptotic",
                0.0,
                0.9854518341293739,
                "asymptotic",
            ],
            "ties auto" => [
                [1, 2, 2, 4],
                [2, 3, 3, 5],
                Alternative::TwoSided,
                "auto",
                4.0,
                0.297483094415932,
                "asymptotic",
            ],
            "ties less" => [
                [1, 2, 2, 4],
                [2, 3, 3, 5],
                Alternative::Less,
                "asymptotic",
                4.0,
                0.148741547207966,
                "asymptotic",
            ],
            "ties greater" => [
                [1, 2, 2, 4],
                [2, 3, 3, 5],
                Alternative::Greater,
                "asymptotic",
                4.0,
                0.9097986668551219,
                "asymptotic",
            ],
            "unequal group sizes" => [
                [19, 22, 16, 29, 24],
                [20, 11, 17, 12],
                Alternative::TwoSided,
                "auto",
                17.0,
                0.1111111111111111,
                "exact",
            ],
        ];
    }

    public function test_all_tied_observations_have_no_evidence_of_a_difference(): void
    {
        foreach (Alternative::cases() as $alternative) {
            self::assertSame(
                ["uStatistic" => 2.0, "pValue" => 1.0, "method" => "asymptotic"],
                Stat::mannWhitneyU([1, 1], [1, 1], $alternative),
            );
        }
    }

    public function test_swapping_groups_reverses_the_statistic_and_one_sided_test(): void
    {
        $first = Stat::mannWhitneyU([1, 2, 3], [4, 5, 6], Alternative::Less);
        $reversed = Stat::mannWhitneyU([4, 5, 6], [1, 2, 3], Alternative::Greater);
        self::assertEqualsWithDelta(9.0, $first["uStatistic"] + $reversed["uStatistic"], 1e-14);
        self::assertEqualsWithDelta($first["pValue"], $reversed["pValue"], 1e-14);
    }

    public function test_auto_respects_the_exact_computation_limit(): void
    {
        self::assertSame("exact", Stat::mannWhitneyU(range(1, 8), range(9, 40))["method"]);
        self::assertSame("asymptotic", Stat::mannWhitneyU(range(1, 8), range(9, 41))["method"]);
        self::assertSame("asymptotic", Stat::mannWhitneyU(range(1, 9), range(10, 18))["method"]);
    }

    /**
     * @param array<mixed> $a
     * @param array<mixed> $b
     */
    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(array $a, array $b, string $method): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::mannWhitneyU($a, $b, method: $method);
    }

    /** @return array<string, array{array<mixed>, array<mixed>, string}> */
    public static function invalidInputs(): array
    {
        return [
            "empty first sample" => [[], [1], "auto"],
            "empty second sample" => [[1], [], "auto"],
            "nan" => [[NAN], [1], "auto"],
            "infinite" => [[1], [INF], "auto"],
            "string" => [["1"], [2], "auto"],
            "boolean" => [[true], [2], "auto"],
            "unknown method" => [[1], [2], "unknown"],
            "exact with ties" => [[1, 2], [2, 3], "exact"],
            "exact above limit" => [range(1, 8), range(9, 41), "exact"],
        ];
    }
}
