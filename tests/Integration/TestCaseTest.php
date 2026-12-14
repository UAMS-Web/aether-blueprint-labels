<?php

declare(strict_types=1);

use Statamic\Addons\Manifest;
use UAMSWeb\Aether\BlueprintLabels\Tests\TestCase;

/**
 * What the Integration suite's base class does to keep parallel workers apart.
 *
 * @command  vendor/bin/pest tests/Integration/TestCaseTest.php
 */
it('names an add-on manifest per parallel worker', function (): void {
    expect(TestCase::addonsCachePath('2'))->toBe('bootstrap/cache/test_2_addons.php')
        ->and(TestCase::addonsCachePath(3))->toBe('bootstrap/cache/test_3_addons.php')
        ->and(TestCase::addonsCachePath(null))->toBeNull();
});

it("boots Statamic on the worker's own add-on manifest", function (): void {
    // Stand in as a parallel worker, so a serial run can fail here too
    $token = $_SERVER['TEST_TOKEN'] ?? null;
    $_SERVER['TEST_TOKEN'] = 'manifest';

    try {
        // Boot again from a clean variable, as the first test in a worker does
        unset($_SERVER['STATAMIC_ADDONS_CACHE']);
        $this->refreshApplication();

        expect(app(Manifest::class)->manifestPath)
            ->toBe(app()->basePath('bootstrap/cache/test_manifest_addons.php'));
    } finally {
        // Put the worker's token back, and drop the stand-in's manifest path
        unset($_SERVER['TEST_TOKEN'], $_SERVER['STATAMIC_ADDONS_CACHE']);

        if ($token !== null) {
            $_SERVER['TEST_TOKEN'] = $token;
        }
    }
});
