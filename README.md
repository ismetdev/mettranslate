# MetTranslate WP

Translate English blog posts to **Bahasa Melayu Malaysia** using the Gemini API, saved as a separate, SEO-friendly linked post.

## Why a separate post

The Malay translation is stored as its own WordPress post with its own URL, paired to the English original via post meta and linked with `hreflang`. This lets the Malay version rank independently in search, which a toggle-only approach cannot do.

## Translation engine

Google Gemini Flash (free tier). The plugin sends post content to the API together with editable writing rules, so the output follows house style rather than a literal machine translation.

Writing rules (editable in settings):

- No em dash
- Not verbose
- Simple corporate English tone, carried into Malay
- No bombastic words
- Fewer adjectives
- Meta description no longer than 150 characters

The four Yoast fields (focus key phrase, SEO title, slug, meta description) on the Malay post are left empty for manual completion.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- A Gemini API key (free tier, billing disabled) from Google AI Studio

## Structure

```
mettranslate/
  mettranslate.php              Bootstrap: header, constants, hooks
  includes/
    core/
      class-mettranslate-loader.php       Requires + inits subsystems
      class-mettranslate-activator.php    Seeds default settings
      class-mettranslate-deactivator.php  Reversible deactivation
    admin/       Settings + editor meta box   (Phase 1, 3)
    api/         Gemini API client            (Phase 2)
    frontend/    Language toggle + hreflang   (Phase 4)
  assets/        CSS / JS
  languages/     Translation files
```

## Build phases

- [x] **Phase 0** — Skeleton, activation/deactivation, default settings, Git foundation
- [x] **Phase 1** — Tabbed settings page: Dashboard, General, Translation Rules, Gemini API, Import/Export, Help/About
- [x] **Phase 2** — Gemini API client with error handling
- [x] **Phase 3** — Editor meta box + create linked BM draft
- [x] **Phase 4** — Front-end floating language switch (live preview) + hreflang
- [x] **Phase 5** — GitHub self-updates (Plugin Update Checker) + release workflow + uninstall cleanup

## Development

Developed and tested locally in LocalWP before deployment.

## License

GPL-2.0-or-later
