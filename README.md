| `taelektro/models` | the speaker model index, driven by post meta |
# TA Elektro — WordPress block theme

The theme for [taelektro.sk](https://www.taelektro.sk/), an electronic parts shop
of the *rádioamatér* kind in Košice. It sells components, sound equipment, and
hi-fi speakers built in the shop.

This is a **bespoke theme for one site**, not a general-purpose one. It hardcodes
the shop's address, opening hours, product-line copy and category slugs, and
embeds the brand wordmark — so it is deliberately *not* submitted to the
wordpress.org theme directory, which is for themes intended for public reuse.
Updates are served from this repository instead (see [Releases](#releases)).

- WordPress 6.6+ (developed against 7.1), PHP 8.0+
- No plugins required
- No build step for CSS or JS — the theme ships what it serves

## Design

An instrument panel, drawn from the tension between the 1900s art-nouveau
wordmark and the electronic test gear the site writes about.

| Token | Value | Note |
|---|---|---|
| panel | `#14150F` | dark olive enamel — the wordmark's own background, not black |
| brass | `#AC8E00` | sampled from the wordmark; used on dark only |
| brass-ink | `#756000` | darker brass for small text on paper (`brass` is 2.68:1 there and fails AA) |
| paper | `#EDECE6` | cool grey-ivory faceplate |
| ink | `#1A1C17` | body text |
| graphite | `#5F6259` | captions and tick marks |

Type is self-hosted **Fraunces** (display), **IBM Plex Sans** (body) and
**IBM Plex Mono** (panel markings). The faces are declared in
`assets/fonts.css`, **not** in `theme.json`, so the Google `unicode-range` split
survives: Slovak `ľ ĺ ŕ ď ť ň ô ä` live in the Latin-Extended woff2, and dropping
the ranges silently falls back to a system face on exactly those characters.

The wordmark (`assets/img/wordmark.svg`) is vector-traced from the shop's
original 2011 header bitmap, so it is the same lettering, resolution-independent
and recolourable via `currentColor`.

### Structure

- **Homepage** — shopfront band (photographs of the shop, crossfading), the three
  product lines, a shelf index of categories, then a contact sheet of articles.
  The images are the index because most articles are photo sets.
- **Article** — prose at a 44rem measure with a metadata rail beside it, and
  galleries breaking out to the full width, announced by a labelled rule.
- **Signature** — an engraved meter scale (`.ta-scale`) with a pulse of brass
  travelling along it, under the masthead and above the footer, nowhere else.

Everything respects `prefers-reduced-motion`.

## Blocks

Dynamic blocks are registered in `functions.php`; none require configuration in
templates.

| Block | Purpose |
|---|---|
| `taelektro/logo` | the wordmark, wrapped in `h1` on the front page only |
| `taelektro/nav` | the main menu as a flat row |
| `taelektro/shopfront` | crossfading shop photographs with an address plate |
| `taelektro/lines` | the three product lines |
| `taelektro/shelves` | every category with its count |
| `taelektro/models` | the speaker model index |
| `taelektro/rail` | article metadata and a "where to find it" plate |
| `taelektro/tilemeta` | contact-sheet tile markings |
| `taelektro/meta` | article date, category and photograph count |

Several read post meta so content drives them rather than markup:
`_taelektro_shopfront`, `_taelektro_line`, `_taelektro_model*`.

## Adding a speaker model

Edit the article, open the **Reprosústava (vlastná výroba)** panel in the post
sidebar and fill in the designation, order, one-line summary and optional badge.
Setting a designation puts the article into the index on the Vlastná výroba page;
clearing it takes the article out. There is no separate list to maintain.

Those fields are protected post meta (`_taelektro_model*`), which WordPress hides
from the Custom Fields panel — `inc/model-meta.php` registers them for REST and
`assets/js/model-panel.js` draws the panel in plain JavaScript, so the theme
still needs no build step.

## Releases

Updates reach the site through the `Update URI` header in `style.css` and
WordPress's `update_themes_{hostname}` filter (core 6.1+), answered by
`inc/updater.php`. No plugin is involved.

Releasing is a version bump — GitHub Actions does the rest:

```bash
# edit style.css -> Version: 1.0.1
git commit -am "release 1.0.1" && git push
```

The [Release workflow](.github/workflows/release.yml) builds the archive, cuts
the tag and release, and publishes `update.json`. It skips silently if a tag for
that version already exists, so re-running is harmless.

To build locally without releasing:

```bash
bash build.sh          # writes dist/taelektro.zip and dist/update.json
```

`update.json` in the default branch is what the site reads, so a release is only
live once that file is pushed.

**The zip must have `taelektro` as its root folder.** GitHub's auto-generated
release zips unpack to `repo-tag/`, which WordPress installs as a *second* theme
instead of updating this one — which is why `build.sh` builds the archive rather
than relying on GitHub's.

To see a pending update immediately instead of waiting for the 12-hour check:

```bash
wp site transient delete update_themes
```

## Licence

GPL-2.0-or-later. The TA ELEKTRO name and wordmark are the shop's own and are not
covered by that licence.
