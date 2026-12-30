<img src="docs/icon.svg" width="96" alt="" align="right">

# Relevant Slider

Formerly WP Swiper: the folder, the shortcode and the zip keep that name.

Image sliders for WordPress powered by [Swiper](https://swiperjs.com/): build a slider from the media library, pick an effect and insert it with a shortcode or the WPBakery element.

![Relevant Slider: the slider editor with its settings and preview](docs/screenshot.png)

- **Effects:** Slide, Fade, Cube, Coverflow, Flip, Cards, Creative (Push, Zoom, Slide apart, Flip, Rotate, Door, Carousel), Thumbnails (a strip of thumbnails below, above, left or right of the slider, set per device, with arrows; also in the lightbox), Lanes (rows or columns of photos moving on their own in a loop), Drift (photos of different sizes drifting across at different depths), Collage (the photos placed together: templates, grid, justified rows, masonry, random mosaic).
- **Background:** a slider fills the row or column it is in (found by a class), behind its content, with an overlay.
- **Zoom:** the main image zooms slowly in or out towards a chosen point (Ken Burns).
- **Preview:** beside the settings, the slider as the current settings draw it, saved or not, as on a desktop, tablet or phone (refreshed with its Update button).
- **Per effect Layout:** each effect keeps its own layout values.
- **Per device:** slides per view, spacing, radius and height for desktop, tablet and mobile.
- **Controls:** arrows, bullets or fraction pagination (its own size, shape, spacing and colours, a "pill" current bullet), keyboard, autoplay, loop, lightbox, links, captions.
- **Descriptions:** rich text per slide (WordPress's editor, with headings) under the slider, the current slide's, changing the way the slides move; in the lightbox too, over or under the image.
- **Image position:** the part of a cropped image kept in view, per device.
- **Custom CSS:** CSS of each slider's own (Custom page), `{{slider}}` standing for that slider; the slides have `wp-swiper-slide--odd` / `--even` classes. Administrators only.
- **Video slides:** videos from the media library or YouTube / Vimeo links, with a poster image; only the slide in view plays, its file or player loads when the slide comes up, the slider can wait for a video to end, and videos open in the lightbox too.

Requires WordPress 6.0+ and PHP 7.4+.

## Install

Download `wp-swiper.zip` from the [latest release](https://github.com/Andrusi4ka/Relevant-Slider/releases/latest) and upload it under **Plugins > Add New > Upload Plugin**. Newer releases then show up as regular plugin updates.

Use it with `[wp_swiper id="123"]` (the id is shown on the slider's edit screen) or the **Relevant Slider** element in WPBakery.

## Reports to Relevant

Once a day, and when one of Relevant's plugins is installed, updated, activated, deactivated or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements, latest changes and the pictures of its README. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

See [beacon/README.md](beacon/README.md).

## Releasing a new version

1. Raise the version in `wp-swiper.php` (the `Version:` header and `WP_SWIPER_VERSION`) and in `readme.txt` (`Stable tag:`), and add a changelog entry to `readme.txt`.
2. Commit, then tag and push:
   ```
   git tag v1.2.0
   git push origin main --tags
   ```
3. The **Release** workflow (`.github/workflows/release.yml`) runs the tests first; once they pass it builds `wp-swiper.zip` and `update.json` (`.github/update-json.php`) and publishes a GitHub release for the tag with both. The sites read `update.json` to see a new version, not GitHub's API, which allows only 60 requests an hour from one server. If they fail there is no release: fix, commit, then move the tag (`git tag -f v1.2.0`, `git push -f origin v1.2.0`).
4. Sites with the plugin see the update under **Plugins** (WordPress checks every 12 hours; **Dashboard > Updates > Check again** checks at once).

The tag must match the `Version:` header, without the `v`.

## Tests

PHPUnit tests with the WordPress test suite, run by GitHub Actions on every push and pull request and before every release. How to run them locally: [tests/README.md](tests/README.md).

## Structure

| Path | What it holds |
|---|---|
| `wp-swiper.php` | Plugin header, post type, update checker |
| `includes/class-wp-swiper-settings.php` | Settings (single source for the form, saving and the front end); its traits `includes/trait-wp-swiper-settings-*.php`: migrations, sanitizing, text, media |
| `includes/settings-fields.php`, `includes/art-fields.php` | The settings schema: every field, Art's own |
| `includes/class-wp-swiper-admin.php` | Slider edit screen |
| `includes/class-wp-swiper-render.php` | Shortcode and markup |
| `includes/class-wp-swiper-wpbakery.php` | WPBakery element |
| `includes/class-wp-swiper-preview.php` | Preview beside the settings (the frame it draws in) |
| `beacon/` | Reports to the centre (Plugin Monitor); the same folder in every Relevant plugin |
| `docs/icon.svg`, `docs/screenshot.png` | The icon and picture the centre shows, from the release's tag |
| `assets/js/admin*.js`, `assets/css/admin*.css` | Edit screen behaviour and styles |
| `assets/js/frontend.js`, `assets/css/frontend.css` | What every slider, collage and Art shares: lightbox, videos, captions, descriptions, background |
| `assets/js/direction.js` | A slider whose Direction differs between devices (only then loaded) |
| `assets/js/slider.js`, `assets/css/slider.css`, `assets/css/thumbs.css` | The sliders (not Collage or Art); the Thumbnails effect's strip |
| `assets/js/caption-cut.js` | A collage with opaque captions: no photo behind them (only then loaded) |
| `assets/js/collage.js`, `assets/js/collage-layouts.js`, `assets/css/collage.css` | The Collage effect; its layouts (templates, Random mosaic, Scattered, Freeform) |
| `assets/vendor/swiper` | Swiper 12 (MIT) |
| `vendor/plugin-update-checker` | Plugin Update Checker 5 (MIT) |
| `tests/`, `composer.json`, `phpunit.xml.dist` | Tests (not in `wp-swiper.zip`) |
| `.github/workflows` | Tests on every push; the release, once they pass |

## License

GPL-2.0-or-later. Swiper and Plugin Update Checker are MIT licensed.
