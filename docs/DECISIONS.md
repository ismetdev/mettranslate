# Decisions

A short log of non-obvious choices and the reason behind each. Append new
entries at the top. Keep each entry to a few lines. This records *why*; for user
facing release notes see the changelog in `readme.txt`.

Format:

```
## YYYY-MM-DD — Short title
Decision: what was chosen.
Why: the reason.
```

---

## 2026-07-13 — API keys stay in options, with a wp-config override
Decision: provider API keys are stored in the `mettranslate_settings` option.
Each engine also accepts a `wp-config.php` constant (`METTRANSLATE_GEMINI_API_KEY`,
`METTRANSLATE_CLAUDE_API_KEY`, `METTRANSLATE_GROQ_API_KEY`) that takes precedence.
Why: options is standard WordPress practice and keeps the admin UI simple. The
constant gives a no-database option for those who want it; a key set that way is
read-only in the admin and never exported.

## 2026-07-13 — Bulk translation uses a per-chunk transient mutex
Decision: `ajax_step()` acquires a short transient lock before processing a chunk,
re-reads the job after locking, and releases the lock at the end.
Why: two open tabs or a reload mid-run could otherwise process the same post and
double-spend API quota. The mutex plus the pre-insert meta guard make a
double-processed post impossible.

## 2026-07-13 — One shared HTTP transport for all engines
Decision: Gemini, Claude, and Groq all send requests through `MetTranslate_Http`,
which owns retry, backoff, Retry-After handling, and error shaping, with a bounded
total sleep.
Why: one retry path instead of two, and no request can hold a PHP worker for long.

## 2026-07-13 — GitHub is the source of truth; tags cut releases
Decision: all machines pull from GitHub before editing. A release is made by
pushing a `vX.Y.Z` tag, which triggers the Actions workflow to build and publish
the zip.
Why: work happens on more than one machine. Editing from a stale copy once caused
a branch and tag divergence during the 0.8.0 release. Pull-first prevents it.
