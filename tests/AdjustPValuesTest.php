<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AdjustPValuesTest extends TestCase
{
    /**
     * @param list<float> $input
     * @param list<float> $expected
     */
    #[DataProvider("referenceExamples")]
    public function test_matches_statsmodels(array $input, string $method, array $expected): void
    {
        $actual = Stat::adjustPValues($input, $method);
        self::assertSame(array_keys($expected), array_keys($actual));
        foreach ($expected as $key => $value) {
            self::assertEqualsWithDelta($value, $actual[$key], 1e-14);
        }
    }

    /** @return array<string, array{list<float>, string, list<float>}> */
    public static function referenceExamples(): array
    {
        // statsmodels 0.15.0 multipletests: holm, bonferroni, and fdr_bh.
        return [
            "holm" => [[0.01, 0.04, 0.03, 0.005], "holm", [0.03, 0.06, 0.06, 0.02]],
            "bonferroni" => [[0.01, 0.04, 0.03, 0.005], "bonferroni", [0.04, 0.16, 0.12, 0.02]],
            "benjamini-hochberg" => [[0.01, 0.04, 0.03, 0.005], "benjamini-hochberg", [0.02, 0.04, 0.04, 0.02]],
            "holm ties" => [[0.01, 0.01, 0.05, 0.2], "holm", [0.04, 0.04, 0.1, 0.2]],
            "bh ties" => [[0.01, 0.01, 0.05, 0.2], "benjamini-hochberg", [0.02, 0.02, 0.06666666666666667, 0.2]],
            "holm boundaries" => [[0.0, 1.0, 0.001, 0.5], "holm", [0.0, 1.0, 0.003, 1.0]],
            "bh boundaries" => [[0.0, 1.0, 0.001, 0.5], "benjamini-hochberg", [0.0, 1.0, 0.002, 0.6666666666666666]],
            "bonferroni cap" => [[0.0, 1.0, 0.001, 0.5], "bonferroni", [0.0, 1.0, 0.004, 1.0]],
            "single value" => [[0.05], "holm", [0.05]],
        ];
    }

    public function test_preserves_keys_order_and_default_method(): void
    {
        $input = ["third" => 0.03, "first" => 0.01, "last" => 0.04, "second" => 0.005];
        $result = Stat::adjustPValues($input);
        self::assertSame(array_keys($input), array_keys($result));
        self::assertEqualsWithDelta(0.06, $result["third"], 1e-14);
        self::assertEqualsWithDelta(0.03, $result["first"], 1e-14);
        self::assertEqualsWithDelta(0.06, $result["last"], 1e-14);
        self::assertEqualsWithDelta(0.02, $result["second"], 1e-14);
        self::assertSame([], Stat::adjustPValues([]));
        self::assertSame([0.0, 1.0], Stat::adjustPValues([0, 1], "bonferroni"));
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(mixed $value, string $method): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::adjustPValues([$value], $method);
    }

    /** @return array<string, array{mixed, string}> */
    public static function invalidInputs(): array
    {
        return [
            "negative" => [-0.01, "holm"],
            "greater than one" => [1.01, "holm"],
            "nan" => [NAN, "holm"],
            "infinite" => [INF, "holm"],
            "numeric string" => ["0.1", "holm"],
            "boolean" => [true, "holm"],
            "unknown method" => [0.1, "unknown"],
        ];
    }

    public function test_unknown_method_is_rejected_for_empty_input(): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::adjustPValues([], "unknown");
    }
}
