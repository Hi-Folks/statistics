<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuantilesPythonReferenceTest extends TestCase
{
    /** @param list<int|float> $data
     *  @param list<float> $expected
     */
    #[DataProvider("referenceCases")]
    public function test_quantiles_against_python_and_scipy(
        array $data,
        int $n,
        string $method,
        array $expected,
    ): void {
        $actual = Stat::quantiles($data, $n, method: $method);
        self::assertCount($n - 1, $actual);
        foreach ($expected as $index => $value) {
            self::assertEqualsWithDelta($value, $actual[$index], 1e-12);
        }
    }

    /** @return array<string, array{list<int|float>, int, string, list<float>}> */
    public static function referenceCases(): array
    {
        // CPython 3.14 TestQuantiles uses these datasets and expected cut points.
        // https://github.com/python/cpython/blob/3.14/Lib/test/test_statistics.py
        $exclusive = [350, 120, 320, 200, 250];
        $inclusive = [800, 100, 400, 200];
        // The first column of SciPy's TestMquantiles dataset, without masked/limited values.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_mstats_basic.py
        $scipy = [6, 47, 49, 15, 42, 41, 7, 39, 43, 40, 36];

        return [
            "python exclusive one interval" => [$exclusive, 1, "exclusive", []],
            "python exclusive two intervals" => [$exclusive, 2, "exclusive", [250.0]],
            "python exclusive thirds" => [$exclusive, 3, "exclusive", [200.0, 320.0]],
            "python exclusive quartiles" => [$exclusive, 4, "exclusive", [160.0, 250.0, 335.0]],
            "python exclusive extrapolation" => [
                $exclusive,
                8,
                "exclusive",
                [100.0, 160.0, 212.5, 250.0, 302.5, 335.0, 357.5],
            ],
            "python inclusive one interval" => [$inclusive, 1, "inclusive", []],
            "python inclusive two intervals" => [$inclusive, 2, "inclusive", [300.0]],
            "python inclusive thirds" => [$inclusive, 3, "inclusive", [200.0, 400.0]],
            "python inclusive quartiles" => [$inclusive, 4, "inclusive", [175.0, 300.0, 500.0]],
            "python inclusive deciles" => [
                $inclusive,
                10,
                "inclusive",
                [130.0, 160.0, 190.0, 240.0, 300.0, 360.0, 440.0, 560.0, 680.0],
            ],
            // SciPy mquantiles with alphap=0, betap=0 corresponds to exclusive ranks;
            // alphap=1, betap=1 corresponds to inclusive ranks for these quartiles.
            "scipy exclusive quartiles" => [$scipy, 4, "exclusive", [15.0, 40.0, 43.0]],
            "scipy inclusive quartiles" => [$scipy, 4, "inclusive", [25.5, 40.0, 42.5]],
        ];
    }
}
