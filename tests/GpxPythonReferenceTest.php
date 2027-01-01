<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Stat;
use PHPUnit\Framework\TestCase;

/**
 * Simulated data from https://dev.to/robertobutti/gpx-runners-data-decoded-with-php-bm9.
 * Expected values were calculated with Python statistics and SciPy 1.18.1.
 */
class GpxPythonReferenceTest extends TestCase
{
    private const PACES = [322, 318, 335, 348, 340, 312, 325, 338, 352, 330];

    private const ELEVATION = [5, 8, 22, 28, 15, 2, 3, 12, 18, 4];

    private const HEART_RATES = [145, 150, 158, 164, 162, 155, 158, 165, 170, 172];

    private const WEEKS = [1, 2, 3, 4, 5, 6, 7, 8];

    private const WEEKLY_PACES = [350, 342, 337, 333, 330, 328, 326, 325];

    public function test_pace_summary_against_python_statistics(): void
    {
        // statistics.mean, median, stdev, and quantiles(method="exclusive").
        self::assertEqualsWithDelta(332.0, Stat::mean(self::PACES), 1e-12);
        self::assertEqualsWithDelta(332.5, Stat::median(self::PACES), 1e-12);
        self::assertEqualsWithDelta(12.970050972229146, Stat::stdev(self::PACES), 1e-12);
        self::assertEquals([321.0, 332.5, 342.0], Stat::quantiles(self::PACES));
    }

    public function test_pace_percentiles_against_numpy_weibull_method(): void
    {
        // numpy.quantile(..., method="weibull") uses the same exclusive ranks for these points.
        foreach ([10 => 312.6, 25 => 321.0, 50 => 332.5, 75 => 342.0, 90 => 351.6] as $p => $expected) {
            self::assertEqualsWithDelta($expected, Stat::percentile(self::PACES, $p), 1e-12);
        }
    }

    public function test_pace_dispersion_and_shape_against_scipy(): void
    {
        // variation(ddof=1) is multiplied by 100; skew and excess kurtosis use bias=False.
        self::assertEqualsWithDelta(3.9066418591051653, Stat::coefficientOfVariation(self::PACES), 1e-12);
        self::assertEqualsWithDelta(4.101490244072539, Stat::sem(self::PACES), 1e-12);
        self::assertEqualsWithDelta(0.04812428061073699, Stat::skewness(self::PACES), 1e-12);
        self::assertEqualsWithDelta(-0.9315774043755427, Stat::kurtosis(self::PACES), 1e-12);
    }

    public function test_pace_zscores_and_outliers(): void
    {
        // scipy.stats.zscore(paces, ddof=1), preserving the order of the splits.
        $expected = [
            -0.7710069930651409,
            -1.0794097902911972,
            0.23130209791954226,
            1.2336111889042254,
            0.6168055944521127,
            -1.5420139861302817,
            -0.5397048951455986,
            0.4626041958390845,
            1.5420139861302817,
            -0.15420139861302817,
        ];
        $actual = Stat::zscores(self::PACES);
        foreach ($expected as $index => $score) {
            self::assertEqualsWithDelta($score, $actual[$index], 1e-12);
        }
        // Exclusive quartiles [321, 342] give IQR fences 289.5 and 373.5.
        self::assertSame([], Stat::outliers(self::PACES, 2.0));
        self::assertSame([], Stat::iqrOutliers(self::PACES));
    }

    public function test_pace_normal_confidence_interval_against_scipy(): void
    {
        // scipy.stats.norm.interval(0.95, loc=mean(paces), scale=sem(paces)).
        [$lower, $upper] = Stat::confidenceInterval(self::PACES);
        self::assertEqualsWithDelta(323.96122683867543, $lower, 1e-7);
        self::assertEqualsWithDelta(340.03877316132457, $upper, 1e-7);
    }

    public function test_elevation_and_heart_rate_relationships_against_scipy(): void
    {
        // scipy.stats.linregress and pearsonr on paired, original-order observations.
        [$slope, $intercept] = Stat::linearRegression(self::ELEVATION, self::PACES);
        self::assertEqualsWithDelta(1.1758907196169555, $slope, 1e-12);
        self::assertEqualsWithDelta(318.24207858048163, $intercept, 1e-10);
        self::assertEqualsWithDelta(0.8053112786588246, Stat::correlation(self::ELEVATION, self::PACES), 1e-12);
        self::assertEqualsWithDelta(0.648526255535111, Stat::rSquared(self::ELEVATION, self::PACES), 1e-12);

        $kilometers = range(1, 10);
        [$slope, $intercept] = Stat::linearRegression($kilometers, self::HEART_RATES);
        self::assertEqualsWithDelta(2.381818181818182, $slope, 1e-12);
        self::assertEqualsWithDelta(146.8, $intercept, 1e-10);
        self::assertEqualsWithDelta(0.850583599974806, Stat::correlation($kilometers, self::HEART_RATES), 1e-12);
        self::assertEqualsWithDelta(0.7234924605461008, Stat::rSquared($kilometers, self::HEART_RATES), 1e-12);
        self::assertEqualsWithDelta(0.6911536224445907, Stat::correlation(self::HEART_RATES, self::PACES), 1e-12);
    }

    public function test_training_trend_regressions_against_scipy(): void
    {
        // scipy.stats.linregress; nonlinear models are fitted on the same log-transformed data as Stat.
        [$slope, $intercept] = Stat::linearRegression(self::WEEKS, self::WEEKLY_PACES);
        self::assertEqualsWithDelta(-3.392857142857143, $slope, 1e-12);
        self::assertEqualsWithDelta(349.14285714285717, $intercept, 1e-10);
        self::assertEqualsWithDelta(0.9176410777834265, Stat::rSquared(self::WEEKS, self::WEEKLY_PACES), 1e-12);

        [$slope, $intercept] = Stat::logarithmicRegression(self::WEEKS, self::WEEKLY_PACES);
        self::assertEqualsWithDelta(-12.326295126351503, $slope, 1e-10);
        self::assertEqualsWithDelta(350.2144331346252, $intercept, 1e-10);

        [$coefficient, $exponent] = Stat::powerRegression(self::WEEKS, self::WEEKLY_PACES);
        self::assertEqualsWithDelta(350.36385072361196, $coefficient, 1e-9);
        self::assertEqualsWithDelta(-0.03658594000317806, $exponent, 1e-12);

        [$coefficient, $exponent] = Stat::exponentialRegression(self::WEEKS, self::WEEKLY_PACES);
        self::assertEqualsWithDelta(349.3011453463744, $coefficient, 1e-9);
        self::assertEqualsWithDelta(-0.010102147440239375, $exponent, 1e-12);
    }
}
