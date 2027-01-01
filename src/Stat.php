<?php

namespace HiFolks\Statistics;

use HiFolks\Statistics\Enums\Alternative;
use HiFolks\Statistics\Enums\KdeKernel;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\NormalDist;
use HiFolks\Statistics\StudentT;
use HiFolks\Statistics\Utils\Math;

class Stat
{
    final public const MEDIAN_TYPE_LOW = "LOW";

    final public const MEDIAN_TYPE_HIGH = "HIGH";

    final public const MEDIAN_TYPE_MIDDLE = "MIDDLE";

    final public const RANK_AVERAGE = "average";

    final public const RANK_MIN = "min";

    final public const RANK_MAX = "max";

    final public const RANK_DENSE = "dense";

    final public const RANK_ORDINAL = "ordinal";

    final public const PERCENTILE_RANK_WEAK = "weak";

    final public const PERCENTILE_RANK_STRICT = "strict";

    final public const PERCENTILE_RANK_MEAN = "mean";

    final public const PERCENTILE_RANK_RANK = "rank";

    /**
     * Count the element in the array
     *
     * @param  mixed[]  $data
     */
    public static function count(array $data): int
    {
        return count($data);
    }

    /**
     * Return the sample arithmetic mean of numeric data
     * The arithmetic mean is the sum of the data divided by the number of data points.
     * It is commonly called “the average”,
     * although it is only one of many different mathematical averages.
     * It is a measure of the central location of the data.
     * If data is empty, null is returned
     *
     * @param  array<int|float>  $data array of data
     * @return int|float|null arithmetic mean
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function mean(array $data): int|float|null
    {
        $sum = 0;
        if (self::count($data) === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if (array_filter($data, is_string(...)) !== []) {
            throw new InvalidDataInputException(
                "The data array contains a string.",
            );
        }
        $sum = array_sum($data);

        return $sum / self::count($data);
    }

    /**
     * Calculate the float number arithmetic mean of a float numbers dataset with optional weights and precision.
     *
     * Supports both unweighted and weighted means. Automatically casts values to float.
     * Returns `null` if the input data is empty.
     *
     * @param  array<float>  $data Array of floating numbers
     * @param  null|array<float>  $weights Optional array of weights (same length as $data).
     * @param null|int $precision Optional number of decimal places to round the result (default is null, no round() is applied).
     * @return float|null arithmetic mean
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function fmean(
        array $data,
        ?array $weights = null,
        ?int $precision = null,
    ): ?float {
        $sum = 0;
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }

        // Unweighted mean
        if ($weights === null) {
            $sum = array_sum(array_map(floatval(...), $data));
            $count = count($data);
            if ($precision) {
                return round($sum / $count, $precision);
            }
            return $sum / $count;
        }

        // Check lengths
        if ($count !== count($weights)) {
            throw new InvalidDataInputException(
                "The data and weights must be the same length",
            );
        }

        $weightedSum = 0.0;
        $weightTotal = 0.0;
        foreach ($data as $i => $value) {
            $w = floatval($weights[$i]);
            $weightedSum += floatval($value) * $w;
            $weightTotal += $w;
        }

        if ($weightTotal == 0) {
            throw new InvalidDataInputException(
                "The sum of weights must be non-zero",
            );
        }

        if ($precision) {
            return round($weightedSum / $weightTotal, $precision);
        }
        return $weightedSum / $weightTotal;
    }

    /**
     * Return the trimmed (truncated) mean of the data.
     * Computes the mean after removing the lowest and highest fraction of values.
     * This is a robust measure of central tendency, less sensitive to outliers.
     *
     * @param  array<int|float>  $data
     * @param  float  $proportionToCut  fraction (0..0.5) to trim from each side
     * @param  int|null  $round whether to round the result
     * @return float the trimmed mean
     *
     * @throws InvalidDataInputException if the data is empty, or proportionToCut is out of range,
     *         or trimming would remove all elements
     */
    public static function trimmedMean(
        array $data,
        float $proportionToCut = 0.1,
        ?int $round = null,
    ): float {
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if ($proportionToCut < 0 || $proportionToCut >= 0.5) {
            throw new InvalidDataInputException(
                "proportionToCut must be in the range [0, 0.5).",
            );
        }

        sort($data);
        $trimCount = (int) floor($count * $proportionToCut);
        $trimmedData = array_slice($data, $trimCount, $count - (2 * $trimCount));

        if ($trimmedData === []) {
            // @codeCoverageIgnoreStart
            throw new InvalidDataInputException(
                "Trimming removed all elements.",
            );

            // @codeCoverageIgnoreEnd
        }

        return Math::round(
            array_sum($trimmedData) / count($trimmedData),
            $round,
        );
    }

    /**
     * Return the median (middle value) of data,
     * using the common “mean of middle two” method.
     *
     * @param  mixed[]  $data
     * @return mixed median of the data
     * @throws InvalidDataInputException if the data is empty
     */
    public static function median(
        array $data,
        string $medianType = self::MEDIAN_TYPE_MIDDLE,
    ): mixed {
        sort($data);
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        $index = (int) floor($count / 2); // cache the index
        if (($count & 1) !== 0) {
            // count is odd
            return $data[$index];
        }

        // count is even
        return match ($medianType) {
            self::MEDIAN_TYPE_LOW => $data[$index - 1],
            self::MEDIAN_TYPE_HIGH => $data[$index],
            default => ($data[$index - 1] + $data[$index]) / 2,
        };
    }

    /**
     * Return the weighted median of the data.
     * The weighted median is the value where the cumulative weight
     * reaches 50% of the total weight.
     *
     * @param  array<int|float>  $data
     * @param  array<int|float>  $weights  array of weights (same length as $data, all > 0)
     * @param  int|null  $round whether to round the result
     * @return float the weighted median
     *
     * @throws InvalidDataInputException if the data is empty, weights length mismatches,
     *         or any weight is not positive
     */
    public static function weightedMedian(array $data, array $weights, ?int $round = null): float
    {
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if ($count !== count($weights)) {
            throw new InvalidDataInputException(
                "Data and weights must have the same number of elements.",
            );
        }

        // Validate weights and pair with data
        $paired = [];
        for ($i = 0; $i < $count; $i++) {
            if (!is_numeric($weights[$i]) || $weights[$i] <= 0) {
                throw new InvalidDataInputException(
                    "All weights must be positive numbers.",
                );
            }
            $paired[] = [(float) $data[$i], (float) $weights[$i]];
        }

        // Sort by value
        usort($paired, fn(array $a, array $b): int => $a[0] <=> $b[0]);

        $totalWeight = array_sum($weights);
        $halfWeight = $totalWeight / 2.0;
        $cumulative = 0.0;

        for ($i = 0; $i < $count; $i++) {
            $cumulative += $paired[$i][1];
            if ($cumulative > $halfWeight) {
                return Math::round($paired[$i][0], $round);
            }
            if ($cumulative === $halfWeight && ($i + 1) < $count) {
                // Exactly at the midpoint — average with the next value
                return Math::round(($paired[$i][0] + $paired[$i + 1][0]) / 2.0, $round);
            }
        }

        // @codeCoverageIgnoreStart
        // Fallback: last element (all weight in one point)
        /** @var array{float, float} $last */
        $last = end($paired);

        return Math::round($last[0], $round);

        // @codeCoverageIgnoreEnd
    }

    /**
     * Estimate the median for grouped data that has been binned
     * around the midpoints of consecutive, fixed-width intervals.
     *
     * Uses interpolation within the median interval:
     * L + interval * (n/2 - cf) / f
     *
     * where:
     * - L is the lower limit of the median interval
     * - cf is the cumulative frequency of the preceding interval
     * - f is the number of elements in the median interval
     *
     * @param  array<int|float>  $data
     * @param  float  $interval the width of each bin
     * @return float the estimated median for grouped data
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function medianGrouped(
        array $data,
        float $interval = 1.0,
    ): float {
        sort($data);
        $n = count($data);
        if ($n === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }

        // Find the value at the midpoint (midpoint of the class interval)
        $x = (float) $data[intdiv($n, 2)];

        // Find where all the x values occur in the sorted data
        // All x will lie within data[i:j]
        $i = self::bisectLeft($data, $x);
        $j = self::bisectRight($data, $x, $i);

        // Lower limit of the median interval
        $L = $x - ($interval / 2.0);
        // Cumulative frequency of the preceding interval
        $cf = $i;
        // Number of elements in the median interval
        $f = $j - $i;

        return $L + (($interval * (($n / 2.0) - $cf)) / $f);
    }

    /**
     * Binary search: find the leftmost position where $target can be inserted
     * in $data while keeping it sorted.
     *
     * @param  array<int|float>  $data sorted array
     * @param  float  $target value to locate
     */
    private static function bisectLeft(array $data, float $target): int
    {
        $lo = 0;
        $hi = count($data);
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if ($data[$mid] < $target) {
                $lo = $mid + 1;
            } else {
                $hi = $mid;
            }
        }

        return $lo;
    }

    /**
     * Binary search: find the rightmost position where $target can be inserted
     * in $data while keeping it sorted.
     *
     * @param  array<int|float>  $data sorted array
     * @param  float  $target value to locate
     * @param  int  $lo lower bound for the search
     */
    private static function bisectRight(
        array $data,
        float $target,
        int $lo = 0,
    ): int {
        $hi = count($data);
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if ($data[$mid] <= $target) {
                $lo = $mid + 1;
            } else {
                $hi = $mid;
            }
        }

        return $lo;
    }

    /**
     * Return the low median of data.
     * The low median is always a member of the data set.
     * When the number of data points is odd, the middle value is returned.
     * When it is even, the smaller of the two middle values is returned.
     *
     * @param  mixed[]  $data
     *
     * @see Stat::median()
     *
     * @return mixed low median of the data
     */
    public static function medianLow(array $data): mixed
    {
        return self::median($data, self::MEDIAN_TYPE_LOW);
    }

    /**
     * Return the high median of data.
     * The high median is always a member of the data set.
     * When the number of data points is odd, the middle value is returned.
     * When it is even, the larger of the two middle values is returned.
     *
     * @param  mixed[]  $data
     *
     * @see Stat::median()
     *
     * @return mixed high median of the data
     */
    public static function medianHigh(array $data): mixed
    {
        return self::median($data, self::MEDIAN_TYPE_HIGH);
    }

    /**
     * Return the most common data point from discrete or nominal data.
     * The mode (when it exists) is the most typical value and serves as a measure of central location.
     * If there are multiple modes with the same frequency, returns the smallest one.
     * Integers, floats, strings and booleans are counted. Any other value is left out.
     * Equal numbers of different types count as one value, returned as it first appears in the data.
     *
     * @param  mixed[]  $data
     * @param  bool  $multimode whether to return all the modes
     * @return mixed|mixed[]|null the most common data point, array of them or null, if there is no mode
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function mode(array $data, bool $multimode = false): mixed
    {
        if ($data === []) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        $values = [];
        $frequencies = [];
        foreach ($data as $value) {
            $key = self::countingKey($value);
            if ($key === null) {
                continue;
            }
            $values[$key] ??= $value;
            $frequencies[$key] = ($frequencies[$key] ?? 0) + 1;
        }
        $sameMode = true;
        foreach ($frequencies as $value) {
            if ($value > 1) {
                $sameMode = false;

                break;
            }
        }
        if ($sameMode) {
            return null;
        }

        $highestFreq = max($frequencies);
        $modes = [];
        foreach (array_keys($frequencies, $highestFreq, true) as $key) {
            $modes[] = $values[$key];
        }
        usort(
            $modes,
            static fn(mixed $a, mixed $b): int => (is_bool($a) ? (int) $a : $a) <=> (is_bool($b) ? (int) $b : $b),
        );
        if ($multimode) {
            return $modes;
        }

        return $modes[0];
    }

    /**
     * Return the array key that stands for a value when values are counted, or null if it can't be counted.
     * Numbers and booleans that are equal share a key, so 2.0 counts with 2 and true counts with 1.
     * A string never shares a key with a number.
     */
    private static function countingKey(mixed $value): int|string|null
    {
        if (is_string($value)) {
            return "s" . $value;
        }
        if (is_int($value) || is_bool($value)) {
            return (int) $value;
        }
        if (!is_float($value)) {
            return null;
        }
        if ($value >= PHP_INT_MIN && $value < PHP_INT_MAX && floor($value) === $value) {
            return (int) $value;
        }

        // The 8 bytes of the float, since its text depends on the precision setting.
        return "f" . pack("E", $value);
    }

    /**
     * Return a list of the most frequently occurring values
     *
     * @param  mixed[]  $data
     *
     * @see Stat::mode()
     *
     * @return mixed[]|null array of the most common data points or null, if all elements occurs once
     */
    public static function multimode(array $data): ?array
    {
        return self::mode($data, true);
    }

    /**
     * Return the quantiles of the data.
     *
     * @param  mixed[]  $data
     * @param  int  $n number of intervals; 1 returns no cut points
     * @param  int|null  $round whether to round the result
     * @param  string  $method 'exclusive' (default) or 'inclusive'
     * @return mixed[] array of quantiles
     *
     * @throws InvalidDataInputException if number of quantiles is less than 1, or the data size is less than 2, or the method is invalid
     */
    public static function quantiles(
        array $data,
        int $n = 4,
        ?int $round = null,
        string $method = "exclusive",
    ): array {
        $count = self::count($data);
        if ($count < 2 || $n < 1) {
            throw new InvalidDataInputException(
                "The data must contain at least 2 elements and the number of intervals must be at least 1.",
            );
        }

        if ($method !== "exclusive" && $method !== "inclusive") {
            throw new InvalidDataInputException(
                "Invalid method '{$method}'. Must be 'exclusive' or 'inclusive'.",
            );
        }

        if ($n === 1) {
            return [];
        }

        sort($data);
        $result = [];

        if ($method === "inclusive") {
            $m = $count - 1;
            foreach (range(1, $n - 1) as $i) {
                $j = intdiv($i * $m, $n);
                $delta = ($i * $m) - ($j * $n);
                $interpolated = (($data[$j] * ($n - $delta)) + ($data[$j + 1] * $delta)) / $n;
                $result[] = Math::round($interpolated, $round);
            }
        } else {
            $m = $count + 1;
            foreach (range(1, $n - 1) as $i) {
                $j = (int) floor(($i * $m) / $n);
                if ($j < 1) {
                    $j = 1;
                } elseif ($j > ($count - 1)) {
                    $j = $count - 1;
                }
                $delta = ($i * $m) - ($j * $n);
                $interpolated = (($data[$j - 1] * ($n - $delta)) + ($data[$j] * $delta)) / $n;
                $result[] = Math::round($interpolated, $round);
            }
        }

        return $result;
    }

    /**
     * Return the first or lower quartile a.k.a. 25th percentile.
     *
     * @param  mixed[]  $data
     *
     * @see Stat::quantiles()
     *
     * @return mixed the first quartile
     */
    public static function firstQuartile(array $data, ?int $round = null): mixed
    {
        $quartiles = self::quantiles($data, 4, $round);

        return $quartiles[0];
    }

    /**
     * Return the third or upper quartile a.k.a. 75th percentile.
     *
     * @param  mixed[]  $data
     *
     * @see Stat::quantiles()
     *
     * @return mixed the third quartile
     */
    public static function thirdQuartile(array $data): mixed
    {
        $quartiles = self::quantiles($data, 4);

        return $quartiles[2];
    }

    /**
     * Return the value at the given percentile of the data.
     *
     * Uses linear interpolation between adjacent data points,
     * consistent with the exclusive quantile method.
     *
     * @param  array<int|float>  $data
     * @param  float  $p  percentile in range 0..100
     * @param  int|null  $round whether to round the result
     * @return float the interpolated value at the given percentile
     *
     * @throws InvalidDataInputException if the data has fewer than 2 elements or p is out of range
     */
    public static function percentile(
        array $data,
        float $p,
        ?int $round = null,
    ): float {
        $count = self::count($data);
        if ($count < 2) {
            throw new InvalidDataInputException(
                "Percentile requires at least 2 data points.",
            );
        }
        if ($p < 0 || $p > 100) {
            throw new InvalidDataInputException(
                "Percentile must be between 0 and 100.",
            );
        }

        sort($data);

        // Exclusive method: rank = p/100 * (n + 1), 1-based index
        $rank = ($p / 100) * ($count + 1);

        if ($rank <= 1) {
            return Math::round((float) $data[0], $round);
        }
        if ($rank >= $count) {
            return Math::round((float) $data[$count - 1], $round);
        }

        $lower = (int) floor($rank) - 1;
        $fraction = $rank - floor($rank);
        $interpolated = $data[$lower] + ($fraction * ($data[$lower + 1] - $data[$lower]));

        return Math::round($interpolated, $round);
    }

    /**
     * Return ranks for each data point, preserving the original array keys.
     *
     * Rank values are 1-based. Ties can be handled with the following methods:
     * - average: average rank for tied values
     * - min: lowest rank in the tied group
     * - max: highest rank in the tied group
     * - dense: consecutive ranks without gaps
     * - ordinal: ranks by sorted order, with ties ordered by original input order
     *
     * @param  array<mixed>  $data
     * @return array<array-key, int|float>
     *
     * @throws InvalidDataInputException if the data is empty or method is invalid
     */
    public static function rank(
        array $data,
        string $method = self::RANK_AVERAGE,
    ): array {
        if ($data === []) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if (!in_array(
            $method,
            [
                self::RANK_AVERAGE,
                self::RANK_MIN,
                self::RANK_MAX,
                self::RANK_DENSE,
                self::RANK_ORDINAL,
            ],
            true,
        )) {
            throw new InvalidDataInputException("Invalid rank method.");
        }
        if (array_filter($data, fn(mixed $value): bool => !is_int($value) && !is_float($value)) !== []) {
            throw new InvalidDataInputException(
                "The data array contains a non-numeric value.",
            );
        }

        $indexed = [];
        $position = 0;
        foreach ($data as $key => $value) {
            $indexed[] = [
                "key" => $key,
                "position" => $position,
                "value" => $value,
            ];
            $position++;
        }

        usort(
            $indexed,
            fn(array $a, array $b): int => (
                $a["value"] <=> $b["value"]
                ?: $a["position"] <=> $b["position"]
            ),
        );

        $ranks = array_fill_keys(array_keys($data), 0);
        if ($method === self::RANK_ORDINAL) {
            foreach ($indexed as $i => $item) {
                $ranks[$item["key"]] = $i + 1;
            }

            return $ranks;
        }

        $denseRank = 1;
        $count = count($indexed);
        for ($i = 0; $i < $count;) {
            $j = $i + 1;
            while ($j < $count && $indexed[$j]["value"] == $indexed[$i]["value"]) {
                $j++;
            }

            $minRank = $i + 1;
            $maxRank = $j;
            $rank = match ($method) {
                self::RANK_MIN => $minRank,
                self::RANK_MAX => $maxRank,
                self::RANK_DENSE => $denseRank,
                default => ($minRank + $maxRank) / 2,
            };

            for ($k = $i; $k < $j; $k++) {
                $ranks[$indexed[$k]["key"]] = $rank;
            }

            $denseRank++;
            $i = $j;
        }

        return $ranks;
    }

    /**
     * Return the percentile rank of a value in the data.
     *
     * Supported kinds:
     * - weak: percentage of values less than or equal to value
     * - strict: percentage of values strictly less than value
     * - mean: average of weak and strict percentile ranks
     * - rank: average percentage rank for exact matches, falling back to mean when value is absent
     *
     * @param  array<mixed>  $data
     * @param  int|null  $round whether to round the result
     *
     * @throws InvalidDataInputException if the data is empty or kind is invalid
     */
    public static function percentileRank(
        array $data,
        int|float $value,
        string $kind = self::PERCENTILE_RANK_WEAK,
        ?int $round = null,
    ): float {
        if ($data === []) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if (!in_array(
            $kind,
            [
                self::PERCENTILE_RANK_WEAK,
                self::PERCENTILE_RANK_STRICT,
                self::PERCENTILE_RANK_MEAN,
                self::PERCENTILE_RANK_RANK,
            ],
            true,
        )) {
            throw new InvalidDataInputException("Invalid percentile rank kind.");
        }
        if (array_filter($data, fn(mixed $item): bool => !is_int($item) && !is_float($item)) !== []) {
            throw new InvalidDataInputException(
                "The data array contains a non-numeric value.",
            );
        }

        $count = count($data);
        $strictCount = 0;
        $weakCount = 0;
        $equalCount = 0;
        foreach ($data as $item) {
            if ($item < $value) {
                $strictCount++;
                $weakCount++;
                continue;
            }
            if ($item == $value) {
                $weakCount++;
                $equalCount++;
            }
        }

        $strict = ($strictCount / $count) * 100;
        $weak = ($weakCount / $count) * 100;

        $percentileRank = match ($kind) {
            self::PERCENTILE_RANK_STRICT => $strict,
            self::PERCENTILE_RANK_MEAN => ($strict + $weak) / 2,
            self::PERCENTILE_RANK_RANK => $equalCount > 0
                ? ((($strictCount + 1 + $strictCount + $equalCount) / 2) / $count) * 100
                : ($strict + $weak) / 2,
            default => $weak,
        };

        return Math::round($percentileRank, $round);
    }

    /**
     * Return the **population** standard deviation,
     * a measure of the amount of variation or dispersion of a set of values.
     * A low standard deviation indicates that
     * the values tend to be close to the mean of the set,
     * while a high standard deviation indicates that
     * the values are spread out over a wider range.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::pvariance()
     *
     * @return float the population standard deviation
     */
    public static function pstdev(array $data, ?int $round = null): float
    {
        $variance = self::pvariance($data);

        return Math::round(sqrt($variance), $round);
    }

    /**
     * Return dispersion of the numeric data.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float the dispersion of the data
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function pvariance(
        array $data,
        ?int $round = null,
        int|float|null $mu = null,
    ): float {
        $num_of_elements = self::count($data);
        if ($num_of_elements === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        $sumSquareDifferences = 0.0;
        $average = $mu ?? self::mean($data);

        foreach ($data as $i) {
            // sum of squares of differences between
            // all numbers and means.
            $sumSquareDifferences += ($i - $average) ** 2;
        }

        return Math::round($sumSquareDifferences / $num_of_elements, $round);
    }

    /**
     * Return the standard deviation of the numeric data.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     *
     * @see Stat::variance()
     *
     * @return float the standard deviation of the numeric data
     */
    public static function stdev(array $data, ?int $round = null): float
    {
        $variance = self::variance($data);

        return Math::round(sqrt($variance), $round);
    }

    /**
     * Return the standard error of the mean (SEM).
     * SEM measures how precisely the sample mean estimates the population mean.
     *
     * Formula: stdev / sqrt(n)
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float the standard error of the mean
     *
     * @throws InvalidDataInputException if data size is less than 2
     */
    public static function sem(array $data, ?int $round = null): float
    {
        return Math::round(self::stdev($data) / sqrt(self::count($data)), $round);
    }

    /**
     * Return the mean absolute deviation (MAD) of the data.
     * MAD is the average of the absolute deviations from the mean.
     *
     * Formula: (1/n) * Σ|xi - mean|
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float the mean absolute deviation
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function meanAbsoluteDeviation(array $data, ?int $round = null): float
    {
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }

        $mean = self::mean($data);
        $sum = 0.0;
        foreach ($data as $value) {
            $sum += abs($value - $mean);
        }

        return Math::round($sum / $count, $round);
    }

    /**
     * Return the median absolute deviation of the data.
     * This is the median of the absolute deviations from the median.
     * It is a robust measure of dispersion, highly resistant to outliers.
     *
     * Formula: median(|xi - median(x)|)
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float the median absolute deviation
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function medianAbsoluteDeviation(array $data, ?int $round = null): float
    {
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }

        $median = self::median($data);
        $deviations = [];
        foreach ($data as $value) {
            $deviations[] = abs($value - $median);
        }

        return Math::round((float) self::median($deviations), $round);
    }

    /**
     * Return the z-scores for each value in the dataset.
     * A z-score indicates how many standard deviations a value is from the mean.
     *
     * Formula: zi = (xi - mean) / stdev
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round each z-score
     * @return array<float> the z-scores
     *
     * @throws InvalidDataInputException if data size is less than 2 or stdev is zero
     */
    public static function zscores(array $data, ?int $round = null): array
    {
        $mean = self::mean($data);
        $stdev = self::stdev($data);
        if ($stdev == 0) {
            throw new InvalidDataInputException(
                "Z-scores are undefined when all values are identical (standard deviation is zero).",
            );
        }

        $zscores = [];
        foreach ($data as $value) {
            $zscores[] = Math::round(($value - $mean) / $stdev, $round);
        }

        return $zscores;
    }

    /**
     * Return values from the dataset that are outliers based on z-score threshold.
     * A value is considered an outlier if its absolute z-score exceeds the threshold.
     *
     * The default threshold of 3.0 is a common convention (values more than 3 standard
     * deviations from the mean).
     *
     * @param  array<int|float>  $data
     * @param  float  $threshold  absolute z-score threshold (default 3.0)
     * @return array<int|float> the outlier values
     *
     * @throws InvalidDataInputException if data size is less than 2 or stdev is zero
     */
    public static function outliers(array $data, float $threshold = 3.0): array
    {
        $zscores = self::zscores($data);
        $outliers = [];
        foreach ($data as $i => $value) {
            if (abs($zscores[$i]) > $threshold) {
                $outliers[] = $value;
            }
        }

        return $outliers;
    }

    /**
     * Return values from the dataset that are outliers based on the IQR method.
     * A value is an outlier if it falls below Q1 - factor * IQR or above Q3 + factor * IQR.
     *
     * This method is robust and does not assume a normal distribution, making it
     * suitable for skewed data. It is the same method used for box plot whiskers.
     *
     * @param  array<int|float>  $data
     * @param  float  $factor  IQR multiplier (default 1.5 for mild outliers, use 3.0 for extreme)
     * @return array<int|float> the outlier values
     *
     * @throws InvalidDataInputException if data has fewer than 2 elements
     */
    public static function iqrOutliers(array $data, float $factor = 1.5): array
    {
        $q1 = self::firstQuartile($data);
        $q3 = self::thirdQuartile($data);
        $iqr = $q3 - $q1;
        $lowerFence = $q1 - ($factor * $iqr);
        $upperFence = $q3 + ($factor * $iqr);

        $outliers = [];
        foreach ($data as $value) {
            if ($value < $lowerFence || $value > $upperFence) {
                $outliers[] = $value;
            }
        }

        return $outliers;
    }

    /**
     * Return the variance from the numeric data.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float the variance
     *
     * @throws InvalidDataInputException if data size is less than 2
     */
    public static function variance(
        array $data,
        ?int $round = null,
        int|float|null $xbar = null,
    ): float {
        $num_of_elements = self::count($data);
        if ($num_of_elements <= 1) {
            throw new InvalidDataInputException(
                "The data size must be greater than 1.",
            );
        }
        $sumSquareDifferences = 0.0;
        $average = $xbar ?? self::mean($data);

        foreach ($data as $i) {
            // sum of squares of differences between
            // all numbers and means.
            $sumSquareDifferences += ($i - $average) ** 2;
        }

        return Math::round(
            $sumSquareDifferences / ($num_of_elements - 1),
            $round,
        );
    }

    /**
     * Return the adjusted Fisher-Pearson sample skewness of the data.
     * This is the same formula used by Excel's SKEW() and scipy.stats.skew(bias=False).
     *
     * Formula: [n / ((n-1)(n-2))] * Σ((xi - x̄) / s)³
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float skewness
     *
     * @throws InvalidDataInputException if the data has fewer than 3 elements or all values are identical
     */
    public static function skewness(array $data, ?int $round = null): float
    {
        $n = self::count($data);
        if ($n < 3) {
            throw new InvalidDataInputException(
                "Skewness requires at least 3 data points.",
            );
        }

        $mean = self::mean($data);
        $stdev = self::stdev($data);

        if ($stdev == 0) {
            throw new InvalidDataInputException(
                "Skewness is undefined when all values are identical (standard deviation is zero).",
            );
        }

        $sumCubes = 0.0;
        foreach ($data as $xi) {
            $sumCubes += (($xi - $mean) / $stdev) ** 3;
        }

        $skewness = ($n / (($n - 1) * ($n - 2))) * $sumCubes;

        return Math::round($skewness, $round);
    }

    /**
     * Return the population (biased) skewness of the data.
     * This is the same formula used by scipy.stats.skew(bias=True).
     *
     * Formula: (1/n) * Σ((xi - x̄) / σ)³
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float population skewness
     *
     * @throws InvalidDataInputException if the data has fewer than 3 elements or all values are identical
     */
    public static function pskewness(array $data, ?int $round = null): float
    {
        $n = self::count($data);
        if ($n < 3) {
            throw new InvalidDataInputException(
                "Skewness requires at least 3 data points.",
            );
        }

        $mean = self::mean($data);
        $pstdev = self::pstdev($data);

        if ($pstdev == 0) {
            throw new InvalidDataInputException(
                "Skewness is undefined when all values are identical (standard deviation is zero).",
            );
        }

        $sumCubes = 0.0;
        foreach ($data as $xi) {
            $sumCubes += (($xi - $mean) / $pstdev) ** 3;
        }

        $pskewness = $sumCubes / $n;

        return Math::round($pskewness, $round);
    }

    /**
     * Return the excess kurtosis of the data using the sample formula.
     * This is the same formula used by Excel's KURT() and Python's
     * scipy.stats.kurtosis(bias=False, fisher=True).
     *
     * Excess kurtosis measures the "tailedness" of a distribution relative
     * to a normal distribution. A normal distribution has excess kurtosis 0.
     * Positive values (leptokurtic) indicate heavier tails and more outliers;
     * negative values (platykurtic) indicate lighter tails and fewer outliers.
     *
     * Formula: [n(n+1) / ((n-1)(n-2)(n-3))] * Σ((xi - x̄) / s)⁴ − [3(n-1)² / ((n-2)(n-3))]
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float excess kurtosis
     *
     * @throws InvalidDataInputException if the data has fewer than 4 elements or all values are identical
     */
    public static function kurtosis(array $data, ?int $round = null): float
    {
        $n = self::count($data);
        if ($n < 4) {
            throw new InvalidDataInputException(
                "Kurtosis requires at least 4 data points.",
            );
        }

        $mean = self::mean($data);
        $stdev = self::stdev($data);

        if ($stdev == 0) {
            throw new InvalidDataInputException(
                "Kurtosis is undefined when all values are identical (standard deviation is zero).",
            );
        }

        $sumFourth = 0.0;
        foreach ($data as $xi) {
            $sumFourth += (($xi - $mean) / $stdev) ** 4;
        }

        $kurtosis =
            ((($n * ($n + 1)) / (($n - 1) * ($n - 2) * ($n - 3))) * $sumFourth)
            - ((3 * (($n - 1) ** 2)) / (($n - 2) * ($n - 3)));

        return Math::round($kurtosis, $round);
    }

    /**
     * Return the coefficient of variation (CV) of the data.
     * The coefficient of variation is the ratio of the standard deviation
     * to the mean, expressed as a percentage. It measures relative variability
     * and is useful for comparing dispersion across datasets with different units or scales.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @param  bool  $population if true, use population stdev/mean; otherwise sample
     * @return float the coefficient of variation as a percentage
     *
     * @throws InvalidDataInputException if the data has fewer than 2 elements (sample)
     *         or is empty (population), or if the mean is zero
     */
    public static function coefficientOfVariation(
        array $data,
        ?int $round = null,
        bool $population = false,
    ): float {
        $mean = self::mean($data);
        if ($mean == 0) {
            throw new InvalidDataInputException(
                "Coefficient of variation is undefined when the mean is zero.",
            );
        }

        $sd = $population ? self::pstdev($data) : self::stdev($data);

        return Math::round(($sd / abs($mean)) * 100, $round);
    }

    /**
     * Return the geometric mean of the numeric data.
     * That is the number that can replace each of these numbers so that their product
     * does not change.
     *
     * @param  array<int|float>  $data
     * @param  int|null  $round whether to round the result
     * @return float geometric mean
     *
     * @throws InvalidDataInputException if the data is empty or contains a negative value
     */
    public static function geometricMean(array $data, ?int $round = null): float
    {
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        // Add the logarithms, because the product can be too large or too small for a float.
        $sum = 0.0;
        foreach ($data as $value) {
            if ($value < 0) {
                throw new InvalidDataInputException("The data must not contain negative values.");
            }
            $sum += log((float) $value);
        }

        return Math::round(exp($sum / $count), $round);
    }

    /**
     * Return the harmonic mean (the reciprocal of the arithmetic mean) of the numeric data.
     *
     * @param  array<int|float>  $data
     * @param mixed[]|null $weights additional weight to the elements (as if there were several of them)
     * @param  int|null  $round whether to round the result
     * @return float harmonic mean
     *
     * @throws InvalidDataInputException if the data is empty
     */
    public static function harmonicMean(
        array $data,
        ?array $weights = null,
        ?int $round = null,
    ): float {
        $sum = 0;
        $count = self::count($data);
        if ($count === 0) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        $sumWeigth = 0;
        foreach ($data as $key => $value) {
            if (!$value) {
                return 0;
            }
            $weight = is_null($weights) ? 1 : $weights[$key];
            $sumWeigth += $weight;
            $sum += $weight / $value;
        }

        return Math::round($sumWeigth / $sum, $round);
    }

    /**
     * Return the sample covariance of two inputs *$x* and *$y*.
     * Covariance is a measure of the joint variability of two inputs.
     *
     * @param  array<mixed>  $x
     * @param  array<mixed>  $y
     *
     * @throws InvalidDataInputException if 2 arrays have different size,
     * or if the length of arrays are < 2, or if the 2 input arrays has not numeric elements
     */
    public static function covariance(array $x, array $y): false|float
    {
        $countX = count($x);
        $countY = count($y);
        if ($countX !== $countY) {
            throw new InvalidDataInputException(
                "Covariance requires that both inputs have same number of data points.",
            );
        }
        if ($countX < 2) {
            throw new InvalidDataInputException(
                "Covariance requires at least two data points.",
            );
        }
        $meanX = self::mean($x);
        $meanY = self::mean($y);
        $add = 0.0;

        for ($pos = 0; $pos < $countX; $pos++) {
            $valueX = $x[$pos];
            if (!is_numeric($valueX)) {
                throw new InvalidDataInputException(
                    "Covariance requires numeric data points.",
                );
            }
            $valueY = $y[$pos];
            if (!is_numeric($valueY)) {
                throw new InvalidDataInputException(
                    "Covariance requires numeric data points.",
                );
            }
            $diffX = $valueX - $meanX;
            $diffY = $valueY - $meanY;
            $add += $diffX * $diffY;
        }

        // covariance for sample: N - 1
        return $add / (float) ($countX - 1);
    }

    /**
     * Return the Pearson’s correlation coefficient for two inputs.
     * Pearson’s correlation coefficient r takes values between -1 and +1.
     * It measures the strength and direction of the linear relationship,
     * where +1 means very strong, positive linear relationship,
     * -1 very strong, negative linear relationship,
     * and 0 no linear relationship.
     *
     * @param  array<mixed>  $x
     * @param  array<mixed>  $y
     *
     * @throws InvalidDataInputException if 2 arrays have different size,
     * or if the length of arrays are < 2, or if the 2 input arrays has not numeric elements,
     * or if the elements of the array are constants
     */
    public static function correlation(
        array $x,
        array $y,
        string $method = "linear",
    ): false|float {
        if (!in_array($method, ["linear", "ranked", "kendall"], true)) {
            throw new InvalidDataInputException(
                "Correlation method must be 'linear', 'ranked', or 'kendall'.",
            );
        }

        $countX = count($x);
        $countY = count($y);
        if ($countX !== $countY) {
            throw new InvalidDataInputException(
                "Correlation requires that both inputs have same number of data points.",
            );
        }
        if ($countX < 2) {
            throw new InvalidDataInputException(
                "Correlation requires at least two data points.",
            );
        }

        if ($method === "ranked") {
            $x = self::ranks($x);
            $y = self::ranks($y);
        }
        if ($method === "kendall") {
            return self::kendallTau($x, $y);
        }

        $meanX = self::mean($x);
        $meanY = self::mean($y);
        $a = 0;
        $bx = 0;
        $by = 0;
        $counter = count($x);
        for ($i = 0; $i < $counter; $i++) {
            $xr = $x[$i] - $meanX;
            $yr = $y[$i] - $meanY;
            $a += $xr * $yr;
            $bx += $xr ** 2;
            $by += $yr ** 2;
        }
        $b = sqrt($bx * $by);
        if ($b == 0) {
            throw new InvalidDataInputException(
                "Correlation, at least one of the inputs is constant.",
            );
        }

        return $a / $b;
    }

    /**
     * Return Kendall's tau-b rank correlation coefficient for two inputs.
     *
     * Kendall's tau measures ordinal association by comparing concordant and
     * discordant pairs. The tau-b variant adjusts for ties in either input.
     *
     * @param  array<mixed>  $x
     * @param  array<mixed>  $y
     * @param  int|null  $round whether to round the result
     *
     * @throws InvalidDataInputException if inputs have different sizes, fewer than 2 data points,
     * or non-numeric/constant data
     */
    public static function kendallTau(array $x, array $y, ?int $round = null): float
    {
        $countX = count($x);
        $countY = count($y);
        if ($countX !== $countY) {
            throw new InvalidDataInputException(
                "Kendall tau requires that both inputs have same number of data points.",
            );
        }
        if ($countX < 2) {
            throw new InvalidDataInputException(
                "Kendall tau requires at least two data points.",
            );
        }

        $concordant = 0;
        $discordant = 0;
        $tiesX = 0;
        $tiesY = 0;

        for ($i = 0; $i < ($countX - 1); $i++) {
            if (!is_numeric($x[$i]) || !is_numeric($y[$i])) {
                throw new InvalidDataInputException(
                    "Kendall tau requires numeric data points.",
                );
            }
            for ($j = $i + 1; $j < $countX; $j++) {
                if (!is_numeric($x[$j]) || !is_numeric($y[$j])) {
                    throw new InvalidDataInputException(
                        "Kendall tau requires numeric data points.",
                    );
                }

                $xComparison = $x[$i] <=> $x[$j];
                $yComparison = $y[$i] <=> $y[$j];

                if ($xComparison === 0 && $yComparison === 0) {
                    continue;
                }
                if ($xComparison === 0) {
                    $tiesX++;
                    continue;
                }
                if ($yComparison === 0) {
                    $tiesY++;
                    continue;
                }
                if ($xComparison === $yComparison) {
                    $concordant++;
                    continue;
                }
                $discordant++;
            }
        }

        $denominator = sqrt(
            ($concordant + $discordant + $tiesX)
                * ($concordant + $discordant + $tiesY),
        );
        if ($denominator == 0) {
            throw new InvalidDataInputException(
                "Kendall tau, at least one of the inputs is constant.",
            );
        }

        return Math::round(($concordant - $discordant) / $denominator, $round);
    }

    /**
     * Assign average ranks to data values (handles ties by averaging).
     *
     * @param  array<int|float>  $data
     * @return array<float>
     */
    private static function ranks(array $data): array
    {
        $n = count($data);
        $indexed = [];
        for ($i = 0; $i < $n; $i++) {
            $indexed[] = [$data[$i], $i];
        }

        usort($indexed, fn(array $a, array $b): int => $a[0] <=> $b[0]);

        $ranks = array_fill(0, $n, 0.0);
        $i = 0;
        while ($i < $n) {
            $j = $i;
            while ($j < $n && $indexed[$j][0] === $indexed[$i][0]) {
                $j++;
            }
            $averageRank = ($i + 1 + $j) / 2.0;
            for ($k = $i; $k < $j; $k++) {
                $ranks[$indexed[$k][1]] = $averageRank;
            }
            $i = $j;
        }

        return $ranks;
    }

    /**
     * Create a continuous probability density function or cumulative distribution
     * function from discrete sample data using Kernel Density Estimation.
     *
     * Returns a Closure that estimates the density (or CDF) at any given point.
     *
     * @param  array<int|float>  $data  sample data
     * @param  float  $h  bandwidth (smoothing parameter), must be > 0
     * @param  KdeKernel  $kernel  kernel to use for estimation
     * @param  bool  $cumulative  if true, return CDF estimator; otherwise PDF estimator
     * @return \Closure  a callable that takes a float and returns the estimated density or CDF value
     *
     * @throws InvalidDataInputException if data is empty or bandwidth <= 0
     */
    public static function kde(
        array $data,
        float $h,
        KdeKernel $kernel = KdeKernel::Normal,
        bool $cumulative = false,
    ): \Closure {
        if ($data === []) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if ($h <= 0) {
            throw new InvalidDataInputException(
                "Bandwidth h must be positive.",
            );
        }

        $kernel = $kernel->resolve();

        $sqrt2pi = sqrt(2.0 * M_PI);

        // Standard normal CDF using Abramowitz & Stegun approximation (7.1.26)
        $normalCdf = static function (float $t) use ($sqrt2pi): float {
            $negative = $t < 0;
            $t = abs($t);
            $b1 = 0.31938153;
            $b2 = -0.356563782;
            $b3 = 1.781477937;
            $b4 = -1.821255978;
            $b5 = 1.330274429;
            $p = 0.2316419;
            $k = 1.0 / (1.0 + ($p * $t));
            $pdf = exp((-$t * $t) / 2.0) / $sqrt2pi;
            $cdf =
                1.0
                - (
                    $pdf
                    * $k
                    * ($b1 + ($k * ($b2 + ($k * ($b3 + ($k * ($b4 + ($k * $b5))))))))
                );

            return $negative ? 1.0 - $cdf : $cdf;
        };

        $kernels = [
            KdeKernel::Normal->value => [
                "pdf" => static fn(float $t): float => (
                    exp((-$t * $t) / 2.0)
                    / $sqrt2pi
                ),
                "cdf" => $normalCdf,
                "support" => null,
            ],
            KdeKernel::Logistic->value => [
                "pdf" => static fn(float $t): float => 0.5 / (1.0 + cosh($t)),
                "cdf" => static fn(float $t): float => 1.0 / (1.0 + exp(-$t)),
                "support" => null,
            ],
            KdeKernel::Sigmoid->value => [
                "pdf" => static fn(float $t): float => (1.0 / M_PI) / cosh($t),
                "cdf" => static fn(float $t): float => (2.0 / M_PI)
                * atan(exp($t)),
                "support" => null,
            ],
            KdeKernel::Rectangular->value => [
                "pdf" => static fn(float $t): float => 0.5,
                "cdf" => static fn(float $t): float => (0.5 * $t) + 0.5,
                "support" => 1.0,
            ],
            KdeKernel::Triangular->value => [
                "pdf" => static fn(float $t): float => 1.0 - abs($t),
                "cdf" => static fn(float $t): float => $t >= 0
                    ? 1.0 - (((1.0 - $t) * (1.0 - $t)) / 2.0)
                    : ((1.0 + $t) * (1.0 + $t)) / 2.0,
                "support" => 1.0,
            ],
            KdeKernel::Parabolic->value => [
                "pdf" => static fn(float $t): float => 0.75 * (1.0 - ($t * $t)),
                "cdf" => static fn(float $t): float => (
                    (-0.25 * $t * $t * $t)
                    + (0.75 * $t)
                    + 0.5
                ),
                "support" => 1.0,
            ],
            KdeKernel::Quartic->value => [
                "pdf" => static fn(float $t): float => (
                    (15.0 / 16.0)
                    * ((1.0 - ($t * $t)) ** 2)
                ),
                "cdf" => static fn(float $t): float => (
                    (
                        (
                            (15.0 * $t)
                            - (10.0 * ($t ** 3))
                            + (3.0 * ($t ** 5))
                        )
                        / 16.0
                    )
                    + 0.5
                ),
                "support" => 1.0,
            ],
            KdeKernel::Triweight->value => [
                "pdf" => static fn(float $t): float => (
                    (35.0 / 32.0)
                    * ((1.0 - ($t * $t)) ** 3)
                ),
                "cdf" => static fn(float $t): float => (
                    (
                        (
                            (35.0 * $t)
                            - (35.0 * ($t ** 3))
                            + (21.0 * ($t ** 5))
                            - (5.0 * ($t ** 7))
                        )
                        / 32.0
                    )
                    + 0.5
                ),
                "support" => 1.0,
            ],
            KdeKernel::Cosine->value => [
                "pdf" => static fn(float $t): float => (M_PI / 4.0)
                * cos((M_PI * $t) / 2.0),
                "cdf" => static fn(float $t): float => (
                    (
                        0.5
                        * sin((M_PI * $t) / 2.0)
                    )
                    + 0.5
                ),
                "support" => 1.0,
            ],
        ];

        $kernelDef = $kernels[$kernel->value]; // @phpstan-ignore offsetAccess.notFound
        $support = $kernelDef["support"];
        $fn = $cumulative ? $kernelDef["cdf"] : $kernelDef["pdf"];

        $sorted = $data;
        sort($sorted);
        $n = count($sorted);

        if ($cumulative) {
            return static function (float $x) use ($sorted, $n, $h, $fn, $support): float {
                $sum = 0.0;
                if ($support !== null) {
                    $lo = self::bisectLeft($sorted, $x - ($h * $support));
                    $hi = self::bisectRight($sorted, $x + ($h * $support));
                    for ($i = $lo; $i < $hi; $i++) {
                        $t = ($x - $sorted[$i]) / $h;
                        $sum += $fn($t);
                    }
                    // Points entirely to the left contribute 1.0 each
                    $sum += $lo;
                } else {
                    for ($i = 0; $i < $n; $i++) {
                        $t = ($x - $sorted[$i]) / $h;
                        $sum += $fn($t);
                    }
                }

                return $sum / $n;
            };
        }

        return static function (float $x) use ($sorted, $n, $h, $fn, $support): float {
            $sum = 0.0;
            if ($support !== null) {
                $lo = self::bisectLeft($sorted, $x - ($h * $support));
                $hi = self::bisectRight($sorted, $x + ($h * $support));
                for ($i = $lo; $i < $hi; $i++) {
                    $t = ($x - $sorted[$i]) / $h;
                    $sum += $fn($t);
                }
            } else {
                for ($i = 0; $i < $n; $i++) {
                    $t = ($x - $sorted[$i]) / $h;
                    $sum += $fn($t);
                }
            }

            return $sum / ($n * $h);
        };
    }

    /**
     * Generate random samples from a Kernel Density Estimate.
     *
     * Returns a Closure that, when called, produces a random float drawn
     * from the KDE distribution defined by the data and bandwidth.
     *
     * @param  array<int|float>  $data  sample data
     * @param  float  $h  bandwidth (smoothing parameter), must be > 0
     * @param  KdeKernel  $kernel  kernel to use for estimation
     * @param  int|null  $seed  optional seed for reproducibility
     * @return \Closure  a callable that returns a random float from the KDE
     *
     * @throws InvalidDataInputException if data is empty or bandwidth <= 0
     */
    public static function kdeRandom(
        array $data,
        float $h,
        KdeKernel $kernel = KdeKernel::Normal,
        ?int $seed = null,
    ): \Closure {
        if ($data === []) {
            throw new InvalidDataInputException("The data must not be empty.");
        }
        if ($h <= 0) {
            throw new InvalidDataInputException(
                "Bandwidth h must be positive.",
            );
        }

        $kernel = $kernel->resolve();

        // Acklam rational approximation for standard normal inverse CDF
        $normalInvCdf = static function (float $p): float {
            $a = [
                -3.969683028665376e1,
                2.209460984245205e2,
                -2.759285104469687e2,
                1.38357751867269e2,
                -3.066479806614716e1,
                2.506628277459239,
            ];
            $b = [
                -5.447609879822406e1,
                1.615858368580409e2,
                -1.556989798598866e2,
                6.680131188771972e1,
                -1.328068155288572e1,
            ];
            $c = [
                -7.784894002430293e-3,
                -3.223964580411365e-1,
                -2.400758277161838,
                -2.549732539343734,
                4.374664141464968,
                2.938163982698783,
            ];
            $d = [
                7.784695709041462e-3,
                3.224671290700398e-1,
                2.445134137142996,
                3.754408661907416,
            ];

            $pLow = 0.02425;
            $pHigh = 1.0 - $pLow;
            if ($p < $pLow) {
                $q = sqrt(-2.0 * log($p));
                return (
                    (
                        (
                            (
                                (
                                    (((((($c[0] * $q) + $c[1]) * $q) + $c[2]) * $q) + $c[3])
                                    * $q
                                )
                                + $c[4]
                            )
                            * $q
                        )
                        + $c[5]
                    )
                        / (
                            ((((((($d[0] * $q) + $d[1]) * $q) + $d[2]) * $q) + $d[3]) * $q)
                            + 1.0
                        )
                );
            }

            if ($p <= $pHigh) {
                $q = $p - 0.5;
                $r = $q * $q;
                return (
                    (
                        (
                            (
                                (
                                    (
                                        (((((($a[0] * $r) + $a[1]) * $r) + $a[2]) * $r) + $a[3])
                                        * $r
                                    )
                                    + $a[4]
                                )
                                * $r
                            )
                            + $a[5]
                        )
                        * $q
                    )
                        / (
                            (
                                (
                                    ((((((($b[0] * $r) + $b[1]) * $r) + $b[2]) * $r) + $b[3]) * $r)
                                    + $b[4]
                                )
                                * $r
                            )
                            + 1.0
                        )
                );
            }
            $q = sqrt(-2.0 * log(1.0 - $p));
            return (
                -(
                    (
                        (
                            ((((((($c[0] * $q) + $c[1]) * $q) + $c[2]) * $q) + $c[3]) * $q)
                            + $c[4]
                        )
                        * $q
                    )
                    + $c[5]
                )
                    / (((((((($d[0] * $q) + $d[1]) * $q) + $d[2]) * $q) + $d[3]) * $q) + 1.0)
            );
        };

        // Newton-Raphson solver for kernels without closed-form inverse CDF
        $newtonRaphson = static function (
            float $p,
            callable $cdf,
            callable $pdf,
            float $x0,
        ): float {
            $x = $x0;
            for ($i = 0; $i < 100; $i++) {
                $err = $cdf($x) - $p;
                if (abs($err) <= 1e-12) {
                    break;
                }
                $x -= $err / $pdf($x);
            }
            return $x;
        };

        // Quartic CDF and PDF for Newton-Raphson
        $quarticCdf = static fn(float $t): float => (
            $t <= -1.0 ? 0.0 : ($t >= 1.0 ? 1.0 : (((15.0 * $t) - (10.0 * ($t ** 3)) + (3.0 * ($t ** 5))) / 16.0) + 0.5) // @codeCoverageIgnore // @codeCoverageIgnore
        );
        $quarticPdf = static fn(float $t): float => $t < -1.0 || $t > 1.0
            ? 0.0 // @codeCoverageIgnore
            : (15.0 / 16.0) * ((1.0 - ($t * $t)) ** 2);

        // Triweight CDF and PDF for Newton-Raphson
        $triweightCdf = static fn(float $t): float => (
            $t <= -1.0
                ? 0.0 // @codeCoverageIgnore
                : (
                    $t >= 1.0
                        ? 1.0 // @codeCoverageIgnore
                        : (
                            (
                                (35.0 * $t)
                                - (35.0 * ($t ** 3))
                                + (21.0 * ($t ** 5))
                                - (5.0 * ($t ** 7))
                            )
                            / 32.0
                        )
                            + 0.5
                )
        );
        $triweightPdf = static fn(float $t): float => $t < -1.0 || $t > 1.0
            ? 0.0 // @codeCoverageIgnore
            : (35.0 / 32.0) * ((1.0 - ($t * $t)) ** 3);

        $invcdfMap = [
            KdeKernel::Normal->value => $normalInvCdf,
            KdeKernel::Logistic->value => static fn(float $p): float => log(
                $p / (1.0 - $p),
            ),
            KdeKernel::Sigmoid->value => static fn(float $p): float => log(
                tan(($p * M_PI) / 2.0),
            ),
            KdeKernel::Rectangular->value => static fn(float $p): float => (
                (
                    2.0
                    * $p
                )
                - 1.0
            ),
            KdeKernel::Triangular->value => static fn(float $p): float => $p
                < 0.5
                    ? sqrt(2.0 * $p) - 1.0
                    : 1.0 - sqrt(2.0 - (2.0 * $p)),
            KdeKernel::Parabolic->value => static fn(float $p): float => 2.0
            * cos((acos((2.0 * $p) - 1.0) + M_PI) / 3.0),
            KdeKernel::Quartic->value => static function (float $p) use (
                $newtonRaphson,
                $quarticCdf,
                $quarticPdf,
            ): float {
                if ($p <= 0.5) {
                    $sign = 1.0;
                } else {
                    $sign = -1.0;
                    $p = 1.0 - $p;
                }
                if ($p < 0.0106) {
                    $x = (2.0 * $p) ** 0.3838 - 1.0;
                } else {
                    $x = (2.0 * $p) ** 0.4258865685331 - 1.0;
                    if ($p < 0.499) {
                        $x +=
                            0.026818732
                            * sin((7.101753784 * $p) + 2.73230839482953);
                    }
                }
                $x *= $sign;
                return $newtonRaphson(
                    $sign === 1.0 ? $p : 1.0 - $p,
                    $quarticCdf,
                    $quarticPdf,
                    $x,
                );
            },
            KdeKernel::Triweight->value => static function (float $p) use (
                $newtonRaphson,
                $triweightCdf,
                $triweightPdf,
            ): float {
                if ($p <= 0.5) {
                    $sign = 1.0;
                } else {
                    $sign = -1.0;
                    $p = 1.0 - $p;
                }
                $x = (2.0 * $p) ** 0.3400218741872791 - 1.0;
                if ($p > 0.00001 && $p < 0.499) {
                    $x -= 0.033 * sin(1.07 * 2.0 * M_PI * ($p - 0.035));
                }
                $x *= $sign;
                return $newtonRaphson(
                    $sign === 1.0 ? $p : 1.0 - $p,
                    $triweightCdf,
                    $triweightPdf,
                    $x,
                );
            },
            KdeKernel::Cosine->value => static fn(float $p): float => (
                2.0
                / M_PI
            )
            * asin((2.0 * $p) - 1.0),
        ];

        $invcdf = $invcdfMap[$kernel->value]; // @phpstan-ignore offsetAccess.notFound
        $n = count($data);

        if ($seed !== null) {
            mt_srand($seed);
        }

        return static function () use ($data, $n, $h, $invcdf): float {
            $i = mt_rand(0, $n - 1);
            $u = mt_rand(1, mt_getrandmax()) / mt_getrandmax();
            return $data[$i] + ($h * $invcdf($u));
        };
    }

    /**
     * @param  array<int|float>  $x
     * @param  array<int|float>  $y
     * @return array{float, float}
     *
     * @throws InvalidDataInputException if 2 arrays have different size,
     * or if the length of arrays are < 2, or if the 2 input arrays has not numeric elements,
     * or if the elements of the array are constants
     */
    public static function linearRegression(
        array $x,
        array $y,
        bool $proportional = false,
    ): array {
        $countX = count($x);
        $countY = count($y);
        if ($countX !== $countY) {
            throw new InvalidDataInputException(
                "Linear regression requires that both inputs have same number of data points.",
            );
        }
        if ($countX < 2) {
            throw new InvalidDataInputException(
                "Linear regression requires at least two data points.",
            );
        }

        if ($proportional) {
            $sumXX = 0;
            $sumXY = 0;
            foreach ($x as $key => $value) {
                $sumXY += $value * $y[$key];
                $sumXX += $value * $value;
            }
            if ($sumXX == 0) {
                throw new InvalidDataInputException(
                    "Proportional linear regression requires x values that are not all zeros.",
                );
            }
            $slope = (float) ($sumXY / $sumXX);

            return [$slope, 0.0];
        }

        if (min($x) == max($x)) {
            throw new InvalidDataInputException(
                "Linear regression, the inputs is constant.",
            );
        }

        // Use the distances from the means, because the sums of the products of large values
        // such as timestamps differ by less than a float can hold.
        $centeredX = self::centered($x);
        $centeredY = self::centered($y);
        $sumXX = 0.0;
        $sumXY = 0.0;
        foreach ($centeredX as $key => $value) {
            $sumXY += $value * $centeredY[$key];
            $sumXX += $value ** 2;
        }
        $slope = $sumXY / $sumXX;

        $intercept = (array_sum($y) - ($slope * array_sum($x))) / $countX;

        return [$slope, $intercept];
    }

    /**
     * Distance of each value from the mean, with the same keys.
     *
     * The mean is taken from the offsets to the first value, because the mean of large values
     * can round to one of them.
     *
     * @param  non-empty-array<int|float>  $values
     * @return non-empty-array<float>
     */
    private static function centered(array $values): array
    {
        $first = $values[array_key_first($values)];
        $offsets = array_map(static fn(int|float $value): int|float => $value - $first, $values);
        $mean = array_sum($offsets) / count($offsets);

        return array_map(static fn(int|float $offset): float => $offset - $mean, $offsets);
    }

    /**
     * Logarithmic regression: fits y = a * ln(x) + b.
     *
     * Transforms x values to ln(x) and applies linear regression.
     * Useful for data with diminishing returns (e.g., athletic improvement,
     * learning curves) where growth slows over time.
     *
     * @param  array<int|float>  $x  must be positive values
     * @param  array<int|float>  $y
     * @return array{0: float, 1: float}  [a, b] coefficients
     *
     * @throws InvalidDataInputException if x contains non-positive values,
     * or if arrays have different sizes or fewer than 2 elements
     */
    public static function logarithmicRegression(
        array $x,
        array $y,
    ): array {
        foreach ($x as $value) {
            if ($value <= 0) {
                throw new InvalidDataInputException(
                    "Logarithmic regression requires all x values to be positive.",
                );
            }
        }

        $logX = array_map(log(...), $x);

        return self::linearRegression($logX, $y);
    }

    /**
     * Power regression: fits y = a * x^b.
     *
     * Linearizes as ln(y) = ln(a) + b * ln(x) and applies linear regression.
     * Useful for data following power law relationships.
     *
     * @param  array<int|float>  $x  must be positive values
     * @param  array<int|float>  $y  must be positive values
     * @return array{0: float, 1: float}  [a, b] coefficients where y = a * x^b
     *
     * @throws InvalidDataInputException if x or y contain non-positive values,
     * or if arrays have different sizes or fewer than 2 elements
     */
    public static function powerRegression(
        array $x,
        array $y,
    ): array {
        foreach ($x as $value) {
            if ($value <= 0) {
                throw new InvalidDataInputException(
                    "Power regression requires all x values to be positive.",
                );
            }
        }
        foreach ($y as $value) {
            if ($value <= 0) {
                throw new InvalidDataInputException(
                    "Power regression requires all y values to be positive.",
                );
            }
        }

        $logX = array_map(log(...), $x);
        $logY = array_map(log(...), $y);

        [$b, $logA] = self::linearRegression($logX, $logY);

        return [exp($logA), $b];
    }

    /**
     * Exponential regression: fits y = a * e^(b*x).
     *
     * Linearizes as ln(y) = ln(a) + b*x and applies linear regression.
     * Useful for data with exponential growth or decay.
     *
     * @param  array<int|float>  $x
     * @param  array<int|float>  $y  must be positive values
     * @return array{0: float, 1: float}  [a, b] coefficients where y = a * e^(b*x)
     *
     * @throws InvalidDataInputException if y contains non-positive values,
     * or if arrays have different sizes or fewer than 2 elements
     */
    public static function exponentialRegression(
        array $x,
        array $y,
    ): array {
        foreach ($y as $value) {
            if ($value <= 0) {
                throw new InvalidDataInputException(
                    "Exponential regression requires all y values to be positive.",
                );
            }
        }

        $logY = array_map(log(...), $y);

        [$b, $logA] = self::linearRegression($x, $logY);

        return [exp($logA), $b];
    }

    /**
     * Calculate the coefficient of determination (R²).
     *
     * R² measures the proportion of variance in y explained by the
     * linear regression on x. Returns a value between 0 and 1.
     *
     * @param  array<int|float>  $x
     * @param  array<int|float>  $y
     * @throws InvalidDataInputException
     */
    public static function rSquared(array $x, array $y, bool $proportional = false, ?int $round = null): float
    {
        $countX = count($x);
        $countY = count($y);

        if ($countX !== $countY) {
            throw new InvalidDataInputException(
                "R-squared requires x and y arrays of the same length.",
            );
        }

        if ($countX < 2) {
            throw new InvalidDataInputException(
                "R-squared requires at least 2 data points.",
            );
        }

        [$slope] = self::linearRegression($x, $y, $proportional);
        $centeredX = self::centered($x);
        $centeredY = self::centered($y);

        $ssRes = 0.0;
        $ssTot = 0.0;

        foreach ($y as $key => $yi) {
            // The intercept is not needed with centered values. For large x, it nearly cancels
            // with the slope part and the prediction loses its precision.
            $residual = $proportional ? $yi - ($slope * $x[$key]) : $centeredY[$key] - ($slope * $centeredX[$key]);
            $ssRes += $residual ** 2;
            $ssTot += $centeredY[$key] ** 2;
        }

        if ($ssTot == 0) {
            throw new InvalidDataInputException(
                "R-squared is undefined when y values are constant (zero variance).",
            );
        }

        $rSquared = 1 - ($ssRes / $ssTot);

        if ($round !== null) {
            return round($rSquared, $round);
        }

        return $rSquared;
    }

    /**
     * Compare two independent samples using the Mann–Whitney U test.
     *
     * Auto selects exact for untied samples with one group of at most 8 and
     * at most 40 total observations; otherwise it selects asymptotic. Exact
     * rejects ties and samples over 40 observations. The asymptotic method
     * corrects for ties and uses a continuity correction of 0.5.
     *
     * @param array<mixed> $a Nonempty sample of finite numbers.
     * @param array<mixed> $b Nonempty sample of finite numbers.
     * @return array{uStatistic: float, pValue: float, method: string}
     * @throws InvalidDataInputException If input or the selected method is invalid.
     */
    public static function mannWhitneyU(
        array $a,
        array $b,
        Alternative $alternative = Alternative::TwoSided,
        string $method = "auto",
    ): array {
        if ($a === [] || $b === []) {
            throw new InvalidDataInputException("Mann–Whitney U requires two nonempty samples.");
        }
        if (!in_array($method, ["auto", "exact", "asymptotic"], true)) {
            throw new InvalidDataInputException("Unknown Mann–Whitney U method.");
        }
        $observations = [];
        foreach ([$a, $b] as $group => $values) {
            foreach ($values as $value) {
                if (!is_int($value) && !is_float($value) || !is_finite($value)) {
                    throw new InvalidDataInputException("Samples must contain only finite numbers.");
                }
                $observations[] = ["value" => $value, "group" => $group];
            }
        }
        usort($observations, static fn(array $left, array $right): int => $left["value"] <=> $right["value"]);
        $nA = count($a);
        $nB = count($b);
        $total = $nA + $nB;
        $rankSum = 0.0;
        $tieCorrection = 0.0;
        $hasTies = false;
        for ($start = 0; $start < $total;) {
            $end = $start + 1;
            while ($end < $total && $observations[$start]["value"] == $observations[$end]["value"]) {
                $end++;
            }
            $ties = $end - $start;
            $hasTies = $hasTies || $ties > 1;
            $tieCorrection += $ties ** 3 - $ties;
            $rank = ($start + 1 + $end) / 2.0;
            for ($i = $start; $i < $end; $i++) {
                if ($observations[$i]["group"] === 0) {
                    $rankSum += $rank;
                }
            }
            $start = $end;
        }
        $u = $rankSum - (($nA * ($nA + 1.0)) / 2.0);
        $selected = $method === "auto"
            ? (!$hasTies && min($nA, $nB) <= 8 && $total <= 40 ? "exact" : "asymptotic")
            : $method;
        if ($selected === "exact") {
            if ($hasTies || $total > 40) {
                throw new InvalidDataInputException(
                    "Exact Mann–Whitney U requires no ties and at most 40 total observations.",
                );
            }
            $pValue = self::mannWhitneyExactPValue($nA, $nB, (int) $u, $alternative);
        } else {
            $mean = ($nA * (float) $nB) / 2.0;
            $variance = (($nA * (float) $nB) / 12.0) * ($total + 1.0 - ($tieCorrection / ($total * ($total - 1.0))));
            if ($variance <= 0.0) {
                // Every value is tied; all possible assignments give the same U.
                $pValue = 1.0;
            } else {
                $difference = $u - $mean;
                if ($alternative === Alternative::TwoSided) {
                    $z = max(0.0, abs($difference) - 0.5) / sqrt($variance);
                    $pValue = self::chiSquaredSurvival($z * $z, 1);
                } else {
                    $z = ($difference + ($alternative === Alternative::Less ? 0.5 : -0.5)) / sqrt($variance);
                    $tail = self::chiSquaredSurvival($z * $z, 1) / 2.0;
                    $pValue = $alternative === Alternative::Less
                        ? ($z <= 0.0 ? $tail : 1.0 - $tail)
                        : ($z >= 0.0 ? $tail : 1.0 - $tail);
                }
            }
        }

        return ["uStatistic" => $u, "pValue" => $pValue, "method" => $selected];
    }

    /** Exact untied rank-sum distribution by dynamic programming. */
    private static function mannWhitneyExactPValue(int $nA, int $nB, int $u, Alternative $alternative): float
    {
        $total = $nA + $nB;
        $size = min($nA, $nB);
        $maxSum = (int) (($size * ((2 * $total) - $size + 1)) / 2);
        $counts = array_fill(0, $size + 1, array_fill(0, $maxSum + 1, 0.0));
        $counts[0][0] = 1.0;
        for ($rank = 1; $rank <= $total; $rank++) {
            for ($k = min($rank, $size); $k >= 1; $k--) {
                for ($sum = $maxSum; $sum >= $rank; $sum--) {
                    $counts[$k][$sum] += $counts[$k - 1][$sum - $rank];
                }
            }
        }
        // The U distribution is the same whichever group has the smaller size.
        $offset = (int) (($size * ($size + 1)) / 2);
        $distribution = $counts[$size];
        $lower = 0.0;
        $upper = 0.0;
        $all = 0.0;
        for ($value = 0; $value <= ($nA * $nB); $value++) {
            $weight = $distribution[$offset + $value];
            $all += $weight;
            if ($value <= $u) {
                $lower += $weight;
            }
            if ($value >= $u) {
                $upper += $weight;
            }
        }

        return min(1.0, match ($alternative) {
            Alternative::Less => $lower / $all,
            Alternative::Greater => $upper / $all,
            Alternative::TwoSided => (2.0 * min($lower, $upper)) / $all,
        });
    }

    /**
     * Estimate a two-sided percentile bootstrap confidence interval.
     *
     * The statistic receives a list and must return a finite int or float. Each
     * resample has the same size as the input and is drawn with replacement.
     * The optional seed initializes a private PHP 8.2 Mt19937 engine.
     *
     * @param array<mixed> $data At least two observations.
     * @param callable(array<mixed>): mixed $statistic Statistic applied to a sample.
     * @return array{estimate: float, lower: float, upper: float}
     * @throws InvalidDataInputException If input, confidence, or a statistic result is invalid.
     */
    public static function bootstrapConfidenceInterval(
        array $data,
        callable $statistic,
        int $resamples = 10000,
        float $confidenceLevel = 0.95,
        ?int $seed = null,
    ): array {
        $sample = array_values($data);
        $count = count($sample);
        if ($count < 2) {
            throw new InvalidDataInputException("Bootstrap requires at least two observations.");
        }
        if ($resamples < 2) {
            throw new InvalidDataInputException("Bootstrap requires at least two resamples.");
        }
        if (!is_finite($confidenceLevel) || $confidenceLevel < 1e-12 || $confidenceLevel > (1.0 - 1e-12)) {
            throw new InvalidDataInputException("Confidence level must be between 1e-12 and 1 - 1e-12 inclusive.");
        }

        $calculate = static function (array $values) use ($statistic): float {
            $value = $statistic($values);
            if (!is_int($value) && !is_float($value) || !is_finite($value)) {
                throw new InvalidDataInputException("The bootstrap statistic must return a finite number.");
            }

            return (float) $value;
        };

        $estimate = $calculate($sample);
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
        $estimates = [];
        for ($i = 0; $i < $resamples; $i++) {
            $draw = [];
            for ($j = 0; $j < $count; $j++) {
                $draw[] = $sample[$random->getInt(0, $count - 1)];
            }
            $estimates[] = $calculate($draw);
        }
        sort($estimates, SORT_NUMERIC);

        // Linear interpolation at rank p * (n - 1), as used by NumPy/SciPy.
        $quantile = static function (float $p) use ($estimates, $resamples): float {
            $rank = $p * ($resamples - 1);
            $lower = (int) floor($rank);
            $upper = (int) ceil($rank);
            $fraction = $rank - $lower;

            return ((1.0 - $fraction) * $estimates[$lower]) + ($fraction * $estimates[$upper]);
        };
        $tail = (1.0 - $confidenceLevel) / 2.0;

        return ["estimate" => $estimate, "lower" => $quantile($tail), "upper" => $quantile(1.0 - $tail)];
    }

    /**
     * Adjust p-values for multiple comparisons, preserving their keys and order.
     *
     * @param array<mixed> $pValues Numeric finite p-values between 0 and 1.
     * @return array<int|string, float>
     * @throws InvalidDataInputException If a p-value or method is invalid.
     */
    public static function adjustPValues(array $pValues, string $method = "holm"): array
    {
        if (!in_array($method, ["holm", "bonferroni", "benjamini-hochberg"], true)) {
            throw new InvalidDataInputException("Unknown p-value adjustment method.");
        }

        $adjusted = [];
        foreach ($pValues as $key => $pValue) {
            if (!is_int($pValue) && !is_float($pValue) || !is_finite($pValue) || $pValue < 0 || $pValue > 1) {
                throw new InvalidDataInputException("P-values must be finite numbers between 0 and 1 inclusive.");
            }
            $adjusted[$key] = (float) $pValue;
        }
        $count = count($adjusted);
        if ($count === 0) {
            return [];
        }
        if ($method === "bonferroni") {
            foreach ($adjusted as $key => $pValue) {
                $adjusted[$key] = min(1.0, $pValue * $count);
            }

            return $adjusted;
        }

        $sorted = $adjusted;
        asort($sorted, SORT_NUMERIC);
        $keys = array_keys($sorted);
        if ($method === "holm") {
            $previous = 0.0;
            foreach ($keys as $index => $key) {
                $previous = min(1.0, max($previous, $sorted[$key] * ($count - $index)));
                $adjusted[$key] = $previous;
            }
        } else {
            $previous = 1.0;
            for ($index = $count - 1; $index >= 0; $index--) {
                $key = $keys[$index];
                $previous = min($previous, ($sorted[$key] * $count) / ($index + 1));
                $adjusted[$key] = $previous;
            }
        }

        return $adjusted;
    }

    /**
     * Estimate time to an event from right-censored observations.
     *
     * @param array<mixed> $durations List of finite nonnegative observation times.
     * @param array<mixed> $events List of booleans: true for an event, false for censoring.
     * @return array{table: list<array{time: int|float, atRisk: int, events: int, censored: int, survival: float}>, median: int|float|null}
     * @throws InvalidDataInputException If inputs are empty, mismatched, or invalid.
     */
    public static function kaplanMeier(array $durations, array $events): array
    {
        $estimate = new KaplanMeier($durations, $events);

        return ["table" => $estimate->survivalTable(), "median" => $estimate->median()];
    }

    /**
     * Estimate a binomial proportion with a Wilson or exact Clopper–Pearson interval.
     *
     * The exact method supports at most one billion trials. Both methods accept
     * confidence levels from 1e-12 to 1 - 1e-12, inclusive.
     *
     * @return array{proportion: float, lower: float, upper: float}
     * @throws InvalidDataInputException If counts, confidence level, or method are invalid.
     * @throws \RuntimeException If the exact numerical calculation does not converge.
     */
    public static function proportionConfidenceInterval(
        int $successes,
        int $total,
        float $confidenceLevel = 0.95,
        string $method = "wilson",
    ): array {
        if ($total <= 0 || $successes < 0 || $successes > $total) {
            throw new InvalidDataInputException("Counts must satisfy 0 <= successes <= total and total > 0.");
        }
        if (!is_finite($confidenceLevel) || $confidenceLevel < 1e-12 || $confidenceLevel > (1.0 - 1e-12)) {
            throw new InvalidDataInputException("Confidence level must be between 1e-12 and 1 - 1e-12 inclusive.");
        }
        if ($method !== "wilson" && $method !== "exact") {
            throw new InvalidDataInputException("Unknown proportion confidence interval method.");
        }
        if ($method === "exact" && $total > 1000000000) {
            throw new InvalidDataInputException("Exact intervals support a total of at most 1,000,000,000 trials.");
        }

        $proportion = $successes / $total;
        if ($method === "exact") {
            $tail = (1.0 - $confidenceLevel) / 2.0;
            $failures = $total - $successes;

            return [
                "proportion" => $proportion,
                "lower" => $successes === 0 ? 0.0 : self::inverseRegularizedBeta($tail, $successes, $failures + 1.0),
                "upper" => $failures === 0
                    ? 1.0
                    : 1.0 - self::inverseRegularizedBeta($tail, $failures, $successes + 1.0),
            ];
        }
        $z = -(new NormalDist(0.0, 1.0))->invCdf((1.0 - $confidenceLevel) / 2.0);
        $zSquared = $z * $z;
        $denominator = 1.0 + ($zSquared / $total);
        $center = ($proportion + ($zSquared / (2.0 * $total))) / $denominator;
        $margin =
            ($z / $denominator)
            * sqrt(
                (($proportion * (1.0 - $proportion)) / $total) + ($zSquared / (4.0 * $total * $total)),
            );

        return [
            "proportion" => $proportion,
            "lower" => $successes === 0 ? 0.0 : max(0.0, $center - $margin),
            "upper" => $successes === $total ? 1.0 : min(1.0, $center + $margin),
        ];
    }

    /**
     * Shrink an observed proportion toward a supplied prior proportion.
     *
     * The prior weight is measured in equivalent observations. With zero
     * observations and positive weight, the result is the prior proportion.
     *
     * @throws InvalidDataInputException If counts, prior, or weight are invalid.
     */
    public static function shrinkProportion(
        int $successes,
        int $total,
        float $priorProportion,
        float $priorWeight,
    ): float {
        if ($total < 0 || $successes < 0 || $successes > $total) {
            throw new InvalidDataInputException("Counts must satisfy 0 <= successes <= total.");
        }
        if (!is_finite($priorProportion) || $priorProportion < 0.0 || $priorProportion > 1.0) {
            throw new InvalidDataInputException("Prior proportion must be finite and between 0 and 1 inclusive.");
        }
        if (!is_finite($priorWeight) || $priorWeight < 0.0 || $total === 0 && $priorWeight === 0.0) {
            throw new InvalidDataInputException(
                "Prior weight must be finite and nonnegative, with a positive total weight.",
            );
        }
        if ($total === 0) {
            return $priorProportion;
        }

        // Compute the weighted average without overflowing total + priorWeight.
        if ($priorWeight > $total) {
            $ratio = $total / $priorWeight;
            $observedWeight = $ratio / (1.0 + $ratio);
        } else {
            $observedWeight = 1.0 / (1.0 + ($priorWeight / $total));
        }

        return (($successes / $total) * $observedWeight) + ($priorProportion * (1.0 - $observedWeight));
    }

    /**
     * Compare two independent proportions as a risk ratio (A divided by B).
     *
     * The interval is an approximate log-Wald interval. With a zero cell,
     * optional correction adds 0.5 to all four cells.
     *
     * @return array{ratio: float|null, lower: float|null, upper: float|null, corrected: bool, intervalMethod: string}
     * @throws InvalidDataInputException If counts or confidence level are invalid.
     */
    public static function proportionRiskRatio(
        int $successesA,
        int $totalA,
        int $successesB,
        int $totalB,
        float $confidenceLevel = 0.95,
        bool $zeroCorrection = false,
    ): array {
        return self::proportionRatio(
            $successesA,
            $totalA,
            $successesB,
            $totalB,
            $confidenceLevel,
            $zeroCorrection,
            false,
        );
    }

    /**
     * Compare two independent proportions as a sample odds ratio (A divided by B).
     *
     * The interval is an approximate log-Wald interval. With a zero cell,
     * optional correction adds 0.5 to all four cells.
     *
     * @return array{ratio: float|null, lower: float|null, upper: float|null, corrected: bool, intervalMethod: string}
     * @throws InvalidDataInputException If counts or confidence level are invalid.
     */
    public static function proportionOddsRatio(
        int $successesA,
        int $totalA,
        int $successesB,
        int $totalB,
        float $confidenceLevel = 0.95,
        bool $zeroCorrection = false,
    ): array {
        return self::proportionRatio(
            $successesA,
            $totalA,
            $successesB,
            $totalB,
            $confidenceLevel,
            $zeroCorrection,
            true,
        );
    }

    /** @return array{ratio: float|null, lower: float|null, upper: float|null, corrected: bool, intervalMethod: string} */
    private static function proportionRatio(
        int $successesA,
        int $totalA,
        int $successesB,
        int $totalB,
        float $confidenceLevel,
        bool $zeroCorrection,
        bool $odds,
    ): array {
        if (
            $totalA <= 0
            || $totalB <= 0
            || $successesA < 0
            || $successesB < 0
            || $successesA > $totalA
            || $successesB > $totalB
        ) {
            throw new InvalidDataInputException(
                "Counts must satisfy 0 <= successes <= total and total > 0 for each group.",
            );
        }
        if (!is_finite($confidenceLevel) || $confidenceLevel < 1e-12 || $confidenceLevel > (1.0 - 1e-12)) {
            throw new InvalidDataInputException("Confidence level must be between 1e-12 and 1 - 1e-12 inclusive.");
        }

        $a = (float) $successesA;
        $b = (float) ($totalA - $successesA);
        $c = (float) $successesB;
        $d = (float) ($totalB - $successesB);
        $corrected = $zeroCorrection && ($a === 0.0 || $b === 0.0 || $c === 0.0 || $d === 0.0);
        if ($corrected) {
            $a += 0.5;
            $b += 0.5;
            $c += 0.5;
            $d += 0.5;
        }

        $result = [
            "ratio" => null,
            "lower" => null,
            "upper" => null,
            "corrected" => $corrected,
            "intervalMethod" => "log-wald",
        ];
        if ($c === 0.0 || $odds && $b === 0.0) {
            return $result;
        }
        if ($a === 0.0 || $odds && $d === 0.0) {
            $result["ratio"] = 0.0;

            return $result;
        }

        if ($odds) {
            $logRatio = log($a) + log($d) - log($b) - log($c);
            $variance = (1.0 / $a) + (1.0 / $b) + (1.0 / $c) + (1.0 / $d);
        } else {
            $logRatio = log($a) - log($a + $b) - log($c) + log($c + $d);
            $variance = (($b / $a) / ($a + $b)) + (($d / $c) / ($c + $d));
        }
        $result["ratio"] = exp($logRatio);
        // A zero estimated variance cannot provide a meaningful log-Wald interval.
        if ($variance <= 0.0) {
            return $result;
        }
        $z = -(new NormalDist(0.0, 1.0))->invCdf((1.0 - $confidenceLevel) / 2.0);
        $margin = $z * sqrt($variance);
        $result["lower"] = exp($logRatio - $margin);
        $result["upper"] = exp($logRatio + $margin);

        return $result;
    }

    /**
     * Compare two independent binomial proportions (A minus B).
     *
     * The Newcombe interval is always two-sided. Fisher's exact test uses the
     * probability-ordering convention and accepts at most one million trials
     * across both groups. The z-test requires a nonzero pooled variance.
     *
     * @return array{proportionA: float, proportionB: float, difference: float, lower: float, upper: float, pValue: float, testMethod: string, intervalMethod: string}
     * @throws InvalidDataInputException If input counts, confidence, or method are invalid.
     */
    public static function proportionTestTwoSample(
        int $successesA,
        int $totalA,
        int $successesB,
        int $totalB,
        Alternative $alternative = Alternative::TwoSided,
        float $confidenceLevel = 0.95,
        string $method = "z-test",
    ): array {
        if ($method !== "z-test" && $method !== "fisher") {
            throw new InvalidDataInputException("Unknown two-proportion test method.");
        }
        $intervalA = self::proportionConfidenceInterval($successesA, $totalA, $confidenceLevel);
        $intervalB = self::proportionConfidenceInterval($successesB, $totalB, $confidenceLevel);
        $a = $intervalA["proportion"];
        $b = $intervalB["proportion"];
        $difference = $a - $b;
        $lower = $difference - sqrt(($a - $intervalA["lower"]) ** 2 + ($intervalB["upper"] - $b) ** 2);
        $upper = $difference + sqrt(($intervalA["upper"] - $a) ** 2 + ($b - $intervalB["lower"]) ** 2);

        if ($method === "fisher") {
            if ($totalA > 1000000 || $totalB > 1000000 || ($totalA + $totalB) > 1000000) {
                throw new InvalidDataInputException("Fisher's exact test supports at most 1,000,000 total trials.");
            }
            $pValue = self::fisherProportionPValue($successesA, $totalA, $successesB, $totalB, $alternative);
        } else {
            $pooled = ($successesA + (float) $successesB) / ($totalA + (float) $totalB);
            if ($pooled === 0.0 || $pooled === 1.0) {
                throw new InvalidDataInputException(
                    "The z-test requires nonzero pooled variance; consider Fisher's exact test.",
                );
            }
            $z = $difference / sqrt($pooled * (1.0 - $pooled) * ((1.0 / $totalA) + (1.0 / $totalB)));
            $twoSided = self::chiSquaredSurvival($z * $z, 1);
            $pValue = match ($alternative) {
                Alternative::TwoSided => $twoSided,
                Alternative::Greater => $z >= 0.0 ? $twoSided / 2.0 : 1.0 - ($twoSided / 2.0),
                Alternative::Less => $z <= 0.0 ? $twoSided / 2.0 : 1.0 - ($twoSided / 2.0),
            };
        }

        return [
            "proportionA" => $a,
            "proportionB" => $b,
            "difference" => $difference,
            "lower" => max(-1.0, $lower),
            "upper" => min(1.0, $upper),
            "pValue" => $pValue,
            "testMethod" => $method,
            "intervalMethod" => "newcombe",
        ];
    }

    /** Conditional hypergeometric test, summing probabilities relative to the mode. */
    private static function fisherProportionPValue(int $a, int $nA, int $b, int $nB, Alternative $alternative): float
    {
        $total = $nA + $nB;
        $successes = $a + $b;
        $min = max(0, $successes - $nB);
        $max = min($nA, $successes);
        $mode = min($max, max($min, (int) floor((($nA + 1.0) * ($successes + 1.0)) / ($total + 2.0))));

        $observedWeight = 1.0;
        for ($x = $mode; $x > $a; $x--) {
            $observedWeight *= ($x * ($total - $successes - $nA + $x)) / (($successes - $x + 1) * ($nA - $x + 1));
        }
        for ($x = $mode; $x < $a; $x++) {
            $observedWeight *= (($successes - $x) * ($nA - $x)) / (($x + 1) * ($total - $successes - $nA + $x + 1));
        }

        $sum = 0.0;
        $selected = 0.0;
        $accumulate = static function (int $x, float $weight) use (
            &$sum,
            &$selected,
            $a,
            $observedWeight,
            $alternative,
        ): void {
            $sum += $weight;
            $include = match ($alternative) {
                Alternative::TwoSided => $weight <= ($observedWeight * (1.0 + 1e-12)),
                Alternative::Greater => $x >= $a,
                Alternative::Less => $x <= $a,
            };
            if ($include) {
                $selected += $weight;
            }
        };
        $weight = 1.0;
        $accumulate($mode, $weight);
        for ($x = $mode; $x > $min; $x--) {
            $weight *= ($x * ($total - $successes - $nA + $x)) / (($successes - $x + 1) * ($nA - $x + 1));
            $accumulate($x - 1, $weight);
        }
        $weight = 1.0;
        for ($x = $mode; $x < $max; $x++) {
            $weight *= (($successes - $x) * ($nA - $x)) / (($x + 1) * ($total - $successes - $nA + $x + 1));
            $accumulate($x + 1, $weight);
        }

        return min(1.0, $selected / $sum);
    }

    /** Invert the regularized beta CDF using bisection in the lower tail. */
    private static function inverseRegularizedBeta(float $probability, float $a, float $b): float
    {
        $low = 0.0;
        $high = 1.0;
        for ($i = 0; $i < 200; $i++) {
            $mid = $low + (($high - $low) / 2.0);
            if ($mid === $low || $mid === $high) {
                return $mid;
            }
            if (self::regularizedBeta($mid, $a, $b) < $probability) {
                $low = $mid;
            } else {
                $high = $mid;
            }
        }

        throw new \RuntimeException("Beta quantile did not converge.");
    }

    /** Regularized incomplete beta function, evaluated with a continued fraction. */
    private static function regularizedBeta(float $x, float $a, float $b): float
    {
        if ($x > (($a + 1.0) / ($a + $b + 2.0))) {
            return 1.0 - self::regularizedBeta(1.0 - $x, $b, $a);
        }

        $front = exp(
            self::logGamma($a + $b) - self::logGamma($a) - self::logGamma($b)
                + ($a * log($x))
                + ($b * log1p(-$x)),
        );
        $tiny = 1e-300;
        $c = 1.0;
        $d = 1.0 - ((($a + $b) * $x) / ($a + 1.0));
        $d = 1.0 / (abs($d) < $tiny ? $tiny : $d);
        $fraction = $d;

        for ($m = 1; $m <= 10000; $m++) {
            $even = ($m * ($b - $m) * $x) / (($a + (2 * $m) - 1) * ($a + (2 * $m)));
            $d = 1.0 + ($even * $d);
            $d = 1.0 / (abs($d) < $tiny ? $tiny : $d);
            $c = 1.0 + ($even / $c);
            $c = abs($c) < $tiny ? $tiny : $c;
            $fraction *= $d * $c;

            $odd = -(($a + $m) * ($a + $b + $m) * $x) / (($a + (2 * $m)) * ($a + (2 * $m) + 1));
            $d = 1.0 + ($odd * $d);
            $d = 1.0 / (abs($d) < $tiny ? $tiny : $d);
            $c = 1.0 + ($odd / $c);
            $c = abs($c) < $tiny ? $tiny : $c;
            $delta = $d * $c;
            $fraction *= $delta;
            if (abs($delta - 1.0) < 1e-14) {
                return ($front * $fraction) / $a;
            }
        }

        throw new \RuntimeException("Incomplete beta function did not converge.");
    }

    /**
     * Return the confidence interval for the mean using the normal (z) distribution.
     *
     * Computes: mean ± z * (stdev / √n)
     *
     * @param  array<int|float>  $data
     * @param  float  $confidenceLevel the confidence level (e.g. 0.95 for 95%)
     * @param  int|null  $round whether to round the result
     * @return array{0: float, 1: float} [lower bound, upper bound]
     *
     * @throws InvalidDataInputException if data has fewer than 2 elements or confidence level is not in (0, 1)
     */
    public static function confidenceInterval(
        array $data,
        float $confidenceLevel = 0.95,
        ?int $round = null,
    ): array {
        if (self::count($data) < 2) {
            throw new InvalidDataInputException(
                "Confidence interval requires at least 2 data points.",
            );
        }

        if ($confidenceLevel <= 0.0 || $confidenceLevel >= 1.0) {
            throw new InvalidDataInputException(
                "Confidence level must be between 0 and 1 exclusive.",
            );
        }

        $mean = self::mean($data);
        $standardError = self::sem($data);

        $zCritical = (new NormalDist(0.0, 1.0))->invCdf((1 + $confidenceLevel) / 2);
        $margin = $zCritical * $standardError;

        $lower = $mean - $margin;
        $upper = $mean + $margin;

        if ($round !== null) {
            return [Math::round($lower, $round), Math::round($upper, $round)];
        }

        return [$lower, $upper];
    }

    /**
     * Two-sided Student t confidence interval for a population mean.
     *
     * Uses the sample standard deviation and n - 1 degrees of freedom.
     * Identical values return a zero-width interval at the sample mean.
     *
     * @param array<mixed> $data At least two finite numeric observations.
     * @return array{0: float, 1: float} Lower and upper bounds.
     * @throws InvalidDataInputException If input, confidence, or the computed bounds are invalid.
     * @throws \RuntimeException If the numerical quantile calculation does not converge.
     */
    public static function tConfidenceInterval(
        array $data,
        float $confidenceLevel = 0.95,
        ?int $round = null,
    ): array {
        $count = count($data);
        if ($count < 2) {
            throw new InvalidDataInputException("A t confidence interval requires at least two observations.");
        }
        if (!is_finite($confidenceLevel) || $confidenceLevel < 1e-12 || $confidenceLevel > (1.0 - 1e-12)) {
            throw new InvalidDataInputException("Confidence level must be between 1e-12 and 1 - 1e-12 inclusive.");
        }
        foreach ($data as $value) {
            if (!is_int($value) && !is_float($value) || !is_finite($value)) {
                throw new InvalidDataInputException("Observations must be finite numbers.");
            }
        }
        $mean = self::mean($data);
        $standardError = self::sem($data);
        if ($mean === null || !is_finite($mean) || !is_finite($standardError)) {
            throw new InvalidDataInputException("Sample mean or standard error is not finite.");
        }
        if ($standardError === 0.0 && min($data) != max($data)) {
            throw new InvalidDataInputException("Sample variation is too small to compute reliably.");
        }

        $margin = 0.0;
        if ($standardError > 0.0) {
            // Invert the smaller beta tail to retain precision near either endpoint.
            $degreesOfFreedom = $count - 1;
            if ($confidenceLevel <= 0.5) {
                $y = self::inverseRegularizedBeta($confidenceLevel, 0.5, $degreesOfFreedom / 2.0);
                $critical = sqrt($degreesOfFreedom * ($y / (1.0 - $y)));
            } else {
                $x = self::inverseRegularizedBeta(1.0 - $confidenceLevel, $degreesOfFreedom / 2.0, 0.5);
                $critical = sqrt($degreesOfFreedom * ((1.0 - $x) / $x));
            }
            $margin = $critical * $standardError;
        }
        $lower = $mean - $margin;
        $upper = $mean + $margin;
        if (!is_finite($lower) || !is_finite($upper)) {
            throw new InvalidDataInputException("Confidence interval bounds are not finite.");
        }

        return [Math::round($lower, $round), Math::round($upper, $round)];
    }

    /**
     * Perform a one-sample Z-test for the mean.
     *
     * Tests whether the sample mean differs significantly from a known
     * population mean using the normal distribution.
     *
     * @param  array<int|float>  $data
     * @param  float  $populationMean  the hypothesized population mean
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  whether to round the results
     * @return array{zScore: float, pValue: float}
     *
     * @throws InvalidDataInputException if data has fewer than 2 elements
     */
    public static function zTest(
        array $data,
        float $populationMean,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        if (self::count($data) < 2) {
            throw new InvalidDataInputException(
                "Z-test requires at least 2 data points.",
            );
        }

        $zScore = (self::mean($data) - $populationMean) / self::sem($data);

        $normalDist = new NormalDist(0.0, 1.0);

        $pValue = match ($alternative) {
            Alternative::TwoSided => 2 * (1 - $normalDist->cdf(abs($zScore))),
            Alternative::Greater => 1 - $normalDist->cdf($zScore),
            Alternative::Less => $normalDist->cdf($zScore),
        };

        return [
            "zScore" => Math::round($zScore, $round),
            "pValue" => Math::round($pValue, $round),
        ];
    }

    /**
     * Perform a one-sample t-test for the mean.
     *
     * Tests whether the sample mean differs significantly from a hypothesized
     * population mean using the Student's t-distribution. Unlike the z-test,
     * the t-test is appropriate for small samples where the population standard
     * deviation is unknown.
     *
     * @param  array<int|float>  $data  the sample data (at least 2 elements)
     * @param  float  $populationMean  the hypothesized population mean (H₀: μ = populationMean)
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  optional decimal precision for rounding results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: int}
     *
     * @throws InvalidDataInputException if data has fewer than 2 elements
     */
    public static function tTest(
        array $data,
        float $populationMean,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        if (self::count($data) < 2) {
            throw new InvalidDataInputException(
                "T-test requires at least 2 data points.",
            );
        }

        $df = self::count($data) - 1;
        $tStatistic = (self::mean($data) - $populationMean) / self::sem($data);

        $studentT = new StudentT($df);

        $pValue = match ($alternative) {
            Alternative::TwoSided => 2 * (1 - $studentT->cdf(abs($tStatistic))),
            Alternative::Greater => 1 - $studentT->cdf($tStatistic),
            Alternative::Less => $studentT->cdf($tStatistic),
        };

        return [
            "tStatistic" => Math::round($tStatistic, $round),
            "pValue" => Math::round($pValue, $round),
            "degreesOfFreedom" => $df,
        ];
    }

    /**
     * Perform a two-sample independent t-test (Welch's t-test).
     *
     * Tests whether two independent samples have different means.
     * Uses Welch's approximation for degrees of freedom, which does not
     * assume equal variances.
     *
     * @param  array<int|float>  $data1  the first sample (at least 2 elements)
     * @param  array<int|float>  $data2  the second sample (at least 2 elements)
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  optional decimal precision for rounding results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: float}
     *
     * @throws InvalidDataInputException if either sample has fewer than 2 elements
     */
    public static function tTestTwoSample(
        array $data1,
        array $data2,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        $n1 = self::count($data1);
        $n2 = self::count($data2);

        if ($n1 < 2 || $n2 < 2) {
            throw new InvalidDataInputException(
                "Two-sample t-test requires at least 2 data points in each sample.",
            );
        }

        $mean1 = self::mean($data1);
        $mean2 = self::mean($data2);
        $var1 = self::variance($data1);
        $var2 = self::variance($data2);

        $se = sqrt(($var1 / $n1) + ($var2 / $n2));

        if ($se === 0.0) {
            throw new InvalidDataInputException(
                "Two-sample t-test requires non-zero variance in at least one sample.",
            );
        }

        $tStatistic = ($mean1 - $mean2) / $se;

        // Welch–Satterthwaite degrees of freedom
        $v1 = $var1 / $n1;
        $v2 = $var2 / $n2;
        $df = (($v1 + $v2) ** 2) / ((($v1 ** 2) / ($n1 - 1)) + (($v2 ** 2) / ($n2 - 1)));

        $studentT = new StudentT($df);

        $pValue = match ($alternative) {
            Alternative::TwoSided => 2 * (1 - $studentT->cdf(abs($tStatistic))),
            Alternative::Greater => 1 - $studentT->cdf($tStatistic),
            Alternative::Less => $studentT->cdf($tStatistic),
        };

        return [
            "tStatistic" => Math::round($tStatistic, $round),
            "pValue" => Math::round($pValue, $round),
            "degreesOfFreedom" => Math::round($df, $round),
        ];
    }

    /**
     * Perform a paired t-test.
     *
     * Tests whether the mean difference between paired observations is
     * significantly different from zero. This is equivalent to a one-sample
     * t-test on the differences.
     *
     * @param  array<int|float>  $data1  the first set of observations
     * @param  array<int|float>  $data2  the second set of observations (same length as $data1)
     * @param  Alternative  $alternative  the alternative hypothesis
     * @param  int|null  $round  optional decimal precision for rounding results
     * @return array{tStatistic: float, pValue: float, degreesOfFreedom: int}
     *
     * @throws InvalidDataInputException if arrays have different lengths or fewer than 2 elements
     */
    public static function tTestPaired(
        array $data1,
        array $data2,
        Alternative $alternative = Alternative::TwoSided,
        ?int $round = null,
    ): array {
        $n1 = self::count($data1);
        $n2 = self::count($data2);

        if ($n1 !== $n2) {
            throw new InvalidDataInputException(
                "Paired t-test requires both samples to have the same number of observations.",
            );
        }

        if ($n1 < 2) {
            throw new InvalidDataInputException(
                "Paired t-test requires at least 2 data points.",
            );
        }

        // Compute differences
        $differences = [];
        for ($i = 0; $i < $n1; $i++) {
            $differences[] = $data1[$i] - $data2[$i];
        }

        // Paired t-test is a one-sample t-test on the differences with μ₀ = 0
        return self::tTest($differences, 0.0, $alternative, $round);
    }

    /**
     * Estimate the sample size per group for a two-proportion z-test.
     *
     * Assumes independent binomial observations, equal group sizes, pooled
     * variance under the null and unpooled variance under the alternative.
     * Uses a normal power approximation without a continuity correction.
     *
     * @throws InvalidDataInputException If parameters are invalid or the required size exceeds one billion per group.
     */
    public static function sampleSizeTwoProportions(
        float $proportionA,
        float $proportionB,
        float $alpha = 0.05,
        float $power = 0.8,
        Alternative $alternative = Alternative::TwoSided,
    ): int {
        if (
            !is_finite($proportionA)
            || !is_finite($proportionB)
            || $proportionA <= 0.0
            || $proportionA >= 1.0
            || $proportionB <= 0.0
            || $proportionB >= 1.0
            || $proportionA === $proportionB
        ) {
            throw new InvalidDataInputException("Proportions must be finite, distinct, and strictly between 0 and 1.");
        }
        if (
            !is_finite($alpha)
            || $alpha < 1e-12
            || $alpha >= 0.5
            || !is_finite($power)
            || $power <= $alpha
            || $power > (1.0 - 1e-12)
        ) {
            throw new InvalidDataInputException(
                "Alpha must be in [1e-12, 0.5), and power must be above alpha and at most 1 - 1e-12.",
            );
        }
        $difference = $proportionA - $proportionB;
        if (
            $alternative === Alternative::Greater && $difference <= 0.0
            || $alternative === Alternative::Less && $difference >= 0.0
        ) {
            throw new InvalidDataInputException(
                "The proposed proportions must match the direction of the one-sided alternative.",
            );
        }

        $pooled = ($proportionA + $proportionB) / 2.0;
        $nullVariance = 2.0 * $pooled * (1.0 - $pooled);
        $alternativeVariance = ($proportionA * (1.0 - $proportionA)) + ($proportionB * (1.0 - $proportionB));
        $criticalTail = $alternative === Alternative::TwoSided ? $alpha / 2.0 : $alpha;
        $critical = -(new NormalDist(0.0, 1.0))->invCdf($criticalTail);
        $calculatePower = static function (int $size) use (
            $difference,
            $nullVariance,
            $alternativeVariance,
            $critical,
            $alternative,
        ): float {
            $effect = $difference * sqrt($size);
            $threshold = $critical * sqrt($nullVariance);
            $deviation = sqrt($alternativeVariance);
            $survival = static function (float $z): float {
                $tail = self::chiSquaredSurvival($z * $z, 1) / 2.0;

                return $z >= 0.0 ? $tail : 1.0 - $tail;
            };

            return match ($alternative) {
                Alternative::Greater => $survival(($threshold - $effect) / $deviation),
                Alternative::Less => $survival(($threshold + $effect) / $deviation),
                Alternative::TwoSided => $survival(($threshold - $effect) / $deviation)
                    + $survival(($threshold + $effect) / $deviation),
            };
        };

        $maxSize = 1000000000;
        $high = 1;
        while ($high < $maxSize && $calculatePower($high) < $power) {
            $high = min($maxSize, $high * 2);
        }
        if ($calculatePower($high) < $power) {
            throw new InvalidDataInputException("Required sample size exceeds 1,000,000,000 observations per group.");
        }
        $low = 1;
        while ($low < $high) {
            $mid = $low + intdiv($high - $low, 2);
            if ($calculatePower($mid) >= $power) {
                $high = $mid;
            } else {
                $low = $mid + 1;
            }
        }

        return $low;
    }

    /**
     * Signed Cohen's h for two proportions, calculated as A minus B.
     *
     * @throws InvalidDataInputException If a proportion is non-finite or outside [0, 1].
     */
    public static function cohensH(float $proportionA, float $proportionB): float
    {
        if (
            !is_finite($proportionA)
            || !is_finite($proportionB)
            || $proportionA < 0.0
            || $proportionA > 1.0
            || $proportionB < 0.0
            || $proportionB > 1.0
        ) {
            throw new InvalidDataInputException("Proportions must be finite and between 0 and 1 inclusive.");
        }

        return 2.0 * (asin(sqrt($proportionA)) - asin(sqrt($proportionB)));
    }

    /**
     * Uncorrected Cramér's V for a contingency table of nonnegative counts.
     *
     * Uses Pearson's chi-square without Yates continuity or small-sample bias correction.
     * Every row and column must have a positive total.
     *
     * @param array<mixed> $table A rectangular list of at least two rows and columns.
     * @throws InvalidDataInputException If the table or counts are invalid.
     */
    public static function cramersV(array $table): float
    {
        if (
            !array_is_list($table)
            || count($table) < 2
            || !is_array($table[0])
            || !array_is_list($table[0])
            || count($table[0]) < 2
        ) {
            throw new InvalidDataInputException(
                "Cramér's V requires a rectangular table with at least two rows and columns.",
            );
        }
        $columns = count($table[0]);
        $total = 0.0;
        foreach ($table as $row) {
            if (!is_array($row) || !array_is_list($row) || count($row) !== $columns) {
                throw new InvalidDataInputException(
                    "Cramér's V requires a rectangular table with at least two rows and columns.",
                );
            }
            foreach ($row as $value) {
                if (!is_int($value) && !is_float($value) || !is_finite($value) || $value < 0) {
                    throw new InvalidDataInputException("Table counts must be finite nonnegative numbers.");
                }
                $total += $value;
            }
        }
        if (!is_finite($total) || $total <= 0.0) {
            throw new InvalidDataInputException("Table counts must have a finite positive total.");
        }

        // Scaling before computing chi-square avoids overflow in expected counts;
        // chi-square on scaled counts equals the original chi-square divided by total.
        $scaled = [];
        foreach ($table as $row) {
            $scaled[] = array_map(static fn($value): float => $value / $total, $row);
        }
        $chiSquaredPerObservation = self::chiSquaredIndependence($scaled)["chiSquared"];

        return sqrt($chiSquaredPerObservation / min(count($table) - 1, $columns - 1));
    }

    /**
     * Perform a chi-squared goodness-of-fit test.
     *
     * Tests whether observed category counts differ from expected counts.
     * If expected counts are omitted, a uniform distribution is assumed.
     *
     * @param  array<mixed>  $observed  observed category counts
     * @param  array<mixed>|null  $expected  expected category counts, or null for uniform expected counts
     * @param  int|null  $round  optional decimal precision for rounding results
     * @return array{chiSquared: float, pValue: float, degreesOfFreedom: int}
     *
     * @throws InvalidDataInputException if inputs are invalid
     */
    public static function chiSquaredTest(
        array $observed,
        ?array $expected = null,
        ?int $round = null,
    ): array {
        $count = count($observed);
        if ($count < 2) {
            throw new InvalidDataInputException(
                "Chi-squared test requires at least 2 categories.",
            );
        }

        $observedValues = self::validateChiSquaredCounts($observed, "Observed");
        $observedTotal = array_sum($observedValues);
        if ($observedTotal <= 0) {
            throw new InvalidDataInputException(
                "Chi-squared test requires a positive observed total.",
            );
        }

        if ($expected === null) {
            $expectedValues = array_fill(0, $count, $observedTotal / $count);
        } else {
            if (count($expected) !== $count) {
                throw new InvalidDataInputException(
                    "Chi-squared test requires observed and expected counts to have the same length.",
                );
            }
            $expectedValues = self::validateChiSquaredCounts($expected, "Expected", positive: true);
            $expectedTotal = array_sum($expectedValues);
            if (abs($observedTotal - $expectedTotal) > 1e-9) {
                throw new InvalidDataInputException(
                    "Chi-squared test requires observed and expected totals to be equal.",
                );
            }
        }

        $chiSquared = 0.0;
        foreach ($observedValues as $i => $observedValue) {
            $expectedValue = $expectedValues[$i];
            $chiSquared += (($observedValue - $expectedValue) ** 2) / $expectedValue;
        }

        $degreesOfFreedom = $count - 1;
        $pValue = self::chiSquaredSurvival($chiSquared, $degreesOfFreedom);

        return [
            "chiSquared" => Math::round($chiSquared, $round),
            "pValue" => Math::round($pValue, $round),
            "degreesOfFreedom" => $degreesOfFreedom,
        ];
    }

    /**
     * Perform a chi-squared test of independence for a contingency table.
     *
     * Tests whether row and column categories are independent.
     *
     * @param  array<mixed>  $table  two-dimensional contingency table of observed counts
     * @param  int|null  $round  optional decimal precision for rounding results
     * @return array{chiSquared: float, pValue: float, degreesOfFreedom: int, expected: array<int, array<int, float>>}
     *
     * @throws InvalidDataInputException if the table is invalid
     */
    public static function chiSquaredIndependence(array $table, ?int $round = null): array
    {
        $rowCount = count($table);
        if ($rowCount < 2) {
            throw new InvalidDataInputException(
                "Chi-squared independence test requires at least 2 rows.",
            );
        }
        if (!is_array($table[0]) || count($table[0]) < 2) {
            throw new InvalidDataInputException(
                "Chi-squared independence test requires at least 2 columns.",
            );
        }

        $columnCount = count($table[0]);
        $observed = [];
        foreach ($table as $row) {
            if (!is_array($row) || count($row) !== $columnCount) {
                throw new InvalidDataInputException(
                    "Chi-squared independence test requires a rectangular table.",
                );
            }
            $observed[] = self::validateChiSquaredCounts($row, "Observed");
        }

        $rowTotals = array_map(array_sum(...), $observed);
        $columnTotals = array_fill(0, $columnCount, 0.0);
        foreach ($observed as $row) {
            foreach ($row as $column => $value) {
                $columnTotals[$column] += $value;
            }
        }
        $grandTotal = array_sum($rowTotals);
        if ($grandTotal <= 0) {
            throw new InvalidDataInputException(
                "Chi-squared independence test requires a positive total.",
            );
        }
        if (min($rowTotals) <= 0 || min($columnTotals) <= 0) {
            throw new InvalidDataInputException(
                "Chi-squared independence test requires positive row and column totals.",
            );
        }

        $chiSquared = 0.0;
        $expected = [];
        foreach ($observed as $rowIndex => $row) {
            $expected[$rowIndex] = [];
            foreach ($row as $columnIndex => $observedValue) {
                $expectedValue = ($rowTotals[$rowIndex] * $columnTotals[$columnIndex]) / $grandTotal;
                $chiSquared += (($observedValue - $expectedValue) ** 2) / $expectedValue;
                $expected[$rowIndex][$columnIndex] = Math::round($expectedValue, $round);
            }
        }

        $degreesOfFreedom = ($rowCount - 1) * ($columnCount - 1);
        $pValue = self::chiSquaredSurvival($chiSquared, $degreesOfFreedom);

        return [
            "chiSquared" => Math::round($chiSquared, $round),
            "pValue" => Math::round($pValue, $round),
            "degreesOfFreedom" => $degreesOfFreedom,
            "expected" => $expected,
        ];
    }

    /**
     * @param  array<mixed>  $counts
     * @return array<float>
     */
    private static function validateChiSquaredCounts(
        array $counts,
        string $label,
        bool $positive = false,
    ): array {
        $values = [];
        foreach ($counts as $count) {
            if (!is_int($count) && !is_float($count)) {
                throw new InvalidDataInputException(
                    $label . " counts must be numeric.",
                );
            }
            if ($count < 0 || $positive && $count <= 0) {
                throw new InvalidDataInputException(
                    $label . " counts must be " . ($positive ? "positive." : "non-negative."),
                );
            }
            $values[] = (float) $count;
        }

        return $values;
    }

    private static function chiSquaredSurvival(float $chiSquared, int $degreesOfFreedom): float
    {
        return self::regularizedGammaQ($degreesOfFreedom / 2.0, $chiSquared / 2.0);
    }

    private static function regularizedGammaQ(float $a, float $x): float
    {
        if ($x === 0.0) {
            return 1.0;
        }
        if ($x < ($a + 1.0)) {
            return 1.0 - self::regularizedGammaPSeries($a, $x);
        }

        return self::regularizedGammaQContinuedFraction($a, $x);
    }

    private static function regularizedGammaPSeries(float $a, float $x): float
    {
        $sum = 1.0 / $a;
        $term = $sum;
        $ap = $a;

        for ($n = 1; $n <= 1000; $n++) {
            $ap++;
            $term *= $x / $ap;
            $sum += $term;
            if (abs($term) < (abs($sum) * 1e-15)) {
                break;
            }
        }

        return $sum * exp(-$x + ($a * log($x)) - self::logGamma($a));
    }

    private static function regularizedGammaQContinuedFraction(float $a, float $x): float
    {
        $b = $x + 1.0 - $a;
        $c = 1.0 / 1e-30;
        $d = 1.0 / $b;
        $h = $d;

        for ($i = 1; $i <= 1000; $i++) {
            $an = -$i * ($i - $a);
            $b += 2.0;
            $d = ($an * $d) + $b;
            $c = $b + ($an / $c);
            $d = 1.0 / $d;
            $delta = $d * $c;
            $h *= $delta;
            if (abs($delta - 1.0) < 1e-15) {
                break;
            }
        }

        return exp(-$x + ($a * log($x)) - self::logGamma($a)) * $h;
    }

    /**
     * Log-gamma function using the Lanczos approximation.
     */
    private static function logGamma(float $x): float
    {
        $coef = [
            0.99999999999980993,
            676.5203681218851,
            -1259.1392167224028,
            771.32342877765313,
            -176.61502916214059,
            12.507343278686905,
            -0.13857109526572012,
            9.9843695780195716e-6,
            1.5056327351493116e-7,
        ];

        $x -= 1.0;
        $a = $coef[0];
        $t = $x + 7.5;
        for ($i = 1; $i < 9; $i++) {
            $a += $coef[$i] / ($x + $i);
        }

        return (0.5 * log(2.0 * M_PI)) + (($x + 0.5) * log($t)) - $t + log($a);
    }
}
