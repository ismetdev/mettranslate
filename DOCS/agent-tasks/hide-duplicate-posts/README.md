# Hide duplicate-language posts from front-end loops

## Problem

MetTranslate saves each translation as its own published post. Because both the
Malay original and its English translation are published, the home/blog loop,
archives, search, and feeds showed **both** posts of every pair. Visitors saw the
same article twice, once per language, which is confusing and dilutes the listing.

There was no front-end query filtering at all before this change — nothing hooked
`pre_get_posts`.

## Options considered

1. **Plugin-side `pre_get_posts` filter (chosen).** A filter hides posts carrying
   `_mettranslate_is_translation` from listing queries, behind a General-tab
   toggle (default on). Canonical post shows; the hidden post stays reachable by
   direct URL, the language switch, and hreflang. Theme untouched.
2. **Theme template edits.** Modify `home.php` / `archive.php` loops. Rejected:
   couples the fix to one theme, lost on theme switch, and outside the plugin.
3. **Set the translation post to a private/draft status.** Rejected: breaks the
   direct URL, the language switch, and hreflang, and complicates the review flow.
4. **A separate custom post type or taxonomy for translations.** Rejected: large
   data migration, breaks existing permalinks and the bulk flow.
5. **`post__not_in` built from a meta lookup on every request.** Rejected: an
   extra query per page load and awkward to merge with existing queries; a
   `meta_query` clause does the same work inside the main query.
6. **Exclude by category/tag (e.g. the Malay tag).** Rejected: the Malay tag is
   optional and only used for bulk detection; it does not reliably mark the
   secondary post in the English→Malay direction.

## Chosen approach (Option 1)

- New boolean setting `hide_translations_in_loops`, default `1`, on the General
  tab. Added to defaults and sanitisation in `MetTranslate_Settings`.
- New `pre_get_posts` handler `MetTranslate_Frontend::hide_duplicate_translations()`:
  - Bails on `is_admin()`, non-main queries, and singular views.
  - Applies only to `is_home() || is_front_page() || is_archive() || is_search() || is_feed()`.
  - Respects the master `enabled` setting **and** the new toggle.
  - Adds a `meta_query` clause `key = _mettranslate_is_translation, compare = NOT EXISTS`,
    **merged** with any pre-existing `meta_query` (never overwritten).

`NOT EXISTS` alone is correct because `_mettranslate_is_translation = 1` is written
only on the secondary post in **both** directions:

- English→Malay meta box: the new Malay draft gets the flag.
- Bulk Malay→English: the existing Malay post gets the flag; the new English post
  is canonical.

So the canonical post of each pair (which never carries the key) always survives
the filter, and no data migration is needed.

## Not shipped in the release zip

This tree, now `DOCS/agent-tasks/` (renamed from `docs/` on 2026-08-01), is
excluded from the release build. The GitHub Actions workflow
(`.github/workflows/release.yml`) stages files with a top-level filter that skips
`DOCS` entirely, so `DOCS/agent-tasks/` never reaches `mettranslate.zip`.
