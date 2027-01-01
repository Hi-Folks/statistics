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
            // Article examples verified with SciPy 1.18.1 binomtest(...).proportion_ci(method="wilson").
            "article A 100 visitors" => [20, 100, 0.95, 0.1333669333310325, 0.2888291655931589],
            "article B 100 visitors" => [30, 100, 0.95, 0.21894885294932764, 0.39584854633346667],
            "article A 1000 visitors" => [200, 1000, 0.95, 0.1763770904431985, 0.2259189646481346],
            "article B 1000 visitors" => [300, 1000, 0.95, 0.27240684247700486, 0.32912386091721724],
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

    public function test_large_rare_exact_interval_against_statsmodels(): void
    {
        // statsmodels 0.15.0, beta method, 95% confidence; relative tolerance 1e-5.
        $result = Stat::proportionConfidenceInterval(1, 1000000000, method: "exact");
        self::assertEqualsWithDelta(2.53178079839694e-11, $result["lower"], 2.53178079839694e-16);
        self::assertEqualsWithDelta(5.571643429123389e-9, $result["upper"], 5.571643429123389e-14);
    }

    #[DataProvider("extremeConfidenceExamples")]
    public function test_supported_extreme_confidence_levels(
        float $confidence,
        string $method,
        float $lower,
        float $upper,
    ): void {
        $result = Stat::proportionConfidenceInterval(5, 10, $confidence, $method);
        self::assertEqualsWithDelta($lower, $result["lower"], 1e-8);
        self::assertEqualsWithDelta($upper, $result["upper"], 1e-8);
    }

    /** @return array<string, array{float, string, float, float}> */
    public static function extremeConfidenceExamples(): array
    {
        // statsmodels 0.15.0: proportion_confint with wilson or beta method.
        return [
            "wilson minimum" => [1e-12, "wilson", 0.4999999999998018, 0.5000000000001982],
            "wilson maximum" => [1.0 - 1e-12, "wilson", 0.04293170107404365, 0.9570682989259564],
            "exact minimum" => [1e-12, "exact", 0.45169415622347064, 0.5483058437765294],
            "exact maximum" => [1.0 - 1e-12, "exact", 0.0011479622550317505, 0.9988520377449682],
        ];
    }

    public function test_exact_interval_is_symmetric_under_reversing_outcomes(): void
    {
        $forward = Stat::proportionConfidenceInterval(2, 218, method: "exact");
        $reversed = Stat::proportionConfidenceInterval(216, 218, method: "exact");
        self::assertEqualsWithDelta($forward["lower"], 1.0 - $reversed["upper"], 1e-14);
        self::assertEqualsWithDelta($forward["upper"], 1.0 - $reversed["lower"], 1e-14);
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
            "confidence below supported range" => [1, 10, 1e-13, "wilson"],
            "confidence above supported range" => [1, 10, 1.0 - 1e-13, "exact"],
            "exact total above supported range" => [1, 1000000001, 0.95, "exact"],
            "unknown method" => [1, 10, 0.95, "unknown"],
        ];
    }
}
