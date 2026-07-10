# Build Plan — MetTranslate Bulk Translation (Malay to English)

## Scope (read this first)

This feature is **only for translating existing posts** already stored on this
WordPress site. It is **not** a translate-on-publish tool and does not change how
new posts are created.

- MetTranslate rules apply to **posts only**. Never pages, never archives.
- This is a major update to the **existing MetTranslate plugin**. Build on the
  current plugin structure. Reuse the existing translation engine, translation
  rules/guardrails, and pairing meta. Do **not** create parallel logic or a second
  translation system.
- Direction of this feature: **Malay → English**. The site's default language is
  English. English becomes the canonical version; the existing Malay post becomes
  its translation.

Work through this plan **phase by phase**. Every phase ends with a **STOP**. Do not
start the next phase until the user confirms the current one on staging.

---

## Phase 0 — Load context and standards (no code)

Before writing anything, read the existing plugin and confirm the following, then
report back to the user:

1. How language and pairing are currently stored. Expected meta keys (confirm exact
   constant values in the code, do not assume the literal strings):
   - language marker on a post (e.g. `_met_lang`)
   - `_met_is_translation` (1 marks a post as a translation)
   - `_met_source_id` (translation → its source)
   - `_met_translation_id` (source → its translation)
2. The existing translation engine (the Gemini class) and its public translate
   method.
3. The existing translation **rules and guardrails** (prompt, glossary, tone, and
   any "do not invent / do not hallucinate" constraints) used by the current
   English → Malay feature. These will be reused with the direction reversed.
4. The existing Settings page structure, so new settings are added to it cleanly.

### Standards to apply in every phase (non-negotiable)

- **Security:** verify a nonce on every state-changing action; check
  `current_user_can()` (use an appropriate capability such as `edit_posts` or
  `manage_options`) before any translate, save, or publish action.
- **Escaping:** escape all output (`esc_html`, `esc_attr`, `esc_url`,
  `wp_kses_post`). Never echo raw values.
- **File safety:** every PHP file starts with
  `if ( ! defined( 'ABSPATH' ) ) { exit; }`.
- **Prefixing:** prefix all new functions, hooks, options, and meta with the
  plugin's existing prefix. No unprefixed globals.
- **i18n:** wrap all user-facing strings in the plugin's text domain.
- **Isolation:** do not touch or interfere with the core WordPress post editor,
  Hello Elementor, the `met-hello-elementor-child` theme, or any other Haraka
  feature.
- **Reuse over rebuild:** favour existing methods and settings. New code extends
  what exists.

**STOP.** Report findings and confirm the reused engine/rules with the user before
Phase 1.

---

## Phase 1 — Menu structure

Goal: MetTranslate becomes a parent menu with two submenus, without disturbing the
existing settings page.

1. Register a parent menu (or promote the existing menu) with two submenus:
   - **Settings** — the existing MetTranslate settings page, unchanged in function.
   - **Bulk Translation** — a new page (empty shell for now).
2. Use standard `add_menu_page` + `add_submenu_page` registration so WordPress
   handles submenu highlighting automatically: active submenu dark, inactive grey.
   Do not hand-build highlighting.
3. Add a **Malay tag** setting to the Settings page: a dropdown of existing tags,
   saved as a plugin option. This option tells the scan which tag means "Malay."
   Store the tag term ID, not its name, so renaming the tag never breaks detection.
4. Sanitise and save the new setting with the existing settings pattern (nonce +
   capability + sanitise).

### Verify
- Both submenus appear; highlighting behaves like a standard plugin.
- Existing settings still save and load correctly.
- The Malay-tag dropdown lists tags and persists the chosen term ID.
- `WP_DEBUG` clean.

**STOP.** Confirm with the user.

---

## Phase 2 — Detection and a test batch of three

Goal: prove the full translate-and-pair flow on exactly three posts before scaling.

1. **Detection query:** find published posts that carry the Malay tag (from the
   Phase 1 setting) and do **not** already have an English pair. Skip any post that
   is already paired (has a translation link) so re-runs never duplicate.
2. **Limit to three** for this phase. Hardcode or guard the batch size at 3 here.
3. **Translate** each post's title, content, and excerpt Malay → English using the
   **existing Gemini engine and the existing translation rules/guardrails**, with
   the language direction reversed. Confirm glossary/tone constraints still apply in
   this direction; note any term that is direction-specific.
4. **Create the English post:**
   - status **publish** (auto-publish).
   - **new slug** for the English post. Do **not** reuse or change the Malay post's
     slug. The Malay post keeps its existing URL untouched.
   - copy the featured image and post date as appropriate; keep the same author.
5. **Set pairing meta in the correct direction (this is the reversal — get it
   right):**
   - the new **English** post is canonical: it is **not** marked as a translation.
   - the existing **Malay** post becomes the translation: set its
     `_met_is_translation = 1` and point `_met_source_id` at the new English post.
   - link both ways: English `_met_translation_id` → Malay; Malay `_met_source_id`
     → English.
6. **Review flag:** set a review-needed flag (e.g. `_met_needs_review = 1`) on each
   new English post.
7. Wrap the whole per-post operation so a failure on one post is logged and skipped,
   not fatal to the batch.

### Verify (critical phase)
- Exactly three English posts created, published, each with a new slug.
- Each Malay original keeps its original URL and now reads as the translation.
- Pairing meta is correct in both directions; English is canonical.
- Re-running does not create duplicates (skip-if-paired works).
- Translations respect the existing rules (no hallucinated content).
- Each English post carries the review flag.
- `WP_DEBUG` clean.

**STOP.** Confirm the three are correct before scaling.

---

## Phase 3 — Scale the batch (the powerful button)

Goal: turn the proven flow into a controlled bulk run driven by one button.

1. **Location:** the button lives at the **top of the Bulk Translation page**, with
   a status line above the review list.
2. **Behaviour on click:**
   - **disable the button immediately** and keep it disabled until the job finishes,
     to prevent multiple triggers.
   - run the same Phase 2 flow, but with **batch size tuned to the Google API
     limit** per run (make the batch size a setting or a safe constant, documented).
   - show **live progress** (processed / total, updating as it runs).
   - on completion, **re-enable the button** and show a **completion notification**
     at the top of the page.
3. **Processing model:** use a reliable server-side approach — process in chunks via
   AJAX polling (or WP-Cron background steps), persisting progress between chunks so
   a page reload does not lose state or restart the job. Guard against overlapping
   runs (a run-lock option) in addition to the disabled button.
4. Skip-if-paired still applies on every chunk. Respect API rate limits between
   calls; back off and continue on transient API errors, log hard failures.

### Verify
- Button disables during the run, re-enables after, notification shows on finish.
- Progress updates live and survives a page refresh mid-run.
- Batch respects the API limit; no duplicate English posts; failures logged.
- A second click while running does nothing (locked).
- `WP_DEBUG` clean.

**STOP.** Confirm with the user.

---

## Phase 4 — Bulk Translation review list

Goal: below the button, list the English posts flagged for review.

1. Build the list on the WordPress core **`WP_List_Table`** class so it reuses the
   familiar Posts-list look and is **responsive out of the box**. Do **not** modify
   the real Posts screen — this is a separate list of our own.
2. Query: English posts where `_met_needs_review = 1`, **filtered by language pair**
   (Malay → English for now). Structure the filter so more pairs can be added later.
3. Columns: title, date, author, language pair, and a **View** column with a button
   that opens the dedicated review page for that post.
4. **Pagination** via the list-table's built-in paging.

### Verify
- Only flagged English posts appear, paginated.
- List is responsive on mobile, tablet, desktop.
- View opens the correct post's review page.
- The real Posts screen is untouched.
- `WP_DEBUG` clean.

**STOP.** Confirm with the user.

---

## Phase 5 — Dedicated review page

Goal: a clean, responsive workspace to review one translation. Not the core editor.

1. A dedicated plugin page opened from the list's View button, loading one post.
2. **Responsive two-column layout** (columns stack on narrow screens):
   - **Left:** the original **Malay** post, **read-only**, as reference (title,
     content, excerpt).
   - **Right:** the **English** translation, **editable**: title (text), content via
     **`wp_editor()`** so formatting is preserved, and excerpt (textarea).
3. **Actions:**
   - **Save** — save edits to the English post, **keep** the review flag (return
     later). Nonce + capability checked.
   - **Publish** — save edits and **clear** the review flag (`_met_needs_review`).
     The post is already public, so this means "reviewed and final." Nonce +
     capability checked.
4. A back link returns to the Bulk Translation list.
5. Load the Malay reference by following the pairing meta from the English post.

### Verify
- Malay shows read-only; English fields editable; `wp_editor` renders and saves
  formatted content.
- Save keeps the flag; Publish clears it and the row leaves the review list.
- Layout is responsive and columns stack cleanly on mobile.
- Core editor untouched.
- `WP_DEBUG` clean.

**STOP.** Confirm with the user.

---

## Phase 6 — Enhance the existing English → Malay flow (careful polish)

Goal: make both features behave alike. This touches working code — treat as an
enhancement, not a rewrite.

1. Add the same **live progress animation** and **top-of-page completion
   notification** to the existing single English → Malay translation flow.
2. Reuse the progress/notification UI built in Phase 3 rather than duplicating it.
3. Do not change the existing translation logic — only add the progress/notification
   layer around it.

### Verify (regression-focused)
- Existing English → Malay translation still works exactly as before.
- Progress and completion notification now show consistently.
- `WP_DEBUG` clean.

**STOP.** Confirm with the user.

---

## Phase 7 — Hardening and regression

- **Security audit:** every action has a nonce and capability check; every output
  escaped; run-lock prevents overlapping bulk jobs.
- **Prefix/i18n audit:** all new functions, hooks, options, meta prefixed; all
  strings translatable.
- **Responsiveness pass:** Bulk Translation list and review page verified on mobile,
  tablet, desktop.
- **Regression check (must all be unchanged):** Settings page, the existing
  English → Malay flow, the `met-hello-elementor-child` theme, Hello Elementor, and
  every other Haraka feature.
- **Idempotency:** re-running the bulk button never duplicates; skip-if-paired
  holds.
- **Version bump** the plugin header and note the changes in the changelog.

---

## Summary of agreed decisions (reference)

- Feature is for **existing posts only**; posts only, not pages/archives.
- Reuse the **existing engine, rules/guardrails, and pairing meta**; reverse the
  direction.
- Detection by a **Malay tag chosen in Settings** (store term ID).
- **Skip** posts already paired; re-runs are safe.
- English is **auto-published**, gets a **new slug**; **Malay keeps its URL**.
- Pairing reversed: **English canonical, Malay becomes the translation**.
- Each English post gets a **review flag**.
- **Test batch of 3 first**, then batches sized to the **Google API limit**.
- **Powerful button** at the **top of the Bulk Translation page**; **disables while
  running**, live progress, completion notification.
- Review **list** reuses `WP_List_Table` (responsive), paginated, filtered by
  language pair.
- Review **page** is dedicated and responsive: Malay read-only left, editable
  English right (title, `wp_editor` content, excerpt); actions **Save** and
  **Publish** (Discard dropped).
- Add matching progress + notification to the **existing** English → Malay flow.
