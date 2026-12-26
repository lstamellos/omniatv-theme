# Full article in the Discourse topic (approved 2026-12-26)

Intent: readers on the forum see the whole article, with the original linked first and last.

- Topic text: original link; featured video (player) or featured image; first part of the
  article (up to the "More" block, else about 1500 characters); the rest inside a
  "rest of the article" fold; original link again. Over Discourse's post limit: cut at a
  block boundary with a "read the rest" link.
- Setting (Appearance > Theme settings): off (default), chosen articles only, all.
- Only the first post's text changes, through WP Discourse's `discourse_publish_format_html`.
  Login (DiscourseConnect), comments and the plugin's settings are untouched.
- Password or members-only articles, and any error, keep the plugin's own excerpt format.

Approaches considered: WP Discourse "full post content" (no fold, no video, layout markup
breaks in the forum); Discourse's embed "show full post" (scrapes the page, no control);
building the text in the theme (chosen).

Testing: no test publications. Preview first, then update existing topics with WP
Discourse's "Update Discourse Topic" for chosen articles.
