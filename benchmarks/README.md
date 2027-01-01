# Statistics performance baseline

Run from the repository root, before and after the change, on the same machine and PHP configuration:

```sh
php benchmarks/statistics.php 100000 3
php benchmarks/statistics.php 1000000 3
```

The first argument is the number of values; the second is the number of measured iterations. The script creates the same seeded, shuffled integer dataset for each run, warms up each scenario once, and reports the median elapsed time and PHP-managed memory increase. The input and weights are allocated before measurement. Object construction is measured separately; other scenarios construct an object before timing the operation. `median x5` calls `median()` five times on the same object. Memory is measured relative to the start of each operation, so the numbers do not represent total process memory or RSS.

This is a lightweight baseline: iterations share a PHP process, results depend on the machine and other workloads, and three samples cannot establish a stable regression threshold. Re-run and compare results under the same conditions. A dedicated tool such as PHPBench can provide process isolation, configurable iterations and stored comparisons.

## Example baseline

Measured on the current implementation before the array refactor, PHP 8.5.14, macOS arm64, CLI OPcache disabled, 512 MiB PHP memory limit, three measured iterations. Times are milliseconds; memory is MiB above the start of the operation.

| Scenario | 100,000 time | 100,000 peak | 1,000,000 time | 1,000,000 peak |
| --- | ---: | ---: | ---: | ---: |
| Construct | 8.57 | 7.02 | 107.46 | 56.02 |
| Mean | 15.29 | 0.00 | 152.61 | 0.00 |
| Median | 4.52 | 7.02 | 54.61 | 56.02 |
| Median, five calls | 22.00 | 7.02 | 269.75 | 56.02 |
| Weighted median | 389.57 | 29.63 | 5009.63 | 278.03 |
| Strip zeroes | 30.58 | 4.03 | 314.17 | 32.03 |

The weighted-median scenario uses one weight per value and can consume substantial memory. The five-call scenario reports the total time for all five calls.
