# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-11-24: Started from the add-on template as `uams-web/aether-blueprint-labels` (repository setup)

**Decision.** This repository started from `UAMS-Web/statamic-addon-template` and is the package `uams-web/aether-blueprint-labels`, namespace `UAMSWeb\Aether\BlueprintLabels`. It has no settings, so the template's placeholder config file and its test were deleted rather than renamed. It carries no `LICENSE`, and `composer.json` has no `license` field.

**Why.** The add-on holds two per-blueprint create labels that `UAMS-Web/patches-statamic-cms` keeps as patches, and the rename lands once so the two feature pull requests do not collide on it. The shared rules and skills reach the repository by onboarding it to the sync in `UAMS-Web/uams-claude-skills` rather than by a copied snapshot that goes stale. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** Keeping a renamed, empty config file: it would publish a file with no setting in it and need a test that pins nothing. Snapshotting the synced files into the repository: every add-on would begin with a stale copy that conflicts with its first sync pull request. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/aether-blueprint-labels#1` and `UAMS-Web/uams-statamic#261`.

---

## 2026-11-24: Licensed under MIT, as the other Aether add-ons are (licensing)

**Decision.** The add-on carries the MIT license, held by the University of Arkansas for Medical Sciences, as `LICENSE` at the root and `"license": "MIT"` in `composer.json`. The text is identical to `UAMS-Web/aether-people`'s. This supersedes the earlier entry's note that the license waits on `UAMS-Web/uams-statamic#261`.

**Why.** The repository is public, and GitHub reports no license for one without a license file. `UAMS-Web/aether-people` and `UAMS-Web/aether-redirects` already ship the MIT license under the same holder.

**Rejected.** Waiting for the general decision from UAMS legal: the sibling add-ons already ship MIT, and a public repository with no license grants no rights to its users.

**Companion.** `UAMS-Web/aether-blueprint-labels#4`.

---

## 2026-11-24: Bind a collection subclass to change the create-entry label (create labels)

**Decision.** The service provider rebinds `Statamic\Contracts\Entries\Collection` to `UAMSWeb\Aether\BlueprintLabels\Entries\Collection`, a subclass that overrides `createLabel()`. The lookup lives in `Labels\CreateLabel`, which the taxonomy label reuses. The rebinding runs in `bootAddon()`, after Statamic has registered its own binding.

**Why.** `createLabel()` is a plain method on a core class with no hook, filter or event. Statamic builds every collection through `app(Collection::class)` (`CollectionRepository::make()`), so a rebound subclass changes the result everywhere the Control Panel reads it, with no edit to `statamic/cms`. Measured against `statamic/cms` v6.43.1: with the binding, `Collection::make('pages')` is the add-on's class and returns the per-blueprint label; with it commented out, two tests fail (the class and the per-blueprint label).

**Rejected.** A core patch: the point of the add-on is to avoid one. Decorating the `translator` service so a key lookup reads the blueprint: it changes every `__()` call in the request, matches keys by pattern, and cannot tell a create label from another message. A macro: `Collection` does not use `Macroable` for `createLabel()`, and a macro cannot replace an existing method. Costs of the choice: an application or another add-on that rebinds the same contract replaces this one, and the subclass must follow `Statamic\Entries\Collection` through upgrades; both are covered by the Integration test that asserts the built class, run on the lowest and highest supported `statamic/cms` by the compatibility jobs.

**Companion.** `UAMS-Web/aether-blueprint-labels#2`.

---

## 2026-11-24: Bind a taxonomy subclass for the create-term label, as for collections (create labels)

**Decision.** The service provider also rebinds `Statamic\Contracts\Taxonomies\Taxonomy` to `UAMSWeb\Aether\BlueprintLabels\Taxonomies\Taxonomy`, a subclass that overrides `createLabel()` through the shared `Labels\CreateLabel`, in `bootAddon()` beside the collection binding.

**Why.** `Taxonomy::createLabel()` has the same shape as `Collection::createLabel()` (a plain method on a core class, no hook), and `TaxonomyRepository::make()` builds every taxonomy through `app(Taxonomy::class)`, so the mechanism recorded for the collection label applies unchanged. Measured against `statamic/cms` v6.43.1: with the taxonomy binding commented out, two tests fail (the built class and the per-blueprint label); restored, all pass.

**Rejected.** The alternatives rejected for the collection label, for the same reasons. One shared subclass for both: collections and taxonomies share no base class, so each needs its own.

**Companion.** `UAMS-Web/aether-blueprint-labels#3`.

---

## 2026-12-02: Bind the contracts and register the cache classes from `register()`, not `bootAddon()` (host compatibility)

**Decision.** The service provider registers its collection and taxonomy subclasses as cache-serializable classes from `register()`, and binds both contracts from an `app->booting()` callback queued in `register()`. It no longer overrides `bootAddon()`. This supersedes where the two entries above place the binding.

**Why.** Statamic runs `bootAddon()` from a `Statamic::booted()` callback, after every provider has booted. Two host behaviors land before it. The file cache store copies `cache.serializable_classes` when it is built, so a class registered later never reaches it (`UAMS-Web/aether-blueprint-labels#62` and `#65`, a host with the option set to `false`). A host's routes can read a collection while they load, which builds and caches the collections store with Statamic's own class before the binding exists (`UAMS-Web/aether-blueprint-labels#68`). A `booting` callback runs after every provider's `register()`, so the binding still overrides Statamic's own, and before any provider boots.

**Rejected.** Binding directly in `register()`: Statamic binds its own collection in `AppServiceProvider::register()`, and add-on and application provider order is not a guarantee, so a direct binding can be overridden. Keeping `bootAddon()` and clearing the Stache afterward: it rebuilds the store on every boot and leaves a window in which a collection is read as Statamic's class.

**Companion.** `UAMS-Web/aether-blueprint-labels#68`.

---

## 2026-12-14: Raise the `statamic/cms` floor to `^6.43.2` (dependencies)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`. The repository owner decided it for every repository.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is on the 6.43 line or later, so the older releases that `^6.35` allowed were not tested.

**Rejected.** Keeping `^6.35`: it promises releases nothing tests.

**Companion.** `UAMS-Web/aether-blueprint-labels#116`.
