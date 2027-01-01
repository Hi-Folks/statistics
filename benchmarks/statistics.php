<?php

declare(strict_types=1);

use HiFolks\Statistics\Statistics;

require __DIR__ . "/../vendor/autoload.php";

$size = filter_var($argv[1] ?? "100000", FILTER_VALIDATE_INT, ["options" => ["min_range" => 2]]);
$iterations = filter_var($argv[2] ?? "3", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if ($size === false || $iterations === false) {
    fwrite(STDERR, "Usage: php benchmarks/statistics.php [size >= 2] [iterations >= 1]\n");
    exit(1);
}

// A deterministic permutation, including zero, makes runs comparable across revisions.
$input = range(0, $size - 1);
mt_srand(115);
shuffle($input);
$weights = array_fill(0, $size, 1);

$scenarios = [
    "construct" => static fn(?Statistics $stats): Statistics => Statistics::make($input),
    "mean" => static fn(Statistics $stats): int|float|null => $stats->mean(),
    "median" => static fn(Statistics $stats): mixed => $stats->median(),
    "median x5" => static function (Statistics $stats): mixed {
        $result = null;
        for ($i = 0; $i < 5; $i++) {
            $result = $stats->median();
        }
        return $result;
    },
    "weighted median" => static fn(Statistics $stats): float => $stats->weightedMedian($weights),
    "strip zeroes" => static fn(Statistics $stats): Statistics => $stats->stripZeroes(),
];

printf("PHP %s | n=%d | iterations=%d | deterministic shuffled integers\n", PHP_VERSION, $size, $iterations);
echo "Scenario             Median ms    Median peak extra MiB    Median retained extra MiB\n";
foreach ($scenarios as $name => $operation) {
    $times = [];
    $peaks = [];
    $retained = [];
    $warmStats = $name === "construct" ? null : Statistics::make($input);
    $warmResult = $operation($warmStats);
    unset($warmResult, $warmStats);
    for ($iteration = 0; $iteration < $iterations; $iteration++) {
        $stats = $name === "construct" ? null : Statistics::make($input);
        gc_collect_cycles();
        $before = memory_get_usage();
        memory_reset_peak_usage();
        $start = hrtime(true);
        $result = $operation($stats);
        $times[] = (hrtime(true) - $start) / 1e6;
        $peaks[] = (memory_get_peak_usage() - $before) / 1048576;
        $retained[] = (memory_get_usage() - $before) / 1048576;
        unset($result, $stats);
    }
    sort($times);
    sort($peaks);
    sort($retained);
    $median = static function (array $values): float {
        $count = count($values);
        $middle = intdiv($count, 2);
        return $count % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    };
    printf("%-20s %10.2f %24.2f %28.2f\n", $name, $median($times), $median($peaks), $median($retained));
}
