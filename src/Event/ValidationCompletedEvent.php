<?php

declare(strict_types=1);

namespace KaririCode\Validator\Event;

use KaririCode\Validator\Core\Result\ValidationResult;

// ── Event: ValidationCompletedEvent ──────────────────────────────────
// Reports a finished validation and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a validation and its duration in
 * milliseconds, measured with the monotonic clock. The result holds
 * messages, not values.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Event\ValidationCompletedEvent;
 * use KaririCode\Validator\Core\ValidatorEngine;
 *
 * $completed = null;
 * $engine = new ValidatorEngine(observer: static function (object $event) use (&$completed): void {
 *     if ($event instanceof ValidationCompletedEvent) {
 *         $completed = $event;
 *     }
 * });
 * $engine->validate(['email' => 'invalid'], ['email' => ['email']]);
 * assert($completed instanceof ValidationCompletedEvent);
 * assert(!$completed->result->isValid());
 * assert($completed->durationMs >= 0);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class ValidationCompletedEvent
{
    public function __construct(
        public ValidationResult $result,
        public float $durationMs,
    ) {}
}
