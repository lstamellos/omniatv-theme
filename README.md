# OmniaTV block theme

A lightweight news and video theme for the WordPress site editor (full site
editing). It started as the omniatv.com design without page builders and
works on any WordPress site.

## Features

- **Featured video** in place of the featured image: YouTube, Vimeo,
  Dailymotion, any PeerTube instance, self-hosted files, plus oEmbed. Players
  load on click (lightweight facade). Video posts get a play icon on cards.
  When a post has a video and no featured image, the video thumbnail is
  downloaded and used.
- **Live programme card** (off until a status address is set, with the
  PeerTube Linear TV plugin): a muted preview of what is on, the size of an
  article card, with the video's subtitles when it has any. It asks the
  player for a resolution that fits the card, 480p at most.
- **Embeds**: links to the Fediverse instances you allow (PeerTube, Mastodon and
  others) become players and post cards, and YouTube embeds use the
  privacy-enhanced address. Optional featured image and subtitle in feeds.
  Both are set under Appearance > Theme settings.
- **Whole article in the forum** (off by default, with WP Discourse): the
  topic carries the full text, folded after the first part, with the video or
  featured image on top and a link to the article first and last. For chosen
  articles or all of them.
- **Forum replies under articles** (off by default, with WP Discourse): round
  pictures, full names, quotes and link previews in the site's style, light and
  dark.
- **Forum reply form** (off by default, with WP Discourse): signed-in readers
  reply to the article's topic from the page, with a quote of the comment they
  answer. Optional featured image on new topics.
- **Checks before publishing** (off by default): title length, featured image
  (also its width and caption), minimum categories and tags, categories not
  allowed. Each one off, a warning or required, listed to the writer in the
  block editor; while something required is missing the article cannot be
  published or updated. Drafts can always be saved.
- **Telegram, once** (off by default, with WP Telegram): saving a published
  article again does not post it to the channels a second time.
- **Contributors** (off by default): a box in the post editor to name who
  else worked on an article and as what; they are listed at its end, users with
  their picture and author page.
- **Reader view and printing** (off by default): reader views (Firefox,
  Safari, Edge, read-later apps) get the whole article, with subtitle,
  picture, date, categories, source and tags. Printing gets a clean page:
  no menus, buttons, forms or related articles, light colours.
- **Cookie consent** (off by default): a banner with equal "Accept" and
  "Reject", per-category choices and a "Cookie document" block with the list and
  the switches. Third-party embeds load on click, listed scripts, Matomo and
  WooCommerce order attribution wait for consent. Stays off while Complianz is
  active; afterwards keeps its shortcodes, blocks, buttons and the choices
  visitors made. Passes the choice to the WP Consent API plugin when installed.
  While it is on, or with the "Generic (theme)" default avatar (Settings →
  Discussion), avatars are never fetched from Gravatar.
  On a network, the main site's settings apply unless a site sets its own.
- **Personal data requests** (off by default): a "Data request" block where
  visitors ask for a copy or the deletion of their data. It uses WordPress's
  own requests: confirmation by email, then Tools → Export / Erase Personal Data.
- **Toolbar on phones** (off by default): one bottom bar with contents, back to
  top and appearance, shown on the way up, in place of the floating buttons.
  With Complianz, "Cookie settings" moves to the menu and footer and the banner
  becomes a low card.
- **In-app browser notice** (off by default): readers arriving from the built-in
  browser of Facebook, Instagram, TikTok, X and similar apps see a dismissible bar
  offering to open the page in the phone's browser (message, button, hint and icon
  are settings). Never redirects on its own; detected in the browser, so pages stay
  cacheable.
- **Newspaper (tagDiv) compatibility**: reads `td_post_video`,
  `td_post_theme_settings` (subtitle, source, primary category) as they are,
  and unwraps leftover Composer shortcodes so their text still shows. It does
  not render Composer layouts: turn such pages into blocks once with
  `wp eval-file tools/newspaper-to-blocks.php apply <id>…` (from a checkout of
  this repository; see the file's header).
- Page layouts from core blocks (full-width bands, rows, feature and price
  boxes) with `otv-lay-` classes, styled only on pages that use them.
- **Author names per site** (off by default, networks only): a user can have a
  different author name on each site, e.g. per language; the account, addresses
  and posts do not change. User pictures chosen on another site of the network
  are shown too (Molongui).
- **Main author credit** (off by default, needs Molongui Authorship): when the
  main author of an article is not the account that uploaded it (a guest
  author), Yoast SEO's author tags and schema name the main author, and new
  WP Discourse topics open with that plugin's publishing username instead of
  the uploader's forum account.
- **Shop page content** (off by default): the WooCommerce shop page shows what
  is written on it instead of the product list.
- Cards, row lists, framed sections and badge titles as block styles and
  patterns; Query Loop extensions (`otvExcludeCategories`, `otvExcludeTerms`,
  `otvRelated`, `otvExcludeCurrent`).
- **Selected posts** block: cards of posts you pick yourself, searched by title
  and reordered in the editor; pinned posts are not mixed in.
- Theme blocks: featured video/image, category badge, author and date,
  byline with avatar (Molongui Authorship and Co-Authors Plus aware),
  subtitle, share buttons, menu by location (incl. off-canvas mobile menu),
  account (login / user menu, optionally with "My cart" and its item count), light/dark toggle, back to top, sub-categories,
  WooCommerce contribution banner.
- **Campaign pages**: WooCommerce products with crowdfunding enabled
  (Crowdfunding for WooCommerce) get a landing-page layout automatically:
  image beside the introduction, full-width contribution form, progress and
  long text. The `otv_is_campaign_product` filter changes which products qualify.
- Light/dark color scheme: automatic, with a per-browser override.
- Live search: a search block with the class `otv-header-search` lists
  matching articles from the third character on (keyboard and screen reader
  friendly, loaded only when used; uses ElasticPress when active). Turn it off
  with the `otv_live_search` filter.
- **Popups** (off by default): written in the block editor, each with its own
  pages, opening time (seconds, scroll or a `#popup-ID` link), days away after
  closing and end date. A native dialog and about 2 KB of script, only on pages
  that have one.
- **Sign-in page look** (off by default): logo, background, colours and extra
  CSS for `wp-login.php`.
- **Send no email** (off by default): stops all mail of the site, the
  Newsletter plugin's included (queued newsletters wait).
- **Latin addresses** (off until set): Greek slugs of posts, pages, media,
  terms and authors are saved in Latin characters. `wp otv latin-slugs` lists what would
  change among the existing ones, and with `--apply` converts them, adds 301
  redirects to the Redirection plugin and writes a file that `--rollback` reads.
- **Search engines** (each off until set): a news sitemap of the last two days
  (`news-sitemap.xml`), video data and a video sitemap for featured videos,
  `hreflang` links between an article and its translation on the same network
  (only for articles linked in the editor), a front page heading for search
  engines and screen readers, and old `/category/…` addresses sent to the
  category instead of a guessed article, and pictures of an article that have
  no alternative text described by their caption or the article title. With Yoast SEO the sitemaps join its
  index. Category, topic and author pages without a description
  can be given one.
- The settings are under Appearance > Theme settings, grouped in tabs (look and
  front page, articles, video and embeds, share buttons, forum, WooCommerce,
  phones, statistics). Small site switches, all off until set:
  a posts page listed by date only (no sticky posts on top), liveblog
  auto-archive days, WebP for generated image sizes, a campaign
  product category, the Matomo tracking code, Yoast's Greek word count, and a
  single sign-in button on the signed-out My Account page.
- Maintenance mode (off until set): visitors get one page with status 503,
  whoever may write posts keeps working. The page is the "Maintenance"
  template in the site editor. Empty any page cache or CDN after switching.
- Classic menu locations, so existing menus keep working.
- **Support product** (Subscriptions For WooCommerce with Product Open
  Pricing, off until set in Theme settings): paid every month or once, with a
  short form (`[otv_support_form]`), changes from the cart and checkout, and a
  "change to monthly" button for older plans.
- Template part slots for site-specific content: `post-before`, `post-after`.
- A **Footer information** widget area at the bottom of the footer, for
  ownership, registration numbers and the licence of the content (empty, and
  not shown, until filled under Appearance → Widgets). The shortcode
  `[otv_year]` shows the current year, for a copyright line.

Site-specific content (logo, menus, social links, footer text, fonts, home
page sections) is set in the site editor and stored in the database, never in
the theme.

## Design

One design, in light, dark and automatic colours, built from the theme's
blocks.

- "List header" shows the name, description, article count, RSS and series
  links of a list. A topics page is any page with a "Stories (tiles)" block in
  the "index" layout.
- Fonts: the ones set under Appearance > Editor > Styles (body, headings,
  light). Without any, the design uses Inter and Manrope.
- Menus: "Header main bar", "Mobile menu", "Front page: topic chips" and the
  three footer locations.
- The front page: a static front page shows its own content, edited in the
  page editor. Insert the pattern "Front page: opening" at
  the top of it (topic chips, leading articles, latest, live TV, support box,
  topic tiles). A topic box or the topic
  strip with no topics set picks the recently active ones. A front page that
  lists posts is the theme's posts list.
  A heading of style "Badge title" right above a Query Loop links to that
  list's page and, on this front page, gets an "All →" link at its side. When
  the lists under it lead to different pages, link the heading by hand. Above
  a Discourse topic list the side link is "Join the community →", to the forum
  address set in WP Discourse, in place of the block's own link under the list.
- Support button address, crowdfunding product and a logo for light
  backgrounds are theme settings.
- Checkout and plain pages keep their content, inside the header and footer.
- Day, month and year archives use the list layout, with an archive calendar
  ("Archive calendar" block) beside the posts page.

## Fonts

To use your own fonts, install them in Appearance > Editor > Styles >
Typography (Font Library), then point the theme's font roles to them in your
global styles:

```json
"settings": { "custom": { "font": {
  "body": "var(--wp--preset--font-family--my-body)",
  "heading": "var(--wp--preset--font-family--my-heading)",
  "light": "var(--wp--preset--font-family--my-light)",
  "headingWeight": "400"
} } }
```

## Updates

The theme updates itself through WordPress from this repository's GitHub
releases (header `Update URI`). To release: bump `Version` in `style.css`,
commit, then push a tag `vX.Y.Z`. The workflow checks the tag against the
version, builds `omniatv-theme.zip` and publishes the release; sites see the
update within a few hours (or at once with "Check again" under Dashboard >
Updates).

If the repository is private, add a read-only fine-grained token to
`wp-config.php`:

```php
define( 'OTV_GITHUB_TOKEN', 'github_pat_...' );
```

## Development

- `tools/build_templates.py` generates templates, parts and loop patterns.
  Edit it, not the generated files, then run it.
- `tools/visual-check/` builds a throwaway site and compares what the editors
  show with what the site shows. It runs on every pull request; locally:
  `tools/visual-check/setup.sh /tmp/otv/site`, serve it with
  `php -S localhost:8089 -t /tmp/otv/site`, then
  `node tools/visual-check/check.js /tmp/otv/site` (needs Playwright).
- Requirements: WordPress 6.8+, PHP 8.1+.

License: GPL-2.0-or-later. Icons: Simple Icons (CC0), Lucide (ISC). Default
fonts: Inter and Manrope (SIL Open Font License, `assets/fonts/`).
