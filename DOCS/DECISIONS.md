# DECISIONS

Durable decisions and the reason for each. This records *why*. For user facing
release notes see the changelog in [readme.txt](../readme.txt). For what happened
and when, see [PROJECT_LOG.md](PROJECT_LOG.md).

Rules for this file:

- Add new entries at the **bottom**. Never delete a superseded entry, mark it
  superseded and link to the one that replaced it.
- Each entry has a number, an anchor, a Decision line, and a Why line.
- Link to the code that implements it.

Entries D1 to D9 were reconstructed on 2026-08-01 from the code, the git history,
the changelog, and prior Claude Code session transcripts. D6 to D9 restate the
four entries written by hand on 2026-07-13 in the earlier version of this file.
Dates on reconstructed entries are attributions from commit dates, not records of
when the choice was made.

---

<a id="d1"></a>
## D1. One post per language, not an inline toggle

Decision: each translation is stored as its own WordPress post with its own URL,
linked to the original with post meta. The plugin never swaps content inside one
post.

Why: a separate URL can be indexed and ranked on its own. A toggle-only approach
gives search engines one URL for two languages. This is the founding decision of
the plugin, restated in [README.md](../README.md).

<a id="d2"></a>
## D2. One meta key marks the secondary post of a pair

Decision: the secondary post of every pair carries
`_mettranslate_is_translation = 1`. The pair is joined by `_mettranslate_source_id`
and `_mettranslate_translation_id`. All keys are declared as constants in
[includes/admin/class-mettranslate-settings.php](../includes/admin/class-mettranslate-settings.php).

Why: which post is secondary differs by direction. In the English to Malay editor
flow the new Malay draft is secondary. In the bulk Malay to English flow the new
English post is canonical and the existing Malay post becomes secondary. Keying on
one flag rather than on the language means every consumer works in both directions
with no data migration. See [D10](#d10), which depends on this.

<a id="d3"></a>
## D3. Self-update through a bundled Plugin Update Checker

Decision: bundle YahnisElsts Plugin Update Checker v5 under
[libs/plugin-update-checker/](../libs/plugin-update-checker/) and point it at the
public GitHub repo with `enableReleaseAssets()`. Wired in
[mettranslate.php](../mettranslate.php).

Why: updates then appear on the Plugins and Updates screens like any other plugin,
with no plugin-repository submission and no manual zip upload. Release assets are
used rather than source archives so the zip unpacks into a clean `mettranslate/`
folder. `METTRANSLATE_GITHUB_TOKEN` is read from `wp-config.php` if defined, so a
private repo would work without committing a token.

<a id="d4"></a>
## D4. The release zip is built on Linux, in GitHub Actions

Decision: [.github/workflows/release.yml](../.github/workflows/release.yml) builds
the zip on `ubuntu-latest` when a `v*` tag is pushed. Never build it locally.

Why: PowerShell `Compress-Archive` writes backslash path separators, which corrupt
on extraction. The workflow also asserts that the main plugin file and the update
library are present, so a broken zip fails the build instead of reaching sites.

<a id="d5"></a>
## D5. More than one translation engine, plus a Mock engine

Decision: an engine dispatcher
([includes/api/class-mettranslate-engine.php](../includes/api/class-mettranslate-engine.php))
routes to one adapter per provider: Gemini, Claude, Groq, and Mock. Each keeps its
own key and model, chosen on the Translation Engine tab.

Why: during the 0.6.0 staging verification in July 2026 the Gemini free tier
returned "high demand" and quota errors for two days, across several API keys and
several Google accounts. Verification was blocked entirely. One provider is a
single point of failure. Mock returns stub text with no key and no network, so the
whole flow can be verified without spending quota.

<a id="d6"></a>
## D6. API keys live in options, with a wp-config override

Decision: provider keys are stored in the `mettranslate_settings` option. Each
engine also accepts a `wp-config.php` constant
(`METTRANSLATE_GEMINI_API_KEY`, `METTRANSLATE_CLAUDE_API_KEY`,
`METTRANSLATE_GROQ_API_KEY`) that takes precedence.

Why: options are standard WordPress practice and keep the admin UI simple. The
constant gives a no-database option for those who want it. A key set that way is
read-only in the admin and is never exported.

Attributed to 2026-07-13, shipped in 0.8.0.

<a id="d7"></a>
## D7. Bulk translation holds a per-chunk transient mutex

Decision: `MetTranslate_Bulk::ajax_step()` acquires a short transient lock before
processing a chunk, re-reads the job after locking, and releases the lock at the
end. See
[includes/admin/class-mettranslate-bulk.php](../includes/admin/class-mettranslate-bulk.php).

Why: two open tabs, or a reload mid-run, could otherwise process the same post
twice and double-spend API quota. The mutex plus the pre-insert meta guard make a
double-processed post impossible.

Attributed to 2026-07-13, shipped in 0.8.0.

<a id="d8"></a>
## D8. One shared HTTP transport for every engine

Decision: Gemini, Claude, and Groq all send requests through
[MetTranslate_Http](../includes/api/class-mettranslate-http.php), which owns retry,
backoff, `Retry-After` handling, and error shaping, with a bounded total sleep
(`BACKOFF_TOTAL_MAX`).

Why: one retry path instead of three, and no request can hold a PHP worker for
long. Free-tier providers return 429 often enough that this path is exercised on
almost every bulk run.

Attributed to 2026-07-13, shipped in 0.8.0.

<a id="d9"></a>
## D9. GitHub is the source of truth, and tags cut releases

Decision: every machine runs `git pull --ff-only origin main` before editing. A
release is made by pushing a `vX.Y.Z` tag, which triggers the Actions workflow.
`main` is pushed before the tag.

Why: this project is worked on from a home PC and an office laptop. Editing from a
stale copy once caused a branch and tag divergence during the 0.8.0 release.
Pull-first prevents it. Pushing `main` first guarantees the tag points at a commit
the remote already has.

Attributed to 2026-07-13.

<a id="d10"></a>
## D10. Duplicate listings are fixed in the plugin, not the theme

Decision: hide the secondary post of each pair from the home page, archives,
search, and feeds with a `pre_get_posts` filter in the plugin
(`MetTranslate_Frontend::hide_duplicate_translations()`), behind a
`hide_translations_in_loops` setting that defaults to on.

Why: on 2026-07-14 the live staging home page was listing both the Malay original
and its English translation for every pair, which confuses visitors. Six options
were considered and this one was chosen because it touches no theme file, is
reversible from the settings screen, needs no data migration (see [D2](#d2)), and
leaves the hidden post fully reachable by its own URL, the language switch, and
`hreflang`. Filtering only the main query, and only on listing views, is what keeps
the hidden post reachable.

Shipped in 0.9.0.

<a id="d11"></a>
## D11. Plan on the default model, code on Sonnet 5

Decision: planning, research and review run on whatever model the session starts
with. All code writing runs on Sonnet 5. After a plan is approved, Claude stops and
asks the user to run `/model sonnet` before editing any project file.

Why: the two jobs have different cost and quality profiles. Set by the project
owner and applied across all three repos on this site. Stated in
[CLAUDE.md](../CLAUDE.md).

<a id="d12"></a>
## D12. Never run a scripted bulk find-and-replace over source files

Decision: rename and refactor one change at a time with an editor, then lint and
grep for damage. No scripted regex sweep across the tree.

Why: a single flattened array in a PowerShell replace once corrupted two files
silently, with no error to show for it. Finding that later costs far more than
editing one file at a time.

<a id="d13"></a>
## D13. Settings class lives in `includes/core/`, not `includes/admin/`

Decision: `MetTranslate_Settings` moved from `includes/admin/` to
`includes/core/`. The loader and the activator both require it from the new path.

Why: it was filed under `admin/` from 0.1.0 onward, but it was never admin-only.
The front-end class reads `MetTranslate_Settings::get()` and its `META_*`
constants on every request, and the activator requires it directly. Filing shared
code under `admin/` invites a future change to wrap it in an `is_admin()` guard by
mistake, which would break the front end. `includes/core/` is where the rest of
the plugin's shared, unconditionally-loaded code already lives (the loader, the
activator, the deactivator).

Shipped in 0.9.1, alongside a fix to the release workflow: the folder rename from
`docs/` to `DOCS/` (see the note at the top of this file) left `release.yml`
excluding a name, lowercase `docs`, that no longer matched anything, and the
Linux build runner is case-sensitive. The next release would have shipped `DOCS/`
inside the plugin zip. Fixed by updating the exclude list and adding an explicit
"no development files leaked" assertion, matching the equivalent check already in
MetCPT's `release.yml`.
