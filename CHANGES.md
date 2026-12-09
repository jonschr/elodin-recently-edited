# Changelog

## 1.8.6 - 2026-12-08
- Moved rendered menu and media caches out of database transients into the WordPress object cache, while retaining localStorage and IndexedDB browser caching.
- Added automatic, bounded cleanup of legacy menu and media transient options, including expired payloads and orphaned timeout entries.
- Displayed a plus sign on post-type and All counts when results exceed the per-type menu limit.
- Added debounced, authenticated server search for titles, slugs, and IDs beyond the browser's 500-post per-type index, with edit-permission checks and bounded responses.
- Kept remote search results temporary, canceled obsolete requests, and preserved local search on request failures.
- Removed the redundant server menu rebuild from the cache refresh action.

## 1.8.5 - 2026-11-18
- Hid the menu training switch one minute after opting out, retaining an always-available control on the settings page to re-enable tooltips. The deadline persists across reloads and tabs.
- Added action tooltips for status and post-type selectors and moved the training preference into a styled switch in the menu footer.
- Positioned training tooltips beside the mouse pointer, following its movement and flipping left near the screen edge.
- Added a browser-local toggle to turn off keyboard shortcut training, preserved across visits and synchronized between tabs on the same site. Keyboard shortcuts remain active.
- Added compact dark, mouse-hover tooltips showing each action and its platform-aware keyboard shortcut.

## 1.8.4 - 2026-11-18
- Removed license-key activation, licensing screens and notices, background validation, and licensing restrictions from the admin bar, editing actions, and REST endpoints.
- Preserved authentication, capability checks, nonce validation, and GitHub update checks.
- Added the GPL-2.0 license text; the plugin remains GPL-2.0-or-later.

## 1.8.3 - 2026-09-29
- Switched update checks to static JSON metadata and loaded the checker during AJAX, cron, and WP-CLI requests.

## 1.8.2 - 2026-08-05
- Restored personal review-status colors from current user data after hydrating a cached menu, so colors persist across page refreshes without rebuilding the index.
- Displayed the plugin version beside the Settings link in the Recently Edited dropdown and below the settings page heading.

## 1.8.1 - 2026-07-22
- Changed generic post saves, including REST and AJAX imports, to set one lightweight dirty marker instead of clearing and rebuilding the index after every request.
- Deferred stale-cache invalidation until an administrator next loads a page, while preserving an immediate refresh specifically after successful manual Gutenberg saves.
- Added a cache generation to server-rendered menu keys and deduplicated repeated invalidations across an entire batch of content updates.
- Kept complete post metadata out of menu-index queries and bulk-loaded only the Elementor mode and last-editor keys needed for row rendering; the Meta Inspector still loads complete metadata only after it is opened.
- Prevented large menu indexes from blocking the Meta Inspector by detaching the hidden row subtree while inspecting metadata and rendering inspector rows in one batched DOM insertion.
- Virtualized the Recently Edited result list so large sites keep only the visible rows plus a small overscan buffer in the DOM while preserving search, groups, keyboard navigation, and inline actions.
- Stored oversized browser indexes in IndexedDB when they exceed safe localStorage limits, preventing large sites from re-fetching the full menu on every backend page load.
- Kept the initial-index prompt hidden while an automatic cache load is healthy so administrators do not see a misleading rebuild flash during navigation.
- Kept the browser index site-wide and user-scoped while applying the current post and content-type highlights from each page locally.
- Used the previous browser index immediately after a real cache invalidation while refreshing it quietly in the background.
- Restored a distinct keyboard-selection highlight for starred rows, including when several starred items appear together.

## 1.8.0 - 2026-07-21
- Refreshed the visible Recently Edited menu in place after successful block-editor saves so the saved item immediately moves to its newly sorted position.
- Made menu-cache invalidation load during all WordPress REST and AJAX requests so block-editor, page, and custom post type saves consistently clear and rebuild the index.
- Added a cache generation to server-rendered menu keys and deduplicated repeated invalidations during a single save request.
- Added a read-only Meta Inspector for WordPress content with searchable keys and values, copy controls, structured-value expansion, lazy loading for large values, capability checks, and sensitive-key redaction.
- Condensed ordinary scalar metadata into single-line rows while retaining expanded cards for arrays, objects, multi-values, and long values.
- Added optional per-content-type review tracking stored entirely in user meta, ensuring review changes never alter a post or its modified date.
- Added a compact click-to-cycle review marker with Blank, Unfinished, In progress, Complete, and Needs review defaults.
- Added settings for adding, removing, renaming, and recoloring review states, plus per-content-type controls for clearing the current user's states.
- Reworked the review-state settings into a compact editor with Gutenberg color-picker popovers, visible Add/Remove controls, and disable toggles for protected default states.
- Kept both review tracking and the Meta Inspector disabled by default, with independent opt-in controls.
- Kept review markers visible in both the All and individual content-type views, including after lazy menu hydration.
- Moved Meta Inspector triggers into a dedicated far-right row action so they cannot interfere with title editing.
- Replaced the inspector's icon-font dependency with a theme-proof CSS magnifier to prevent front-end styling artifacts.

## 1.7.0 - 2026-07-21
- Restored native Backspace behavior inside the retained search field, placed the caret at the end when reopening, and added an explicit clear button.
- Changed every post-type view and the combined All view to sort by last modified time, with starred items as the only priority exception.
- Added clearer Starred and Recently edited sections, compact relative edit times, and more accurate Move to Trash language.
- Added a separately cached, lazy-loaded Media grid with filename-first copying, previews, URL copying, editing, and media-specific search.
- Added accessible live announcements for clipboard feedback and refreshed cache schemas for the new menu structure.
- Fixed intermittent left/right content-type navigation caused by incomplete open-state detection and duplicate key handling while search was focused.
- Made all four arrow keys navigate the selected Media item spatially while the Media grid is active.
- Switched Media previews from WordPress's square-cropped thumbnail rendition to the proportional medium rendition.
- Kept Media in content-type navigation mode until Down or a direct click explicitly selects a file; Up from the first grid row returns to content-type navigation.
- Expanded Media to a five-column desktop grid with smaller previews and a viewport-aware height of roughly 80%, while keeping vertical keyboard movement aligned to responsive column counts.

## 1.6.1 - 2026-06-13
- Hardened the Recently Edited search field typography so entered text and placeholder text keep a consistent font size across front-end and backend admin-bar contexts, regardless of theme styles.

## 1.6.0 - 2026-05-13
- Refined the Recently Edited toolbar styling across front-end and backend contexts for more consistent typography, spacing, and selected states.
- Improved the search field with a more polished visual treatment, updated placeholder copy, and platform-aware shortcut guidance.
- Hardened Escape handling so Recently Edited closes immediately and stays closed until intentionally reopened.
- Prevented the lazy “Build Initial Index” shell from flashing during cached or REST menu hydration.
- Preserved Recently Edited view, search, and selection state more reliably while navigating through menu results.
- Kept starred items sorted to the top within each visible context without adding them to unrelated views.
- Added a plain Settings link and Rebuild cache link beside the toolbar search field.
- Added and refined settings for disabling the admin-bar search, controlling visible content types, and documenting keyboard shortcuts.

## 1.5.0 - 2026-05-13
- Added a Settings > Recently Edited page with a default-enabled option to force Gutenberg fullscreen mode off.
- Added a default-enabled setting to hide the WordPress admin-bar search and keep the Recently Edited toolbar item from shifting on the front end.
- Added Settings checkboxes for controlling which post types appear in the Recently Edited menu and search index.
- Excluded internal taxonomy, post type, navigation menu, options page, field group, overlay panel, and legacy pattern records from the Recently Edited content type settings list.
- Changed Recently Edited settings checkboxes to save automatically over AJAX when toggled.
- Added a keyboard shortcuts reference to the Recently Edited settings page.
- Added a Settings link beside the Recently Edited toolbar search field.
- Added a toolbar link to flush and rebuild the Recently Edited cache.
- Stabilized the Recently Edited menu width and scrollbar gutter so switching content types does not visually shift the panel.
- Added scoped right-side spacing compensation so the Recently Edited toolbar item does not shift between pages with and without vertical scrolling.
- Refined the Recently Edited content type switcher styling with clearer selected states and count badges.
- Rebuilt the Recently Edited cache automatically after post saves, deletes, and status transitions, including an immediate background rebuild and browser cache-version bump.
- Fixed cache invalidation to clear both admin and front-end/REST menu cache variants so newly published or edited posts appear promptly.
- Changed stale or missing browser indexes to rebuild automatically on page load instead of requiring the Build Initial Index button.
- Added `Cmd+Shift+E` on Mac and `Ctrl+Shift+E` on Windows/Linux to open Recently Edited, switch to All, and focus the search field.
- Added platform-aware search placeholder text that advertises the open-search shortcut.
- Added keyboard navigation for the open menu, including up/down row movement, wrapping left/right content-type navigation, Enter to open, and Cmd/Ctrl+Enter to edit from search.
- Added `Cmd+Option+E` on Mac and `Ctrl+Alt+E` on Windows/Linux to toggle the current item between front-end view and backend edit screens.
- Preserved keyboard selection when navigating from the Recently Edited menu so reopened menus resume from the previous row, and added Escape to close the menu instantly.

## 1.4.2 - 2026-05-12
- Reworked the admin-bar menu to use an explicit “Build Initial Index” flow with browser-side caching, avoiding repeated index builds across page loads.
- Added a REST-powered menu index that is cached globally on the server and hydrated from local browser storage when available.
- Prevented unrelated REST and AJAX requests from loading the plugin runtime, admin-bar code, assets, AJAX handlers, or update checker.
- Reduced menu payload size by rendering one canonical row set and filtering it client-side by content type.
- Preserved up to 500 items per content type while keeping the All view based on the combined per-type index.
- Improved search responsiveness with an in-memory row index and direct DOM visibility updates.
- Added small-site automatic index preloading only when no browser cache exists and the site has fewer than 100 editable posts.
- Cleared browser-side menu cache after pin, title, slug, status, form status, and post type changes so refreshed menus reflect edits.
- Cleaned up the unloaded dropdown state with a focused index-building panel and explicit styling.

## 1.4.1 - 2026-04-18
- Refined the licensing flow with a hidden admin page, in-place Ajax activation/refresh/deactivation, and a cleaner single-message success state.
- Simplified the licensing page by removing extra product/status metadata, clearing the saved license key on deactivation, and suppressing unrelated admin notices on that screen.
- Updated licensing copy to use generic license-key language in the plugin UI.
- Expanded current-item highlighting so the full row reads as active, not just the title.
- Increased the per-group Recently Edited item cap to 500 and centralized that limit behind a filterable helper.
- Restored uniform `8px` padding on the content-type pill band.

## 1.4.0 - 2026-04-18
- Added Lemon Squeezy licensing with a dedicated WordPress admin page for activating, refreshing, and deactivating site licenses.
- Added a `Licensing` shortcut on the Plugins screen for direct access to the licensing page.
- Added unlicensed admin notices and disabled the plugin's runtime functionality until a valid license is active, while leaving update checks untouched.
- Added periodic background license revalidation for administrators and stored license metadata such as instance, customer, product, and expiry details.
- Added product/store/variant constraint hooks and constants so release builds can verify a license belongs to the intended Lemon Squeezy product.

## 1.3.1 - 2026-04-10
- Combined the former Recently Edited and Related admin-bar dropdowns into a single starred Recently Edited menu.
- Added content-type pills inside the menu, including an All view and per-type lists that switch on click.
- Defaulted the active content-type view to the current screen's post type, while search switches back to All to maximize matches.
- Moved the scrolling region to the post list so search, content-type pills, and column headings stay visible.
- Added compact column headings, scrollbar-aware alignment, a subtle header divider/shadow, and a slimmer custom scrollbar.
- Highlighted the current post anywhere it appears in the menu.
- Aligned content-type pills with the same post types available in the post type switcher.
- Improved menu close timing so accidental pointer movement away from the dropdown is less disruptive.
- Added inline title editing from the title column while keeping direct title text as the view/preview link.
- Added a wider dropdown layout with an editable slug column after the title; direct slug clicks copy the full URL.
- Added Escape handling so cancelling an inline title edit does not close the full dropdown.
- Added Gravity Forms as a supported content type when Gravity Forms is active.
- Added Gravity Forms preview links that open in a new tab, edit links to the form editor, notification settings links, inline form title editing, Active/Inactive status editing, and shortcode copying from the form ID.
- Routed Edit links for Elementor-built posts to the Elementor editor instead of the regular WordPress editor, and open those Elementor links in a new tab.
- Normalized front-end and admin menu queries so public editable content types, including Modern Tribe Events, appear consistently across contexts.

## 1.2.2 - 2026-02-26
- Removed the forced admin-bar behavior in editors by dropping the `show_admin_bar` override and editor fullscreen/distraction-free toggling.
- Added an explicit admin-bar visibility guard before building Recently Edited / Related dropdown menus.
- Changed FSE template defaults to include only singular templates (`page*`, `single*`, `singular*`) in menu lists.
- Excluded non-singular templates from menu lists by default (archives, `404`, `index`, `search`, and similar layout templates).

## 1.2.1 - 2026-02-13
- Added `name` attributes to admin-bar form fields (`search`, `status`, and `post type`) to resolve accessibility/autofill warnings for unnamed form controls.
