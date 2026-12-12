<?php

declare(strict_types=1);

namespace HiFolks\Statistics\Tests;

use HiFolks\Statistics\Exception\InvalidDataInputException;
use HiFolks\Statistics\Stat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShrinkProportionTest extends TestCase
{
    #[DataProvider("examples")]
    public function test_shrinks_proportion(
        int $successes,
        int $total,
        float $prior,
        float $weight,
        float $expected,
    ): void {
        self::assertEqualsWithDelta($expected, Stat::shrinkProportion($successes, $total, $prior, $weight), 1e-14);
    }

    /** @return array<string, array{int, int, float, float, float}> */
    public static function examples(): array
    {
        return [
            "small group" => [2, 2, 0.135, 100.0, 15.5 / 102.0],
            "larger group" => [18, 64, 0.135, 100.0, 31.5 / 164.0],
            "no observations" => [0, 0, 0.3, 5.0, 0.3],
            "zero prior weight" => [3, 4, 0.2, 0.0, 0.75],
            "zero prior" => [1, 2, 0.0, 2.0, 0.25],
            "one prior" => [1, 2, 1.0, 2.0, 0.75],
            "matching prior" => [5, 10, 0.5, 100.0, 0.5],
            "very large finite weight" => [1, 2, 0.25, 1e308, 0.25],
        ];
    }

    #[DataProvider("invalidInputs")]
    public function test_invalid_inputs_throw(int $successes, int $total, float $prior, float $weight): void
    {
        $this->expectException(InvalidDataInputException::class);
        Stat::shrinkProportion($successes, $total, $prior, $weight);
    }

    /** @return array<string, array{int, int, float, float}> */
    public static function invalidInputs(): array
    {
        return [
            "negative total" => [0, -1, 0.5, 1.0],
            "negative successes" => [-1, 1, 0.5, 1.0],
            "successes greater than total" => [2, 1, 0.5, 1.0],
            "prior below zero" => [0, 1, -0.1, 1.0],
            "prior above one" => [0, 1, 1.1, 1.0],
            "nan prior" => [0, 1, NAN, 1.0],
            "infinite prior" => [0, 1, INF, 1.0],
            "negative weight" => [0, 1, 0.5, -1.0],
            "nan weight" => [0, 1, 0.5, NAN],
            "infinite weight" => [0, 1, 0.5, INF],
            "zero total and weight" => [0, 0, 0.5, 0.0],
        ];
    }
}
