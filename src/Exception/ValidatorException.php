<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: ValidatorException ────────────────────────────────────
// Marks every exception kariricode/validator throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration or Validation) through its kariricode/exception base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\ValidatorException;
 * use KaririCode\Validator\Exception\UnknownRuleAliasException;
 * use KaririCode\Validator\Exception\ValidatorCode;
 *
 * try {
 *     throw UnknownRuleAliasException::unknownAlias('emial');
 * } catch (ValidatorException $failure) {
 *     assert($failure->errorCode === ValidatorCode::UnknownRuleAlias);
 * }
 * ```
 *
 * References: ADR-004.
 *
 * @api
 */
interface ValidatorException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
