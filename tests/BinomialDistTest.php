<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\BinomialDist;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinomialDistTest extends TestCase
{
    #[DataProvider("referenceExamples")]
    public function test_pmf_and_cdf_against_scipy(
        int $trials,
        float $probability,
        int $successes,
        float $pmf,
        float $cdf,
    ): void {
        $distribution = new BinomialDist($trials, $probability);
        self::assertEqualsWithDelta($pmf, $distribution->pmf($successes), max(1e-300, $pmf * 1e-8));
        self::assertEqualsWithDelta($cdf, $distribution->cdf($successes), max(1e-300, $cdf * 1e-8));
    }

    /** @return array<string, array{int, float, int, float, float}> */
    public static function referenceExamples(): array
    {
        // SciPy 1.18.1 scipy.stats.binom.pmf and binom.cdf.
        return [
            "fair coin" => [10, 0.5, 3, 0.11718750000000004, 0.171875],
            "rare outcome" => [100, 0.01, 0, 0.36603234127322953, 0.3660323412732295],
            "middle" => [1000, 0.4, 400, 0.025744818801482626, 0.5137298582871386],
            "large rare" => [100000, 0.0001, 10, 0.1251162916816936, 0.5830397502972547],
            "large middle" => [1000000, 0.5, 500000, 0.0007978843613317499, 0.5003989421806653],
            "small pmf" => [1000, 0.5, 900, 5.958935980362969e-162, 1.0],
            "high probability" => [100, 0.999, 98, 0.004487692024569987, 0.004638068390424194],
        ];
    }

    public function test_support_and_degenerate_distributions(): void
    {
        $zeroTrials = new BinomialDist(0, 0.5);
        self::assertSame(1.0, $zeroTrials->pmf(0));
        self::assertSame(1.0, $zeroTrials->cdf(0));
        self::assertSame(0.0, $zeroTrials->cdf(-1));

        $never = new BinomialDist(10, 0.0);
        self::assertSame(1.0, $never->pmf(0));
        self::assertSame(0.0, $never->pmf(1));
        self::assertSame(1.0, $never->cdf(0));

        $always = new BinomialDist(10, 1.0);
        self::assertSame(0.0, $always->pmf(9));
        self::assertSame(1.0, $always->pmf(10));
        self::assertSame(0.0, $always->cdf(9));
        self::assertSame(1.0, $always->cdf(10));
        self::assertSame(0.0, $always->pmf(-1));
        self::assertSame(0.0, $always->pmf(11));
        self::assertSame(1.0, $always->cdf(11));
    }

    public function test_parameters_mean_and_variance(): void
    {
        $distribution = new BinomialDist(10, 0.5);
        self::assertSame(10, $distribution->getTrials());
        self::assertSame(0.5, $distribution->getProbability());
        self::assertSame(5.0, $distribution->getMean());
        self::assertSame(2.5, $distribution->getVariance());
    }

    public function test_pmf_sums_to_one_and_cdf_is_monotonic(): void
    {
        $distribution = new BinomialDist(20, 0.3);
        $sum = 0.0;
        $previous = 0.0;
        for ($k = 0; $k <= 20; $k++) {
            $sum += $distribution->pmf($k);
            $cdf = $distribution->cdf($k);
            self::assertGreaterThanOrEqual($previous, $cdf);
            self::assertEqualsWithDelta($sum, $cdf, 1e-12);
            $previous = $cdf;
        }
        self::assertEqualsWithDelta(1.0, $sum, 1e-12);
    }

    #[DataProvider("invalidParameters")]
    public function test_invalid_parameters_throw(int $trials, float $probability): void
    {
        $this->expectException(InvalidDataInputException::class);
        new BinomialDist($trials, $probability);
    }

    /** @return array<string, array{int, float}> */
    public static function invalidParameters(): array
    {
        return [
            "negative trials" => [-1, 0.5],
            "too many trials" => [1000001, 0.5],
            "negative probability" => [10, -0.1],
            "probability above one" => [10, 1.1],
            "nan" => [10, NAN],
            "infinite" => [10, INF],
        ];
    }
}
