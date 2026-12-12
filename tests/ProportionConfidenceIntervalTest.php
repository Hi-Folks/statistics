<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProportionConfidenceIntervalTest extends TestCase
{
    #[DataProvider("wilsonExamples")]
    public function test_wilson_reference_values(
        int $successes,
        int $total,
        float $confidence,
        float $lower,
        float $upper,
    ): void {
        $result = Stat::proportionConfidenceInterval($successes, $total, $confidence);

        self::assertEqualsWithDelta($successes / $total, $result["proportion"], 1e-14);
        self::assertEqualsWithDelta($lower, $result["lower"], 1e-8);
        self::assertEqualsWithDelta($upper, $result["upper"], 1e-8);
    }

    /** @return array<string, array{int, int, float, float, float}> */
    public static function wilsonExamples(): array
    {
        // statsmodels 0.15.0: proportion_confint(count, nobs, alpha=1-confidence, method="wilson").
        // Bounds are compared with a 1e-8 tolerance for the normal quantile approximation.
        return [
            "Newcombe example" => [81, 263, 0.95, 0.2552885198782742, 0.36620957698280004],
            "moderate proportion" => [47, 144, 0.95, 0.2551827608461685, 0.4066171131618304],
            "rare outcome" => [2, 218, 0.95, 0.002519543335412636, 0.03282758637775821],
            "no successes" => [0, 10, 0.95, 0.0, 0.2775327998628892],
            "all successes" => [10, 10, 0.95, 0.7224672001371107, 0.9999999999999999],
            "90 percent confidence" => [5, 10, 0.90, 0.26927182113826714, 0.7307281788617328],
        ];
    }

    #[DataProvider("exactExamples")]
    public function test_exact_reference_values(
        int $successes,
        int $total,
        float $confidence,
        float $lower,
        float $upper,
    ): void {
        $result = Stat::proportionConfidenceInterval($successes, $total, $confidence, "exact");

        self::assertEqualsWithDelta($successes / $total, $result["proportion"], 1e-14);
        self::assertEqualsWithDelta($lower, $result["lower"], 1e-10);
        self::assertEqualsWithDelta($upper, $result["upper"], 1e-10);
    }

    /** @return array<string, array{int, int, float, float, float}> */
    public static function exactExamples(): array
    {
        // statsmodels 0.15.0: proportion_confint(count, nobs, alpha=1-confidence, method="beta").
        return [
            "moderate proportion" => [81, 263, 0.95, 0.2527367455852713, 0.3676219226013513],
            "another proportion" => [47, 144, 0.95, 0.25065139397629016, 0.4094387666766289],
            "rare outcome" => [2, 218, 0.95, 0.00111298922602857, 0.032746002853576615],
            "no successes" => [0, 10, 0.95, 0.0, 0.3084971078187608],
            "all successes" => [10, 10, 0.95, 0.6915028921812392, 1.0],
            "90 percent confidence" => [5, 10, 0.90, 0.22244110100812936, 0.7775588989918707],
            "large sample and rare outcome" => [1, 100000, 0.95, 2.531780477933316e-7, 5.571516034774275e-5],
            "large balanced sample" => [500000, 1000000, 0.95, 0.49901951919531135, 0.5009804808046887],
        ];
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(int $successes, int $total, float $confidence, string $method): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::proportionConfidenceInterval($successes, $total, $confidence, $method);
    }

    /** @return array<string, array{int, int, float, string}> */
    public static function invalidInputs(): array
    {
        return [
            "empty" => [0, 0, 0.95, "wilson"],
            "negative total" => [0, -1, 0.95, "wilson"],
            "negative successes" => [-1, 10, 0.95, "wilson"],
            "too many successes" => [11, 10, 0.95, "wilson"],
            "zero confidence" => [1, 10, 0.0, "wilson"],
            "one confidence" => [1, 10, 1.0, "wilson"],
            "nan confidence" => [1, 10, NAN, "wilson"],
            "infinite confidence" => [1, 10, INF, "wilson"],
            "unknown method" => [1, 10, 0.95, "unknown"],
        ];
    }
}
