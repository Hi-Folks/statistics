<?php

namespace HiFolks\Statistics;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Utils\Arr;

class Statistics
{
    /**
     * Original array (no sorted and with original keys)
     *
     * @var array<mixed>
     */
    private readonly array $originalArray;

    /**
     * Sorted values, with 0 index
     *
     * @var array<mixed>
     */
    private array $values;

    /**
     * The same values as in $values, but in their original order
     *
     * @var array<mixed>
     */
    private array $unsortedValues;

    /**
     * Whether array contains not a numbers
     */
    private ?bool $containsNan = null;

    /**
     * @param  array<mixed>  $values
     */
    public function __construct(
        array $values = [],
    ) {
        $this->values = array_values($values);
        $this->unsortedValues = $this->values;
        $this->originalArray = $values;
        sort($this->values);
    }

    /**
     * @param  array<mixed>  $values
     */
    public static function make(array $values): self
    {
        return new self($values);
    }

    /**
     * Remove '0' values from the array.
     */
    public function stripZeroes(): self
    {
        $this->values = Arr::stripZeroes($this->values);
        $this->unsortedValues = Arr::stripZeroes($this->unsortedValues);

        return $this;
    }

    /**
     * Get the original array.
     *
     * @return mixed[]
     */
    public function originalArray(): array
    {
        return $this->originalArray;
    }

    /**
     * Create a frequencies table.
     * It counts the occurrences of each value in the array
     * For not discrete elements you can try to transform to integer
     *
     * @see Freq::frequencies()
     *
     * @return array<int>
     */
    public function frequencies(bool $transformToInteger = false): array
    {
        return Freq::frequencies($this->values, $transformToInteger);
    }

    /**
     * Return relative frequencies table.
     *
     * @see Freq::relativeFrequencies()
     *
     * @param  int|null  $round whether to round the result
     * @return array<float>
     */
    public function relativeFrequencies(?int $round = null): array
    {
        return Freq::relativeFrequencies($this->values, $round);
    }

    /**
     * Return cumulative relative frequencies table.
     *
     * @see Freq::cumulativeRelativeFrequencies()
     *
     * @return array<float>
     */
    public function cumulativeRelativeFrequencies(): array
    {
        return Freq::cumulativeRelativeFrequencies($this->values);
    }

    /**
     * Return cumulative frequencies table.
     *
     * @see Freq::cumulativeFrequencies()
     *
     * @return array<float>
     */
    public function cumulativeFrequencies(): array
    {
        return Freq::cumulativeFrequencies($this->values);
    }

    /**
     * Get the highest value.
     */
    public function max(): mixed
    {
        if ($this->values === []) {
            return 0;
        }
        return max($this->values);
    }

    /**
     * Get the lowest value.
     */
    public function min(): mixed
    {
        if ($this->values === []) {
            return 0;
        }
        return min($this->values);
    }

    /**
     * Get the range (max value - min value).
     */
    public function range(): int|float
    {
        return $this->max() - $this->min();
    }

    /**
     * Count elements.
     */
    public function count(): int
    {
        return Stat::count($this->values);
    }

    /**
     * Return the arithmetic mean of numeric data.
     *
     * @see Stat::mean()
     */
    public function mean(): int|float|null
    {
        return Stat::mean($this->numericalArray());
    }

    /**
     * Return the trimmed (truncated) mean.
     *
     * @param  float  $proportionToCut  fraction (0..0.5) to trim from each side
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::trimmedMean()
     */
    public function trimmedMean(float $proportionToCut = 0.1, ?int $round = null): float
    {
        return Stat::trimmedMean($this->numericalArray(), $proportionToCut, $round);
    }

    /**
     * Return the median (middle value) of data.
     *
     * @see Stat::median()
     */
    public function median(): mixed
    {
        return Stat::median($this->values);
    }

    /**
     * Return the weighted median.
     *
     * @param  array<int|float>  $weights  array of weights (same length as data, all > 0)
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::weightedMedian()
     */
    public function weightedMedian(array $weights, ?int $round = null): float
    {
        return Stat::weightedMedian($this->unsortedNumericalArray(), $weights, $round);
    }

    /**
     * Estimate the median for grouped data.
     *
     * @param  float  $interval the width of each bin
     *
     * @see Stat::medianGrouped()
     */
    public function medianGrouped(float $interval = 1.0): float
    {
        return Stat::medianGrouped($this->numericalArray(), $interval);
    }

    /**
     * Return the first quartile.
     *
     * @see Stat::firstQuartile()
     */
    public function firstQuartile(): mixed
    {
        return Stat::firstQuartile($this->values);
    }

    /**
     * Return the third quartile.
     *
     * @see Stat::thirdQuartile()
     */
    public function thirdQuartile(): mixed
    {
        return Stat::thirdQuartile($this->values);
    }

    /**
     * Return the interquartile range or midspread.
     */
    public function interquartileRange(): mixed
    {
        return $this->thirdQuartile() - $this->firstQuartile();
    }

    /**
     * Return the most common data point from discrete or nominal data
     *
     * @see Stat::mode()
     */
    public function mode(): mixed
    {
        return Stat::mode($this->values);
    }

    /**
     * Return the standard deviation of the numeric data.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::stdev()
     */
    public function stdev(?int $round = null): float
    {
        return Stat::stdev($this->numericalArray(), $round);
    }

    /**
     * Return the standard error of the mean (SEM).
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::sem()
     */
    public function sem(?int $round = null): float
    {
        return Stat::sem($this->numericalArray(), $round);
    }

    /**
     * Return the confidence interval for the mean using the normal (z) distribution.
     *
     * @param  float  $confidenceLevel the confidence level (e.g. 0.95 for 95%)
     * @param  int|null  $round whether to round the result
     * @return array{0: float, 1: float} [lower bound, upper bound]
     *
     * @see Stat::confidenceInterval()
     */
    public function confidenceInterval(float $confidenceLevel = 0.95, ?int $round = null): array
    {
        return Stat::confidenceInterval($this->numericalArray(), $confidenceLevel, $round);
    }

    /**
     * Return a Student t confidence interval for the mean.
     *
     * @return array{0: float, 1: float} [lower bound, upper bound]
     * @see Stat::tConfidenceInterval()
     */
    public function tConfidenceInterval(float $confidenceLevel = 0.95, ?int $round = null): array
    {
        return Stat::tConfidenceInterval($this->numericalArray(), $confidenceLevel, $round);
    }

    /**
     * Perform a one-sample Z-test for the mean.
     *
     * @param  float  $populationMean  the hypothesized population mean
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  whether to round the results
     * @return array{zScore: float, pValue: float}
     *
     * @see Stat::zTest()
     */
    public function zTest(
        float $populationMean,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        return Stat::zTest($this->numericalArray(), $populationMean, $alternative, $round);
    }

    /**
     * Perform a one-sample t-test for the mean.
     *
     * @param  float  $populationMean  the hypothesized population mean
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  whether to round the results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: int}
     *
     * @see Stat::tTest()
     */
    public function tTest(
        float $populationMean,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        return Stat::tTest($this->numericalArray(), $populationMean, $alternative, $round);
    }

    /**
     * Perform a two-sample independent t-test (Welch's t-test).
     *
     * @param  array<int|float>  $data2  the second sample
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  whether to round the results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: float}
     *
     * @see Stat::tTestTwoSample()
     */
    public function tTestTwoSample(
        array $data2,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        return Stat::tTestTwoSample($this->numericalArray(), $data2, $alternative, $round);
    }

    /**
     * Perform a paired t-test.
     *
     * @param  array<int|float>  $data2  the second set of observations (same length)
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  whether to round the results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: int}
     *
     * @see Stat::tTestPaired()
     */
    public function tTestPaired(
        array $data2,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        return Stat::tTestPaired($this->originalNumericalArray(), $data2, $alternative, $round);
    }

    /**
     * Perform a chi-squared goodness-of-fit test.
     *
     * @param  array<int|float>|null  $expected  expected category counts, or null for uniform expected counts
     * @param  int|null  $round  whether to round the results
     * @return array{chiSquared: float, pValue: float, degreesOfFreedom: int}
     *
     * @see Stat::chiSquaredTest()
     */
    public function chiSquaredTest(?array $expected = null, ?int $round = null): array
    {
        return Stat::chiSquaredTest($this->unsortedNumericalArray(), $expected, $round);
    }

    /**
     * Return the mean absolute deviation (MAD).
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::meanAbsoluteDeviation()
     */
    public function meanAbsoluteDeviation(?int $round = null): float
    {
        return Stat::meanAbsoluteDeviation($this->numericalArray(), $round);
    }

    /**
     * Return the median absolute deviation.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::medianAbsoluteDeviation()
     */
    public function medianAbsoluteDeviation(?int $round = null): float
    {
        return Stat::medianAbsoluteDeviation($this->numericalArray(), $round);
    }

    /**
     * Return the z-scores for each value in the dataset.
     *
     * @param  int|null  $round whether to round each z-score
     * @return array<float>
     *
     * @see Stat::zscores()
     */
    public function zscores(?int $round = null): array
    {
        return Stat::zscores($this->numericalArray(), $round);
    }

    /**
     * Return values that are outliers based on z-score threshold.
     *
     * @param  float  $threshold  absolute z-score threshold (default 3.0)
     * @return array<int|float>
     *
     * @see Stat::outliers()
     */
    public function outliers(float $threshold = 3.0): array
    {
        return Stat::outliers($this->numericalArray(), $threshold);
    }

    /**
     * Return values that are outliers based on the IQR method.
     *
     * @param  float  $factor  IQR multiplier (default 1.5)
     * @return array<int|float>
     *
     * @see Stat::iqrOutliers()
     */
    public function iqrOutliers(float $factor = 1.5): array
    {
        return Stat::iqrOutliers($this->numericalArray(), $factor);
    }

    /**
     * Return the variance from the numeric data
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::variance()
     */
    public function variance(?int $round = null): float
    {
        return Stat::variance($this->numericalArray(), $round);
    }

    /**
     * Return the **population** standard deviation.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::pstdev()
     */
    public function pstdev(?int $round = null): float
    {
        return Stat::pstdev($this->numericalArray(), $round);
    }

    /**
     * Return dispersion of the numeric data.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::pvariance()
     */
    public function pvariance(?int $round = null): float
    {
        return Stat::pvariance($this->numericalArray(), $round);
    }

    /**
     * Return the adjusted Fisher-Pearson sample skewness.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::skewness()
     */
    public function skewness(?int $round = null): float
    {
        return Stat::skewness($this->numericalArray(), $round);
    }

    /**
     * Return the population (biased) skewness.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::pskewness()
     */
    public function pskewness(?int $round = null): float
    {
        return Stat::pskewness($this->numericalArray(), $round);
    }

    /**
     * Return the excess kurtosis (sample formula).
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::kurtosis()
     */
    public function kurtosis(?int $round = null): float
    {
        return Stat::kurtosis($this->numericalArray(), $round);
    }

    /**
     * Return the value at the given percentile.
     *
     * @param  float  $p  percentile in range 0..100
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::percentile()
     */
    public function percentile(float $p, ?int $round = null): float
    {
        return Stat::percentile($this->numericalArray(), $p, $round);
    }

    /**
     * Return ranks for each data point, preserving the original array keys.
     *
     * @see Stat::rank()
     *
     * @return array<int|float>
     */
    public function rank(string $method = Stat::RANK_AVERAGE): array
    {
        return Stat::rank($this->originalNumericalArray(), $method);
    }

    /**
     * Return the percentile rank of a value in the data.
     *
     * @see Stat::percentileRank()
     */
    public function percentileRank(
        int|float $value,
        string $kind = Stat::PERCENTILE_RANK_WEAK,
        ?int $round = null,
    ): float {
        return Stat::percentileRank($this->numericalArray(), $value, $kind, $round);
    }

    /**
     * Return the coefficient of variation (CV%) of the numeric data.
     *
     * @param  int|null  $round whether to round the result
     * @param  bool  $population if true, use population stdev/mean
     *
     * @see Stat::coefficientOfVariation()
     */
    public function coefficientOfVariation(?int $round = null, bool $population = false): float
    {
        return Stat::coefficientOfVariation($this->numericalArray(), $round, $population);
    }

    /**
     * Return the geometric mean of the numeric data.
     *
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::geometricMean()
     */
    public function geometricMean(?int $round = null): float
    {
        return Stat::geometricMean($this->numericalArray(), $round);
    }

    /**
     * Return the harmonic mean of the numeric data.
     *
     * @param  int|null  $round whether to round the result
     * @param  mixed[]  $weights additional weight to the elements (as if there were several of them)
     *
     * @see Stat::harmonicMean()
     */
    public function harmonicMean(?int $round = null, ?array $weights = null): float
    {
        return Stat::harmonicMean($this->unsortedNumericalArray(), $weights, $round);
    }

    /**
     * Returns a string with values joined with a separator
     */
    public function valuesToString(bool|int $sample = false): string
    {
        return Arr::toString($this->values, $sample);
    }

    /**
     * Caching-check for array to be numerical (for some functions).
     *
     * @return array<int|float>
     */
    public function numericalArray(): array
    {
        if ($this->containsNan === null) {
            foreach ($this->values as $value) {
                if (!is_numeric($value)) {
                    $this->containsNan = true;

                    break;
                }
            }
        }
        if ($this->containsNan) {
            throw new InvalidDataInputException("The data must not contain non-number elements.");
        }

        return $this->values;
    }

    /**
     * Same as numericalArray(), but in the original order.
     * Needed when the values are matched by position with weights or expected counts.
     *
     * @return array<int|float>
     */
    private function unsortedNumericalArray(): array
    {
        $this->numericalArray();

        return $this->unsortedValues;
    }

    /**
     * Return the original values as a numerical array.
     *
     * @return array<int|float>
     */
    private function originalNumericalArray(): array
    {
        $numericalArray = [];
        foreach ($this->originalArray as $key => $value) {
            if (!is_numeric($value)) {
                throw new InvalidDataInputException("The data must not contain non-number elements.");
            }
            $numericalArray[$key] = $value + 0;
        }

        return $numericalArray;
    }
}
