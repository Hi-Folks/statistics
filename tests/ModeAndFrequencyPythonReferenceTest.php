<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Freq;
use HiFolks\Statistics\Stat;
use HiFolks\Statistics\Statistics;
use PHPUnit\Framework\TestCase;

class ModeAndFrequencyPythonReferenceTest extends TestCase
{
    public function test_mode_against_cpython_nominal_and_numeric_datasets(): void
    {
        // CPython 3.14 TestMode: https://github.com/python/cpython/blob/3.14/Lib/test/test_statistics.py
        $letters = str_split("abcbdb");
        $words = explode(" ", "fe fi fo fum fi fi");
        $numbers = [1, 1, 1, 1, 3, 4, 7, 9, 0, 8, 2];

        self::assertSame("b", Stat::mode($letters));
        self::assertSame("fi", Stat::mode($words));
        self::assertSame(1, Stat::mode($numbers));
        self::assertSame(1, Statistics::make($numbers)->mode());
    }

    public function test_multimode_against_cpython_datasets(): void
    {
        // CPython TestMultiMode examples; their encounter order also matches sorted order here.
        self::assertSame(["b"], Stat::multimode(str_split("aabbbbbbbbcc")));
        self::assertSame(["b", "d", "f"], Stat::multimode(str_split("aabbbbccddddeeffffgg")));
    }

    public function test_mode_against_scipy_numeric_datasets(): void
    {
        // SciPy 1.18.1 TestMode::test_basic and test_smallest_equal.
        // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
        $values = [3, 5, 1, 10, 23, 3, 2, 6, 8, 6, 10, 6];
        self::assertSame(6, Stat::mode($values));
        self::assertSame([6], Stat::multimode($values));
        self::assertSame(6, Statistics::make($values)->mode());

        // SciPy selects 1 when 1 and 3 have equal maximum counts.
        $tied = [3, 5, 1, 1, 3.0];
        self::assertSame(1, Stat::mode($tied));
        self::assertEquals([1, 3], Stat::multimode($tied));
    }

    public function test_cpython_modes_with_one_repeated_integer(): void
    {
        // CPython TestMode::test_discrete_data checks every integer from 0 to 9.
        for ($repeated = 0; $repeated < 10; $repeated++) {
            $values = range(0, 9);
            $values[] = $repeated;
            self::assertSame($repeated, Stat::mode($values));
            self::assertSame([$repeated], Stat::multimode($values));
        }
    }

    public function test_fractional_mode_against_scipy_and_python(): void
    {
        // SciPy's TestMode::test_basic dataset scaled by 0.25; its mode becomes 1.5.
        // Both scipy.stats.mode and statistics.multimode return that value.
        $values = [0.75, 1.25, 0.25, 2.5, 5.75, 0.75, 0.5, 1.5, 2.0, 1.5, 2.5, 1.5];
        self::assertSame(1.5, Stat::mode($values));
        self::assertSame([1.5], Stat::multimode($values));
        self::assertSame(1.5, Statistics::make($values)->mode());
    }

    public function test_fixed_count_histogram_against_numpy_datasets(): void
    {
        // NumPy TestHistogram uses these observations; explicit edges match our bins.
        // https://github.com/numpy/numpy/blob/v2.6.0/numpy/lib/tests/test_histograms.py
        // numpy.histogram([1, 2, 2, 4], bins=[1, 2, 3, 4]) => [1, 2, 1].
        $values = [1, 2, 2, 4];
        $table = Freq::frequencyTable($values, 3);
        self::assertSame([1 => 1, 2 => 2, 3 => 1], $table);
        self::assertSame(count($values), array_sum($table));

        // NumPy includes the final upper edge in the last bin.
        $values = [0, 0, 0, 1, 2, 3, 3, 4, 5];
        $table = Freq::frequencyTable($values, 5);
        self::assertSame([0 => 3, 1 => 1, 2 => 1, 3 => 2, 4 => 2], $table);
        self::assertSame(count($values), array_sum($table));
    }

    public function test_fixed_width_histogram_against_numpy_datasets(): void
    {
        // Extend the explicit NumPy edges beyond the maximum: all bins remain half-open.
        // numpy.histogram([1, 2, 2, 4], bins=[1, 2, 3, 4, 5]) => [1, 2, 0, 1].
        $values = [1, 2, 2, 4];
        $table = Freq::frequencyTableBySize($values, 1);
        self::assertSame([1 => 1, 2 => 2, 3 => 0, 4 => 1], $table);
        self::assertSame(count($values), array_sum($table));

        $values = [0, 0, 0, 1, 2, 3, 3, 4, 5];
        $table = Freq::frequencyTableBySize($values, 1);
        self::assertSame([0 => 3, 1 => 1, 2 => 1, 3 => 2, 4 => 1, 5 => 1], $table);
        self::assertSame(count($values), array_sum($table));
    }

    public function test_fractional_values_in_histogram_against_numpy(): void
    {
        // NumPy TestHistogram::test_no_side_effects values, with explicit edges [1, 2, 3].
        // numpy.histogram([1.3, 2.5, 2.3], bins=[1, 2, 3]) => [1, 2].
        $values = [1.3, 2.5, 2.3];
        self::assertSame([1 => 1, 2 => 2], Freq::frequencyTable($values, 2));
        self::assertSame([1 => 1, 2 => 2], Freq::frequencyTableBySize($values, 1));
    }

    public function test_unique_data_follows_this_librarys_mode_convention(): void
    {
        // Unlike CPython and SciPy, this library returns null when no value repeats.
        self::assertNull(Stat::mode([0, 1, 2, 3]));
        self::assertNull(Stat::multimode([0, 1, 2, 3]));
    }
}
