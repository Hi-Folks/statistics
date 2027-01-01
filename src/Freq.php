<?php

namespace HiFolks\Statistics;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Utils\Math;

class Freq
{
    /**
     * Return true is the type of the variable is integer, boolean or string
     */
    private static function isDiscreteType(mixed $value): bool
    {
        $type = gettype($value);

        return in_array($type, ["string", "boolean", "integer"]);
    }

    /**
     * Return an array with the number of occurrences of each element.
     * Useful for the frequencies table.
     *
     * @param  mixed[]  $data
     * @param  bool  $transformToInteger whether data should be transformed to integer
     * @return array<mixed, int>
     */
    public static function frequencies(array $data, bool $transformToInteger = false): array
    {
        if (Stat::count($data) === 0) {
            return [];
        }
        if ($transformToInteger || !self::isDiscreteType($data[0])) {
            foreach ($data as $key => $value) {
                $data[$key] = (int) $value;
            }
        }
        $frequencies = array_count_values($data);
        ksort($frequencies);

        return $frequencies;
    }

    /**
     * Calculate cumulative (number of occurrences of element + sum of the numbers of occurrences of the elements,
     * that come before that element)frequency of elements.
     * For the array like ['A', 'A', 'B', 'C'] it would be ['A' => 2, 'B' => 3, 'C' => 4]
     *
     * @param  mixed[]  $data
     * @return array<mixed, int>
     */
    public static function cumulativeFrequencies(array $data): array
    {
        $freqCumul = [];
        $cumul = 0;
        $freqs = self::frequencies($data);
        foreach ($freqs as $key => $value) {
            $cumul += $value;
            $freqCumul[$key] = $cumul;
        }

        return $freqCumul;
    }

    /**
     * Calculate relative frequencies. Basically it is the percentage of occurrences of each element in the array.
     * For the array like ['A', 'A', 'B', 'C'] it would be ['A' => 50, 'B' => 25, 'C' => 25]
     *
     * @param  mixed[]  $data
     * @param  ?int  $round whether to round values or not
     * @return array<mixed, float>
     */
    public static function relativeFrequencies(array $data, ?int $round = null): array
    {
        $returnArray = [];
        $n = Stat::count($data);
        $freq = self::frequencies($data);
        foreach ($freq as $key => $value) {
            $relValue = ($value * 100) / $n;
            $returnArray[$key] = Math::round($relValue, $round);
        }

        return $returnArray;
    }

    /**
     * Calculate cumulative relative frequencies.
     * For the array like ['A', 'A', 'B', 'C'] it would be ['A' => 50, 'B' => 75, 'C' => 100]
     *
     * @param  mixed[]  $data
     * @return array<mixed, float>
     */
    public static function cumulativeRelativeFrequencies(array $data): array
    {
        $freqCumul = [];
        $cumul = 0;
        $relFreqs = self::relativeFrequencies($data);
        foreach ($relFreqs as $key => $value) {
            $cumul += $value;
            $freqCumul[$key] = $cumul;
        }

        return $freqCumul;
    }

    /**
     * @param  mixed[]  $data
     * @return int[]
     * @throws InvalidDataInputException If the class size is nonpositive or cannot advance the boundary.
     */
    public static function frequencyTableBySize(array $data, int $chunkSize = 1): array
    {
        if ($chunkSize <= 0) {
            throw new InvalidDataInputException("Class size must be positive.");
        }
        $result = [];
        if ($data === []) {
            return $result;
        }
        $min = floor((float) min($data));
        $max = max($data);
        //$limit = ceil(($max - $min) / $category);

        sort($data);
        $rangeLow = $min;
        $rangeHigh = $rangeLow;
        // The upper limit of a class is exclusive, so the maximum needs one more class when it is equal to it.
        while ($rangeHigh <= $max) {
            $count = 0;
            $rangeHigh = $rangeLow + $chunkSize;
            if ($rangeHigh <= $rangeLow) {
                throw new InvalidDataInputException("Class size is too small to advance the boundary.");
            }
            foreach ($data as $number) {
                if (
                    $number >= $rangeLow
                    && $number < $rangeHigh
                ) {
                    $count++;

                    //unset($data[$key]);
                }
            }
            $result[(string) $rangeLow] = $count;
            $rangeLow = $rangeHigh;
        }

        return $result;
    }

    /**
     * Returns the frequency table grouped by class.
     * The parameter $category set the number of classes.
     * If $category is null (default value for the optional parameter),
     * each class is not a range.
     *
     * @param  mixed[]  $data
     * @return int[]
     */
    public static function frequencyTable(array $data, ?int $category = null): array
    {
        $result = [];
        if ($data === []) {
            return $result;
        }
        $min = floor((float) min($data));
        $max = ceil((float) max($data));
        $category ??= $max - $min + 1;

        $limit = ceil(($max - $min) / $category);
        sort($data);
        $rangeLow = $min;
        for ($i = 0; $i < $category; $i++) {
            $count = 0;
            $rangeHigh = $rangeLow + $limit;
            // The last class includes its upper limit, which can be the maximum.
            $isLast = ($i + 1) >= $category;
            foreach ($data as $number) {
                if (
                    $number >= $rangeLow
                    && ($number < $rangeHigh || $isLast && $number == $rangeHigh)
                ) {
                    $count++;

                    //unset($data[$key]);
                }
            }
            $result[(string) $rangeLow] = $count;
            $rangeLow = $rangeHigh;
        }

        // eliminate
        foreach (array_keys($result) as $key) {
            if ($key > max($data)) {
                unset($result[$key]);
            }
        }

        return $result;
    }
}
