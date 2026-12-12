<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EffectSizeTest extends TestCase
{
    #[DataProvider("cohensHExamples")]
    public function test_cohens_h_reference_values(float $a, float $b, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Stat::cohensH($a, $b), 1e-14);
    }

    /** @return array<string, array{float, float, float}> */
    public static function cohensHExamples(): array
    {
        // statsmodels 0.15.0 stats.proportion.proportion_effectsize.
        return [
            "unequal proportions" => [0.3, 0.2, 0.2319842627257963],
            "reversed" => [0.2, 0.3, -0.2319842627257963],
            "equal" => [0.5, 0.5, 0.0],
            "opposite boundaries" => [1.0, 0.0, M_PI],
        ];
    }

    /** @param list<list<int>> $table */
    #[DataProvider("cramersVExamples")]
    public function test_cramers_v_reference_values(array $table, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Stat::cramersV($table), 1e-12);
    }

    /** @return array<string, array{list<list<int>>, float}> */
    public static function cramersVExamples(): array
    {
        // SciPy 1.18.1 contingency.association(method="cramer", correction=false).
        return [
            "two by two" => [[[10, 20], [20, 10]], 0.33333333333333337],
            "rectangular" => [[[10, 20, 30], [6, 9, 17]], 0.05433137570422292],
            "perfect association" => [[[10, 0], [0, 10]], 1.0],
            "independent" => [[[10, 20], [20, 40]], 0.0],
        ];
    }

    public function test_cramers_v_does_not_depend_on_scaling_or_transposition(): void
    {
        $reference = Stat::cramersV([[10, 20, 30], [6, 9, 17]]);
        self::assertEqualsWithDelta($reference, Stat::cramersV([[100, 200, 300], [60, 90, 170]]), 1e-14);
        self::assertEqualsWithDelta($reference, Stat::cramersV([[10, 6], [20, 9], [30, 17]]), 1e-14);
    }

    #[DataProvider("invalidProportions")]
    public function test_invalid_proportions_throw(float $a, float $b): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::cohensH($a, $b);
    }

    /** @return array<string, array{float, float}> */
    public static function invalidProportions(): array
    {
        return ["negative" => [-0.1, 0.5], "above one" => [0.5, 1.1], "nan" => [NAN, 0.5], "infinite" => [0.5, INF]];
    }

    /** @param array<mixed> $table */
    #[DataProvider("invalidTables")]
    public function test_invalid_tables_throw(array $table): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::cramersV($table);
    }

    /** @return array<string, array{array<mixed>}> */
    public static function invalidTables(): array
    {
        return [
            "empty" => [[]],
            "one row" => [[[1, 2]]],
            "one column" => [[[1], [2]]],
            "ragged" => [[[1, 2], [1]]],
            "non-list" => [[1 => [1, 2], 2 => [3, 4]]],
            "zero total" => [[[0, 0], [0, 0]]],
            "zero row" => [[[0, 0], [1, 2]]],
            "zero column" => [[[0, 1], [0, 2]]],
            "negative" => [[[-1, 2], [1, 2]]],
            "nan" => [[[NAN, 1], [1, 2]]],
            "infinite" => [[[INF, 1], [1, 2]]],
            "string" => [[["1", 1], [1, 2]]],
        ];
    }
}
