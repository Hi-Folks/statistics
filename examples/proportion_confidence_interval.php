<?php

declare(strict_types=1);

require __DIR__ . "/../vendor/autoload.php";

use HiFolks\Statistics\Stat;

/**
 * How uncertain is an estimated proportion?
 *
 * In fictional surveys, 5 of 10 and 50 of 100 people answer "yes". Both
 * samples give the same observed proportion, but the smaller sample gives a
 * wider interval. Use a Wilson score interval when estimating a binary
 * outcome's underlying proportion, including with small samples or outcomes
 * near zero or one.
 *
 * This assumes independent observations with a common probability of success
 * and a sampling process appropriate for the population of interest. In
 * repeated samples under those assumptions, the method's intervals contain the
 * true proportion approximately 95% of the time. This does not mean there is
 * a 95% probability that the fixed proportion lies in this particular interval.
 */
$samples = [
    "Small survey" => [5, 10],
    "Larger survey" => [50, 100],
    "No positive responses" => [0, 10],
];

foreach ($samples as $label => [$successes, $total]) {
    $result = Stat::proportionConfidenceInterval($successes, $total);

    printf(
        "%s: %d of %d (%.1f%%); 95%% Wilson interval: %.1f%% to %.1f%%\n",
        $label,
        $successes,
        $total,
        $result["proportion"] * 100,
        $result["lower"] * 100,
        $result["upper"] * 100,
    );
}

// Even without a positive response, the upper bound is greater than zero:
// the sample alone does not establish that the underlying proportion is zero.
