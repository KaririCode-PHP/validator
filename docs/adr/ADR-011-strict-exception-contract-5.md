# ADR-011: Complete the Strict Exception Contract in 5.0.0

## Status

Accepted by the maintainer on 2026-12-27 for the 5.0.0 candidate;
release admission remains pending. Completes the migration in ADR-010.

## Decision

Remove the five deprecated legacy factories and make the three remaining
public constructors private. Each concrete failure class represents one
existing ValidatorCode. Preserve the numeric codes, exception families
and package-wide ValidatorException contract.

Callers catching InvalidRuleException or ConfigurationException must
catch the new specific failure classes as appropriate, or the existing
package-wide contract if they handle every validation failure. Callers
constructing failures must use the typed named constructors. The README
provides the migration map.

The changed public API requires a major version. Consumers must migrate
deliberately and pass applicable quality and admission gates. Existing
published versions and historical evidence remain unchanged.
