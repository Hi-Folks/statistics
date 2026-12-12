<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\BinomialDist;
use HiFolks\Statistics\Exception\InvalidDataInputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinomialSamplingTest extends TestCase
{
    public function test_seeded_sampling_is_repeatable_and_within_support(): void
    {
        $distribution = new BinomialDist(10, 0.3);
        $samples = $distribution->samples(100, seed: 42);
        self::assertSame($samples, $distribution->samples(100, seed: 42));
        self::assertNotSame($samples, $distribution->samples(100, seed: 43));
        self::assertCount(100, $samples);
        foreach ($samples as $value) {
            self::assertGreaterThanOrEqual(0, $value);
            self::assertLessThanOrEqual(10, $value);
        }
    }

    public function test_degenerate_distributions(): void
    {
        self::assertSame([0, 0, 0], (new BinomialDist(0, 0.5))->samples(3, seed: 42));
        self::assertSame([0, 0, 0], (new BinomialDist(10, 0.0))->samples(3, seed: 42));
        self::assertSame([10, 10, 10], (new BinomialDist(10, 1.0))->samples(3, seed: 42));
        self::assertSame([0, 0, 0], (new BinomialDist(10, 1e-300))->samples(3, seed: 42));
    }

    public function test_sampling_does_not_change_global_random_state(): void
    {
        $distribution = new BinomialDist(10, 0.3);
        foreach ([42, null] as $seed) {
            mt_srand(1234);
            $expected = mt_rand();
            mt_srand(1234);
            $distribution->samples(10, seed: $seed);
            self::assertSame($expected, mt_rand());
        }
    }

    public function test_sample_distribution_is_consistent_with_binomial_probabilities(): void
    {
        $distribution = new BinomialDist(10, 0.3);
        $samples = $distribution->samples(20000, seed: 42);
        $mean = array_sum($samples) / count($samples);
        $sumSquared = 0.0;
        $threeSuccesses = 0;
        foreach ($samples as $sample) {
            $sumSquared += ($sample - $mean) ** 2;
            if ($sample === 3) {
                $threeSuccesses++;
            }
        }

        // Fixed seed and wide tolerances keep this statistical check stable.
        self::assertEqualsWithDelta($distribution->getMean(), $mean, 0.08);
        self::assertEqualsWithDelta($distribution->getVariance(), $sumSquared / count($samples), 0.15);
        self::assertEqualsWithDelta($distribution->pmf(3), $threeSuccesses / count($samples), 0.02);
    }

    #[DataProvider("invalidCounts")]
    public function test_invalid_sample_count_throws(int $count): void
    {
        $this->expectException(InvalidDataInputException::class);
        (new BinomialDist(10, 0.5))->samples($count);
    }

    /** @return array<string, array{int}> */
    public static function invalidCounts(): array
    {
        return ["zero" => [0], "negative" => [-1]];
    }
}
