# KaririCode Validator

[![CI](https://github.com/KaririCode-PHP/validator/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/validator/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/validator)](https://packagist.org/packages/kariricode/validator)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.11.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.11.0)

Validates data with 57 rules, collect-all results and localized messages, per field or through attributes.

Data from a form, an API request or an import file cannot be trusted until it is
checked, and the person who sent it needs to know everything that is wrong, not
only the first mistake. This library checks arrays or objects against rules you
declare and reports every failure per field, in English, Portuguese or Spanish.
Use it for sign-up and checkout forms, JSON API input, rows of an imported file,
or Brazilian registrations with CPF and CNPJ.

It works in any PHP 8.4 project, without a framework or a running service.

## Contents

- [Overview](#overview)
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
- [Upgrading](#upgrading)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

You write which rules each field must pass, as a map for an array or as
attributes on the properties of an object. The engine applies them all and
returns a result: valid, or a list of errors with a field, a code and a message.
Invalid input is never an exception, unless you ask for one. An unknown rule
name is, and so is a parameter that a built-in rule does not read; other typing
mistakes are in [Limits](#limits).

| You want to | Use | See |
|---|---|---|
| show all the errors of a form at once | a rule map | [Usage](#usage) |
| keep the rules next to the fields of a DTO | `#[Validate]` | [Attributes](#attributes) |
| require an id on update but not on create | validation groups | [Attributes](#attributes) |
| accept a CPF or a CNPJ in one field | `AtLeastOneOfRule` | [The rules](#the-rules) |
| check the items of a list, or a nested field | `EachRule`, dotted paths | [Rule maps](#rule-maps) |
| compare two fields, such as a password and its confirmation | cross-field rules | [The rules](#the-rules) |
| answer in Portuguese, with your own wording | a locale and custom messages | [Results and messages](#results-and-messages) |
| stop a pipeline when the input is invalid | `ValidationProcessor` | [Integrations](#integrations) |

**Boundaries.** The library checks values; it does not change them, look them up
or decide who may send them. Whether an e-mail exists or a CNPJ is active is a
question for your database or the registry. To clean input use
[`kariricode/sanitizer`](https://github.com/KaririCode-PHP/sanitizer), and to
convert it use
[`kariricode/transformer`](https://github.com/KaririCode-PHP/transformer).

## Features

**57 rules**

| Family | Checks |
|---|---|
| Logic | required, optional and allowed values; rules combined with all, any or a condition |
| Text | length, pattern, e-mail, URL by scheme, UUID, ULID, IP, hostname, slug, JSON |
| Numbers and comparison | integer, decimal places, sign, range, greater or less than |
| Dates | a strict format, before, after and between |
| Types and collections | type, class, number of items, no repetition, a required key, a rule for each item |
| Between fields | same as, different from, required with or without another field |
| Financial | card number by Luhn, IBAN by check digits, BIC by format |
| Brazilian | CPF, CNPJ (numeric and alphanumeric), CEP, PIS |

[The rules](#the-rules) lists every alias, and
[SPEC-002](docs/spec/SPEC-002-rule-reference.md) the parameters of each.

**Declaring rules**

- **Maps.** An alias, a rule object, or either one with parameters, for fields and
  nested paths such as `address.city`. [Rule maps](#rule-maps)
- **Attributes.** The same rules on the properties of an object, with groups for
  operations such as create and update. It needs a property inspector, such as
  `kariricode/property-inspector`. [Attributes](#attributes)
- **Your own rules.** A closure, a combination of existing rules with one message,
  or a class, registered under an alias. [Rule maps](#rule-maps)
- **Strict definitions.** An unknown alias, a missing bound or a misspelled
  parameter of a built-in rule throws an exception with a code. [Errors](#errors)

**Results**

- **All errors or the first.** Every failing rule by default, or a limit per
  field. [ADR-002](docs/adr/ADR-002-collect-all-results.md)
- **Messages.** English, Brazilian Portuguese and Spanish; custom texts per locale,
  or a message resolver of your own.
  [Results and messages](#results-and-messages)

**Integrations, all optional**

- **Pipelines.** A step for `kariricode/processor-pipeline` that lets valid input
  through and throws otherwise. [Integrations](#integrations)
- **Containers.** A service provider for `kariricode/contract` containers, which
  `kariricode/framework` 6.1 finds by itself. [Integrations](#integrations)
- **Observation.** A callback at the start and the end of each validation, with
  the result and the duration.
  [ADR-006](docs/adr/ADR-006-observer-and-contract-integrations.md)

## Requirements

- PHP 8.4 or later.
- `kariricode/contract` ^2.13 and `kariricode/exception` ^3.0. Composer
  installs both.
- Optional: `kariricode/property-inspector` ^4.0, to validate objects by
  attributes.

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

- Only the fields in the rule map are checked. An extra field, such as a `role` nobody expected, is not reported, and `ValidationProcessor` returns the input with it: copy the fields you validated ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).
- Some typing mistakes turn a check off without an error: a misspelled field name whose rules include `nullable`, a misspelled group, which skips the properties of the group you meant, and a misspelled parameter of a combined rule such as `CompositeRule` ([ADR-009](docs/adr/ADR-009-declared-parameter-names.md)). Test each rule map with an input that must fail.
- A field that is absent or null fails most rules unless it is `nullable`, and `nullable` does not cover the empty string that an empty form field sends ([SPEC-002 §1](docs/spec/SPEC-002-rule-reference.md)).
- Values compare by type: `'3'` from a form is not the integer `3` for `choice`, `equal_to` or `same_as` ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- `EachRule` reports one error for the whole list, without the position of the item, and a path has no wildcard (`items.*.sku`). Paths and attributes do not go into nested objects ([SPEC-002 §7](docs/spec/SPEC-002-rule-reference.md), [ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).
- Checks are of form, not of existence: `email` makes no DNS lookup, `iban` does not check the length each country uses, and `bic` does not check the country code ([SPEC-002 §9](docs/spec/SPEC-002-rule-reference.md)).
- Messages are plain text: HTML rendering must escape them ([ADR-005](docs/adr/ADR-005-violations-messages-and-locales.md)).
- Cross-field rules on objects see only the properties that carry `#[Validate]`, and attribute validation needs an implementation of the Inspection ports ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).
- Parameters a configuration file delivers as strings ("3") must be cast before they reach a rule ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).

## Errors

Invalid input is reported in the result. Exceptions are for mistakes in
the rules and for callers that asked for one; every exception
implements `ValidatorException` and carries a code from VAL 3200–3299:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3201 | `DuplicateRuleAliasException` | Configuration | an alias registered twice |
| 3202 | `UnknownRuleAliasException` | Configuration | an alias nobody registered |
| 3203 | `InvalidRuleException` | Configuration | a malformed rule definition, or a composition without rules |
| 3204 | `MissingRuleParameterException` | Configuration | a parameter the rule needs is absent |
| 3205 | `InvalidRuleParameterException` | Configuration | a parameter of the wrong type or outside its domain |
| 3206 | `NamedAttributeArgumentsException` | Configuration | named arguments in an attribute that takes positional ones |
| 3207 | `UnknownRuleParameterException` | Configuration | a parameter the rule does not read |
| 3220 | `ConfigurationException` | Configuration | a setting out of range |
| 3221 | `InvalidBindingException` | Configuration | a container binding of the wrong type |
| 3230 | `ValidationException` | Validation | input failed where an exception was asked for (it carries the result) |
| 3240 | `UnsupportedInputException` | Validation | the processor received something other than an array |

Messages name fields, rules, parameters, settings and types, never
values. Each named constructor states one rule and sets typed data that a
handler reads instead of the message: `$field`, `$parameter`, `$minimum`,
`$givenType`, `$ruleName`, `$known`, `$setting`, `$serviceId`… (ADR-010).

## Conformance

This revision declares KaririCode Specification 4.11.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md).

The records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.11.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | VAL 3200–3299 |

The ASVS 5.0 requirements, one by one, with the tests behind them:
[SECURITY.md](SECURITY.md#asvs-50). The gates and their limits are in
[CONTRIBUTING.md](CONTRIBUTING.md#quality-gates), the design decisions in
[docs/adr](docs/adr) and the specification in [docs/spec](docs/spec).

## Compatibility

The 49 public types tagged `@api` are covered: within 5.x, a release does not
remove or rename a type, a public method, a public property, a constant or an
enum case, and does not change a signature in a way that breaks a caller
(KaririCode Specification §32.3). The 47 `@internal` types, the built-in rules
that you reach by alias among them, may change in any release. Message texts,
performance and serialized formats are not part of the promise.

## Upgrading

5.0 gives each error code its own exception class
([ADR-011](docs/adr/ADR-011-strict-exception-contract-5.md)). The codes and
`ValidatorException` stay the same.

- `InvalidRuleException` used to cover codes 3201 to 3207 and now means 3203
  only. Catch the class of each code in [Errors](#errors), or catch
  `ValidatorException` and read `errorCode`.
- `ConfigurationException` now means 3220 only; 3221 is
  `InvalidBindingException`.
- The named constructors and the typed properties of the other codes moved to
  the new classes. `InvalidRuleException` keeps only `$field` and `$ruleClass`,
  and `ConfigurationException` only `$setting`. A rule of your own that calls
  `InvalidRuleException::missingParameter()` now calls
  `MissingRuleParameterException::missingParameter()`.
- The factories `invalidDefinition`, `invalidParameter`, `unknownParameter`,
  `noRules` and `invalidSetting` are gone, and every exception constructor is
  private. Use the named constructors listed in
  [SPEC-001 §9](docs/spec/SPEC-001-validation-engine.md).
- `InMemoryRuleRegistry::aliases()` and `ValidationResult::failedFields()`
  return a numeric name as a string: `'7'`, no longer `7`.
- A date with a null byte fails its rule; before, PHP's `ValueError` reached
  the caller.
- Composer now requires `ext-mbstring` and, from 5.1.0 on,
  `kariricode/exception` ^3.0. If your code uses the concrete exceptions of that
  package, read its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30)
  first. An application that still needs 2.x stays on 5.0.0, the last release
  that accepts it.

## Development

The tools come from [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit)
(`kcode`), which installs the versions that `devkit.php` pins and runs them with
the configs at the root of this repository
([ADR-007](docs/adr/ADR-007-toolchain-through-kcode.md)). Install once the
`kcode` release that [ci.yml](.github/workflows/ci.yml) pins by version and
SHA-256, then:

```bash
composer install   # the runtime dependencies
kcode init         # the toolchain pinned in devkit.php, into .kcode/
composer check     # every gate: style, static analysis, complexity, tests, mutation
composer test      # the test suites
composer mutation  # mutation testing
composer security  # Composer audit, the secret scan and the fail-closed tests
composer perf-cachegrind  # the instructions of a validation, where Valgrind is installed (ADR-010)
composer sbom      # CycloneDX SBOM
```

## Documentation

- [SPEC-001: KaririCode\Validator 5.0 — The Engine](docs/spec/SPEC-001-validation-engine.md)
- [SPEC-002: KaririCode\Validator 5.0 — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (11)
- [QD-V4103-COMPLIANCE: kariricode/validator](docs/quality/QD-V4103-COMPLIANCE.md)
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

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
