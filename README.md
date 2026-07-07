# MetTranslate WP

![Version](https://img.shields.io/badge/version-0.5.1-blue)
![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)
![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)

Translate English blog posts into **Bahasa Melayu Malaysia** with the Google Gemini API, saved as a separate, SEO friendly linked post.

The Malay version is stored as its own WordPress post, with its own URL, paired to the English original through post meta and joined with `hreflang`. This lets the Malay version rank on its own in search, which a toggle only approach cannot do.

## Features

- **Gemini translation** with editable house style rules sent to the model on every request, so the output follows your tone instead of a literal machine translation.
- **One click linked draft.** An editor meta box creates a Malay draft from the current English post, copying the categories, tags, featured image, and excerpt. The four Yoast SEO fields are left empty for manual completion.
- **Two way linking** between the English post and its Malay translation, ready for search engines.
- **Reciprocal hreflang tags** on both posts, with editable language codes, default `en` and `ms-MY`.
- **Floating language switch** on single posts, in the style of a modern switcher, with four corner positions, optional flag and name, and a live preview in the settings.
- **Self updates from GitHub.** New versions appear on the Plugins and Updates screens like any other plugin.
- **Safe uninstall.** Deleting the plugin removes its settings and link meta, and keeps your posts and images.

## How it works

1. You write an English post as normal.
2. In the editor, the MetTranslate box creates a linked Malay draft. The plugin sends the title, content, and excerpt to Gemini together with your writing rules.
3. You review the Malay draft, fill the four Yoast SEO fields by hand, and publish it.
4. Once both posts are published, the front end shows the language switch and prints the `hreflang` tags that connect the pair.

## Requirements

- WordPress 6.0 or newer
- PHP 7.4 or newer
- A Gemini API key from Google AI Studio (free tier, billing disabled)

## Installation

1. Download `mettranslate.zip` from the [latest release](https://github.com/ismetdev/mettranslate/releases/latest).
2. In WordPress, go to Plugins, then Add New, then Upload Plugin.
3. Choose the zip, install, then activate.
4. Open **MetTranslate** in the admin menu, go to the **Gemini API** tab, and save your key.

### Getting a Gemini API key

1. Go to [Google AI Studio](https://aistudio.google.com/apikey) and sign in with a Google account.
2. Create an API key, in a new or existing Google Cloud project.
3. Paste it into the Gemini API tab and save.
4. Keep billing disabled on that project to stay on the free tier.

## Usage

- **Translate a post.** Open an English post, save your latest changes, then click **Create Malay draft** in the MetTranslate box. Update it any time with **Update Malay draft**, which refreshes the title, content, and excerpt while keeping your Yoast fields.
- **Language switch.** Configure it on the **Language Switch** tab, with a live 50:50 preview. It appears on the front end only after both posts are published.

## Settings

The dashboard is organised into tabs:

- **Dashboard** for a quick overview.
- **General** for the master switch and target language.
- **Translation Rules** for the editable writing rules and the meta description length.
- **Language Switch** for the floating switch and the hreflang codes, with a live preview.
- **Gemini API** for the key, the model, and a live Test connection button.
- **Import / Export** to move your configuration between sites.
- **Help / About** for guidance.

## Updates

The plugin updates itself from this repository through the bundled Plugin Update Checker.

- When a new version is released, WordPress shows an update on the Plugins page and the Dashboard, then Updates page. One click installs it.
- To publish a new version, bump the version in `mettranslate.php`, push to `main`, then push a matching tag such as `v0.6.0`. A GitHub Action builds the zip and publishes the release. Push the tag soon after the version bump, so the release exists by the time the update checker notices the new number.

## Development

Developed and tested locally in LocalWP before release.

```
mettranslate/
  mettranslate.php              Bootstrap: header, constants, update checker, hooks
  uninstall.php                 Removes settings and link meta on delete
  readme.txt                    WordPress readme, powers the update details popup
  includes/
    core/                       Loader, activator, deactivator
    admin/                      Settings, editor meta box, tab views
    api/                        Gemini API client
    frontend/                   Language switch and hreflang
  assets/                       CSS, JS, flag SVGs
  libs/plugin-update-checker/   Bundled self update library
  languages/                    Translation files
  .github/workflows/            Release build on tag
```

Note: the LocalWP copy is a git checkout. Update it with `git pull`, not the dashboard update button, so the git history is kept. Use the dashboard update only on sites installed from the release zip.

## Versioning

This project uses simple version numbers in the `Major.Minor.Patch` form. Each release is a git tag such as `v0.5.1`, which triggers the build and publish workflow. The changelog lives in `readme.txt` and in the [GitHub releases](https://github.com/ismetdev/mettranslate/releases).

## Uninstall

Deleting the plugin from the Plugins page removes the plugin settings and the small link meta it adds to posts. Your translated posts and their images are kept. Deactivating the plugin removes nothing.

## Credits

- Translation by the [Google Gemini API](https://ai.google.dev/).
- Self updates by the [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) library by YahnisElsts.

## License

GPL-2.0-or-later. See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html).
