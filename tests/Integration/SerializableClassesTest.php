<?php

declare(strict_types=1);

use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\Taxonomy as TaxonomyFacade;
use UAMSWeb\Aether\BlueprintLabels\Entries\Collection;
use UAMSWeb\Aether\BlueprintLabels\ServiceProvider;
use UAMSWeb\Aether\BlueprintLabels\Taxonomies\Taxonomy;

/**
 * The add-on's collection and taxonomy subclasses survive the cache when the host
 * restricts which classes the cache may unserialize.
 *
 * The Stache caches every collection and taxonomy, and Laravel's
 * `cache.serializable_classes` option decides which classes a cache read may turn
 * back into objects. A class left off it comes back as `__PHP_Incomplete_Class`.
 *
 * @command  vendor/bin/pest tests/Integration/SerializableClassesTest.php
 */

/**
 * Boot the add-on's provider again against the current configuration.
 *
 * The provider boots once with the application, before a test can change the
 * option, so a second boot is what applies the option the test set.
 */
function bootAddonAgain(): void
{
    (new ServiceProvider(app()))->bootAddon();
}

/**
 * Read an object back the way a cache read does, allowing only the configured classes.
 *
 * @param  object  $object  The object to cache.
 * @return mixed The object a cache read returns.
 */
function readBackThroughCache(object $object): mixed
{
    /** @var array<int, string>|bool $allowed */
    $allowed = config('cache.serializable_classes');

    return unserialize(serialize($object), ['allowed_classes' => $allowed]);
}

it('reads a collection and a taxonomy back as the add-on subclasses when the option is false', function (): void {
    // Restrict the cache the way a host does, then boot the add-on
    config(['cache.serializable_classes' => false]);
    bootAddonAgain();

    // Expect the option to hold the subclasses and a cache read to return them intact
    expect(config('cache.serializable_classes'))->toContain(Collection::class, Taxonomy::class)
        ->and(readBackThroughCache(CollectionFacade::make('pages')))->toBeInstanceOf(Collection::class)
        ->and(readBackThroughCache(TaxonomyFacade::make('topics')))->toBeInstanceOf(Taxonomy::class);
});

it('keeps the classes a host already allows when the option is an allow-list', function (): void {
    // Allow one class of the host's own, then boot the add-on
    config(['cache.serializable_classes' => [ArrayObject::class]]);
    bootAddonAgain();

    // Expect the host's class beside the add-on's two
    expect(config('cache.serializable_classes'))->toBe([
        ArrayObject::class,
        Collection::class,
        Taxonomy::class,
    ]);
});

it('leaves the option alone when it is null or true', function (?bool $option): void {
    // Leave the cache unrestricted, then boot the add-on
    config(['cache.serializable_classes' => $option]);
    bootAddonAgain();

    // Expect the option unchanged
    expect(config('cache.serializable_classes'))->toBe($option);
})->with([
    'null' => [null],
    'true' => [true],
]);
