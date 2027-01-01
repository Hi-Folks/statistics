<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CorrelationPythonReferenceTest extends TestCase
{
    /** @param list<int> $x
     *  @param list<int> $y
     */
    #[DataProvider("correlationExamples")]
    public function test_correlation_coefficients_against_python_and_scipy(
        array $x,
        array $y,
        float $pearson,
        float $spearman,
        float $kendall,
    ): void {
        self::assertEqualsWithDelta($pearson, Stat::correlation($x, $y), 1e-12);
        self::assertEqualsWithDelta($spearman, Stat::correlation($x, $y, "ranked"), 1e-12);
        self::assertEqualsWithDelta($kendall, Stat::correlation($x, $y, "kendall"), 1e-12);
        self::assertEqualsWithDelta($kendall, Stat::kendallTau($x, $y), 1e-12);
    }

    /** @return array<string, array{list<int>, list<int>, float, float, float}> */
    public static function correlationExamples(): array
    {
        // Article datasets: https://dev.to/robertobutti/understanding-correlation-in-php-pearson-vs-spearman-vs-kendall-tau-28m1
        // Coefficients computed with SciPy 1.18.1 pearsonr, spearmanr, and kendalltau(variant="b").
        // Pearson values were also checked with Python statistics.correlation.
        return [
            "article study hours and scores" => [
                [1, 2, 3, 4, 5],
                [55, 62, 70, 78, 85],
                0.9996539193528471,
                1.0,
                1.0,
            ],
            "article experience and salary" => [
                [1, 2, 3, 4, 5],
                [30000, 40000, 55000, 80000, 120000],
                0.9647638212377321,
                1.0,
                1.0,
            ],
            "article judge rankings" => [
                [1, 2, 3, 4, 5],
                [1, 3, 2, 4, 5],
                0.9,
                0.9,
                0.8,
            ],
            // SciPy's TestKendallTau includes these datasets with ties and without ties.
            // https://github.com/scipy/scipy/blob/v1.18.1/scipy/stats/tests/test_stats.py
            "scipy ties in both samples" => [
                [1, 2, 2, 4, 4, 6, 6, 8, 9, 9],
                [1, 2, 4, 4, 4, 4, 8, 8, 8, 10],
                0.9144914537883411,
                0.917137868553807,
                0.8589556903873334,
            ],
            "scipy negative association" => [
                [5, 2, 1, 3, 6, 4, 7],
                [5, 2, 6, 3, 1, 7, 4],
                -0.21428571428571433,
                -0.21428571428571433,
                -0.14285714285714288,
            ],
        ];
    }

    public function test_article_kendall_example_rounds_to_four_decimal_places(): void
    {
        self::assertSame(0.8, Stat::kendallTau([1, 2, 3, 4, 5], [1, 3, 2, 4, 5], 4));
    }
}
