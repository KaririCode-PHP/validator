<?php

declare(strict_types=1);

/*
 * The workload of the lane validator-validate, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application validates the input of
 * the requests it serves. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass validates the README's
 * input 1,000 times with its rule map: an e-mail address and a password that
 * fail, an alphanumeric CNPJ that passes and a null nickname. It reads every
 * result (E-094), and a run whose count of messages differs from the
 * expected one fails (ADR-010).
 */

use KaririCode\Validator\Core\ValidatorEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// validator, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_VALIDATIONS = 1_000;

$engine = new ValidatorEngine();
$map = [
    'email' => ['required', 'email'],
    'password' => ['required', ['length', ['min' => 12]]],
    'cnpj' => ['required', 'cnpj'],
    'nickname' => ['nullable', ['length', ['max' => 20]]],
];
$input = ['email' => 'ana@example', 'password' => 'secret', 'cnpj' => '12.ABC.345/01DE-35', 'nickname' => null];

$passes = (int) ($argv[1] ?? 1);
$messages = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_VALIDATIONS; ++$i) {
        $result = $engine->validate($input, $map);
        $messages += $result->isValid() ? 0 : count($result->messages(), COUNT_RECURSIVE) - count($result->messages());
    }
}

if ($messages !== $passes * LANE_VALIDATIONS * 2) {
    fwrite(STDERR, sprintf("The lane read %d of %d messages.\n", $messages, $passes * LANE_VALIDATIONS * 2));
    exit(1);
}
