<?php

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\TestCase;

class StatisticTest extends TestCase
{
    public function test_can_calculate_statistics(): void
    {
        $s = Statistics::make(
            [98, 90, 70, 18, 92, 92, 55, 83, 45, 95, 88, 76],
        );
        $this->assertEquals(12, $s->count());
        $this->assertEquals(85.5, $s->median());
        $this->assertEquals(58.75, $s->firstQuartile());
        $this->assertEquals(92, $s->thirdQuartile());
        $this->assertEquals(33.25, $s->interquartileRange());
        $this->assertCount(12, $s->originalArray());

        $s = Statistics::make(
            [98, 90, 70, 18, 92, 92, 55, 83, 45, 95, 88],
        );
        $this->assertEquals(11, $s->count());
        $this->assertEquals(88, $s->median());
        $this->assertEquals(55, $s->firstQuartile());
        $this->assertEquals(92, $s->thirdQuartile());
        $this->assertEquals(37, $s->interquartileRange());
        $this->assertCount(11, $s->originalArray());
    }

    public function test_can_calculate_statistics_again(): void
    {
        $s = Statistics::make(
            [3, 5, 4, 7, 5, 2],
        );
        $this->assertEquals(6, $s->count());
        $this->assertEquals(13 / 3, $s->mean());
        $this->assertEquals(4.5, $s->median());
        $this->assertEquals(5, $s->mode());
        $this->assertEquals(2, $s->min());
        $this->assertEquals(7, $s->max());
        $this->assertEquals(5, $s->range());
        $this->assertEquals(2.75, $s->firstQuartile());
        $this->assertEquals(5.5, $s->thirdQuartile());
    }

    public function test_can_calculate_statistics_again_and_again(): void
    {
        $s = Statistics::make(
            [13, 18, 13, 14, 13, 16, 14, 21, 13],
        );
        $this->assertEquals(9, $s->count());
        $this->assertEquals(15, $s->mean());
        $this->assertEquals(14, $s->median());
        $this->assertEquals(13, $s->mode());
        $this->assertEquals(13, $s->min());
        $this->assertEquals(21, $s->max());
        $this->assertEquals(8, $s->range());
        $this->assertEquals(13, $s->firstQuartile());
        $this->assertEquals(17, $s->thirdQuartile());

        $s = Statistics::make(
            [1, 2, 4, 7],
        );
        $this->assertEquals(4, $s->count());
        $this->assertEquals(3.5, $s->mean());
        $this->assertEquals(3, $s->median());
        $this->assertNull($s->mode());
        $this->assertEquals(1, $s->min());
        $this->assertEquals(7, $s->max());
        $this->assertEquals(6, $s->range());
    }

    public function test_can_calculate_mode_of_floats(): void
    {
        $this->assertSame(2.5, Statistics::make([2.5, 1.2, 2.5, 1.7])->mode());
        $this->assertSame(2.5, Statistics::make([0, 2.5, 0.0, 2.5, 0])->stripZeroes()->mode());
    }

    public function test_can_strip_zeros(): void
    {
        $s = Statistics::make(
            [3, 5, 0, 0.1, 4, 7, 5, 2],
        )->stripZeroes();
        $this->assertEquals(7, $s->count());
    }

    public function test_can_calculate_mean(): void
    {
        $s = Statistics::make(
            [3, 5, 4, 7, 5, 2],
        );
        $this->assertEquals(6, $s->count());
        $this->assertEquals(13 / 3, $s->mean());

        $s = Statistics::make([]);
        $this->assertEquals(0, $s->count());
        $this->expectException(InvalidDataInputException::class);
        $s->mean();
    }

    public function test_can_calculate_mean_again(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 4]);
        $this->assertEquals(2.8, $s->mean());

        $s = Statistics::make([-1.0, 2.5, 3.25, 5.75]);
        $this->assertEquals(2.625, $s->mean());

        $s = Statistics::make([0.5, 0.75, 0.625, 0.375]);
        $this->assertEquals(0.5625, $s->mean());

        $s = Statistics::make([3.5, 4.0, 5.25]);
        $this->assertEquals(4.25, $s->mean());
    }

    public function test_can_values_to_string(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 4]);
        $this->assertEquals("1,2,3,4,4", $s->valuesToString(false));
        $this->assertEquals("1,2,3", $s->valuesToString(3));
    }

    public function test_calculates_population_standard_deviation(): void
    {
        $this->assertEquals(
            0.986893273527251,
            Statistics::make([1.5, 2.5, 2.5, 2.75, 3.25, 4.75])->pstdev(),
        );
        $this->assertEquals(
            2.4495,
            Statistics::make([1, 2, 4, 5, 8])->pstdev(4),
        );
        $this->assertEquals(0, Statistics::make([1])->pstdev());
        $this->assertEquals(0.8291562, Statistics::make([1, 2, 3, 3])->pstdev(7));
    }

    public function test_calculates_population_standard_deviation_with_empty_array(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([])->pstdev();
    }

    public function test_calculates_sample_standard_deviation(): void
    {
        $this->assertEquals(
            1.0810874155219827,
            Statistics::make([1.5, 2.5, 2.5, 2.75, 3.25, 4.75])->stdev(),
        );
        $this->assertEquals(2, Statistics::make([1, 2, 2, 4, 6])->stdev());
        $this->assertEquals(2.7386, Statistics::make([1, 2, 4, 5, 8])->stdev(4));
    }

    public function test_calculates_sample_standard_deviation_with_empty_array(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([])->stdev();
    }

    public function test_calculates_sample_standard_deviation_with_single_element(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([1])->stdev();
    }

    public function test_calculates_variance(): void
    {
        $this->assertEquals(
            1.3720238095238095,
            Statistics::make([2.75, 1.75, 1.25, 0.25, 0.5, 1.25, 3.5])->variance(),
        );
    }

    public function test_calculates_pvariance(): void
    {
        $this->assertEquals(
            1.25,
            Statistics::make([0.0, 0.25, 0.25, 1.25, 1.5, 1.75, 2.75, 3.25])->pvariance(),
        );
        $this->assertEquals(0.6875, Statistics::make([1, 2, 3, 3])->pvariance());
    }

    public function test_calculates_skewness(): void
    {
        $this->assertEqualsWithDelta(0.0, Statistics::make([1, 2, 3, 4, 5])->skewness(), 1e-10);
    }

    public function test_calculates_pskewness(): void
    {
        $this->assertEqualsWithDelta(0.0, Statistics::make([1, 2, 3, 4, 5])->pskewness(), 1e-10);
    }

    public function test_calculates_kurtosis(): void
    {
        // Uniform-like data: negative excess kurtosis
        $this->assertLessThan(0, Statistics::make([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])->kurtosis());
    }

    public function test_calculates_geometric_mean(): void
    {
        $this->assertEquals(36, Statistics::make([54, 24, 36])->geometricMean(2));
        $this->assertEquals(6.81, Statistics::make([4, 8, 3, 9, 17])->geometricMean(2));
    }

    public function test_calculates_geometric_mean_with_empty_array(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([])->geometricMean();
    }

    public function test_calculates_harmonic_mean(): void
    {
        $this->assertEquals(48.0, Statistics::make([40, 60])->harmonicMean(1));
    }

    public function test_harmonic_mean_matches_weights_with_unsorted_data(): void
    {
        // 10 / (7/60 + 3/40)
        $this->assertSame(52.2, Statistics::make([60, 40])->harmonicMean(1, [7, 3]));
        $this->assertSame(52.2, Statistics::make([40, 60])->harmonicMean(1, [3, 7]));
    }

    public function test_calculates_harmonic_mean_with_empty_array(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([])->harmonicMean();
    }

    public function test_can_distinct_numeric_array(): void
    {
        $this->assertEquals([1, 2, 3], Statistics::make([1, 2, 3])->numericalArray());
        $this->assertEquals([1, "2", 3], Statistics::make([1, "2", 3])->numericalArray());
        $this->assertEquals([], Statistics::make([])->numericalArray());
        $this->expectException(InvalidDataInputException::class);
        Statistics::make([1, "some string", 3])->numericalArray();
    }

    public function test_median_grouped(): void
    {
        $result = Statistics::make([1, 2, 2, 3, 4, 4, 4, 5])->medianGrouped();
        $this->assertIsFloat($result);
        $this->assertEquals(3.5, $result);
    }

    public function test_max_with_empty_array(): void
    {
        $this->assertEquals(0, Statistics::make([])->max());
    }

    public function test_min_with_empty_array(): void
    {
        $this->assertEquals(0, Statistics::make([])->min());
    }

    public function test_percentile(): void
    {
        $s = Statistics::make([10, 20, 30, 40, 50, 60, 70, 80, 90, 100]);
        $this->assertEqualsWithDelta($s->median(), $s->percentile(50), 1e-10);
        $this->assertEqualsWithDelta($s->firstQuartile(), $s->percentile(25), 1e-10);
        $this->assertEqualsWithDelta($s->thirdQuartile(), $s->percentile(75), 1e-10);
    }

    public function test_percentile_with_rounding(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 5, 6, 7, 8, 9, 10]);
        $result = $s->percentile(33, 2);
        $this->assertEquals(round($result, 2), $result);
    }

    public function test_rank(): void
    {
        $s = Statistics::make([30, 10, 20, 20]);

        $this->assertSame([4, 1, 2.5, 2.5], $s->rank());
        $this->assertSame([3, 1, 2, 2], $s->rank(Stat::RANK_DENSE));
    }

    public function test_rank_with_numeric_string_data(): void
    {
        $s = Statistics::make(["first" => "30", "second" => "10", "third" => "20", "fourth" => "20"]);

        $this->assertSame(["first" => 4, "second" => 1, "third" => 2.5, "fourth" => 2.5], $s->rank());
        $this->assertSame(["first" => 3, "second" => 1, "third" => 2, "fourth" => 2], $s->rank(Stat::RANK_DENSE));
    }

    public function test_rank_with_non_numeric_data_throws(): void
    {
        $this->expectException(InvalidDataInputException::class);

        Statistics::make([1, "not numeric", 3])->rank();
    }

    public function test_percentile_rank(): void
    {
        $s = Statistics::make([10, 20, 20, 30, 40]);

        $this->assertEquals(60.0, $s->percentileRank(20));
        $this->assertEquals(20.0, $s->percentileRank(20, Stat::PERCENTILE_RANK_STRICT));
    }

    public function test_coefficient_of_variation(): void
    {
        $s = Statistics::make([10, 20, 30, 40, 50]);
        $cv = $s->coefficientOfVariation();
        $this->assertGreaterThan(0, $cv);

        $cvPop = $s->coefficientOfVariation(population: true);
        $this->assertLessThan($cv, $cvPop);
    }

    public function test_coefficient_of_variation_with_rounding(): void
    {
        $s = Statistics::make([10, 20, 30, 40, 50]);
        $result = $s->coefficientOfVariation(2);
        $this->assertEquals(round($result, 2), $result);
    }

    public function test_trimmed_mean(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 5, 6, 7, 8, 9, 100]);
        // 10% trim removes 1 element from each side → mean of [2..9]
        $this->assertEqualsWithDelta(5.5, $s->trimmedMean(0.1), 1e-10);
    }

    public function test_trimmed_mean_with_rounding(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 5, 6, 7, 8, 9, 10]);
        $result = $s->trimmedMean(0.2, 2);
        $this->assertEquals(round($result, 2), $result);
    }

    public function test_weighted_median(): void
    {
        $s = Statistics::make([1, 2, 3]);
        // Equal weights → same as regular median
        $this->assertEqualsWithDelta(2.0, $s->weightedMedian([1, 1, 1]), 1e-10);
        // Heavy weight on 3 → weighted median is 3
        $this->assertEqualsWithDelta(3.0, $s->weightedMedian([1, 1, 10]), 1e-10);
    }

    public function test_weighted_median_matches_weights_with_unsorted_data(): void
    {
        // Heavy weight on 3
        $this->assertSame(3.0, Statistics::make([3, 1, 2])->weightedMedian([10, 1, 1]));
        $this->assertSame(3.0, Statistics::make(["a" => 3, "b" => 1, "c" => 2])->weightedMedian([10, 1, 1]));
    }

    public function test_weighted_median_matches_weights_after_strip_zeroes(): void
    {
        $s = Statistics::make([3, 0, 1, 2])->stripZeroes();
        $this->assertSame(3.0, $s->weightedMedian([10, 1, 1]));
    }

    public function test_sem(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $expected = Stat::stdev([2, 4, 4, 4, 5, 5, 7, 9]) / sqrt(8);
        $this->assertEqualsWithDelta($expected, $s->sem(), 1e-10);
    }

    public function test_confidence_interval(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        [$lower, $upper] = $s->confidenceInterval();
        [$expectedLower, $expectedUpper] = Stat::confidenceInterval([2, 4, 4, 4, 5, 5, 7, 9]);
        $this->assertEqualsWithDelta($expectedLower, $lower, 1e-10);
        $this->assertEqualsWithDelta($expectedUpper, $upper, 1e-10);
    }

    public function test_confidence_interval_with_params(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        [$lower, $upper] = $s->confidenceInterval(confidenceLevel: 0.99, round: 2);
        [$expectedLower, $expectedUpper] = Stat::confidenceInterval(
            [2, 4, 4, 4, 5, 5, 7, 9],
            confidenceLevel: 0.99,
            round: 2,
        );
        $this->assertSame($expectedLower, $lower);
        $this->assertSame($expectedUpper, $upper);
    }

    public function test_mean_absolute_deviation(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 5]);
        $this->assertEqualsWithDelta(1.2, $s->meanAbsoluteDeviation(), 1e-10);
    }

    public function test_median_absolute_deviation(): void
    {
        $s = Statistics::make([1, 2, 3, 4, 5]);
        $this->assertEqualsWithDelta(1.0, $s->medianAbsoluteDeviation(), 1e-10);
    }

    public function test_zscores(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $zscores = $s->zscores();
        $this->assertCount(8, $zscores);
        $this->assertEqualsWithDelta(0.0, array_sum($zscores), 1e-10);
    }

    public function test_outliers(): void
    {
        $s = Statistics::make([10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 100]);
        $this->assertContains(100, $s->outliers());
    }

    public function test_iqr_outliers(): void
    {
        $s = Statistics::make([110.2, 112.5, 108.9, 115.3, 111.7, 114.0, 109.8, 113.6, 200.0, 50.0]);
        $outliers = $s->iqrOutliers();
        $this->assertContains(200.0, $outliers);
        $this->assertContains(50.0, $outliers);
    }

    public function test_z_test(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $result = $s->zTest(3.0);
        $expected = Stat::zTest([2, 4, 4, 4, 5, 5, 7, 9], 3.0);
        $this->assertEqualsWithDelta($expected["zScore"], $result["zScore"], 1e-10);
        $this->assertEqualsWithDelta($expected["pValue"], $result["pValue"], 1e-10);
    }

    public function test_z_test_with_params(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $result = $s->zTest(3.0, Alternative::Greater, round: 4);
        $expected = Stat::zTest([2, 4, 4, 4, 5, 5, 7, 9], 3.0, Alternative::Greater, round: 4);
        $this->assertSame($expected["zScore"], $result["zScore"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
    }

    public function test_t_test(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $result = $s->tTest(3.0);
        $expected = Stat::tTest([2, 4, 4, 4, 5, 5, 7, 9], 3.0);
        $this->assertEqualsWithDelta($expected["tStatistic"], $result["tStatistic"], 1e-10);
        $this->assertEqualsWithDelta($expected["pValue"], $result["pValue"], 1e-10);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_t_test_with_params(): void
    {
        $s = Statistics::make([2, 4, 4, 4, 5, 5, 7, 9]);
        $result = $s->tTest(3.0, Alternative::Greater, round: 4);
        $expected = Stat::tTest([2, 4, 4, 4, 5, 5, 7, 9], 3.0, Alternative::Greater, round: 4);
        $this->assertSame($expected["tStatistic"], $result["tStatistic"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_t_test_two_sample(): void
    {
        $data = [12, 14, 15, 16, 17];
        $data2 = [9, 10, 11, 13, 14];
        $s = Statistics::make($data);

        $result = $s->tTestTwoSample($data2, Alternative::Greater, round: 4);
        $expected = Stat::tTestTwoSample($data, $data2, Alternative::Greater, round: 4);

        $this->assertSame($expected["tStatistic"], $result["tStatistic"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_t_test_paired(): void
    {
        $before = [88, 92, 94, 89, 91];
        $after = [84, 90, 91, 86, 88];
        $s = Statistics::make($before);

        $result = $s->tTestPaired($after, Alternative::Greater, round: 4);
        $expected = Stat::tTestPaired($before, $after, Alternative::Greater, round: 4);

        $this->assertSame($expected["tStatistic"], $result["tStatistic"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_t_test_paired_with_numeric_string_data(): void
    {
        $before = ["88", "92", "94", "89", "91"];
        $numericBefore = [88, 92, 94, 89, 91];
        $after = [84, 90, 91, 86, 88];
        $s = Statistics::make($before);

        $result = $s->tTestPaired($after, Alternative::Greater, round: 4);
        $expected = Stat::tTestPaired($numericBefore, $after, Alternative::Greater, round: 4);

        $this->assertSame($expected["tStatistic"], $result["tStatistic"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_chi_squared_test(): void
    {
        $data = [18, 32, 50];
        $expectedCounts = [20, 30, 50];
        $s = Statistics::make($data);

        $result = $s->chiSquaredTest($expectedCounts, 4);
        $expected = Stat::chiSquaredTest($data, $expectedCounts, 4);

        $this->assertSame($expected["chiSquared"], $result["chiSquared"]);
        $this->assertSame($expected["pValue"], $result["pValue"]);
        $this->assertSame($expected["degreesOfFreedom"], $result["degreesOfFreedom"]);
    }

    public function test_chi_squared_test_matches_expected_counts_with_unsorted_data(): void
    {
        // Observed counts equal to the expected ones
        $result = Statistics::make([50, 20, 30])->chiSquaredTest([50, 20, 30]);

        $this->assertSame(0.0, $result["chiSquared"]);
        $this->assertSame(1.0, $result["pValue"]);
        $this->assertSame(2, $result["degreesOfFreedom"]);
    }
}
