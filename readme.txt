=== MetTranslate WP ===
Contributors: ismetdev
Tags: translation, multilingual, hreflang, gemini, seo
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.9.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate posts between English and Bahasa Melayu Malaysia with your choice of AI engine, one post or in bulk, saved as separate SEO friendly linked posts.

== Description ==

MetTranslate WP translates WordPress posts between English and Bahasa Melayu Malaysia. Each translation is saved as its own post with its own URL, linked to the original with post meta and hreflang, so each language version can rank on its own in search.

Choose your engine: Google Gemini, Anthropic Claude, Groq, or a Mock test engine. Each keeps its own API key and model, and you can switch at any time.

Features:

* Engine selector: Gemini, Claude, Groq, or Mock, each with its own key and model.
* Editable house style writing rules sent to the model on every request, with separate rules for each direction.
* Editor meta box that creates a linked Malay draft from an English post with one click, copying categories, tags, featured image, and excerpt.
* Bulk translation of existing Malay posts into English, with one button, a live progress bar, resume after interruption, and no duplicates.
* Review workflow: a list of translations waiting for a check, and a two column review page with the original read only and the translation editable.
* Reciprocal hreflang tags on both posts for search engines.
* A floating language switch on single posts, with a live preview and settings in the dashboard.
* Self updates from GitHub, so new versions appear on the Plugins screen.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/mettranslate` directory, or install the zip through the Plugins screen.
2. Activate the plugin through the Plugins screen in WordPress.
3. Open MetTranslate in the admin menu, then the Translation Engine tab, choose an engine, and save its API key.
4. Configure the writing rules, the Malay tag for bulk detection, and the language switch to taste.

== Frequently Asked Questions ==

= Which engines can I use? =

Gemini, Claude, Groq, or Mock. Gemini and Groq have free tiers subject to each provider's limits. Claude needs a paid Anthropic API key, which is separate from a Claude Pro subscription. Mock returns stub text with no key, so you can test the whole flow before spending any quota.

= Do I need a paid plan? =

Not necessarily. Gemini and Groq offer free tiers, though each has usage limits. If you translate a large backlog at once you may hit a free limit, in which case the bulk run stops cleanly and resumes where it left off the next time you click. For no limits, add billing to your provider.

= Does it change my original post? =

No. The translation is saved as a separate post. In bulk translation the Malay original keeps its URL and becomes the translation of the new English post. The original text is not rewritten.

= Will deleting the plugin remove my translated posts? =

No. Uninstalling removes only the plugin settings and its link meta. Your translated posts and images are kept.

== Changelog ==

= 0.9.1 =

* Housekeeping: moved the settings class into includes/core, where the rest of the plugin already expects shared code to live.
* Packaging: fixed a release zip bug where the documentation folder would have shipped inside the plugin, caused by a folder rename to match this project's other repos.
* Added WordPress Coding Standards tooling (phpcs.xml.dist, composer.json, .editorconfig, .gitattributes) for local linting.

= 0.9.0 =

* New: on the home/blog page, archives, search results, and feeds, each translated pair now shows only once instead of showing both the original and its translation. The hidden post stays fully reachable by its own URL, the language switch, and hreflang.
* New: a "Hide duplicate translations from listings" toggle on the General tab controls this, on by default. Turn it off to list both posts of every pair as before.

= 0.8.0 =

* Security: settings export and the on-screen preview now cover every engine key. Previously only the Gemini key was masked/excluded, so Claude and Groq keys could appear in an export that opted out of including keys.
* Security: API keys can now be set in wp-config.php with the METTRANSLATE_GEMINI_API_KEY, METTRANSLATE_CLAUDE_API_KEY, and METTRANSLATE_GROQ_API_KEY constants. A key set this way is read-only in the admin, never written to the database, and never exported.
* Reliability: bulk translation now holds a short lock while a chunk runs, so two open tabs (or a reload mid-run) can no longer process the same post twice or waste API quota.
* Hardening: the settings import now validates the uploaded file's type and size before reading it.
* Performance: retry/backoff for every engine now shares one implementation with a bounded total wait, so a struggling provider can no longer tie up a request for long.
* Housekeeping: removed duplicated engine code, standardised translation strings, and added a LICENSE file.

= 0.7.2 =

* Updated the plugin description to reflect multiple engines and both translation directions.

= 0.7.1 =

* Packaging: exclude the internal build plan document from the release zip, so the distributed plugin contains only plugin files.

= 0.7.0 =

* Translation engine selector: choose Google Gemini, Anthropic Claude, Groq, or a Mock test engine on the new Translation Engine tab. Each engine keeps its own API key and model, and switching is instant.
* Groq adds a free-tier engine that follows the writing rules; Mock returns stub text so the whole flow can be verified with no API or cost.
* Added stable Gemini model choices and a custom model ID field, so a renamed model never needs a code change.
* Bulk review list gains a Delete and unpair action that trashes an English post and frees its Malay original to be translated again.
* Dashboard now shows the active engine and its key status.

= 0.6.0 =

* Bulk Translation: translate existing Malay posts into English in one run. English becomes the canonical version and the Malay post becomes its translation.
* Detect Malay posts by a tag chosen in Settings (stored as a term ID). Skip posts already paired, so re-runs never duplicate.
* One button drives a chunked, resumable run with a live progress bar, a run-lock against overlaps, and a completion notice. Progress survives a page reload.
* Review list built on the core list table, filtered by language pair, and a dedicated two-column review page: Malay original read-only, English editable with the classic editor, plus Save and Publish.
* Separate Malay to English writing rules on the Translation Rules tab.
* MetTranslate is now a parent menu with Settings and Bulk Translation submenus.
* The editor English to Malay flow gains the same progress bar and completion notice.

= 0.5.1 =

* Rewrote the project README for public release.

= 0.5.0 =

* Self updates from GitHub through the bundled update checker.
* Added uninstall cleanup for plugin settings and link meta, keeping posts.

= 0.4.0 =

* Floating language switch on single posts, with four corner positions, flag and name options, and editable labels.
* Live 50:50 preview of the switch in a new Language Switch settings tab, with reset to default.
* Reciprocal hreflang tags, with editable language codes, default en and ms-MY.

= 0.3.0 =

* Editor meta box that creates or updates a linked Malay draft.
* Copies categories, tags, featured image, and excerpt. Leaves the Yoast fields empty.
* Two way link between the English post and its Malay translation.

= 0.2.0 =

* Live Gemini API client with writing rules as a system instruction and 429 backoff.
* Test connection button on the Gemini API tab.

= 0.1.0 =

* Tabbed settings dashboard: Dashboard, General, Translation Rules, Gemini API, Import and Export, Help.

== Upgrade Notice ==

= 0.9.1 =

Housekeeping and packaging fix. No functional changes.

= 0.9.0 =

Front-end listings now show each translated pair once instead of twice. Reversible from the General tab if you prefer the old behaviour.

= 0.8.0 =

Security and reliability release: fixes API key exposure in exports, adds wp-config key constants, and prevents duplicate work during bulk translation.

= 0.7.2 =

Description text update only. No functional changes.

= 0.7.1 =

Packaging cleanup only. No functional changes.

= 0.7.0 =

Adds a translation engine selector (Gemini, Claude, Groq, Mock) so you are not tied to one provider.

= 0.6.0 =

Adds bulk Malay to English translation for existing posts, a review workflow, and progress notifications.

= 0.5.1 =

Documentation update for the public release.

= 0.5.0 =

Adds self updates from GitHub and a safe uninstall cleanup.
