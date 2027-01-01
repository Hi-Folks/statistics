<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProportionRatioTest extends TestCase
{
    #[DataProvider("referenceExamples")]
    public function test_reference_values(
        string $kind,
        int $a,
        int $nA,
        int $b,
        int $nB,
        bool $correction,
        float $ratio,
        float $lower,
        float $upper,
    ): void {
        $result = $kind === "risk"
            ? Stat::proportionRiskRatio($a, $nA, $b, $nB, zeroCorrection: $correction)
            : Stat::proportionOddsRatio($a, $nA, $b, $nB, zeroCorrection: $correction);

        self::assertEqualsWithDelta($ratio, $result["ratio"], 1e-10);
        self::assertEqualsWithDelta($lower, $result["lower"], max(1e-12, $lower * 1e-8));
        self::assertEqualsWithDelta($upper, $result["upper"], max(1e-12, $upper * 1e-8));
        self::assertSame($correction && ($a === 0 || $a === $nA || $b === 0 || $b === $nB), $result["corrected"]);
        self::assertSame("log-wald", $result["intervalMethod"]);
    }

    /** @return array<string, array{string, int, int, int, int, bool, float, float, float}> */
    public static function referenceExamples(): array
    {
        // statsmodels 0.15.0 confint_proportions_2indep: log risk / logit odds.
        // For zero-cell correction, 0.5 is added to each cell before the reference call.
        return [
            // SciPy 1.18.1 test_relative_risk_confidence_interval, log-Wald interval.
            "scipy risk ratio" => ["risk", 16, 128, 24, 256, false, 4 / 3, 0.7347317169675995, 2.4196284667212407],
            "risk ratio" => ["risk", 30, 100, 20, 100, false, 1.5, 0.9159608293223658, 2.4564369217235686],
            "odds ratio" => [
                "odds",
                30,
                100,
                20,
                100,
                false,
                1.7142857142857142,
                0.8945793467266198,
                3.285092061377717,
            ],
            "risk rare" => ["risk", 47, 144, 2, 218, false, 35.576388888888886, 8.778784042087572, 144.17480146515615],
            "odds rare" => ["odds", 47, 144, 2, 218, false, 52.329896907216494, 12.457840386903968, 219.8148334922167],
            "risk corrected zero" => [
                "risk",
                0,
                10,
                3,
                10,
                true,
                0.14285714285714288,
                0.008322427279400215,
                2.452188836281055,
            ],
            "odds corrected zero" => [
                "odds",
                0,
                10,
                3,
                10,
                true,
                0.10204081632653061,
                0.004561064913403642,
                2.282872178816387,
            ],
            "odds corrected all successes" => [
                "odds",
                10,
                10,
                5,
                10,
                true,
                21.0,
                0.9715547846195038,
                453.91161361292893,
            ],
            "no correction when cells nonzero" => [
                "risk",
                30,
                100,
                20,
                100,
                true,
                1.5,
                0.9159608293223658,
                2.4564369217235686,
            ],
        ];
    }

    public function test_zero_cells_do_not_apply_correction_implicitly(): void
    {
        $zero = Stat::proportionRiskRatio(0, 10, 3, 10);
        self::assertSame(0.0, $zero["ratio"]);
        self::assertNull($zero["lower"]);
        self::assertNull($zero["upper"]);
        self::assertFalse($zero["corrected"]);

        self::assertNull(Stat::proportionRiskRatio(3, 10, 0, 10)["ratio"]);
        self::assertNull(Stat::proportionRiskRatio(0, 10, 0, 10)["ratio"]);
        self::assertNull(Stat::proportionOddsRatio(10, 10, 3, 10)["ratio"]);
        self::assertNull(Stat::proportionOddsRatio(0, 10, 0, 10)["ratio"]);
        self::assertSame(0.0, Stat::proportionOddsRatio(0, 10, 3, 10)["ratio"]);
        self::assertSame(0.0, Stat::proportionOddsRatio(3, 10, 10, 10)["ratio"]);
        $bothFull = Stat::proportionRiskRatio(10, 10, 10, 10);
        self::assertEqualsWithDelta(1.0, $bothFull["ratio"], 1e-14);
        self::assertNull($bothFull["lower"]);
        self::assertNull($bothFull["upper"]);
    }

    public function test_swapped_groups_invert_ratios_and_bounds(): void
    {
        foreach (["proportionRiskRatio", "proportionOddsRatio"] as $method) {
            $forward = Stat::$method(30, 100, 20, 100);
            $reverse = Stat::$method(20, 100, 30, 100);
            self::assertEqualsWithDelta(1.0, $forward["ratio"] * $reverse["ratio"], 1e-12);
            self::assertEqualsWithDelta(1.0, $forward["lower"] * $reverse["upper"], 1e-8);
            self::assertEqualsWithDelta(1.0, $forward["upper"] * $reverse["lower"], 1e-8);
        }
    }

    public function test_nondefault_confidence_level(): void
    {
        // statsmodels 0.15.0, log risk and logit odds intervals, alpha=0.1.
        $risk = Stat::proportionRiskRatio(30, 100, 20, 100, confidenceLevel: 0.9);
        $odds = Stat::proportionOddsRatio(30, 100, 20, 100, confidenceLevel: 0.9);
        self::assertEqualsWithDelta(0.9915552155341825, $risk["lower"], 1e-8);
        self::assertEqualsWithDelta(2.2691625889818474, $risk["upper"], 1e-8);
        self::assertEqualsWithDelta(0.9931884499009146, $odds["lower"], 1e-8);
        self::assertEqualsWithDelta(2.95893041295161, $odds["upper"], 1e-8);
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(int $a, int $nA, int $b, int $nB, float $confidence): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::proportionRiskRatio($a, $nA, $b, $nB, $confidence);
    }

    /** @return array<string, array{int, int, int, int, float}> */
    public static function invalidInputs(): array
    {
        return [
            "empty group" => [0, 0, 1, 2, 0.95],
            "invalid successes" => [3, 2, 1, 2, 0.95],
            "negative successes" => [-1, 2, 1, 2, 0.95],
            "nan confidence" => [1, 2, 1, 2, NAN],
            "confidence outside range" => [1, 2, 1, 2, 1.0],
        ];
    }
}
