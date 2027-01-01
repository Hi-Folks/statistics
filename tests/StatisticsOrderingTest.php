<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\TestCase;

class StatisticsOrderingTest extends TestCase
{
    public function test_original_input_and_sorted_working_values_are_observable(): void
    {
        $input = ["third" => 3, "first" => 1, "second" => "2", "duplicate" => 1];
        $statistics = Statistics::make($input);

        $this->assertSame($input, $statistics->originalArray());
        $this->assertSame([1, 1, "2", 3], $statistics->numericalArray());
        $this->assertSame("1,1,2,3", $statistics->valuesToString());
        $this->assertSame("1,1", $statistics->valuesToString(2));
    }

    public function test_summary_statistics_are_independent_of_input_order(): void
    {
        foreach ([[1, 2, 2, 5], [5, 2, 1, 2], [2, 5, 2, 1]] as $values) {
            $statistics = Statistics::make($values);

            $this->assertEqualsWithDelta(2.5, $statistics->mean(), 1e-12);
            $this->assertEqualsWithDelta(2.0, $statistics->median(), 1e-12);
            $this->assertEqualsWithDelta(2.25, $statistics->pvariance(), 1e-12);
            $this->assertEqualsWithDelta(4.25, $statistics->percentile(75), 1e-12);
        }
    }

    public function test_cpython_mean_and_variance_datasets_in_different_orders(): void
    {
        // CPython 3.14's statistics tests shuffle their input before checking results.
        // https://github.com/python/cpython/blob/3.14/Lib/test/test_statistics.py
        foreach ([
            [0, 1, 2, 3, 3, 3, 4, 5, 5, 6, 7, 7, 7, 7, 8, 9],
            [9, 8, 7, 7, 7, 7, 6, 5, 5, 4, 3, 3, 3, 2, 1, 0],
        ] as $values) {
            $this->assertEqualsWithDelta(4.8125, Statistics::make($values)->mean(), 1e-12);
        }

        foreach ([[4, 7, 13, 16], [16, 4, 13, 7]] as $values) {
            $statistics = Statistics::make($values);
            $this->assertEqualsWithDelta(30.0, $statistics->variance(), 1e-12);
            $this->assertEqualsWithDelta(22.5, $statistics->pvariance(), 1e-12);
        }
    }

    public function test_scipy_weighted_harmonic_mean_dataset_in_different_orders(): void
    {
        // SciPy 1.18.1 TestHMean: hmean([2, 10, 6], weights=[10, 5, 3]) = 3.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        foreach ([[[2, 10, 6], [10, 5, 3]], [[6, 2, 10], [3, 10, 5]]] as [$values, $weights]) {
            $this->assertEqualsWithDelta(3.0, Statistics::make($values)->harmonicMean(null, $weights), 1e-12);
        }
    }

    public function test_scipy_chi_squared_dataset_in_different_orders(): void
    {
        // SciPy 1.18.1 power divergence tests: observed [4, 8, 12, 8], expected [2, 16, 12, 2].
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        foreach ([
            [[4, 8, 12, 8], [2, 16, 12, 2]],
            [[12, 4, 8, 8], [12, 2, 2, 16]],
        ] as [$observed, $expected]) {
            $result = Statistics::make($observed)->chiSquaredTest($expected);
            $this->assertEqualsWithDelta(24.0, $result["chiSquared"], 1e-12);
            $this->assertEqualsWithDelta(0.000024979977724652006, $result["pValue"], 1e-10);
            $this->assertSame(3, $result["degreesOfFreedom"]);
        }
    }

    public function test_weights_and_expected_counts_follow_their_observations(): void
    {
        $cases = [
            [[10, 20, 30], [1, 2, 7], [15, 20, 25]],
            [[30, 10, 20], [7, 1, 2], [25, 15, 20]],
            [[20, 30, 10], [2, 7, 1], [20, 25, 15]],
        ];

        foreach ($cases as [$values, $weights, $expected]) {
            $statistics = Statistics::make($values);
            $this->assertEqualsWithDelta(30.0, $statistics->weightedMedian($weights), 1e-12);
            $this->assertEqualsWithDelta(
                10 / ((1 / 10) + (2 / 20) + (7 / 30)),
                $statistics->harmonicMean(null, $weights),
                1e-12,
            );
            $result = $statistics->chiSquaredTest($expected);
            $this->assertEqualsWithDelta(8 / 3, $result["chiSquared"], 1e-12);
            $this->assertEqualsWithDelta(0.2635971381157267, $result["pValue"], 1e-10);
        }
    }

    public function test_rank_and_paired_test_preserve_input_order(): void
    {
        $this->assertSame(
            ["third" => 3, "first" => 1, "second" => 2],
            Statistics::make(["third" => 3, "first" => 1, "second" => 2])->rank(),
        );

        $before = [8, 3, 5];
        $after = [5, 2, 4];
        $result = Statistics::make($before)->tTestPaired($after);
        $this->assertEqualsWithDelta(2.5, $result["tStatistic"], 1e-12);
        $this->assertSame(2, $result["degreesOfFreedom"]);
    }

    public function test_array_outputs_follow_current_sorted_order(): void
    {
        $statistics = Statistics::make([3, 1, 2]);
        $this->assertEquals([-1.0, 0.0, 1.0], $statistics->zscores());
        $this->assertSame([1, 3], $statistics->outliers(0.5));

        $outliers = Statistics::make([100, 2, 1, 2, 2, 2, -100]);
        $this->assertSame([-100, 100], $outliers->iqrOutliers());
    }

    public function test_sorted_zscores_against_scipy_sample_standard_deviation(): void
    {
        // SciPy's TestZscore uses [1, 2, 3, 4]; ddof=1 matches this library.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        $expected = [-1.161895003862225, -0.3872983346207417, 0.3872983346207417, 1.161895003862225];
        $actual = Statistics::make([4, 1, 3, 2])->zscores();

        foreach ($expected as $index => $score) {
            $this->assertEqualsWithDelta($score, $actual[$index], 1e-12);
        }
    }

    public function test_calculations_and_returned_arrays_do_not_mutate_stored_data(): void
    {
        $input = [30, 10, 20];
        $statistics = Statistics::make($input);
        $returnedValues = $statistics->numericalArray();
        $returnedValues[0] = 999;
        $returnedOriginal = $statistics->originalArray();
        $returnedOriginal[0] = 999;

        $this->assertEqualsWithDelta(20.0, $statistics->median(), 1e-12);
        $this->assertEqualsWithDelta(30.0, $statistics->weightedMedian([7, 1, 2]), 1e-12);
        $this->assertEqualsWithDelta(20.0, $statistics->median(), 1e-12);
        $this->assertSame([10, 20, 30], $statistics->numericalArray());
        $this->assertSame($input, $statistics->originalArray());
    }

    public function test_weighted_calculation_rejects_non_numeric_values(): void
    {
        $statistics = Statistics::make([3, "invalid", 1]);
        $this->expectException(InvalidDataInputException::class);
        $statistics->weightedMedian([1, 1, 1]);
    }

    public function test_strip_zeroes_preserves_pairing_and_original_input(): void
    {
        $input = [30, 0, 10, 20];
        $statistics = Statistics::make($input);
        $this->assertSame($statistics, $statistics->stripZeroes());
        $this->assertSame($statistics, $statistics->stripZeroes());
        $this->assertSame($input, $statistics->originalArray());
        $this->assertSame([10, 20, 30], $statistics->numericalArray());
        $this->assertSame(3, $statistics->count());
        $this->assertEqualsWithDelta(30.0, $statistics->weightedMedian([7, 1, 2]), 1e-12);
        $this->assertEqualsWithDelta(
            10 / ((7 / 30) + (1 / 10) + (2 / 20)),
            $statistics->harmonicMean(null, [7, 1, 2]),
            1e-12,
        );
        $this->assertEqualsWithDelta(8 / 3, $statistics->chiSquaredTest([25, 15, 20])["chiSquared"], 1e-12);
    }

    public function test_rank_and_paired_test_currently_use_original_input_after_stripping(): void
    {
        // Characterizes current behavior; a future API may intentionally change it.
        $statistics = Statistics::make([3, 0, 1])->stripZeroes();
        $this->assertSame([3, 1, 2], $statistics->rank());
        $result = $statistics->tTestPaired([1, 1, 1]);
        $this->assertSame(2, $result["degreesOfFreedom"]);
        // scipy.stats.ttest_rel([3, 0, 1], [1, 1, 1]).statistic
        $this->assertEqualsWithDelta(0.37796447300922725, $result["tStatistic"], 1e-12);
    }

    public function test_all_zeroes_can_be_removed_without_changing_original_input(): void
    {
        $statistics = Statistics::make([0, "0", 0.0])->stripZeroes();
        $this->assertSame([0, "0", 0.0], $statistics->originalArray());
        $this->assertSame([], $statistics->numericalArray());
        $this->assertSame(0, $statistics->count());

        $this->expectException(InvalidDataInputException::class);
        $statistics->weightedMedian([]);
    }
}
