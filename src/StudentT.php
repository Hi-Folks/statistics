<?php

declare(strict_types=1);

namespace HiFolks\Statistics;

use HiFolks\Statistics\Exception\InvalidDataInputException;

class StudentT
{
    public function __construct(
        private readonly float $df,
    ) {
        if ($df <= 0) {
            throw new InvalidDataInputException("Degrees of freedom (df) must be greater than 0.");
        }
    }

    public function getDegreesOfFreedom(): float
    {
        return $this->df;
    }

    /**
     * Probability density function of the Student's t-distribution.
     */
    public function pdf(float $t): float
    {
        $df = $this->df;

        $logCoeff = self::logGamma(($df + 1) / 2) - self::logGamma($df / 2) - (0.5 * log($df * M_PI));
        $logBody = -(($df + 1) / 2) * log(1 + (($t * $t) / $df));

        return exp($logCoeff + $logBody);
    }

    public function pdfRounded(float $t, int $precision = 3): float
    {
        return round($this->pdf($t), $precision);
    }

    /**
     * Cumulative distribution function of the Student's t-distribution.
     *
     * Uses the regularized incomplete beta function.
     */
    public function cdf(float $t): float
    {
        $df = $this->df;
        $x = $df / ($df + ($t * $t));
        $ibeta = $this->regularizedIncompleteBeta($df / 2, 0.5, $x);

        if ($t >= 0) {
            return 1 - (0.5 * $ibeta);
        }

        return 0.5 * $ibeta;
    }

    public function cdfRounded(float $t, int $precision = 3): float
    {
        return round($this->cdf($t), $precision);
    }

    /**
     * Inverse CDF (quantile function).
     *
     * @param float $p Probability in (0, 1) exclusive.
     * @return float The t-value such that cdf(t) = p.
     * @throws InvalidDataInputException If p is not finite and in (0, 1).
     * @throws \RuntimeException If the quantile cannot be calculated reliably.
     */
    public function invCdf(float $p): float
    {
        if (!is_finite($p) || $p <= 0.0 || $p >= 1.0) {
            throw new InvalidDataInputException("p must be in the range (0, 1) exclusive.");
        }
        if (!is_finite($this->df) || ($this->df / 2.0) === 0.0) {
            throw new \RuntimeException("Degrees of freedom cannot be used for a reliable quantile.");
        }
        if ($p === 0.5) {
            return 0.0;
        }
        if ($this->df > 1000000.0) {
            // Cornish–Fisher expansion around the normal quantile. Multiplying
            // by inverse df avoids overflow for very large degrees of freedom.
            $z = (new NormalDist())->invCdf($p);
            $z2 = $z * $z;
            $inverseDf = 1.0 / $this->df;

            return (
                $z
                    + ((($z * ($z2 + 1.0)) / 4.0) * $inverseDf)
                    + ((($z * ((5.0 * $z2 * $z2) + (16.0 * $z2) + 3.0)) / 96.0) * $inverseDf * $inverseDf)
            );
        }

        // For central probabilities invert I_y(1/2, df/2), y=t²/(df+t²).
        // For tails invert I_x(df/2, 1/2), x=df/(df+t²). Logarithms
        // preserve the small tail even when x itself underflows to zero.
        $central = $p > 0.25 && $p < 0.75;
        $target = $central ? 2.0 * abs($p - 0.5) : 2.0 * min($p, 1.0 - $p);
        $logTarget = log($target);
        $logDf = log($this->df);
        $valueAt = function (float $logT) use ($central, $logDf): float {
            $v = (2.0 * $logT) - $logDf;
            $logX = $v > 0.0 ? -$v - log1p(exp(-$v)) : -log1p(exp($v));
            $logY = $v < 0.0 ? $v - log1p(exp($v)) : -log1p(exp(-$v));

            return $central
                ? $this->logRegularizedBeta(0.5, $this->df / 2.0, $logY, $logX)
                : $this->logRegularizedBeta($this->df / 2.0, 0.5, $logX, $logY);
        };
        $low = log(PHP_FLOAT_MIN) - 36.0;
        $high = log(PHP_FLOAT_MAX);
        $lowValue = $valueAt($low);
        $highValue = $valueAt($high);
        if (!is_finite($lowValue) && $lowValue !== -INF || !is_finite($highValue) && $highValue !== -INF) {
            throw new \RuntimeException("Student t quantile could not be calculated reliably.");
        }
        if (
            $central
                ? $lowValue > $logTarget || $highValue < $logTarget
                : $lowValue < $logTarget || $highValue > $logTarget
        ) {
            throw new \RuntimeException("Student t quantile is outside the representable range.");
        }
        for ($i = 0; $i < 100; $i++) {
            $mid = $low + (($high - $low) / 2.0);
            if ($mid === $low || $mid === $high) {
                break;
            }
            $value = $valueAt($mid);
            if (is_nan($value) || $value === INF) {
                throw new \RuntimeException("Student t quantile could not be calculated reliably.");
            }
            if ($central ? $value < $logTarget : $value > $logTarget) {
                $low = $mid;
            } else {
                $high = $mid;
            }
        }
        $magnitude = exp($low + (($high - $low) / 2.0));
        if (!is_finite($magnitude) || $magnitude === 0.0) {
            throw new \RuntimeException("Student t quantile is outside the representable range.");
        }

        return $p < 0.5 ? -$magnitude : $magnitude;
    }

    /** Logarithm of regularized incomplete beta, keeping its small tail in log space. */
    private function logRegularizedBeta(float $a, float $b, float $logX, float $logOneMinusX): float
    {
        if ($logX > log(($a + 1.0) / ($a + $b + 2.0))) {
            $logComplement = $this->logRegularizedBeta($b, $a, $logOneMinusX, $logX);

            return log1p(-exp($logComplement));
        }
        $fraction = $this->incompleteBetaCf($a, $b, exp($logX), strict: true);

        return (
            ($a * $logX) + ($b * $logOneMinusX)
            - log($a)
            - self::logGamma($a)
            - self::logGamma($b)
                + self::logGamma($a + $b)
                + log($fraction)
        );
    }

    public function invCdfRounded(float $p, int $precision = 3): float
    {
        return round($this->invCdf($p), $precision);
    }

    /**
     * Log-gamma function using the Lanczos approximation.
     */
    private static function logGamma(float $x): float
    {
        // Lanczos approximation coefficients (g=7, n=9)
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

        if ($x < 0.5) {
            // Reflection formula: Gamma(x) * Gamma(1-x) = pi / sin(pi*x)
            return log(M_PI / sin(M_PI * $x)) - self::logGamma(1.0 - $x);
        }

        $x -= 1.0;
        $a = $coef[0];
        $t = $x + 7.5; // g + 0.5
        for ($i = 1; $i < 9; $i++) {
            $a += $coef[$i] / ($x + $i);
        }

        return (0.5 * log(2.0 * M_PI)) + (($x + 0.5) * log($t)) - $t + log($a);
    }

    /**
     * Regularized incomplete beta function I_x(a, b).
     *
     * Uses the continued fraction expansion (Lentz's algorithm).
     */
    private function regularizedIncompleteBeta(float $a, float $b, float $x): float
    {
        // Use the symmetry relation when x > (a+1)/(a+b+2) for better convergence
        if ($x > (($a + 1) / ($a + $b + 2))) {
            return 1.0 - $this->regularizedIncompleteBeta($b, $a, 1.0 - $x);
        }

        // Log of the front factor: x^a * (1-x)^b / (a * B(a,b))
        $logFront =
            ($a * log($x)) + ($b * log(1 - $x)) - log($a)
            - (self::logGamma($a) + self::logGamma($b) - self::logGamma($a + $b));
        $front = exp($logFront);

        return $front * $this->incompleteBetaCf($a, $b, $x);
    }

    /**
     * Continued fraction expansion for the incomplete beta function.
     * Uses the modified Lentz's algorithm.
     */
    private function incompleteBetaCf(float $a, float $b, float $x, bool $strict = false): float
    {
        $maxIter = 200;
        $eps = 1e-15;
        $tiny = 1e-30;

        $f = 1.0;
        $c = 1.0;
        $d = 1.0 - ((($a + $b) * $x) / ($a + 1));
        if (abs($d) < $tiny) {
            $d = $tiny; // @codeCoverageIgnore
        }
        $d = 1.0 / $d;
        $f = $d;

        for ($m = 1; $m <= $maxIter; $m++) {
            // Even step
            $numerator = ($m * ($b - $m) * $x) / (($a + (2 * $m) - 1) * ($a + (2 * $m)));

            $d = 1.0 + ($numerator * $d);
            if (abs($d) < $tiny) {
                $d = $tiny; // @codeCoverageIgnore
            }
            $c = 1.0 + ($numerator / $c);
            if (abs($c) < $tiny) {
                $c = $tiny; // @codeCoverageIgnore
            }
            $d = 1.0 / $d;
            $f *= $d * $c;

            // Odd step
            $numerator = -(($a + $m) * ($a + $b + $m) * $x) / (($a + (2 * $m)) * ($a + (2 * $m) + 1));

            $d = 1.0 + ($numerator * $d);
            if (abs($d) < $tiny) {
                $d = $tiny; // @codeCoverageIgnore
            }
            $c = 1.0 + ($numerator / $c);
            if (abs($c) < $tiny) {
                $c = $tiny; // @codeCoverageIgnore
            }
            $d = 1.0 / $d;
            $delta = $d * $c;
            $f *= $delta;

            if (abs($delta - 1.0) < $eps) {
                return $f;
            }
        }

        if ($strict) {
            throw new \RuntimeException("Student t incomplete beta calculation did not converge.");
        }

        return $f;
    }
}
