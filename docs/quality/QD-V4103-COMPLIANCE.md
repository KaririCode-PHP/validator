# QD-V4103-COMPLIANCE: kariricode/validator

**Status: FAIL (admission incomplete; not a release).** Candidate 5.0.0,
2026-12-27. Ordinary measurements were taken on
`a3cb8b40512326de61b909f64100090768fa368b` (tree
`6094f90d57e470bc2a7ac1d90347087cd5744890`) before this quality record was
written. [CI run 52121915283](https://github.com/KaririCode-PHP/validator/actions/runs/52121915283)
passed all three jobs. A later documentation revision `e42150c0f09c9df18fd42238cfa07cf21b781b6c`
passed [CI run 52122602024](https://github.com/KaririCode-PHP/validator/actions/runs/52122602024),
formal performance and full Xdebug coverage again. This record does not claim
its own commit hash; subsequent revisions require applicable verification.

**Standards:** engineering target Specification 4.10.3
(`f59288c5ddefe818ded1db41fed4fe1a9058468b`), ARFA 1.3 level 1 and ASVS 5.0 level 2
as declared in composer.json. The existing Specification 4.8.1 declaration
is retained until the target admission is verified. DevKit 1.14.0 is the
pinned engineering runner (PHAR SHA-256
`02abb14ae870e1a0c11c337f031057e48ac8541bba5bc97f5600d2f0f260e86b`).
The already-published 1.14.1 PHAR (SHA-256
`1a2d56325b0b4e39a29f942567ea176c87094dc2cbdd945f2d447c1bf269d62b`)
independently checked the target 4.10.3 manifest and complexity rules.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `kcode run phpstan analyse` | max; zero errors; no baseline | CI quality pass | PASS |
| Code style | `kcode cs:fix --check` | PER-CS3x0; no files to fix | CI quality pass | PASS |
| Complexity | `kcode complexity src tools/complexity-baseline.json` | §13; no breaches | 321 methods, zero accepted breaches (both runners); two public-method soft-budget warnings, not suppressed | PASS |
| Algorithmic cost | `kcode perf:audit` | zero findings outside baseline | local audit exit 0; CI pass | PASS |
| Instruction counts | `kcode --no-docker perf:cachegrind` | PHP 8.4.28; 1% tolerance | OPcache 148,005,092 vs 148,009,066 (−0.0027%); JIT 113,311,798 vs 113,306,308 (+0.0048%); GC [0,0] on both lanes | PASS |
| All suites | `kcode test` | strict failure flags; no failures | PHP 8.4: 690 tests/8,586 assertions; PHP 8.5 lowest dependencies: 690 tests/8,539 assertions | PASS |
| Coverage | `kcode test --coverage --coverage-xml build/coverage/branch --path-coverage --coverage-text` | §19.5 line and branch floors | Xdebug 3.4.5/PHP 8.4.29: 770/770 lines (100%), 863/894 branches (96.53%); 690 tests/8,586 assertions. The e42150c rerun returned the same coverage, 690 tests/8,588 assertions | PASS |
| Mutation | `kcode run infection` | MSI and covered MSI ≥80% | 1,263 generated, 1,259 direct kills, 3 escaped, 1 error; MSI/covered MSI 99.76%, mutation coverage 100% | PASS numerical threshold; residual dispositions below |
| Conformance | `kcode test --testsuite=conformance` | all rules pass | full suite and CI pass | PASS |
| Type coverage | `kcode run psalm` | errorLevel 1; no errors | CI quality pass | PASS |
| Security | `kcode security:scan`, `kcode secret:scan` | complete owner policy and all mandatory providers | hosted G6 receipts for earlier candidate only; exact final source/policy review still required | BLOCKED |
| Specification | `kcode spec:check` | zero failed checks | DevKit 1.14.1 reports 4.10.3, pass with historical declaration warning | PASS checks, not target admission |
| Documentation | `kcode docs:verify`, `docs:lint`, `docs:references`, `docs:examples:run` | intact documents and zero failed examples | 51 standalone examples pass (production-only autoloader), 4 optional examples verified with released Property Inspector 4.1.2, DI 5.3.2 and Processor Pipeline 4.1.1; no failed examples | PASS automated and supplemental |

The instruction lane ran with Debian Security PHP 8.4.28-1~deb13u1 (signed
archive metadata and package hashes verified), OPcache/JIT enabled in the
corresponding modes, and Valgrind 3.24.0. The committed performance
reference and method were not changed for these measurements.

Mutation disposition: negating the Luhn sum leaves its modulo-ten
zero predicate mathematically unchanged. The two surviving duration
divisor mutations (999,999 and 1,000,001 rather than 1,000,000) alter the
observational scale by approximately one part per million and remain
unclassified as equivalent; they were not suppressed. The locally
reproduced generated nested ternary mutation in the message resolver
fails PHP parsing. The raw campaign still records one error; it is not
a source-code exemption.

## Observer-duration mutation follow-up

The documentation candidate's hosted
[CI run 52125318956](https://github.com/KaririCode-PHP/validator/actions/runs/52125318956)
at `4e6d63fefdffc4c837869a48b023c9f1333968d0` passed both runtime
versions and dependency review; the mutation counts reproduced the earlier
campaign. All 51 standalone examples ran with no failures, four optional
examples were marked illustrative, and the SBOM had 214 dependency edges
with no unresolved requirements.

A test-only successor now injects deterministic monotonic timestamps at the
isolated observer clock boundary and asserts the exact elapsed milliseconds
of the completion event. The original runtime, benchmark and dependency
locks are untouched. Local DevKit 1.14.0 on PHP 8.4.29 passed style, maximum
PHPStan, serial Psalm (no errors) and 691 tests / 8,592 assertions.
The complete unchanged Infection campaign generated 1,263 mutants,
of which 1,261 were directly killed, one equivalent mutant escaped,
and one tool-generated mutant errored. MSI and covered MSI are 99.92%,
mutation code coverage 100%; both duration-divisor mutations are now
directly killed. No mutator, source scope or quality threshold was changed.

The sole surviving mutation is the sign change of the Luhn accumulated
sum, which does not change whether the modulo-ten remainder is zero.
The sole generated error was independently reproduced in a focused
diagnostic without replacing the full campaign evidence: Infection's
`Ternary` mutation in `DefaultMessageResolver.php:122`, ID
`1da4a0844b1449015ccd3abff64c4770`, reverses the outer arms and emits
an unparenthesized nested ternary that PHP refuses to parse. It therefore
remains an error, not a direct kill or a source exemption.

The successor still requires fresh revision-bound CI and G6. This
record does not transfer a predecessor's admission decision or claim an
admitted release.

## Exception dependency matrix

Validator 5.0 accepts `kariricode/exception` ^2.0.3 or ^3.0. The final
development lock resolves signed Exception 3.0.0 at
`23537b11467fea7427a03f821bc7e99fbe394862`, verified against its GitHub
annotated tag (signature valid). Contract remains v2.16.0 at
`b6bd6005790a77a810baa8f2f5fef16e311803ea`. The Composer lock SHA-256 is
`9153b680623d406a8c393f329d0e573f2c1bee2c17f51240195ea9d2944cbc52`.
The 2.x comparison normally resolved the original v2.1.10 package at
`4d40c74aa09a96153727cdff9a5e262dbd50807a` with the dual constraint;
its lock SHA-256 is
`a2fed5aa921abb9e41a5e9bcda7dcc1cfb253121f315cfd8c7775e23374a0c80`.

With PHP 8.4.29, admitted DevKit 1.14.0 and the committed tool lock,
Composer validation, maximum PHPStan, serial Psalm and the 51 standalone
examples passed for both installed majors. The locked v2 campaign ran
691 tests / 8,592 assertions; the published v3 campaign ran 691 tests /
8,610 assertions. The exact dependency-manifest conformance assertion
tracks both admitted major ranges; no other assertion or production code
changes for this compatibility matrix. The full v3 mutation campaign
reproduced 1,261 direct kills, one equivalent escape and one generated
ternary error from the observer follow-up.

The unchanged formal `perf:cachegrind --json` lanes were measured at the
same absolute source path for both locks, using PHP 8.4.28 CLI and OPcache
from the official Docker Library image `php:8.4.28-cli-trixie` (not an
assertion of an identical binary build to the historical Debian Security
measurement). Its OCI manifest and source layer SHA-256 digests are
`87a911012bbab838509cab230518a83504289868f75d39c855f38030033fa5f3` and
`c558b4229e0d1fb50d526c6552e76810c9b42e326f0005be539149a496e6fdd7`.
Both extracted PHP and OPcache bytes matched the previously verified
digests. Valgrind 3.24.0, file update protection disabled, zero GC runs
and the original 1% tolerance were retained.

| Lane | Locked reference | Exception 2.1.10 | Exception 3.0.0 | A/B | Result |
|---|---:|---:|---:|---:|---|
| validator-validate/opcache | 148,009,066 | 142,784,085 | 142,784,085 | 0.00000% | PASS |
| validator-validate/jit | 113,306,308 | 110,453,416 | 110,449,416 | -0.00362% | PASS |

The DevKit evidence SHA-256 values were
`d78f72bccd7e9c8bd68617c94b5d4d023d4f89bde54c4de68c5c0dcb62d1aaa3`
for v2 and
`6160e6e572b6d960688b8d22ce3e60c7a6b56055b43eec8640d75bf368b5db15`
for v3. Both instruction gates passed without rebaselining. The measured
source was the unchanged observer-test successor; the matrix changed only
the manifest, runtime lock and exact metadata assertion. Fresh final
CI, revision-bound G6 and final admission review remain required.

## Independent documentation and API review

The independent reviewer checked the 49 public type references and their
examples. Domain-semantic member contracts now describe the registry's
registration and failure rules, the immutability and typed reads of
validation contexts, rule and message resolution contracts, the engine's
evaluation and observer boundary, attribute collection, the result queries
and combination order, the explicit pipeline failure adapter and the
container setup boundary. Member contracts reuse each public type's
example, not a redundant copy. Self-evident accessors remain covered by
their type; implementation members that add no semantics inherit the
interface contract. Stale InvalidBindingException and inspector version
references were corrected. Comparison of the 13 affected production
files ignored whitespace and comments only: all other PHP tokens were
identical. Style, maximum PHPStan, 691 tests / 8,610 assertions, 51
standalone examples and the documentation integrity and references
checks passed. The 4 optional integration examples remain marked as
illustrative with prior real-package verification.

The scoped independent design review found no P0: malformed rule
definitions and typed-parameter failures remain fail-closed, results and
rules remain immutable as specified, and the event boundary and code
families are preserved. No new forbidden serialization/accessor patterns
or analyzer overrides were introduced. Existing documented E-077
limitations remain in ADR-010; the two soft public-method budgets remain
visible. The G6 verdict is not carried from a predecessor.

## String names and PHP array-key contract

The independent member review reproduced two existing type-contract
violations: registering alias `"123"` yielded integer `123` in the alias
list, and validating a numeric field name yielded an integer in the
failed-field list even though ValidationError's stored field was a string.
The approved Validator 5.0 follow-up normalizes the two public lists to
strings, without changing alias lookup, error ordering or the message
map's native PHP key coercion. The message projection's reference type
now correctly permits integer and string array keys. Regression tests
exercise canonical numeric, leading-zero and negative names and repeated
errors, including real engine validation.

The resulting candidate (before writing this evidence note) passed
DevKit 1.14.0 style, maximum PHPStan, serial Psalm, 694 tests / 8,628
assertions, 51 executable examples, validation and documentation integrity
checks; complexity 321 methods, zero breaches (the historical two soft
warnings remain), performance audit 96 files / zero findings.
Full Xdebug 3.4.5 instrumentation on PHP 8.4.29 returned 770/770 lines
(100%), 863/894 branches (96.53%) and 500/843 paths (59.31%, informative).

The unchanged mutation campaign generated 1,265 mutants: 1,263 direct
kills, one mathematically equivalent Luhn mutation and the same generated
ternary error. Both new mutants are directly killed; MSI and covered MSI
99.92%, mutation coverage 100%, no timeout. No threshold changed.

The formal 8.4.28 OCI runtime and Valgrind 3.24.0 from the dependency
matrix repeated the unchanged performance gate: OPcache 142,788,085
instructions (−3.5275% versus the locked reference), JIT 110,445,416
(−2.5249%), zero GC runs. The prior v3 A/B measurement differed by only
4,000 instructions in either direction, within the unchanged 1% gate.
DevKit evidence digest:
`a4e7bde8e1ab1e56e4c56d1e3c13d9bdcf0da73587f0bb571d28188da9beae99`.
The measurement preceded the documentation of the results; final hosted
CI and source-bound G6 must still run on the successor.

## Production-readiness gates (§29.3)

- G1: incomplete until G6 and the final documentary revision's ordinary checks finish.
- G2: independent content review of the public type/member references, required documents and executable examples completed in scope; self-evident members inherit adequate type/interface references. The reviewer judgment is not an automated score (E-006).
- G3: independent design review of the strict exception split, runtime boundaries and documented changes found no P0; the reproduced numeric-name defects were corrected and retested. This manual review is not an automated score.
- G4: PASS, ARFA and ASVS levels declared.
- G5: conformance and complexity pass. The independent review found no known forbidden pattern in the reviewed source; the existing documented E-077 analyzer limitations and soft public-method warnings remain visible. The strict concrete exception contract has no historical shape exemptions.
- G6: BLOCKED, exact final candidate owner evidence pending.

## Reproduction and provenance

The GitHub run above records the exact source, runtime matrix, quality,
mutation and dependency review. Execute the commands above from the
measured candidate with the committed locks. The documented next-major
API decision is [ADR-011](../adr/ADR-011-strict-exception-contract-5.md).
The security policy is in [SECURITY.md](../../SECURITY.md). Do not create
the signed 5.0.0 release tag before the remaining gates are closed.
