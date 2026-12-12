## Missing Functions

For the proposed proportions, comparisons, and survival analysis work, see
[Statistics roadmap](ROADMAP.md).

### Priority 1: Distributions

- `ChiSquaredDist`
  - Include `pdf()`, `cdf()`, `invCdf()` if practical, mean, variance.
- `BinomialDist`
  - Consider adding random sampling; PMF, CDF, mean, and variance are implemented.
- `PoissonDist`
  - Include `pmf()`, `cdf()`, mean, variance, samples.
- `ExponentialDist`
  - Include `pdf()`, `cdf()`, `invCdf()`, mean, variance, samples.
- `UniformDist`
  - Include `pdf()`, `cdf()`, `invCdf()`, mean, variance, samples.

### Priority 2: Statistics Wrapper Completeness

Add fluent `Statistics` wrapper methods for existing `Stat` APIs where useful:

- `correlation()`
- `covariance()`
- `linearRegression()`
- `logarithmicRegression()`
- `powerRegression()`
- `exponentialRegression()`
- `rSquared()`
- `kde()`
- `kdeRandom()`

### Priority 3: Regression & Modeling

- `polynomialRegression()` - fit polynomial models of configurable degree.
- `multipleLinearRegression()` - fit linear models with multiple predictors.
  - This likely needs a small matrix/linear-algebra helper layer.
  - Add after simpler ranking, correlation, testing, and distribution work.
