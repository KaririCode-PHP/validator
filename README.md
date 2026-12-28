# KaririCode Validator

[![CI](https://github.com/KaririCode-PHP/validator/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/validator/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/validator)](https://packagist.org/packages/kariricode/validator)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Validates data with 57 rules, collect-all results and localized messages, per field or through attributes.

**Version scope:** this development branch prepares 5.0.0; 4.2.1 remains the published release until admission and signed publication. The candidate is not an admission verdict.

Rule-based data validation for PHP 8.4: 57 built-in rules, from strings and
numbers to IBANs and Brazilian documents (the alphanumeric CNPJ included),
applied to arrays by a rule map or to objects by `#[Validate]` attributes. Every
failing rule of every field is reported, with a message in English, Portuguese
or Spanish; a rule written down wrongly is the application's mistake and throws
a coded exception instead of passing or failing silently.

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Rule maps](#rule-maps)
- [The rules](#the-rules)
- [Attributes](#attributes)
- [Results and messages](#results-and-messages)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Features

- **57 rules** in ten groups: logic, strings, numbers, comparisons,
  dates, types, collections, cross-field, financial, Brazilian
  documents (SPEC-002).
- **Collect-all results** — every error of every field, in order;
  `failFast` and `maxErrorsPerField` cut it short per field (ADR-002).
- **Rule maps** — an alias (`'email'`), a rule instance, or
  `[alias or rule, parameters]`; fields by dotted path
  (`'address.city'`).
- **Attributes** — `#[Validate]` and `#[ValidationGroup]` on a DTO,
  read through the kariricode/contract `PropertyInspector`, which
  kariricode/property-inspector 4 implements (ADR-003).
- **Messages** — a catalog in en, pt_BR and es, custom messages per
  locale, a pluggable `MessageResolver`; a bound the rule applied by
  default still appears in the message (ADR-005).
- **Strict parameters** — a missing bound, a misspelled type or
  parameter name, a pattern that does not compile throw
  a `ValidatorException` with a VAL code (ADR-004, ADR-009).
- **Integrations** — a kariricode/contract `Processor` and `Validator`
  for pipelines, a `ServiceProvider` for containers, an observer that
  receives start and completion events (ADR-006).
- **No dependencies** beyond kariricode/contract and
  kariricode/exception.

## Requirements

PHP 8.4 or later, `kariricode/contract` ^2.13, and either
`kariricode/exception` ^2.0.3 or ^3.0. The development candidate locks
Exception 3.0.0 while preserving compatibility with 2.x. The quality record
links the independently measured dependency matrix.

## Installation

```bash
composer require kariricode/validator
composer require kariricode/property-inspector:^4.0   # only for #[Validate] on objects
```

## Usage

After installing the package, save the following as `example.php` in the Composer project root and run
`php example.php`. It needs no optional integration package.

```php
<?php

declare(strict_types=1);

use KaririCode\Validator\Core\ValidatorEngine;

require 'vendor/autoload.php';

$engine = new ValidatorEngine();

$result = $engine->validate(
    ['email' => 'ana@example', 'password' => 'secret', 'cnpj' => '12.ABC.345/01DE-35', 'nickname' => null],
    [
        'email' => ['required', 'email'],
        'password' => ['required', ['length', ['min' => 12]]],
        'cnpj' => ['required', 'cnpj'],
        'nickname' => ['nullable', ['length', ['max' => 20]]],
    ],
);

assert($result->messages() === [
    'email' => ['The email must be a valid email address.'],
    'password' => ['The password must be at least 12 characters.'],
]);
echo json_encode($result->messages(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
```

```json
{
    "email": [
        "The email must be a valid email address."
    ],
    "password": [
        "The password must be at least 12 characters."
    ]
}
```

`cnpj` passes (it is the Receita Federal's example of an alphanumeric
CNPJ) and `nickname` is null, so 'nullable' skips its other rules.

## Rule maps

A rule map lists, per field, the rule definitions to apply in order:

| Definition | Example |
|---|---|
| alias | `'email'` |
| rule instance | `new EachRule(new EmailRule())` |
| alias with parameters | `['length', ['min' => 2, 'max' => 100]]` |
| rule with parameters | `[new CompositeRule('custom.code', 'The {field} is invalid.', new LengthRule(), new PatternRule()), ['max' => 8, 'pattern' => '/\A\d+\z/']]` |

Field names are dotted paths into nested arrays; a key that contains
dots itself is matched first. A missing field reads as null. A
parameter name the rule does not read throws instead of being ignored:

```php
use KaririCode\Validator\Core\ValidatorEngine;
use KaririCode\Validator\Exception\UnknownRuleParameterException;

$engine = new ValidatorEngine();
$refused = false;
try {
    $engine->validate(['password' => 'ab'], ['password' => [['length', ['minimum' => 12, 'max' => 64]]]]);
} catch (UnknownRuleParameterException $error) {
    $refused = $error->getCode() === 3207;
}
assert($refused);
```

Register your own rules under an alias:

```php
use KaririCode\Validator\Core\Rule\Logic\CallbackRule;

$engine->registry->register('even', new CallbackRule(
    static fn (mixed $value): bool => is_int($value) && $value % 2 === 0,
    errorCode: 'custom.even',
    message: 'The {field} must be even.',
));
```

A rule class of your own that reads parameters can implement
`Contract\DeclaresParameters` and list their names in
`parameterNames()`; the engine then refuses any other name in its
definitions, as it does for the built-in rules. Without it, and for
`CallbackRule`, `CompositeRule` and the other rules built in code, the
parameters reach the rule unchecked.

## The rules

| Group | Aliases |
|---|---|
| Logic | required, not_null, nullable, choice; and the rule classes CallbackRule, CompositeRule, ConditionalRule, AtLeastOneOfRule |
| String | email, url, length, pattern, not_empty, alpha, alphanumeric, uuid, ulid, ip, json, hostname, slug, starts_with, ends_with |
| Numeric | integer, decimal, positive, negative, negative_or_zero, range |
| Comparison | equal_to, not_equal_to, greater_than, greater_than_or_equal, less_than, less_than_or_equal, between |
| Date | date_format, date_before, date_after, date_between |
| Type | type, instance_of |
| Collection | count, unique, key_exists; and EachRule |
| Cross-field | same_as, different_from, required_with, required_without |
| Financial | luhn, iban, bic |
| Brazilian | cpf, cnpj, cep, pis |

[SPEC-002](docs/spec/SPEC-002-rule-reference.md) lists each rule's
parameters and what it accepts. Points worth knowing:

- `url` accepts http and https unless `schemes` says otherwise, so
  `javascript:` and `file:` URLs fail.
- `range` is inclusive, `between` exclusive; integers are compared as
  integers.
- `cnpj` accepts numeric and alphanumeric CNPJs, all 26 letters, upper
  case, bare or formatted (ADR-008); `cpf`, `cep` and `pis` accept
  bare or formatted digits and nothing else.
- Date rules zero the fields the format does not name and reject dates
  PHP would roll over (February 30); bounds may be strings in the
  format or `DateTimeInterface` objects.

## Attributes

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Validator\Attribute\Validate;
use KaririCode\Validator\Attribute\ValidationGroup;
use KaririCode\Validator\Core\AttributeValidator;
use KaririCode\Validator\Core\ValidatorEngine;

final readonly class SignUp
{
    public function __construct(
        #[Validate('required', 'email')]
        public string $email,
        #[Validate(['length', ['min' => 12]])]
        public string $password,
        #[Validate(['same_as', ['other' => 'password']])]
        public string $passwordConfirmation,
        #[Validate('required', 'uuid')]
        #[ValidationGroup('update')]
        public ?string $id = null,
    ) {}
}

$validator = new AttributeValidator(new ValidatorEngine(), new ReflectionPropertyInspector());
$signUp = new SignUp('ana@example.com', 'long-password', 'long-password');
$result = $validator->validate($signUp, 'create');   // skips $id
assert($result->isValid());
```

`#[Validate]` takes positional definitions only; named arguments throw.
A property without `#[ValidationGroup]` is validated in every group.
Cross-field rules see the properties that carry `#[Validate]`.

## Results and messages

`ValidationResult` holds `ValidationError`s (field, error code, message,
parameters) in the order the rules ran: `$isValid` (and `isValid()`),
`errorsFor()`, `firstErrorFor()`, `failedFields()`, `messages()`,
`merge()`, `with()`. Both implement the kariricode/contract result
contracts (`Core\Result\ValidationResult`, `Core\Result\ValidationError`, contract
2.13), so a consumer reads `$isValid`, `$errors` and each error's `$field`,
`$code` and `$message` without depending on this package; `$code` holds
the same value as `$errorCode`.

```php
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Core\ValidatorEngine;

$engine = new ValidatorEngine(configuration: new ValidatorConfiguration(
    defaultLocale: 'pt_BR',
    failFast: true,
    customMessages: ['pt_BR' => ['custom.even' => 'O campo {field} deve ser par.']],
));
```

Messages resolve in the configured locale, then in English, then to the
rule's own message. Placeholders take the rule's parameters and the
field name; a value the rule applied by default (`decimal`'s two places)
is filled in too.

## Integrations

```php
// illustrative — install kariricode/processor-pipeline ^4.0 and kariricode/dependency-injection ^5.0.
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;
use KaririCode\DependencyInjection\Core\Container;
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Core\ValidatorEngine;
use KaririCode\Validator\Integration\ValidationProcessor;
use KaririCode\Validator\Provider\ValidatorServiceProvider;

$engine = new ValidatorEngine();
$pipeline = new Pipeline([
    new ValidationProcessor($engine, ['email' => ['required', 'email']]),
]);
$valid = $pipeline->process(['email' => 'ana@example.com']);
assert($valid === ['email' => 'ana@example.com']);

$container = new Container();
(new ValidatorServiceProvider(new ValidatorConfiguration(defaultLocale: 'pt_BR')))->register($container);
assert($container->get(ValidatorEngine::class) instanceof ValidatorEngine);
```

The processor returns valid input unchanged and throws
`ValidationException` otherwise; in a processor-pipeline it reaches the
caller as `PipelineExecutionException`, with the `ValidationException`
as `getPrevious()`. The provider binds the registry, the
message resolver, the engine and the `AttributeValidator` (bind a
`PropertyInspector` for it). The observer receives a
`ValidationStartedEvent` (field names, group) and a
`ValidationCompletedEvent` (result, duration in ms); neither carries
values.

kariricode/framework 6.1 boots `ValidatorServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- Messages are plain text: HTML rendering must escape them ([ADR-005](docs/adr/ADR-005-violations-messages-and-locales.md)).
- Cross-field rules on objects see only the properties that carry `#[Validate]`, and attribute validation needs an implementation of the Inspection ports ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).
- Parameters a configuration file delivers as strings ("3") must be cast before they reach a rule ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).

## Errors

Invalid input is reported in the result. Exceptions are for mistakes in
the rules and for callers that asked for one; every exception
implements `ValidatorException` and carries a code from VAL 3200–3299:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3201–3207 | Rule-specific exceptions (see SPEC-001) | Configuration | duplicate or unknown alias, malformed definition, missing or invalid parameter, named attribute arguments, a parameter the rule does not take |
| 3220–3221 | ConfigurationException / InvalidBindingException | Configuration | a setting out of range, a container binding of the wrong type |
| 3230 | ValidationException | Validation | input failed where an exception was asked for (it carries the result) |
| 3240 | UnsupportedInputException | Validation | the processor received something other than an array |

Messages name fields, rules, parameters, settings and types, never
values. Each named constructor states one rule and sets typed data that a
handler reads instead of the message: `$field`, `$parameter`, `$minimum`,
`$givenType`, `$ruleName`, `$known`, `$setting`, `$serviceId`… (ADR-010).

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). The quality record of the prior released revision is [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md); the records of earlier versions stay in [docs/quality](docs/quality). The 5.0.0 candidate evidence and remaining gates are recorded in [QD-V4103-COMPLIANCE](docs/quality/QD-V4103-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | VAL 3200–3299 |

The current engineering target is Specification 4.10.3. CI pins admitted DevKit 1.14.0; the target specification and complexity rules were checked with 1.14.1. The declared 4.8.1 conformance is unchanged and the new target does not establish admission.

### Quality gates

Historical release evidence, not a verdict for the current development candidate.

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites; 100 % of lines covered |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the validation lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

The gates run through KaririCode Devkit (`kcode`); see
[CONTRIBUTING.md](CONTRIBUTING.md). Design decisions are in
[docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Compatibility

The 5.0.0 candidate has 49 public types tagged `@api` and 47 implementation types tagged `@internal`. Once admitted and published, releases within 5.x must preserve public names, signatures, properties, constants and enum cases (KaririCode Specification §32.3); internal types are not a compatibility commitment. Message texts, performance and serialized formats are not part of the promise. For the breaking exception changes, see [the migration guide](#migration-to-the-next-major-version) and [ADR-011](docs/adr/ADR-011-strict-exception-contract-5.md).

### Migration to the next major version

Two public exception classes previously grouped several error codes. ADR-010
scheduled a strict one-code-per-concrete-exception contract for 5.0.0. The
numeric codes and the package-wide `ValidatorException` contract remain
unchanged; precise catches now use the corresponding concrete exception in
[SPEC-001](docs/spec/SPEC-001-validation-engine.md).

| Prior code | Concrete exception in 5.0 |
|---|---|
| VAL_3201 | `DuplicateRuleAliasException` |
| VAL_3202 | `UnknownRuleAliasException` |
| VAL_3203 | `InvalidRuleException` |
| VAL_3204 | `MissingRuleParameterException` |
| VAL_3205 | `InvalidRuleParameterException` |
| VAL_3206 | `NamedAttributeArgumentsException` |
| VAL_3207 | `UnknownRuleParameterException` |
| VAL_3220 | `ConfigurationException` |
| VAL_3221 | `InvalidBindingException` |

A handler that used `catch (InvalidRuleException)` across all rule configuration
errors must switch to the precise class(es), or catch `ValidatorException`
and inspect `errorCode`. The deprecated arbitrary-message factories
`invalidDefinition`, `invalidParameter`, `unknownParameter`, `noRules`,
and `invalidSetting` are removed. Use the specific named factories
and their typed contextual arguments. All concrete exception constructors
are private. Do not instantiate an exception by supplying a code and text.

## Development

The tools come from
[KaririCode Devkit 1.14.0](https://github.com/KaririCode-PHP/devkit/releases/tag/v1.14.0) (`kcode`); nothing
is in `require-dev`.

```bash
composer install   # the runtime dependencies
kcode init         # the toolchain pinned in devkit.php, into .kcode/
composer check     # every gate: style, static analysis, complexity, tests, mutation
composer test      # the test suites
composer mutation  # mutation testing
composer security  # Composer audit and the secret scan
composer perf-cachegrind  # the instructions of a validation, where Valgrind is installed (ADR-010)
composer sbom      # CycloneDX SBOM
```

## Documentation

- [SPEC-001: KaririCode\Validator 3.1 — The Engine](docs/spec/SPEC-001-validation-engine.md)
- [SPEC-002: KaririCode\Validator 3.1 — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (11)
- [QD-V4103-COMPLIANCE: 5.0.0 candidate](docs/quality/QD-V4103-COMPLIANCE.md)
- [QD-V480-COMPLIANCE: kariricode/validator](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/validator](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/validator 3.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Validator — Documentation](docs/README.md)

## Security

Validation is an input control: run it before the data reaches anything
that trusts it, and validate on the server. Messages are plain text;
escape them where you render HTML. See [SECURITY.md](SECURITY.md) for
the threat model and the [ASVS 5.0 mapping](SECURITY.md#asvs-50).

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/validator/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the unreleased 5.0.0 candidate and previous releases.

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
