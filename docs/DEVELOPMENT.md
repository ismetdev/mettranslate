# Development

How to work on MetTranslate WP. For *why* past choices were made, see
`DECISIONS.md`. For user facing release notes, see the changelog in `readme.txt`.

## Golden rule

Run `git pull` before editing, on every machine. GitHub is the source of truth.
This project is worked on from more than one computer; editing from a stale copy
once caused a branch and tag divergence during a release.

```
git pull --ff-only origin main
```

## Release process

1. Bump the version in three places, all to the same number:
   - `mettranslate.php`: the `Version:` header and the `METTRANSLATE_VERSION` constant.
   - `readme.txt`: the `Stable tag` line, plus a new `== Changelog ==` entry and an `== Upgrade Notice ==` entry.
   - `README.md`: the version badge near the top.
2. Commit the bump.
3. Tag and push:
   ```
   git tag -a vX.Y.Z -m "MetTranslate WP X.Y.Z"
   git push origin main
   git push origin vX.Y.Z
   ```
4. The `.github/workflows/release.yml` Action builds the zip (staged under a
   `mettranslate/` folder) and publishes the GitHub Release with the zip attached.
   The bundled update checker delivers that zip to sites.

Push `main` before the tag, so the tag points at a commit that is already on the
remote. If a tag ends up on the wrong commit, move it deliberately (delete the
remote tag, re-tag the correct commit, push) rather than leaving it stale.

## Local checks

Lint changed PHP files before committing. The PHP CLI is bundled by Local under:

```
<user>/AppData/Roaming/Local/lightning-services/php-<version>/bin/win64/php.exe
```

The `<version>` folder changes when Local updates, so rediscover it if a pinned
path breaks (list the `lightning-services/php-*` folders, or find the running
`php-cgi.exe`). Then:

```
php -l path/to/changed-file.php
```

## Layout

- `mettranslate.php` — plugin header, constants, bootstrap, update checker, lifecycle hooks.
- `includes/core` — loader (requires and wires everything) and activate/deactivate.
- `includes/admin` — settings registry, editor meta box, bulk translator, review list, and view partials under `views/`.
- `includes/api` — engine dispatcher (`class-mettranslate-engine.php`), one adapter per provider (gemini/claude/groq/mock), and the shared HTTP transport (`class-mettranslate-http.php`).
- `includes/frontend` — hreflang tags and the floating language switch.
- `assets/` — admin and frontend CSS/JS.
- `libs/plugin-update-checker` — bundled third party updater. Do not edit.

## Tooling

The `gh` CLI is installed and authenticated as `ismetdev`, so releases, pull
requests, and Actions runs can be inspected and managed from the terminal.
