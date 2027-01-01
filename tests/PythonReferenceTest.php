<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Stat;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\TestCase;

class PythonReferenceTest extends TestCase
{
    public function test_variance_against_cpython_examples(): void
    {
        // CPython 3.14 tests both sample and population variance with these values.
        // https://github.com/python/cpython/blob/3.14/Lib/test/test_statistics.py
        $values = [4, 7, 13, 16];
        $statistics = Statistics::make($values);

        $this->assertEqualsWithDelta(30.0, Stat::variance($values), 1e-12);
        $this->assertEqualsWithDelta(30.0, $statistics->variance(), 1e-12);
        $this->assertEqualsWithDelta(22.5, Stat::pvariance($values), 1e-12);
        $this->assertEqualsWithDelta(22.5, $statistics->pvariance(), 1e-12);
    }

    public function test_geometric_mean_against_scipy_example(): void
    {
        // scipy.stats.gmean([1, 2, 3, 4]) is approximately 2.213363839400643.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        $values = [1, 2, 3, 4];

        $this->assertEqualsWithDelta(2.213363839400643, Stat::geometricMean($values), 1e-12);
        $this->assertEqualsWithDelta(2.213363839400643, Statistics::make($values)->geometricMean(), 1e-12);
    }

    public function test_percentile_against_scipy_example(): void
    {
        // scipy.stats.scoreatpercentile(range(10), 50) returns 4.5.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        $values = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9];

        $this->assertEqualsWithDelta(4.5, Stat::percentile($values, 50), 1e-12);
        $this->assertEqualsWithDelta(4.5, Statistics::make($values)->percentile(50), 1e-12);
    }

    public function test_harmonic_mean_against_cpython_examples(): void
    {
        // Inputs and expected values from CPython 3.13's statistics tests.
        // https://github.com/python/cpython/blob/3.13/Lib/test/test_statistics.py
        $cases = [
            [[1, 0, 2], null, 0.0],
            [[2, 4, 4, 8, 16, 16], null, 4.8],
            [[0.125, 0.25, 0.25, 0.5, 0.5], null, 0.25],
            [[0.25, 0.5, 1, 1], null, 0.5],
            [[40, 60], [5, 30], 56.0],
            [[10], [7], 10.0],
        ];

        foreach ($cases as [$values, $weights, $expected]) {
            $this->assertEqualsWithDelta($expected, Stat::harmonicMean($values, $weights), 1e-12);
            $this->assertEqualsWithDelta($expected, Statistics::make($values)->harmonicMean(null, $weights), 1e-12);
        }
    }

    public function test_harmonic_mean_of_single_values_against_cpython(): void
    {
        // CPython checks each integer from 1 through 100.
        for ($value = 1; $value <= 100; $value++) {
            $this->assertEqualsWithDelta((float) $value, Stat::harmonicMean([$value]), 1e-12);
            $this->assertEqualsWithDelta((float) $value, Statistics::make([$value])->harmonicMean(), 1e-12);
        }
    }

    public function test_harmonic_mean_against_scipy_examples(): void
    {
        // One-dimensional inputs from SciPy 1.18.1's TestHMean.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        $cases = [
            [[10, 20, 30, 40, 50, 60, 70, 80, 90, 100], null, 34.14171521474054],
            [[1, 2, 3, 4], null, 1.92],
            [[1, 0], null, 0.0],
            [[2, 10, 6], [10, 5, 3], 3.0],
        ];

        foreach ($cases as [$values, $weights, $expected]) {
            $this->assertEqualsWithDelta($expected, Stat::harmonicMean($values, $weights), 1e-10);
            $this->assertEqualsWithDelta($expected, Statistics::make($values)->harmonicMean(null, $weights), 1e-10);
        }
    }

    public function test_weighted_median_against_python_integer_weight_examples(): void
    {
        // Expected values are statistics.median() applied to repeated observations.
        $cases = [
            [[5, 1, 3], [1, 1, 1], 3.0],
            [[8, 2, 5], [1, 3, 2], 3.5],
            [[10, 1], [1, 1], 5.5],
            [[7, 3], [1, 3], 3.0],
            [[6], [4], 6.0],
        ];

        foreach ($cases as [$values, $weights, $expected]) {
            $this->assertEqualsWithDelta($expected, Stat::weightedMedian($values, $weights), 1e-12);
            $this->assertEqualsWithDelta($expected, Statistics::make($values)->weightedMedian($weights), 1e-12);
        }
    }

    public function test_chi_squared_against_scipy_test_cases(): void
    {
        // Inputs and chi-squared statistics from SciPy's power divergence tests.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        // P-values were computed with scipy.stats.chisquare, using the default ddof.
        $cases = [
            [[4, 8, 12, 8], null, 4.0, 0.26146412994911034],
            [[4, 8, 12, 8], [2, 16, 12, 2], 24.0, 0.000024979977724652006],
            [[3, 5, 7, 9], [3, 5, 7, 9], 0.0, 1.0],
        ];

        foreach ($cases as [$observed, $expected, $statistic, $pValue]) {
            foreach ([
                Stat::chiSquaredTest($observed, $expected),
                Statistics::make($observed)->chiSquaredTest($expected),
            ] as $result) {
                $this->assertEqualsWithDelta($statistic, $result["chiSquared"], 1e-12);
                $this->assertEqualsWithDelta($pValue, $result["pValue"], 1e-10);
                $this->assertSame(3, $result["degreesOfFreedom"]);
            }
        }
    }

    public function test_weighted_median_against_python_median_of_repeated_values(): void
    {
        // Python statistics.median([1, 4, 9, 9]) returns 6.5.
        $values = [1, 4, 9];
        $weights = [1, 1, 2];

        $this->assertEqualsWithDelta(6.5, Stat::weightedMedian($values, $weights), 1e-12);
        $this->assertEqualsWithDelta(6.5, Statistics::make($values)->weightedMedian($weights), 1e-12);
    }

    public function test_unsorted_weighted_harmonic_mean_against_python(): void
    {
        // statistics.harmonic_mean([60, 40], [30, 5]) returns 56.0.
        $values = [60, 40];
        $weights = [30, 5];

        $this->assertEqualsWithDelta(56.0, Stat::harmonicMean($values, $weights), 1e-12);
        $this->assertEqualsWithDelta(56.0, Statistics::make($values)->harmonicMean(null, $weights), 1e-12);
    }

    public function test_unsorted_weighted_median_against_python(): void
    {
        // statistics.median([9, 9, 1, 4]) returns 6.5.
        $values = [9, 1, 4];
        $weights = [2, 1, 1];

        $this->assertEqualsWithDelta(6.5, Stat::weightedMedian($values, $weights), 1e-12);
        $this->assertEqualsWithDelta(6.5, Statistics::make($values)->weightedMedian($weights), 1e-12);
    }

    public function test_unsorted_chi_squared_against_scipy(): void
    {
        // scipy.stats.chisquare([30, 10, 20], f_exp=[25, 15, 20]).
        $observed = [30, 10, 20];
        $expected = [25, 15, 20];
        $statResult = Stat::chiSquaredTest($observed, $expected);
        $statisticsResult = Statistics::make($observed)->chiSquaredTest($expected);

        foreach ([$statResult, $statisticsResult] as $result) {
            $this->assertEqualsWithDelta(2.666666666666667, $result["chiSquared"], 1e-12);
            $this->assertEqualsWithDelta(0.2635971381157267, $result["pValue"], 1e-10);
            $this->assertSame(2, $result["degreesOfFreedom"]);
        }
    }

    public function test_chi_squared_against_scipy(): void
    {
        // scipy.stats.chisquare([10, 20, 30], f_exp=[15, 20, 25]).
        $observed = [10, 20, 30];
        $expected = [15, 20, 25];

        foreach ([
            Stat::chiSquaredTest($observed, $expected),
            Statistics::make($observed)->chiSquaredTest($expected),
        ] as $result) {
            $this->assertEqualsWithDelta(2.666666666666667, $result["chiSquared"], 1e-12);
            $this->assertEqualsWithDelta(0.2635971381157267, $result["pValue"], 1e-10);
            $this->assertSame(2, $result["degreesOfFreedom"]);
        }
    }
}
