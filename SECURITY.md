# Security Policy — kariricode/validator

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification 4.10.3 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

The maintainer records a private tracking identifier, the affected versions,
the severity and exploitability, the owner, and the remediation deadline.
The Specification §24.6 handling process remains in force: acknowledge a
report within seven calendar days and triage within fourteen, with exposed
credentials and exploited vulnerabilities handled first.

| Confirmed risk | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; remediate within 7 calendar days |
| High | Remediate within 30 calendar days |
| Medium | Remediate within 90 calendar days |
| Low | Remediate within 180 calendar days |

These are risk-based engineering targets, not a service-level guarantee;
an earlier
deadline imposed by the incident, a stricter policy, or law takes priority.
The owner may explicitly approve a time-limited exception with documented
scope, rationale, compensating mitigation and expiry. Review the exception
before expiry; it never converts failed or incomplete mandatory release
controls into a pass. Validate the fixed revision through all applicable
quality and security gates and coordinate disclosure under §24.6.

## Supported Versions

| Version | Status |
|---|---|
| 5.x | Supported |
| < 5.0 | Not supported |
| 2.0.0 and earlier | Not supported; the 2024 line |

## Threat Model

The package checks data an application received before the application
trusts it. The rules, the rule maps, the attributes and the
configuration are trusted; the data is not: its values, types, sizes and
the presence of each field come from whoever sent it. The threats are a
value that passes a rule it should fail (and reaches a database, a
link, a document), a rule that silently stops checking because it was
written down wrongly, input that makes a rule do unbounded work, and a
message that leaks the input or internal detail.

```text
client ─► data ─► ValidatorEngine ─► rules (pure functions of value, parameters, data)
                      │                 └── misconfiguration ─► rule-specific ValidatorException (the application's)
                      └── ValidationResult: codes and messages (field names, never values)
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| A value passing with a trailing newline or surrounding text | Every pattern anchors with `\A` and `\z`; `cpf`, `cep`, `pis`, `cnpj` match their format exactly instead of stripping characters | Rules that normalize on purpose (`iban`, `bic`, `luhn`) say so in SPEC-002; the numeric rules accept whitespace around a number, a trailing newline included, so convert the value before you store it | V2.2.1 |
| Links to `javascript:`, `data:` or `file:` URLs | `url` allows http and https unless `schemes` lists others | Where the link points (SSRF, open redirects) is the application's check | V1.2.2, V2.2.1 |
| A rule that stops checking because of a typo | Missing or mistyped parameters, unknown aliases and types, malformed definitions throw with a VAL code; rules read parameters before values | A rule left out of the map is not detected | V2.2.1 |
| Input that makes a rule throw instead of fail | A date with a null byte, for which PHP throws a `ValueError`, is not a date and fails the rule | `unique` throws when an item is an array that holds an object PHP cannot serialize, such as an uploaded file; a rule the application registers must return false for input it does not accept | V2.2.1 |
| Unbounded work | Rules loop over characters or items once; `pattern` returns false when PCRE hits its backtracking limit instead of passing | The size of the input is bounded by the transport; a pattern the application writes can still be slow up to that limit | V1.3 (ReDoS) |
| Messages leaking input | Messages name fields and the rule's parameters, never the value; exception messages quote identifiers through kariricode/exception, which neutralizes control characters | Messages are plain text: HTML rendering must escape them | V16.5.1 |
| Values compared loosely | `choice`, `equal_to`, `same_as`, `unique` compare by type and value; numbers exclude booleans, INF and NAN | — | V2.2.1 |
| Shared state between requests | Rules, contexts, results and the engine are immutable; no static state | A registry is mutable until shared: register at boot | V15.4 |

## ASVS 5.0

Level 2 is the target. The controls above map to these tests:

| Control | Test |
|---|---|
| Anchored patterns, exact document formats | `StringRulesTest` (trailing newline cases), `DocumentRulesTest::anInvalidDocumentIsRejected` |
| URL schemes | `StringRulesTest` (`url:` cases) |
| Misconfiguration throws | `misconfiguredRulesThrow` in the string, numeric, date and type, and collection suites, `LogicRulesTest::choiceNeedsANonEmptyList` and `compositesNeedAtLeastOneRule`, `ValidatorEngineTest::malformedDefinitionsAreRefused`, `RuleContextTest` |
| Pathological input fails closed | `StringRulesTest` (`pattern: invalid UTF-8 under /u`), `DateAndTypeRulesTest::aDateWithANullByteIsRejected` |
| A pipeline stops at invalid input | `IntegrationTest::theProcessorStopsAtInvalidInput`, `theProcessorValidatesArraysOnly` |
| Messages without values | `MessagesTest`, `ExceptionsTest` |
| Strict comparisons | `LogicRulesTest` (choice), `NumericRulesTest`, `CollectionAndCrossFieldRulesTest` |
| No static state | the conformance rule on static properties and variables |
| No secrets committed | `kcode secret:scan` and its self-test |

## Fail-closed verification

Run `kcode test --group=fail-closed` to execute the existing controls for
malformed definitions, unknown aliases and parameters, invalid rule parameters
and settings, a container binding of another type, refused callback values,
accepted/rejected string inputs (including invalid UTF-8, forbidden schemes and
malformed patterns), dates with null bytes, invalid Brazilian and financial
documents, and invalid input to `ValidationProcessor`.
`composer security` runs the same group.

## Supply Chain

- Runtime dependencies are `kariricode/contract` and
  `kariricode/exception`; `kariricode/property-inspector` is suggested.
  No network, file or process access.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets and runs the fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- The toolchain is pinned in `devkit.php`; CI installs kcode with a
  verified checksum, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Release tags are created by the maintainer (Specification 4.10.3 §32).

## Hardening checklist for applications

- Validate on the server, before the data reaches storage, templates or
  other services; client-side checks are for convenience.
- Bound the size of request bodies before validating them.
- Register custom rules at boot, then share the engine.
- Escape messages where you render HTML.
- Treat `ValidatorException` from the Configuration family as a bug in
  the rule map, not as invalid input.
