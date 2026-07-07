=== MetTranslate WP ===
Contributors: ismetdev
Tags: translation, gemini, hreflang, multilingual, seo
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 0.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate English blog posts to Bahasa Melayu Malaysia with the Gemini API, saved as a separate SEO friendly linked post.

== Description ==

MetTranslate WP translates an English blog post into Bahasa Melayu Malaysia using the Google Gemini API. The Malay version is saved as its own WordPress post with its own URL, linked to the English original with post meta and hreflang, so it can rank on its own in search.

Features:

* Live Gemini API client with editable house style writing rules and error handling.
* Editor meta box that creates a linked Malay draft with one click, copying categories, tags, featured image, and excerpt.
* Reciprocal hreflang tags on both posts for search engines.
* A floating language switch on single posts, with a live preview and settings in the dashboard.
* Self updates from GitHub, so new versions appear on the Plugins screen.

The four Yoast SEO fields on the Malay post are left empty for manual completion.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/mettranslate` directory, or install the zip through the Plugins screen.
2. Activate the plugin through the Plugins screen in WordPress.
3. Open MetTranslate in the admin menu, then the Gemini API tab, and save a free Gemini API key from Google AI Studio.
4. Configure the writing rules and the language switch to taste.

== Frequently Asked Questions ==

= Do I need a paid Gemini plan? =

No. The free tier from Google AI Studio is enough for a blog. Keep billing disabled on the API project to stay on the free tier.

= Does it change my English post? =

No. The Malay translation is saved as a separate post. The English original is not changed.

= Will deleting the plugin remove my translated posts? =

No. Uninstalling removes only the plugin settings and its link meta. Your translated posts and images are kept.

== Changelog ==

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

= 0.5.1 =

Documentation update for the public release.

= 0.5.0 =

Adds self updates from GitHub and a safe uninstall cleanup.
