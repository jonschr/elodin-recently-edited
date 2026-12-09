# Recently Edited Quick Links

WordPress plugin that adds recently edited content to the admin bar, with pinning,
review states, content status controls, and metadata inspection.

Free and open source under GPL-2.0-or-later. No purchase, license key, or
activation is required. See [LICENSE](LICENSE). The bundled update checker
retains its own license.

## Development workspace

This folder is the development checkout of
<https://github.com/jonschr/elodin-recently-edited>, on `master` tracking
`origin/master`. Setup started from `38387ee` (version 1.8.3).

The dedicated Cove test site is <https://recently-edited-main-dev.localhost:8453>.
Its WordPress root is
`/Users/jonschroeder/Cove/Sites/recently-edited-main-dev.localhost/public`.
The site's `wp-content/plugins/elodin-recently-edited` symlinks to this folder,
and the plugin is active. Edits here run directly on that site; no build or copy
step is required. Other Cove sites retain their own plugin copies.

For a fresh administrator login link, run:

```sh
cove login recently-edited-main-dev
```

The site was created with WordPress 7.1.5. PHP CLI during setup was 8.5.8.
Existing WP-CLI and bundled update-checker code emits PHP deprecation notices;
plugin activation and the updater smoke test still pass.

## Code map

- `elodin-recently-edited.php`: plugin bootstrap, request gating, and hooks.
- `lib/admin-bar.php`: menu rendering and content queries.
- `lib/ajax.php`: editing actions and endpoints.
- `lib/cache.php`: menu cache invalidation.
- `lib/settings.php`: settings and review-state configuration.
- `lib/assets.php`, `assets/`: asset loading, JavaScript, and CSS.
- `vendor/plugin-update-checker/`, `update.json`: bundled updater and release metadata.
- `tests/updater-smoke.php`: updater bootstrap check under simulated update AJAX.
- `tests/open-source-smoke.php`: operation without a license and access-control checks.
- `CHANGES.md`: existing change history.

## Checks

Run these from this folder. The smoke test requires the active plugin on the
dedicated Cove site:

```sh
php -l elodin-recently-edited.php
node --test tests/shortcut-training.test.js
for file in lib/*.php tests/*.php; do php -l "$file" || break; done
wp --path="$(cove path recently-edited-main-dev)" \
  --require=tests/updater-smoke.php eval-file tests/updater-smoke.php
wp --path="$(cove path recently-edited-main-dev)" eval-file tests/open-source-smoke.php
```

Run the open-source smoke test on a disposable development site. It temporarily
changes the saved license option and creates a draft and subscriber, then restores
the option and deletes its fixtures. Existing license data on upgraded sites is
ignored; no licensing-server requests or automatic remote deactivations are made.

For UI changes, also exercise the affected admin-bar or settings flow in the
test site while logged in. The smoke test does not cover those interactions.
There is no project-level Composer or npm build configuration.

## Keyboard shortcut training

The menu includes “Turn off keyboard shortcut training.” This hides training
hover tooltips and shortcut hints in the search field while leaving keyboard
shortcuts active. The menu switch disappears after training has been off for one minute. The
plugin settings page can always re-enable tooltips. The one-minute deadline
persists across reloads; existing opt-outs from earlier versions are treated as
already past that deadline. The choice is saved in this browser for the current site and
synchronized between its open tabs. Browser storage is isolated by origin, so
unrelated websites and different browser profiles keep separate preferences.
If browser storage is blocked, the toggle still works for the current page.

## Cache storage

Menus use the existing per-user browser cache: localStorage for small indexes
and IndexedDB for larger ones. Media uses its separate browser cache. Server
payloads use the WordPress object cache (shared across requests with a persistent
backend such as Redis/Memcached, otherwise held only for the current request).
The plugin no longer saves menu or media payloads as database transients.
Without persistent object caching, a new browser or invalidated browser cache
must build its index once through the authenticated REST endpoint.

On administrator visits, the plugin removes up to 10 legacy cache options per
request, including timeout entries and orphaned or expired generations. It uses
WordPress option deletion APIs and also cleans database entries left behind when
external object caching was enabled. Cleanup continues across visits until no
matching entries remain, then a tiny non-autoloaded storage-version marker
retires it. The existing generation and dirty markers still handle invalidation.

To check cleanup, invalidation, and REST cache storage using this checkout even
when the development site's plugin symlink points elsewhere:

```sh
wp --path="$(cove path recently-edited-main-dev)" \
  --skip-plugins=elodin-recently-edited eval-file tests/cache-storage-smoke.php
```

This check creates and removes temporary cache options, cleans legacy plugin
cache entries, and restores the prior generation and migration markers. It does
not create posts or users.

## Searching older content

Typing at least two characters filters the browser index immediately and, after
300 ms without typing, searches the server for titles, slugs, and IDs beyond the
500-row per-type index. Search respects the active post-type tab, enabled content
types, menu statuses, and each post's edit permission. Media and Forms retain
their separate local searches. Server requests return at most 50 matching rows,
with a prompt to refine broad searches when more matches exist. No total-count
query or post-content search is performed.

Extra rows live only in the current search; they are removed when the query or
tab changes and never saved into the browser index or database options. Old
requests are canceled and late responses ignored. A failed request leaves the
instant local results usable and shows that older content could not be searched.

```sh
node --test tests/server-search.test.js
wp --path="$(cove path recently-edited-main-dev)" \
  --skip-plugins=elodin-recently-edited eval-file tests/server-search-smoke.php
```

The PHP search smoke test creates and removes temporary draft posts and a
subscriber on the development site. It checks a post outside the initial index,
title/slug/ID matching, literal wildcard characters, post-type restrictions,
input validation, result limits, permissions, and absence of cache-option writes.
