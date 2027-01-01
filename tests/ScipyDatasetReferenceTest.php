<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Stat;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\TestCase;

/**
 * Datasets from SciPy 1.18.1's statistics tests. Reference values were calculated
 * with scipy.stats using options matching this library's statistical definitions.
 * https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
 */
class ScipyDatasetReferenceTest extends TestCase
{
    // SciPy's TestSkew and TestKurtosis use this dataset with negative and fractional values.
    private const SHAPE_DATA = [1.165, 0.6268, 0.0751, 0.3516, -0.6965];

    public function test_sample_shape_and_standard_error_against_scipy(): void
    {
        // skew(bias=False), kurtosis(fisher=True, bias=False), and sem(ddof=1).
        $statistics = Statistics::make(self::SHAPE_DATA);
        self::assertEqualsWithDelta(-0.4371111050239397, Stat::skewness(self::SHAPE_DATA), 1e-12);
        self::assertEqualsWithDelta(-0.4371111050239397, $statistics->skewness(), 1e-12);
        self::assertEqualsWithDelta(0.6635427211890494, Stat::kurtosis(self::SHAPE_DATA), 1e-12);
        self::assertEqualsWithDelta(0.6635427211890494, $statistics->kurtosis(), 1e-12);
        self::assertEqualsWithDelta(0.3083164980989503, Stat::sem(self::SHAPE_DATA), 1e-12);
        self::assertEqualsWithDelta(0.3083164980989503, $statistics->sem(), 1e-12);
    }

    public function test_exclusive_quantiles_on_scipy_shape_dataset(): void
    {
        // scipy.stats.mstats.mquantiles(data, prob=[.25, .5, .75], alphap=0, betap=0).
        $expected = [-0.3107, 0.3516, 0.8959];
        $actual = Stat::quantiles(self::SHAPE_DATA, method: "exclusive");
        foreach ($expected as $index => $value) {
            self::assertEqualsWithDelta($value, $actual[$index], 1e-12);
        }
    }

    public function test_sample_zscores_preserve_observation_order(): void
    {
        // scipy.stats.zscore(data, ddof=1), calculated on SciPy's shape dataset.
        $expected = [
            1.2483017375338246,
            0.4676417385323089,
            -0.3326000330194121,
            0.06846367884219902,
            -1.4518071218889208,
        ];
        $actual = Stat::zscores(self::SHAPE_DATA);
        foreach ($expected as $index => $score) {
            self::assertEqualsWithDelta($score, $actual[$index], 1e-12);
        }
    }

    public function test_standard_error_against_scipy_sem_example(): void
    {
        // SciPy TestSEM: sem([1, 2, 3, 4], ddof=1).
        self::assertEqualsWithDelta(0.6454972243679028, Stat::sem([1, 2, 3, 4]), 1e-12);
        self::assertEqualsWithDelta(0.6454972243679028, Statistics::make([4, 1, 3, 2])->sem(), 1e-12);
    }

    public function test_linear_regression_against_scipy_dataset(): void
    {
        // SciPy TestLinregress: a non-perfect linear relationship.
        $x = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        $y = [6, 5, 7, 8, 9, 10, 11, 12, 13, 13, 16];
        [$slope, $intercept] = Stat::linearRegression($x, $y);

        self::assertEqualsWithDelta(1.0, $slope, 1e-12);
        self::assertEqualsWithDelta(5.0, $intercept, 1e-12);
        self::assertEqualsWithDelta(0.9822994862575031, Stat::correlation($x, $y), 1e-12);
        self::assertEqualsWithDelta(0.9649122807017545, Stat::rSquared($x, $y), 1e-12);
    }

    public function test_pearson_correlation_against_scipy_dataset(): void
    {
        // SciPy TestPearsonr::test_basic.
        self::assertEqualsWithDelta(0.8660254037844388, Stat::correlation([-1, 0, 1], [0, 0, 3]), 1e-12);
    }

    public function test_geometric_mean_of_large_values_against_scipy(): void
    {
        // SciPy TestGMean::test_large_values; tolerance is relative to the 1e200 result.
        $values = [1e100, 1e200, 1e300];
        self::assertEqualsWithDelta(1e200, Stat::geometricMean($values), 1e188);
        self::assertEqualsWithDelta(1e200, Statistics::make($values)->geometricMean(), 1e188);
    }
}
