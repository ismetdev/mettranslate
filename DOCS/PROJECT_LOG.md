# PROJECT LOG

What happened and when, newest first.

**Read the top 40 lines by default.** That is this note plus the newest entries,
and it is usually enough. Read further only when the task is about older history.

## Provenance

Written on 2026-08-01 by reconstruction, not from a log kept at the time. Sources,
in order of reliability:

1. Git history: commit messages, diffstats, author names, tag dates. Fact.
2. The changelog in [readme.txt](../readme.txt). Fact, and the most complete
   version record. Versions 0.1.0 to 0.4.0 and 0.6.0 appear here but were never
   tagged.
3. The code and its comments. Fact.
4. Claude Code session transcripts on the office laptop, five sessions covering
   2026-07-09 to 2026-08-01. Reliable for what was said and decided, but they are
   per-machine and do not sync. **Nothing survives from the home PC sessions**, so
   everything before 2026-07-09 is reconstructed from git and the changelog alone.

**Attributions, not facts.** Dates before 2026-07-09 are commit dates, which is
when work was pushed, not necessarily when it was done or decided. Where a reason
for an early choice is given below and no transcript exists, the reason is the one
the code or the commit message documents, nothing more.

Archive rule: when this file passes about 200 lines, move entries older than the
current year into `DOCS/archive/PROJECT_LOG-<year>.md` and link it from here.

---

## 2026-08-01 — 0.9.1, layout hardening and packaging fix (Ismet Office)

Followed the documentation commit below with a small refactor, verified, then
shipped. `MetTranslate_Settings` moved from `includes/admin/` to
`includes/core/`, where the rest of the plugin's shared code already lives. See
[DECISIONS.md](DECISIONS.md#d13).

Verification: `php -l` on all 40 project PHP files (excluding `libs/`), a
function inventory diff against `HEAD` confirming 106 functions before and after
with none lost or renamed, every `require` and dynamic view path checked against
the filesystem, and a release zip selection simulated against the workflow's own
exclude pattern. Then tested live on `github-test.local`: home page, a translated
post pair, category archive, search, feed, and the unauthenticated
`admin-ajax.php` endpoint, all clean. The authenticated Settings and Bulk
Translation screens could not be tested this way, no `wp-cli` and no admin
credentials were available over HTTP.

Found and fixed a real packaging bug while verifying: the folder rename from
`docs/` to `DOCS/` (see the previous entry) had left `release.yml` excluding a
name that no longer matched anything. The Linux build runner is case-sensitive,
so the next release would have shipped `DOCS/` inside `mettranslate.zip`. Added
`phpcs.xml.dist`, `composer.json`, `.editorconfig`, `.gitattributes` at the same
time, matching MetCPT's tooling.

Tagged `v0.9.1`.

## 2026-08-01 — Documentation set and layout hardening (Ismet Office)

Added `DOCS/STATE.md`, `DOCS/PROJECT_LOG.md`, `DOCS/WRITING_RULES.md`, and
`CLAUDE.md`. Rewrote `DOCS/DECISIONS.md` into numbered, anchored entries and
renamed `docs/` to `DOCS/` to match the sibling MetCPT and child-theme repos.

Reconstructed from git history, the changelog, and five Claude Code transcripts on
this laptop. The home PC sessions are gone, so 0.1.0 to 0.5.1 is documented from
git and `readme.txt` only.

## 2026-07-29 — 0.9.0, duplicate translations hidden from listings (Ismet Office)

Implemented the `pre_get_posts` filter decided on 2026-07-14, plus the
`hide_translations_in_loops` setting, default on. Verified on the local site
against a real pair: home page, category archive, search, and feed each showed one
post instead of two, while both posts still loaded at their own URLs with the
language switch and three `hreflang` tags intact. Tagged `v0.9.0`.

See [DECISIONS.md](DECISIONS.md#d10).

## 2026-07-14 — The duplicate-listing problem, and the fix chosen (Ismet Office)

The live staging home page was listing both the Malay original and its English
translation for every pair. Six options were put up, and the plugin-side
`pre_get_posts` filter was chosen. The brief was written to
`docs/agent-tasks/hide-duplicate-posts/README.md` for another agent to execute.
That file is kept as history.

At the time nothing in the plugin hooked `pre_get_posts` at all. There was zero
front-end query filtering.

## 2026-07-13 — 0.8.0, security and reliability audit (Ismet Office)

A full audit, planned first and approved before any code was written. Shipped:

- Settings export and its on-screen preview now mask every engine key. Previously
  only the Gemini key was covered, so Claude and Groq keys could leak into an
  export that had opted out of including keys.
- `wp-config.php` key constants, read-only in the admin, never exported.
- The per-chunk transient mutex on bulk translation.
- Import now validates the uploaded file's type and size before reading it.
- Retry and backoff unified into `MetTranslate_Http` with a bounded total wait.
- Duplicated engine code removed, strings standardised, `LICENSE` added.

Same day: `gh` CLI installed and authenticated as `ismetdev`, and the first
`docs/DECISIONS.md` and `docs/DEVELOPMENT.md` written, after the owner asked for a
way to carry context between the two machines through git rather than through chat.

## 2026-07-11 — 0.7.1 and 0.7.2 (Ismet Office, then Ismet Home)

0.7.1 excluded the internal build-plan document from the release zip, so the
distributed plugin holds only plugin files. 0.7.2 updated the plugin description to
mention multiple engines and both directions. 0.7.2 is the only release cut from
the home PC after the office laptop took over.

## 2026-07-10 — 0.7.0, engine selector (Ismet Office)

Built on a branch, compared against `main` feature by feature, then merged. Adds
the Gemini, Claude, Groq and Mock adapters behind one dispatcher, stable Gemini
model choices plus a custom model ID field, a Delete and unpair action on the
review list, and engine status on the dashboard.

Driven directly by the previous day's quota wall. See
[DECISIONS.md](DECISIONS.md#d5).

Also on this day: the 0.6.0 staging verification finally passed once the Gemini
quota cleared. "Created 6 English post(s) from 6 found", then all seven phases
confirmed working.

LibreTranslate was raised as a possible self-hosted engine and not adopted.

## 2026-07-09 — 0.6.0, bulk translation, built in seven phases (Ismet Office)

Built from a written build plan, phase by phase, with a stop for verification
after each. Adds bulk Malay to English translation with a chunked resumable run, a
run lock, live progress, a review list table, a two-column review page, separate
Malay to English writing rules, and a parent admin menu with two submenus.

Verification could not be completed on the day. The Gemini free tier returned
"high demand" and then quota errors on every attempt, across several API keys and
several Google accounts. All seven phases were built anyway and verification was
deferred. 0.6.0 was never tagged on its own, it shipped inside `v0.7.0`.

This is the first work done on the office laptop, after the plugin was cloned from
GitHub. Everything before this was built on the home PC.

## 2026-07-07 — 0.5.1 (Ismet Home)

README rewritten for public release.

## 2026-07-06 — 0.1.0 to 0.5.0, the original build (Ismet Home)

Five phases in one day, by commit date:

| Version | What |
|---|---|
| 0.1.0 | Tabbed settings dashboard |
| 0.2.0 | Live Gemini client, writing rules as a system instruction, 429 backoff, Test connection |
| 0.3.0 | Editor meta box creating a linked Malay draft, copying terms, featured image and excerpt |
| 0.4.0 | Floating language switch with a live preview, and reciprocal `hreflang` |
| 0.5.0 | Self-update from GitHub, uninstall cleanup, release pipeline |

Only 0.5.0 and 0.5.1 were tagged. No transcript survives from these sessions, so
the reasons recorded for this period are the ones the code and commit messages
document.
