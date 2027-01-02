# Changelog

All notable changes to `kariricode/validator` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- `kariricode/contract` ^3.0 is required, and 2.x is no longer accepted. This package used none of the types
  that 3.0 removes, so nothing else changes with it. While another package of a project asks for 2.x,
  Composer keeps the release before this one.

## [5.1.1] - 2027-01-01

### Fixed

- `unique` fails instead of throwing when an array contains an object
  that cannot be serialized (#21).

### Documentation

- SPEC-002 §3 documents the precision limit of `range` for integer
  strings outside the native integer range (#21).
- SPEC-001 calls ARFA level 1 by its name in the standard, Core.

## [5.1.0] - 2026-12-28

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  An application that still needs 2.x stays on 5.0.0, the last release that accepts it; with a range such as
  `^5.0`, Composer chooses that release.

## [5.0.0] - 2026-12-28

### Breaking changes

- Each error code has its own exception class. `InvalidRuleException` now means
  code 3203 only and `ConfigurationException` code 3220 only; seven new classes
  carry the other codes. The codes and `ValidatorException` stay the same
  (ADR-011).
- The named constructors and typed properties of those codes moved to the new
  classes: `InvalidRuleException::missingParameter()` is now
  `MissingRuleParameterException::missingParameter()`, for example.
- The deprecated factories `invalidDefinition`, `invalidParameter`,
  `unknownParameter`, `noRules` and `invalidSetting` are removed, and the three
  exception constructors that were still public are private.
- See *Upgrading* in the README for each step.

### Security

- A date field whose value holds a null byte fails its date rule. Before, PHP's
  `ValueError` escaped from the validator and ended the request.
- Expose the existing rejection and fault-injection controls through the
  required `fail-closed` PHPUnit group (Specification §24.2).

### Changed

- Adopt DevKit 1.15.0 and first-party E-099
  cognitive complexity checks, preserving existing analysis scope and limits.
- Verify DevKit tag and artifact provenance in CI. Remove the abandoned
  cognitive complexity engineering dependency.
- `kariricode/exception` 3.x is accepted as well as 2.x (^2.0.3), so Composer
  may install 3.0 when you update.
- The `fail-closed` test group also covers `ValidationProcessor` and the Brazilian
  and financial documents, and `composer security` runs it.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Fixed

- Composer requires `ext-mbstring`: the length rule calls it, so an installation without
  it failed at run time.
- `InMemoryRuleRegistry::aliases()` and `ValidationResult::failedFields()` return
  strings for numeric names too; before, `'7'` came back as the integer 7. The
  keys of `messages()` still follow PHP and become integers.

### Documentation

- The README opens with what the library is for, its use cases and its feature
  families (Specification 4.11.0 §17.2, E-101). *Limits* says that fields outside
  the rule map are not reported, and *Errors* names the class of each code.
- SPEC-001 and SPEC-002 describe version 5.0.
- Every public type has an example that runs.

## [4.2.1] - 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [4.2.0] - 2026-12-18

### Added

- `ValidatorServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [4.1.0] — 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-010). Nothing a 4.0
caller uses is removed; codes stay, and no message repeats a rejected value.

### Added

- One named constructor per rule (§8.4, E-073):
  `InvalidRuleException::rulesNotAList()`, `ruleMalformed()`,
  `ruleNameMissing()`, `ruleParametersNotAMap()`,
  `parameterNotAnInteger()`, `parameterNotANumber()`,
  `parameterNotAString()`, `parameterNotAnArray()`,
  `parameterBelowMinimum()`, `schemesInvalid()`, `keyInvalid()`,
  `choicesEmpty()`, `ipVersionInvalid()`, `typeNameUnknown()`,
  `patternEmpty()`, `patternInvalid()`, `affixEmpty()`, `classUnknown()`,
  `dateBoundInvalid()`, `compositeWithoutRules()` and
  `parameterNotTaken()`; `ConfigurationException::defaultLocaleEmpty()`,
  `maxErrorsPerFieldNegative()` and `customMessagesMalformed()`.
- Typed failure data, `public private(set)`, on every exception:
  `$field`, `$parameter`, `$minimum`, `$givenType`, `$format`, `$alias`,
  `$ruleName`, `$ruleClass`, `$known`, `$attribute`, `$names`, `$setting`,
  `$serviceId`, `$resolvedType`.
- Instruction lane `validator-validate`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4); 4.1.0 counts within 0.01% of 4.0.0 on it.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `RuleContext::invalid()`, which built the exception its callers threw,
  goes, so each exception reports the line that found the fault (E-074).
- A rule's message no longer repeats the rejected IP version, type name,
  places, date bound or class name, and VAL_3207 no longer repeats the
  parameter name it was given; it still lists the names the rule takes
  (E-047). Messages are not part of the compatibility promise (§32.3).
- Fifteen inline overrides name the analyser limitation beside them
  (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidRuleException::invalidDefinition()`, `invalidParameter()` and
  `noRules()`, and `ConfigurationException::invalidSetting()`, which take a
  text, and `InvalidRuleException::unknownParameter()`, which repeats the
  name given: use the named constructor of the rule. All five go in 5.0.0.
- The public constructors of `ConfigurationException`,
  `InvalidRuleException` and `UnsupportedInputException`, inherited from
  their `kariricode/exception` base: each class now declares it with
  `@deprecated 4.1.0 Private in 5.0.0`.

## [4.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 3.x | 4.0 |
  |---|---|
  | `KaririCode\Validator\Result\` | `KaririCode\Validator\Core\Result\` |
  | `KaririCode\Validator\Rule\` | `KaririCode\Validator\Core\Rule\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [3.2.0] — 2026-12-12

Implements the result contracts of kariricode/contract 2.13.0 (its
ADR-010). Nothing is removed or renamed.

### Added

- `ValidationResult` implements `KaririCode\Contract\Result\ValidationResult`
  and gains the `$isValid` property, set with the errors (Specification
  4.6.1 E-042); `isValid()` returns it.
- `ValidationError` implements `KaririCode\Contract\Result\ValidationError`
  and gains `$code`, the same value as `$errorCode` under the contract's
  name.

### Changed

- Requires kariricode/contract ^2.13.

## [3.1.0] — 2026-12-08

Upgrading changes only rule maps and `#[Validate]` attributes that
name a parameter their rule does not read: they now throw VAL_3207,
where 3.0.0 ignored the name.

### Added

- `Contract\DeclaresParameters`: a rule lists the parameter names it
  reads in `parameterNames()`. The 52 rules registered by alias
  implement it. A custom rule that implements it is checked like a
  built-in one; one that does not, and the five rules built in code,
  receive their parameters unchecked, as before (ADR-009).
- `ValidatorCode::UnknownRuleParameter` (3207) and
  `InvalidRuleException::unknownParameter()`.

### Fixed

- A parameter name a rule does not read is refused with
  `InvalidRuleException` (VAL_3207) while the field's definitions are
  resolved, before the field is read, for rule maps and `#[Validate]`
  alike. 3.0.0 ignored it and the rule ran without the constraint:
  `['length', ['minimum' => 12, 'max' => 64]]` accepted "ab". A rule
  map that relied on that silence now throws
  ([#6](https://github.com/KaririCode-PHP/validator/issues/6)).

## [3.0.0] — 2026-12-07

A new line, built from the September 2026 component tarball (57 rules,
ARFA 1.3) with the alphanumeric CNPJ of the March 2026 main line, and
brought to KaririCode Specification V4.3.3. It replaces 2.0.0 (2024),
which was built on kariricode/processor-pipeline 1 and
kariricode/property-inspector 1. Read UPGRADE notes below before
updating from either.

### Spec V4.3.3 conformance (2026-11-28)

**Breaking**

- PHP 8.4. Requires `kariricode/contract` ^2.12 and `kariricode/exception`
  ^2.0.3; `kariricode/property-inspector` ^3.0 is a suggestion for
  attribute validation (ADR-003).
- `ValidationRule` has `validate()` and `violation(ValidationContext)`;
  `getErrorCode()` and `getDefaultMessage()` are gone (ADR-001, ADR-005).
- `ValidationContext`: `$field` (was `$fieldName`), `$data` (was
  `$rootData`), `$parameters`, `$group`; `parameter()` (was
  `getParameter()`, now distinguishing null from absent), typed readers
  `intParameter()`, `numberParameter()`, `stringParameter()`,
  `arrayParameter()`, and `hasField()`/`fieldValue()` by dotted path.
  `ValidationContextImpl` is `Core\RuleContext`.
- `MessageResolver::resolve($errorCode, $fallback, $parameters, $locale)`
  takes the rule's message as fallback; `DefaultMessageResolver` is
  immutable (`withMessages()` instead of `addMessage()`).
- `ValidationResult` is immutable (`merge()` and `with()` return new
  results; `add()` and `addError()` are gone); `ValidationError::$context`
  is `$parameters`.
- `ValidatorEngine::getConfiguration()` is the `$configuration` property;
  the constructor takes `registry`, `configuration`, `messages`,
  `observer`, all optional (`new ValidatorEngine()` uses the 52 built-in
  aliases).
- `AttributeValidator` takes a kariricode/contract `PropertyInspector`.
- `ProcessorBridge` is replaced by `Integration\ValidationProcessor`
  (contract `Processor` and `Validator`); `ValidatorServiceProvider`
  implements the contract `ServiceProvider` instead of offering
  factory methods.
- Exceptions carry VAL codes 3200–3299 on the kariricode/exception
  families (ADR-004): `InvalidRuleException` (Configuration),
  `ConfigurationException` (new), `ValidationException` (Validation, no
  longer code 422), `UnsupportedInputException` (new).
- Misconfiguration throws instead of passing or failing silently: a
  missing or mistyped parameter, an empty `choices`, `pattern`, `prefix`
  or `suffix`, an unknown `type`, a missing class for `instance_of`, an
  `ip` version other than 4 or 6, `length`, `count` and `range` without
  a bound, a malformed rule definition.
- `url` accepts http and https only, unless `schemes` says otherwise.
- `cpf`, `cep` and `pis` accept bare or formatted digits only; `cnpj`
  bare or formatted, upper case.
- `decimal` counts exponents ("1.5e-3" has 4 places).

**Added**

- Alphanumeric CNPJ (IN RFB nº 2.229/2024), all 26 letters (ADR-008).
- Messages complete in en, pt_BR and es; codes `string.length_min`,
  `string.length_max`, `numeric.range_min`, `numeric.range_max`,
  `collection.count_min`, `collection.count_max` name only the bound
  given; defaults the rule applied appear in the message (ADR-005).
- `ValidatorConfiguration::$customMessages` takes effect (it was
  documented and ignored), validated when built.
- `ValidationResult::messages()`, `with()`; `Violation`.
- Date rules accept `DateTimeInterface` values and bounds.
- `ValidationGroup` and the composite rules accept named variadic
  arguments.
- The quality gates through KaririCode Devkit, CI, SBOM, security
  checks (ADR-007); a conformance suite of 30 checks.

**Changed**

- Rules read their parameters before the value, so a misconfiguration
  shows whatever the input.
- `unique` compares by type and value (1, "1" and 1.0 are three items),
  objects by identity, without throwing for unserializable objects.
- Parameters merge with `withParameters()`; `withField()` keeps them.

**Fixed**

- `nullable` failed every non-null value, and the engine never skipped
  the other rules for null; it now does what it was documented to do.
- Patterns ended with `$`, so a trailing newline passed `alpha`,
  `alphanumeric`, `hostname`, `slug`, `uuid`, `ulid` and `bic`.
- `hostname` checked hyphens on the first label only
  ("example.-bad-.com" passed).
- `cpf`, `cep` and `pis` removed every non-digit first, so text around a
  number passed.
- `date_before` passed for the same day (unparsed fields took the
  current time); all date rules accepted dates PHP rolls over
  (2026-02-30).
- `url` accepted `javascript://…` and `file:///…`.
- `pattern`, `choice`, `starts_with`, `ends_with` passed every value when
  their parameter was missing; comparisons and `key_exists` failed every
  value.
- Numbers: booleans and INF counted as numbers in `positive`, large
  integers lost precision when compared as floats.
- `CallbackRule` and `ConditionalRule` raised a `TypeError` for closures
  that did not return a bool.
- Custom rules' messages were replaced by "Validation failed for …"
  whenever a resolver was set.

## [2.0.0] — 2024-10-25

The 2024 line (also 1.0.0 and 1.0.1, 2024-10-23), on PHP 8.3 with
kariricode/processor-pipeline 1 and kariricode/property-inspector 1.
See the git history.

## Upgrading from 2.x or the tarball

1. Replace `getErrorCode()`/`getDefaultMessage()` in custom rules with
   `violation()` returning `new Violation(code: …, message: …)`.
2. Read parameters with the typed readers; give `length`, `count` and
   `range` at least one bound, `pattern`, `choice` and the comparisons
   their parameters.
3. Build an `AttributeValidator` with a `PropertyInspector`
   (`composer require kariricode/property-inspector`).
4. Catch `ValidatorException` or a family instead of SPL exceptions.
5. Add `schemes` to `url` rules that must accept other schemes.
