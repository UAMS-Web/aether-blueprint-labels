<?php

declare(strict_types=1);

use UAMSWeb\Aether\BlueprintLabels\Labels\CreateLabel;

/**
 * The add-on ships no debugging or process-ending call.
 *
 * An `arch()` rule reads direct references only: a function name built in a
 * string, or reached through a callable, is not seen. The control must pass,
 * showing the matcher sees a plain function call, so the rule cannot pass
 * unnoticed because it matches nothing (a misspelled namespace, a moved class).
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('the add-on calls no debugging or process-ending function')
    ->expect('UAMSWeb\Aether\BlueprintLabels')
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit', 'eval']);

// Control for the rule above: the matcher sees a plain function call where one is made
arch('the function check sees a function call where one is made')
    ->expect(CreateLabel::class)
    ->toUse('is_string');
