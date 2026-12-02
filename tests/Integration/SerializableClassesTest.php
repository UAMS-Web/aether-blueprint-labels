<?php

declare(strict_types=1);

use Illuminate\Cache\FileStore;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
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
 * The file cache store copies the option when it is built, so the add-on must
 * register its classes before the store exists: the cases below build a real file
 * store and read its own allow-list, not only the configuration.
 *
 * @command  vendor/bin/pest tests/Integration/SerializableClassesTest.php
 */

/**
 * Build the file cache store from the current configuration, in a directory of its own.
 *
 * The store is rebuilt, so it copies `cache.serializable_classes` as the test left it.
 *
 * @return Repository The freshly built file cache store.
 */
function freshFileCache(): Repository
{
    // Give the store a directory no other test or worker shares
    config(['cache.stores.file.path' => sys_get_temp_dir().'/blueprint-labels-cache-'.uniqid('', true)]);

    // Drop any store built earlier, so the next one reads the option again
    Cache::forgetDriver('file');

    return Cache::store('file');
}

/**
 * Read the allow-list a cache store holds, which is the copy it took when it was built.
 *
 * @param  Repository  $cache  The cache store to read.
 * @return array<int, string>|bool|null The classes the store may unserialize.
 */
function storeAllowList(Repository $cache): array|bool|null
{
    /** @var array<int, string>|bool|null $classes */
    $classes = new ReflectionProperty(FileStore::class, 'serializableClasses')->getValue($cache->getStore());

    return $classes;
}

it('lets a cache store built after register() read the add-on subclasses back', function (): void {
    // Restrict the cache the way a host does, register the add-on, then build the store
    config(['cache.serializable_classes' => false]);
    new ServiceProvider(app())->register();
    $cache = freshFileCache();

    // Cache a collection and a taxonomy, then read them back through the store
    $cache->put('collection', CollectionFacade::make('pages'), 60);
    $cache->put('taxonomy', TaxonomyFacade::make('topics'), 60);

    // Expect the store to hold both classes and to return both objects intact
    expect(storeAllowList($cache))->toContain(Collection::class, Taxonomy::class)
        ->and($cache->get('collection'))->toBeInstanceOf(Collection::class)
        ->and($cache->get('taxonomy'))->toBeInstanceOf(Taxonomy::class);
});

it('does not reach a cache store that was built before the classes were registered', function (): void {
    // Build the store first, as a host does before add-ons boot, then register the add-on
    config(['cache.serializable_classes' => false]);
    $cache = freshFileCache();
    new ServiceProvider(app())->register();

    // Expect the configuration to hold the classes while the store keeps the `false` it was built with
    expect(config('cache.serializable_classes'))->toContain(Collection::class, Taxonomy::class)
        ->and(storeAllowList($cache))->toBeFalse();
});

it('keeps the classes a host already allows when the option is an allow-list', function (): void {
    // Allow one class of the host's own, register the add-on, then build the store
    config(['cache.serializable_classes' => [ArrayObject::class]]);
    new ServiceProvider(app())->register();

    // Expect the host's class beside the add-on's two
    expect(storeAllowList(freshFileCache()))->toBe([
        ArrayObject::class,
        Collection::class,
        Taxonomy::class,
    ]);
});

it('leaves the option alone when it is null or true', function (?bool $option): void {
    // Leave the cache unrestricted, then register the add-on
    config(['cache.serializable_classes' => $option]);
    new ServiceProvider(app())->register();

    // Expect the option unchanged
    expect(config('cache.serializable_classes'))->toBe($option);
})->with([
    'null' => [null],
    'true' => [true],
]);
