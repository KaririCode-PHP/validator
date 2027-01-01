# QD-V4110-COMPLIANCE: kariricode/validator

Quality record of version 5.1.1 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2027-01-01 on revision [`53d7c6969`](https://github.com/KaririCode-PHP/validator/commit/53d7c69691b1ee95c2bec67e0b343bf32c27a896),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add the version, its date and these results, and change nothing else.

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
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | validator-validate: -0.01% opcache and -0.01% jit against 5.1.0, which was within the baseline (-3.53% and -2.52%) | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 711 tests, 8,669 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (779 of 779), domain 100.00% (597 of 597); branches: 96.54% (894 of 926), domain 96.45% (789 of 818), and at least 94.83% in each directory of `src/`. No test can take the other 32 ([below](#reproduction)) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 1,270 mutants: 1,268 killed, 1 not detected, 1 ended in an error | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 6,405 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 244 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 51 run, 4 illustrative | pass |

## Reproduction

[CI run 53133913721](https://github.com/KaririCode-PHP/validator/actions/runs/53133913721) ran every check above except coverage and the instruction counts,
which CI does not repeat. Its second job ran the same 711 tests with PHP 8.5.14 and the lowest dependencies, and all pass.

Coverage ran on the same revision with PHP 8.4.27: PCOV 1.0.12 for the lines and Xdebug 3.4.5 for the branches. The
domain is `src/Core`. For the branches each test file ran in a process of its own, with OPcache on for the command line
and its optimizer off, so that every process compiles a file alike
([ADR-051 of DevKit](https://github.com/KaririCode-PHP/devkit/blob/main/docs/adr/ADR-051-branches-counted-in-parts.md)).
The 32 branches not taken are the ones that PHP 8.4 adds for a namespaced twin of a native function; every other branch is
taken. [`branch-coverage-53d7c6969.tar.xz`](evidence/branch-coverage-53d7c6969.tar.xz) holds the result of each test file,
`report.json` and the script. Its SHA-256 is
`50c32d6917aea922d4ee21dbf6cb8f25f63251ac2d245186c115a81214759fc8`.
The record of 5.1.0 counted without OPcache and gave 867 of 904; counted this way, 5.1.0 has 887 of 919.

The instruction counts of 5.1.0 and of this revision ran one after the other on one machine, with PHP 8.4.27 and Valgrind
3.22.0. The baseline is bound to PHP 8.4.28, so the two are compared with each other and not with it. The lane never
runs `validate()` of the rule that changed.

## Not automated

A reviewer decided these gates on 2027-01-01, on revision
`53d7c69691b1ee95c2bec67e0b343bf32c27a896`. The reviewer is an AI agent (Claude) that wrote none of the changes since
5.1.0. It did write the commits after that revision, which prepare this version.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review accepted the documentation of 5.1.0. This review read every line that changed since then: the changelog, one line of SPEC-001, §3 and §7 of SPEC-002 and two rows of SECURITY.md. It ran the limit that SPEC-002 §3 now states through the engine: `'9223372036854775808'` passes `range` up to `PHP_INT_MAX` and fails when `integer` stands beside it. |
| G3: a manual review for P0 issues | Accepted, no P0 | One file under src/ changed since 5.1.0, `UniqueElementsRule.php` ([#24](https://github.com/KaririCode-PHP/validator/pull/24)). The rule before and the rule after gave the same answer for 200,000 random arrays. Nine inputs for which the rule threw before, among them a nested closure, a `SplFileInfo` and a `__serialize()` that throws an `Error`, make it fail now. The new test throws on the old code. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 are the same in composer.json, the README and SECURITY.md. An earlier review accepted the evidence for 5.1.0. Since then SECURITY.md lost the exception for `unique` and names the new fail-closed test. |

The review repeated the full test suite, PHPStan, Psalm and the code style on the change, and the mutation testing of the
file that changed: 10 of 10 mutants killed. The gates of this record cover the rest. The rules check the form of a value,
not whether a document, an account or an address exists. unique fails for an array that holds an object PHP cannot
serialize, also when no item is repeated, and a numeric string too large for an integer is compared as a float.
