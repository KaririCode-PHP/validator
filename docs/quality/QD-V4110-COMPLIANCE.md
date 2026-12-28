# QD-V4110-COMPLIANCE: kariricode/validator

Quality record of version 5.0.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`8bf3f012c`](https://github.com/KaririCode-PHP/validator/commit/8bf3f012ce6efbec91514201e24b09e84c52a25a),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 126 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 321 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 96 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | validator-validate: 142,812,085 opcache (-3.51%), 110,445,416 jit (-2.52%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 710 tests, 8,667 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (772 of 772), domain 100.00% (590 of 590); branches: 96.44% (867 of 899), domain 96.37% (769 of 798) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 1,267 mutants, 1 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 6,405 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 243 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 51 run, 4 illustrative | pass |

## Reproduction

[CI run 52353836272](https://github.com/KaririCode-PHP/validator/actions/runs/52353836272) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`8bf3f012ce6efbec91514201e24b09e84c52a25a`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review compared the public members of 4.2.1 and 5.0.0 and corrected the upgrade guide. This review read every later change, the 5.0.0 changelog section and the main README sections, and listed the properties and named constructors of every exception class by reflection: they match the upgrade guide and SPEC-001. One misplaced sentence in the guide was listed for correction. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier manual review found no critical defect; it ran all 52 rule aliases against 88 hostile values on 4.2.1 and on 5.0.0. The code in src/ has not changed since, and the 243 fail-closed tests pass. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 agree in composer.json, README, SPEC-001 and SECURITY.md. The earlier review checked the main controls of the ASVS map against code and tests; this review confirmed that the misconfiguration tests named in the corrected row exist, and repeated two residual risks that SECURITY.md now states. |

The decision covers the commits after that revision as well: they add 2 corrections of documents in the reviewer's own words and this record,
and change nothing else.

The rules check the form of a value, not whether a document, an account or an address exists. Two limits remain: unique throws when a nested item holds an object that PHP cannot serialize, and a numeric string too large for an integer is compared as a float. The full test suites and the static analysis were not repeated by the reviewer. The record QD-V4103 describes an earlier candidate of 5.0.0; the record of the release is QD-V4110.
