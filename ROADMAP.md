# Roadmap: proportions, comparisons, and trustworthy estimates

This roadmap records a proposed extension of the statistics library. It is a
plan; checked items have been implemented. After R7, review the subsequent
candidates and select the next feature as a separate change.

## Scope and principles

Provide general-purpose statistical calculations that can support business
analysis, among other uses. CSV ingestion, CRM mapping, dashboard presentation,
and business decisions belong to applications using the library.

- Ship one feature at a time, with focused tests and a README example framed as
  a question users can answer. Preserve PHP 8.2 support.
- Match existing conventions: static methods on `Stat` where appropriate,
  associative arrays for structured results, `Alternative` for hypotheses, and
  `InvalidDataInputException` for invalid input. Add fluent `Statistics`
  wrappers only where they naturally operate on stored observations.
- Return proportions as fractions, retain full numerical precision by default,
  identify the chosen methods, and document edge cases and assumptions. An
  unavailable but valid estimate can be represented by `null` where appropriate.
- Verify results against named, versioned reference implementations such as
  SciPy, statsmodels, or R. Record the method and numerical tolerance in tests.
- Do not describe a p-value as the probability that a result is due to chance,
  a non-significant result as proof of equality, or observational associations
  as causal effects. Explain confidence intervals and sampling assumptions.

## Build order

### 1. R1: confidence interval for a proportion

**Question:** What uncertainty surrounds a conversion or win proportion?

Proposed API:

```php
Stat::proportionConfidenceInterval(
    int $successes,
    int $total,
    float $confidenceLevel = 0.95,
    string $method = 'wilson',
): array; // proportion, lower, upper
```

- [x] Implement Wilson score intervals as the default. Validate integer counts,
  `0 <= successes <= total`, `total > 0`, and a finite confidence level in
  `(0, 1)`. Do not treat `0/0` as a proportion.
- [x] Provide Clopper–Pearson (`exact`) intervals once the underlying numerical
  routines are verified. This may follow Wilson in a separate change if needed;
  exact intervals are conservative, not automatically mandatory for audits.
- [x] Test 47/144 (about 25.52%–40.66%), 2/218 (about 0.25%–3.28%),
  81/263 (about 25.53%–36.62%), 0/10 (upper bound about 27.75%), 10/10,
  invalid inputs, and non-default confidence levels. Include independent exact
  interval references and tail/precision checks.
- [x] Add a generic README example for a proportion, including assumptions and
  interpretation of a confidence interval.

### 2. R2: compare two proportions

**Question:** How large is the difference between two groups, and what do the
data say about an equal-proportions hypothesis?

Proposed API:

```php
Stat::proportionTestTwoSample(
    int $successesA,
    int $totalA,
    int $successesB,
    int $totalB,
    Alternative $alternative = Alternative::TwoSided,
    float $confidenceLevel = 0.95,
    string $method = 'z-test',
): array;
```

- [x] Return both proportions, their difference (`A - B`), confidence bounds,
  p-value, and identifiers for the test and interval methods.
- [x] Define a pooled two-proportion z-test and a Newcombe/Wilson interval;
  provide Fisher's exact test for small counts. Document the two-sided Fisher
  convention, interval/test method mismatch, and whether a one-sided test
  returns a two-sided interval. Do not silently interpret p-values.
- [x] Specify behavior for zero variance, empty groups, zero cells, non-finite
  inputs, and numerical underflow. Compute small tail probabilities without
  avoidable cancellation or rounding.
- [x] Verify 26/201 vs 23/161 (two-sided pooled z-test p ≈ 0.709), 47/144 vs
  2/218, Fisher table `[[3, 1], [1, 3]]` (two-sided p ≈ 0.485714), swapped
  groups, all alternatives, and independent reference intervals.
- [x] Explain independence, small-count limitations, and the difference
  between association and causation in the README.

### 3. R10: shrink proportions for small groups

**Question:** How can estimates account for the instability of small groups?

```php
Stat::shrinkProportion(
    int $successes,
    int $total,
    float $priorProportion,
    float $priorWeight,
): float;
```

- [x] Implement `(successes + priorProportion * priorWeight) / (total + priorWeight)`
  with well-defined validation and zero-denominator behavior. A group with no
  observations and positive prior weight returns the prior proportion.
- [x] Test prior 13.5%, weight 100: 2/2 ≈ 15.20%, 18/64 ≈ 19.21%, plus
  boundary and invalid cases.
- [x] Explain that the prior and weight affect results and that shrinkage does
  not guarantee a fair ranking. This fixed-prior calculation does not require
  a Beta distribution and is not automatically empirical Bayes. Estimating
  prior parameters from groups is a separate possible follow-up.

### 4. R7: Kaplan–Meier survival estimation

**Question:** What is the distribution of time to an event when some
observations are right-censored?

Proposed API:

```php
$estimate = new KaplanMeier($durations, $events);
$estimate->survivalTable(); // time, atRisk, events, censored, survival
$estimate->median();        // float|null; null if not reached
$result = Stat::kaplanMeier($durations, $events); // table and median
```

- [x] Define accepted duration/event inputs, ordering of events and censoring
  at tied times, time zero, and median conventions.
- [x] Verify every published step and median of the Gehan leukemia dataset
  (survival ≈ 0.857 at 6, ≈ 0.448 at 23, median 23), as well as ties,
  all-censored data, invalid input, and a median that is not reached.
- [x] Document non-informative censoring and the observation period. In CRM
  examples, a lost deal can be a competing outcome, not simply an open deal;
  ordinary Kaplan–Meier is not automatically an unconditional probability of
  winning. Leave log-rank and competing-risks methods for separate work.

## Subsequent candidates

The following APIs are illustrative and should be reviewed before each change.

- [x] **R3: risk and odds ratios.** `Stat::proportionRiskRatio(...)` and
  `Stat::proportionOddsRatio(...)`, each with a documented interval method.
  Define zero-cell behavior and allow corrections only when explicitly chosen.
  Verify the 47/144 vs 2/218 example with a named reference method.
- [x] **R4: multiple-comparison adjustment.**
  `Stat::adjustPValues(array $pValues, string $method = 'holm'): array`.
  Include Bonferroni, Holm, and Benjamini–Hochberg; preserve input order,
  document error-control assumptions, and verify `[0.01, 0.04, 0.03, 0.005]`
  produces `[0.03, 0.06, 0.06, 0.02]` with Holm.
- [x] **R5: bootstrap confidence intervals.**
  `Stat::bootstrapConfidenceInterval(array $data, callable $statistic, int $resamples = 10000, float $confidenceLevel = 0.95, ?int $seed = null): array`.
  Start with a clearly identified percentile method, document its limitations,
  use reproducible isolated randomness, and verify against fixed references.
- [x] **R6: Mann–Whitney U.**
  `Stat::mannWhitneyU(array $a, array $b, Alternative $alternative = Alternative::TwoSided, string $method = 'auto'): array`.
  Specify exact/asymptotic methods, ties, continuity correction and returned U.
  Explain assumptions needed to interpret the result as a median difference.
- [x] **R8: effect sizes.** `Stat::cohensH(float $proportionA, float $proportionB): float`
  and `Stat::cramersV(array $table): float`. Define validation and any bias
  correction. Document interpretation alongside uncertainty.
- [x] **R9: sample size for two proportions.**
  `Stat::sampleSizeTwoProportions(float $proportionA, float $proportionB, float $alpha = 0.05, float $power = 0.8, Alternative $alternative = Alternative::TwoSided): int`.
  Choose and document the model and reference method, allocation ratio,
  assumptions and upward rounding. Check the requested 30% vs 45% and 13%
  vs 15% examples against that exact method before making them test fixtures.
- [x] **R11: binomial distribution.** Add `BinomialDist` (`pmf`, `cdf`, mean,
  variance, and seeded sampling) with independently checked numerical accuracy
  and tail behavior.
- [ ] **R11: beta distribution.** Consider `BetaDist` (`pdf`, `cdf`, `invCdf`)
  when justified by a concrete feature. Test numerical accuracy and tails
  independently; consider the special functions already private to `StudentT`
  and `Stat` before adding more implementations.

## Separate follow-up and exclusions

- [x] Evaluate a t-based option for the existing mean `confidenceInterval()`
  when the population standard deviation is unknown. Preserve existing API
  behavior unless a change is deliberately designed and documented.
- [ ] Consider an end-to-end article using realistic sales or conversion data
  once the underlying features are available.
- Kruskal–Wallis, Mantel–Haenszel, custom-statistic permutation tests, automatic
  empirical-Bayes prior estimation, and CRM/dashboard integrations are outside
  the initial scope.
