# ADR-011: Complete the Strict Exception Contract in 5.0.0

## Status

Accepted by the maintainer on 2026-12-27 for the 5.0.0 candidate;
release admission remains pending. Completes the migration in ADR-010.

## Date

2026-12-27

## Context

ADR-010 retained deprecated factories and public constructors for the
4.x compatibility window. Specification 4.10.3 §29.2 requires the
strict concrete exception contract. The maintainer approved closing
these legacy boundaries in 5.0.0.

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

## Consequences

The changed public API requires a major version. Consumers must migrate
deliberately and pass applicable quality and admission gates. Existing
published versions and historical evidence remain unchanged.

## Alternatives Considered

Extending the compatibility layer would preserve obsolete failure
construction and shared concrete codes beyond the documented migration
window. A patch or minor release would misrepresent the breaking API.

## References

- [ADR-010](ADR-010-specification-4.8.1-failures-and-a-validate-lane.md)
- KaririCode Specification 4.10.3 §29.2.
