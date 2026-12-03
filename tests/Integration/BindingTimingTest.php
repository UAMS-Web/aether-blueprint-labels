<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Statamic\Contracts\Entries\Collection as CollectionContract;
use Statamic\Contracts\Taxonomies\Taxonomy as TaxonomyContract;
use UAMSWeb\Aether\BlueprintLabels\Entries\Collection;
use UAMSWeb\Aether\BlueprintLabels\ServiceProvider;
use UAMSWeb\Aether\BlueprintLabels\Taxonomies\Taxonomy;

/**
 * The add-on's bindings exist before any provider boots, so a host that reads a
 * collection while its routes load still gets the add-on's subclass.
 *
 * Statamic runs an add-on's `bootAddon()` only after every provider has booted. A
 * route file that reads a collection runs earlier, builds the collections store
 * with Statamic's own class, and the Stache caches that store, so a binding made
 * in `bootAddon()` never reaches it. The cases below use an application of their
 * own, because the shared test application has already booted by the time a test
 * runs, and boot it without Statamic's booted callbacks, which never run there.
 *
 * @command  vendor/bin/pest tests/Integration/BindingTimingTest.php
 */

/**
 * Build an application that has registered the add-on's provider and booted no provider.
 *
 * Booting it fires the callbacks queued to run before providers boot, and leaves
 * out the callbacks Statamic queues to run after them.
 *
 * @return Application The booted application.
 */
function applicationWithAddonRegistered(): Application
{
    // Give the application the configuration the provider's registration reads
    $app = new Application(sys_get_temp_dir());
    $app->instance('config', new Repository(['cache' => ['serializable_classes' => null]]));

    // Register the provider alone, then run the callbacks that precede provider boot
    new ServiceProvider($app)->register();
    $app->boot();

    return $app;
}

it('binds the collection contract to the add-on subclass before providers boot', function (): void {
    // Expect the contract to resolve to the add-on's class without Statamic having booted
    expect(applicationWithAddonRegistered()->make(CollectionContract::class))->toBeInstanceOf(Collection::class);
});

it('binds the taxonomy contract to the add-on subclass before providers boot', function (): void {
    // Expect the contract to resolve to the add-on's class without Statamic having booted
    expect(applicationWithAddonRegistered()->make(TaxonomyContract::class))->toBeInstanceOf(Taxonomy::class);
});

it('overrides a binding Statamic made earlier in register()', function (): void {
    // Bind Statamic's own collection class first, as its provider does while registering
    $app = new Application(sys_get_temp_dir());
    $app->instance('config', new Repository(['cache' => ['serializable_classes' => null]]));
    $app->bind(CollectionContract::class, Statamic\Entries\Collection::class);

    // Register the add-on after it and run the callbacks that precede provider boot
    new ServiceProvider($app)->register();
    $app->boot();

    // Expect the add-on's class to win
    expect($app->make(CollectionContract::class))->toBeInstanceOf(Collection::class);
});
