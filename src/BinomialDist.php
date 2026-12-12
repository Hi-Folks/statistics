<?php

declare(strict_types=1);

namespace HiFolks\Statistics;

use HiFolks\Statistics\Exception\InvalidDataInputException;

/** Binomial distribution for independent trials with a common success probability. */
class BinomialDist
{
    /**
     * @throws InvalidDataInputException If trials or probability are outside the supported range.
     */
    public function __construct(
        private readonly int $trials,
        private readonly float $probability,
    ) {
        if ($trials < 0 || $trials > 1000000) {
            throw new InvalidDataInputException("Trials must be between 0 and 1,000,000 inclusive.");
        }
        if (!is_finite($probability) || $probability < 0.0 || $probability > 1.0) {
            throw new InvalidDataInputException("Probability must be finite and between 0 and 1 inclusive.");
        }
    }

    public function getTrials(): int
    {
        return $this->trials;
    }

    public function getProbability(): float
    {
        return $this->probability;
    }

    public function getMean(): float
    {
        return $this->trials * $this->probability;
    }

    public function getVariance(): float
    {
        return $this->trials * $this->probability * (1.0 - $this->probability);
    }

    /**
     * Generate independent binomial outcomes using a private random engine.
     *
     * @return list<int> Each entry is a success count between 0 and trials.
     * @throws InvalidDataInputException If the number of samples is less than 1.
     */
    public function samples(int $n, ?int $seed = null): array
    {
        if ($n < 1) {
            throw new InvalidDataInputException("Number of samples must be at least 1.");
        }
        if ($this->trials === 0 || $this->probability === 0.0) {
            return array_fill(0, $n, 0);
        }
        if ($this->probability === 1.0) {
            return array_fill(0, $n, $this->trials);
        }

        $random = new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
        $samples = [];
        for ($i = 0; $i < $n; $i++) {
            $successes = 0;
            for ($trial = 0; $trial < $this->trials; $trial++) {
                // Compare random bits with the binary expansion of p. Unlike
                // a fixed-width random float, this also handles very small p.
                $remaining = $this->probability;
                do {
                    $remaining *= 2.0;
                    $probabilityBit = (int) $remaining;
                    $remaining -= $probabilityBit;
                    $randomBit = $random->getInt(0, 1);
                    if ($randomBit !== $probabilityBit) {
                        if ($randomBit < $probabilityBit) {
                            $successes++;
                        }
                        break;
                    }
                } while ($remaining > 0.0);
            }
            $samples[] = $successes;
        }

        return $samples;
    }

    /** Probability of exactly $successes successes, or zero outside the support. */
    public function pmf(int $successes): float
    {
        if ($successes < 0 || $successes > $this->trials) {
            return 0.0;
        }
        if ($this->probability === 0.0) {
            return $successes === 0 ? 1.0 : 0.0;
        }
        if ($this->probability === 1.0) {
            return $successes === $this->trials ? 1.0 : 0.0;
        }

        // Compute log(n choose k) without factorials, using compensated summation.
        $terms = min($successes, $this->trials - $successes);
        $logCombination = 0.0;
        $compensation = 0.0;
        for ($i = 1; $i <= $terms; $i++) {
            $term = log1p(($this->trials - $terms) / $i) - $compensation;
            $next = $logCombination + $term;
            $compensation = $next - $logCombination - $term;
            $logCombination = $next;
        }

        return min(1.0, exp(
            $logCombination
                + ($successes * log($this->probability))
                + (($this->trials - $successes) * log1p(-$this->probability)),
        ));
    }

    /** Probability of at most $successes successes. */
    public function cdf(int $successes): float
    {
        if ($successes < 0) {
            return 0.0;
        }
        if ($successes >= $this->trials || $this->probability === 0.0) {
            return 1.0;
        }
        if ($this->probability === 1.0) {
            return 0.0;
        }

        if ($successes < $this->getMean()) {
            // Sum the lower tail away from the mode, starting at k.
            $term = $this->pmf($successes);
            $sum = $term;
            for ($k = $successes; $k > 0 && $term > 0.0; $k--) {
                $term *= ($k / ($this->trials - $k + 1)) * ((1.0 - $this->probability) / $this->probability);
                $sum += $term;
            }

            return min(1.0, $sum);
        }

        // Sum the upper tail away from the mode, then take its complement.
        $term = $this->pmf($successes + 1);
        $sum = $term;
        for ($k = $successes + 1; $k < $this->trials && $term > 0.0; $k++) {
            $term *= (($this->trials - $k) / ($k + 1)) * ($this->probability / (1.0 - $this->probability));
            $sum += $term;
        }

        return max(0.0, 1.0 - $sum);
    }
}
