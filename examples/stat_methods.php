<?php

declare(strict_types=1);

require __DIR__ . "/../vendor/autoload.php";

use HiFolks\Statistics\Stat;

$mean = Stat::mean([1, 2, 3, 4, 4]);
// 2.8
$mean = Stat::mean([-1.0, 2.5, 3.25, 5.75]);
// 2.625
$mean = Stat::geometricMean([54, 24, 36], 1);
// 36.0
$mean = Stat::harmonicMean([40, 60], null, 1);
// 48.0
$mean = Stat::harmonicMean([40, 60], [5, 30], 1);
// 56.0
$median = Stat::median([1, 3, 5, 7]);
// 4
$median = Stat::medianLow([1, 3, 5, 7]);
// 3
$median = Stat::medianHigh([1, 3, 5, 7]);
// 5
$percentile = Stat::firstQuartile([98, 90, 70, 18, 92, 92, 55, 83, 45, 95, 88]);
// 55.0
$percentile = Stat::thirdQuartile([98, 90, 70, 18, 92, 92, 55, 83, 45, 95, 88]);
// 92.0
$ranks = Stat::rank([10, 20, 20, 30]);
// [1, 2.5, 2.5, 4]
$ranks = Stat::rank([10, 20, 20, 30], Stat::RANK_DENSE);
// [1, 2, 2, 3]
$percentileRank = Stat::percentileRank([10, 20, 20, 30, 40], 20);
// 60.0
$percentileRank = Stat::percentileRank([10, 20, 20, 30, 40], 20, Stat::PERCENTILE_RANK_STRICT);
// 20.0
$correlation = Stat::kendallTau([12, 2, 1, 12, 2], [1, 4, 7, 1, 0], 4);
// -0.4714
$correlation = Stat::correlation([12, 2, 1, 12, 2], [1, 4, 7, 1, 0], "kendall");
// -0.47140452079103173
$chiSquared = Stat::chiSquaredTest([18, 32, 50], [20, 30, 50], 4);
// ['chiSquared' => 0.3333, 'pValue' => 0.8465, 'degreesOfFreedom' => 2]
$chiSquared = Stat::chiSquaredIndependence([[10, 20, 30], [6, 9, 17]], 4);
// ['chiSquared' => 0.2716, 'pValue' => 0.873, 'degreesOfFreedom' => 2, 'expected' => ...]
$quantiles = Stat::quantiles([98, 90, 70, 18, 92, 92, 55, 83, 45, 95, 88]);
// [ 55.0, 88.0, 92.0 ]
$quantiles = Stat::quantiles([
    105,
    129,
    87,
    86,
    111,
    111,
    89,
    81,
    108,
    92,
    110,
    100,
    75,
    105,
    103,
    109,
    76,
    119,
    99,
    91,
    103,
    129,
    106,
    101,
    84,
    111,
    74,
    87,
    86,
    103,
    103,
    106,
    86,
    111,
    75,
    87,
    102,
    121,
    111,
    88,
    89,
    101,
    106,
    95,
    103,
    107,
    101,
    81,
    109,
    104,
], 10);
// [81.0, 86.2, 89.0, 99.4, 102.5, 103.6, 106.0, 109.8, 111.0]
$stdev = Stat::pstdev([1.5, 2.5, 2.5, 2.75, 3.25, 4.75], 4);
// 0.9869
$stdev = Stat::stdev([1.5, 2.5, 2.5, 2.75, 3.25, 4.75], 4);
// 1.0811
$variance = Stat::pvariance([0.0, 0.25, 0.25, 1.25, 1.5, 1.75, 2.75, 3.25]);
// 1.25
$variance = Stat::variance([2.75, 1.75, 1.25, 0.25, 0.5, 1.25, 3.5]);
// 1.3720238095238095
[$slope, $intercept] = Stat::linearRegression(
    [1971, 1975, 1979, 1982, 1983],
    [1, 2, 3, 4, 5],
);
// 0.31
// -610.18

try {
    $mean = Stat::mean([]);
} catch (\HiFolks\Statistics\Exception\InvalidDataInputException $e) {
    echo $e->getMessage();
}

// Exception
