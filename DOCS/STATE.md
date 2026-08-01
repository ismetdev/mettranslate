# STATE

Where the project stands today. Update when the shipped version, the open work, or
the environment changes.

Last updated: 2026-08-01

## At a glance

| | |
|---|---|
| Shipped version | **0.9.1** |
| Repository | https://github.com/ismetdev/mettranslate (public) |
| Branch | `main` |
| Tags | `v0.5.0`, `v0.5.1`, `v0.7.0`, `v0.7.1`, `v0.7.2`, `v0.8.0`, `v0.9.0`, `v0.9.1` |
| Type | WordPress plugin |
| Requires | WordPress 6.0+ (tested to 6.7), PHP 7.4+ |
| Text domain | `mettranslate` |
| License | GPL-2.0-or-later, see [LICENSE](../LICENSE) |

Note: there is no `v0.6.0` tag. Version 0.6.0 (bulk translation) was built and
verified but never tagged on its own, so it shipped inside `v0.7.0`. Versions
0.1.0 to 0.4.0 were also never tagged. The changelog in
[readme.txt](../readme.txt) is the full version record, the tag list is not.

## What the plugin does

Translates WordPress posts between English and Bahasa Melayu Malaysia using an AI
engine you choose. Each translation is a separate post with its own URL, paired to
the original through post meta and joined with reciprocal `hreflang` tags, so each
language version can rank on its own in search.

Two translation directions, two entry points:

| Direction | Entry point | Result |
|---|---|---|
| English to Malay | Editor meta box on a post | New Malay **draft**, flagged as the translation |
| Malay to English | Bulk Translation admin page | New English **published** post, canonical. The existing Malay post is flagged as the translation |

In both directions the *secondary* post carries
`_mettranslate_is_translation = 1`. That single meta key is what the front-end
duplicate filter, the language switch, and the review list all key on.

## Layout

WordPress pins three files at the plugin root. They must not move or be renamed:
[mettranslate.php](../mettranslate.php) (carries the plugin header, and its path
is stored in the `active_plugins` option and used by the update checker),
[uninstall.php](../uninstall.php), and [readme.txt](../readme.txt).

```
mettranslate.php        bootstrap: constants, update checker, lifecycle hooks
uninstall.php           removes settings and link meta, keeps posts and images
readme.txt              WordPress-format readme and changelog
README.md               GitHub-facing readme, carries a version badge
LICENSE                 GPL-2.0-or-later, full text
includes/core/          loader, activator, deactivator, settings registry
includes/admin/         admin pages, editor meta box, bulk runner,
                        review list table, post-copy trait
includes/admin/views/   view partials for every settings tab and admin screen
includes/api/           engine dispatcher, one adapter per provider, shared HTTP
includes/frontend/      hreflang, language switch, duplicate-listing filter
assets/css/, assets/js/ admin and front-end assets, enqueued from METTRANSLATE_URL
assets/flags/           gb.svg, my.svg used by the switch
languages/              text-domain directory, no .pot yet
libs/plugin-update-checker/  third party, YahnisElsts PUC v5.7, do not edit
DOCS/                   this documentation, not shipped in the release zip
phpcs.xml.dist, composer.json, .editorconfig  coding-standards tooling, not shipped
.github/workflows/      release.yml
```

`MetTranslate_Settings` moved from `includes/admin/` to `includes/core/` in 0.9.1.
It is not admin-only: the front-end class and the activator both depend on it.

Every directory carries an `index.php` silence file. That is deliberate, keep it.

## Surfaces

| Surface | File | Status |
|---|---|---|
| Bootstrap and constants | [mettranslate.php](../mettranslate.php) | Shipped 0.1.0 |
| Loader and wiring | [includes/core/class-mettranslate-loader.php](../includes/core/class-mettranslate-loader.php) | Admin/front-end split, shipped 0.1.0 |
| Settings registry and meta-key constants | [includes/core/class-mettranslate-settings.php](../includes/core/class-mettranslate-settings.php) | `hide_translations_in_loops` added 0.9.0. Moved from `includes/admin/` in 0.9.1 |
| Settings page, tabs, import/export, test connection | [includes/admin/class-mettranslate-admin.php](../includes/admin/class-mettranslate-admin.php) | Export key masking fixed 0.8.0 |
| Settings tab views | [includes/admin/views/](../includes/admin/views/) | `tab-api.php` covers all engines since 0.7.0 |
| Editor meta box, English to Malay | [includes/admin/class-mettranslate-metabox.php](../includes/admin/class-mettranslate-metabox.php) | Shipped 0.3.0, progress bar added 0.6.0 |
| Bulk translation, Malay to English | [includes/admin/class-mettranslate-bulk.php](../includes/admin/class-mettranslate-bulk.php) | Shipped 0.6.0, chunk mutex added 0.8.0 |
| Review list table | [includes/admin/class-mettranslate-review-list.php](../includes/admin/class-mettranslate-review-list.php) | Shipped 0.6.0, Delete and unpair added 0.7.0 |
| Engine dispatcher | [includes/api/class-mettranslate-engine.php](../includes/api/class-mettranslate-engine.php) | Shipped 0.7.0 |
| Gemini, Claude, Groq, Mock adapters | [includes/api/](../includes/api/) | Gemini 0.2.0, the rest 0.7.0 |
| Shared HTTP transport, retry and backoff | [includes/api/class-mettranslate-http.php](../includes/api/class-mettranslate-http.php) | Shipped 0.8.0 |
| hreflang tags | [includes/frontend/class-mettranslate-frontend.php](../includes/frontend/class-mettranslate-frontend.php) | Shipped 0.4.0 |
| Floating language switch, `[mettranslate_switcher]` | same file | Shipped 0.4.0 |
| Duplicate-listing filter (`pre_get_posts`) | same file, `hide_duplicate_translations()` | Shipped 0.9.0 |
| Self-update | [mettranslate.php](../mettranslate.php), [.github/workflows/release.yml](../.github/workflows/release.yml) | Public repo, no token |

## Scope boundary

Two things are most likely to break by accident.

**1. The `pre_get_posts` filter.**
`MetTranslate_Frontend::hide_duplicate_translations()` runs on every front-end
request. It bails on the admin, on secondary queries, and on singular views, and
acts only on the home page, archives, search, and feeds. It merges its meta clause
into any existing `meta_query` and never overwrites one. Widen its conditions and
it starts hiding posts from other plugins' queries, or hides a post from its own
single view. See [DECISIONS.md](DECISIONS.md#d10).

**2. The `_mettranslate_is_translation` meta key.**
One key drives the duplicate filter, the language switch direction, and the review
list. It is written on the *secondary* post in both directions: on the new Malay
draft in the editor flow, on the existing Malay post in the bulk flow. Writing it
on the wrong side of a pair hides the canonical post instead of the duplicate.
Always use the `MetTranslate_Settings::META_*` constants, never a string literal.

The plugin does not touch the theme. The archive and single-post designs come from
`met-hello-elementor-child`, not from here. MetTranslate adds no template files and
no CPTs. Its only front-end output is the `hreflang` tags, the switch markup, and
the query filter above.

## Environment

- Local dev site: `github-test` (Local by Flywheel), at `https://github-test.local`.
  HTTP fails, use HTTPS. This repo working copy is the live plugin folder of that
  site.
- Staging: `https://v2.iiumholdings.com.my`. This is where the duplicate-listing
  problem was first seen, on 2026-07-14.
- PHP CLI is not on PATH. It is bundled by Local at
  `C:\Users\IIUM Holdings\AppData\Roaming\Local\lightning-services\php-*\bin\win64\php.exe`.
  Currently PHP 8.2.29. The version folder changes when Local updates, so
  rediscover it if a pinned path breaks.
- `gh` CLI is not on PATH. It is at
  `C:\Users\IIUM Holdings\AppData\Local\Microsoft\WinGet\Packages\GitHub.cli*\bin\gh.exe`,
  authenticated as `ismetdev`.
- Two machines, and Claude Code transcripts do not sync between them. Git author
  names identify which machine did what:
  - **Ismet Home**: 0.1.0 through 0.5.1, and 0.7.2.
  - **Ismet Office**: 0.6.0, 0.7.0, 0.7.1, 0.8.0, 0.9.0, and this documentation.
  Run `git pull --ff-only origin main` before editing on either machine. Editing
  from a stale copy once caused a branch and tag divergence during the 0.8.0
  release.

## Related projects

Same site, separate repos, separate release cycles.

- **met-hello-elementor-child**, `wp-content/themes/met-hello-elementor-child`.
  Owns the design of native posts and their archives. This DOCS set and
  `CLAUDE.md` follow that repo's pattern.
- **MetCPT**, `wp-content/plugins/metcpt`, formerly named "Haraka". Events, tenders
  and careers as custom post types. Same release pattern: Plugin Update Checker
  plus a tag-triggered GitHub Action. MetTranslate's original build plan set a
  standing requirement that it must not interfere with the core editor, Hello
  Elementor, the child theme, or MetCPT features.

## Open items

1. **No `.pot` file.** The `mettranslate` text domain is declared and strings are
   wrapped in translation functions, but `languages/` holds only its `index.php`
   silence file. Nothing can actually be translated yet.
2. **Free-tier quota is the practical limit on bulk runs.** `CHUNK_SIZE` is 3.
   Gemini free tier allows 5 requests per minute, so a large backlog stops part
   way. The run resumes cleanly on the next click, and the
   `mettranslate_bulk_chunk_size` filter drops the chunk to 1 when needed. Not a
   bug, but the reason staging verification took two days in July 2026.
3. **The version is declared in three places**, not two: the `Version:` header and
   `METTRANSLATE_VERSION` in [mettranslate.php](../mettranslate.php), plus the
   badge at the top of [README.md](../README.md). `readme.txt` carries a fourth,
   `Stable tag:`. All four must match.
4. **`DOCS/agent-tasks/hide-duplicate-posts/README.md`** is a one-off brief written
   for another agent in July 2026. The work it describes shipped in 0.9.0. Kept as
   history, not as live documentation.

Closed in 0.9.1 (2026-08-01): documentation rebuilt (this file, DECISIONS.md,
PROJECT_LOG.md, WRITING_RULES.md, CLAUDE.md); `docs/` renamed to `DOCS/` to match
the sibling repos; `MetTranslate_Settings` moved to `includes/core/`; a release zip
bug fixed where `DOCS/` would have shipped inside the plugin (the old exclude list
in `release.yml` named the lowercase `docs`, which no longer matched after the
rename, and the Linux build runner is case-sensitive); added `phpcs.xml.dist`,
`composer.json`, `.editorconfig`, `.gitattributes`; stale `docs/` links fixed in
`README.md` and the agent-task brief. See
[DECISIONS.md](DECISIONS.md#d13) and [PROJECT_LOG.md](PROJECT_LOG.md).

## How to cut the next release

1. Bump the version in [mettranslate.php](../mettranslate.php) in two places, the
   `Version:` header and the `METTRANSLATE_VERSION` constant. They must match each
   other and the tag.
2. Bump `Stable tag:` in [readme.txt](../readme.txt), add a `= X.Y.Z =` changelog
   block and an upgrade notice, and update the version badge in
   [README.md](../README.md).
3. Lint every changed PHP file with `php -l`, using the Local PHP path above.
4. Commit, `git fetch`, confirm no divergence, push `main` **first**.
5. `git tag -a vX.Y.Z -m "MetTranslate WP X.Y.Z"` then `git push origin vX.Y.Z`.
   Only the tag ships anything.
6. `release.yml` builds `mettranslate.zip` on Linux inside a folder named exactly
   `mettranslate`, checks the main file and the update library are present and that
   no development file leaked, then publishes the Release with the zip attached.
7. Never build the zip with PowerShell `Compress-Archive`. It writes backslash path
   separators that corrupt on extraction. See [DECISIONS.md](DECISIONS.md#d4).
8. On each site: Plugins or Dashboard, Updates, click Update.
