# ADR-009: Rules Declare the Parameter Names They Read; the Engine Refuses Any Other

## Status

Accepted — V3.1.0

## Date

2026-12-07

## Context

ADR-001 and ADR-004 make a rule written down wrongly throw: a misspelled
alias, a malformed definition, a parameter of the wrong type, a missing
required one. Parameter *names* were left out. Rules read their
parameters by name through the context's typed readers, and nothing
looked at the names a rule never asked for, so the rule ran without the
constraint the application wrote (issue #6):

- `['length', ['minimum' => 12, 'max' => 64]]` accepted "ab": the lower
  bound was gone.
- `['url', ['scheme' => ['ftp']]]` rejected an ftp URL: the allowed
  scheme was gone.

A check that silently passes is a security defect (QD-V433-COMPLIANCE).
The engine cannot tell which names a rule reads: they are string
literals inside `validate()` and `violation()`, so the list has to come
from the rule.

### Prior Art

- Symfony OptionsResolver: options are declared up front, and an
  undefined one throws, listing the defined ones.
- kariricode/sanitizer ADR-009 and kariricode/transformer ADR-009: the
  same decision for sanitization and transformation rules.

## Decision

1. A new contract, `DeclaresParameters`, has one method,
   `parameterNames(): list<string>`: every name the rule reads in
   `validate()` and `violation()`, an empty list when it reads none.
2. The 52 rules registered by alias implement it. A unit test runs each
   one on a recording context and requires the names it asks for to
   equal the names it declares, so the list cannot drift from the code.
3. While it resolves a field's definitions, before it reads the field,
   the engine checks each parameter name against the list of a rule that
   implements `DeclaresParameters`. Any other name throws
   `InvalidRuleException::unknownParameter()` (VAL_3207, Configuration
   family), naming the rule, the field, the parameter and the names the
   rule takes. `ValidationRule` has no name, so the message names the
   rule by the alias the definition used, or by its class when the
   definition holds an instance. `#[Validate]` attributes reach the
   engine as rule maps and are checked the same way.
4. The five rules built in code (`CallbackRule`, `CompositeRule`,
   `ConditionalRule`, `AtLeastOneOfRule`, `EachRule`) do not implement
   it: they hand their parameters to a callback or to the rules they
   wrap, so the names they take depend on what they hold. They and any
   custom rule without the interface receive their parameters
   unchecked, as in 3.0.0. `ValidationRule` does not change.
5. VAL_3207 extends ADR-004's table: `InvalidRuleException` covers
   3201–3207.

## Consequences

### Positive

- `[VAL_3207] The rule "length" on field "password" has no parameter
  "minimum"; it takes "min", "max".` replaces a constraint that silently
  disappeared.
- Custom rules keep working unchanged and opt in with one method.

### Negative

- A rule map that gave a built-in rule a parameter it does not read,
  which 3.0.0 ignored, now throws. That map never checked what it said;
  the exception shows where.
- Parameters also fill message placeholders (ADR-005). A name a rule
  does not read can no longer reach a built-in rule only to fill a
  custom message; messages use the rule's own parameters and `field`,
  as ADR-005 describes.
- Composite and custom rules without the interface stay unchecked.
- A custom rule's author keeps `parameterNames()` in step with the code;
  only the aliased rules have a test that enforces it.

## Alternatives Considered

- **Add `parameterNames()` to `ValidationRule`:** checks every rule,
  and breaks every custom rule; a major release for one method.
- **Record the names a rule reads while it runs, then refuse the
  rest:** needs no declaration, but `violation()` runs only when a value
  fails, and a rule may read a name on one branch only, so a typo would
  wait for the input that takes that path.
- **Declare the names in an attribute on the rule class:** reading it
  takes reflection on every resolution, or a cache in static state,
  which the conformance suite forbids (`noTypeKeepsMutableStaticState`).

## References

- Issue KaririCode-PHP/validator#6.
- ADR-001 (definitions, typed parameters); ADR-004 (codes); ADR-005
  (placeholders).
- SPEC-001 §3, §5, §9; SPEC-002.
- kariricode/sanitizer ADR-009; kariricode/transformer ADR-009.
