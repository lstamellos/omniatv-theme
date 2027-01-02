<?php
/**
 * OmniaTV block theme bootstrap.
 *
 * @package omniatv-theme
 */

defined( 'ABSPATH' ) || exit;

define( 'OTV_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );
define( 'OTV_DIR', get_template_directory() );
define( 'OTV_URI', get_template_directory_uri() );

require_once OTV_DIR . '/inc/setup.php';
require_once OTV_DIR . '/inc/helpers.php';
require_once OTV_DIR . '/inc/avatar.php';
require_once OTV_DIR . '/inc/featured-video.php';
require_once OTV_DIR . '/inc/newspaper-compat.php';
require_once OTV_DIR . '/inc/layouts.php';
require_once OTV_DIR . '/inc/shop-page.php';
require_once OTV_DIR . '/inc/upgrade.php';
require_once OTV_DIR . '/inc/edit-button.php';
require_once OTV_DIR . '/inc/contributors.php';
require_once OTV_DIR . '/inc/checklist.php';
require_once OTV_DIR . '/inc/telegram.php';
require_once OTV_DIR . '/inc/blocks.php';
require_once OTV_DIR . '/inc/stream-card.php';
require_once OTV_DIR . '/inc/series-links.php';
require_once OTV_DIR . '/inc/lightbox.php';
require_once OTV_DIR . '/inc/custom-css.php';
require_once OTV_DIR . '/inc/share.php';
require_once OTV_DIR . '/inc/rel-me.php';
require_once OTV_DIR . '/inc/embeds.php';
require_once OTV_DIR . '/inc/feed.php';
require_once OTV_DIR . '/inc/settings.php';
require_once OTV_DIR . '/inc/design.php';
require_once OTV_DIR . '/inc/stories.php';
require_once OTV_DIR . '/inc/lists.php';
require_once OTV_DIR . '/inc/calendar.php';
require_once OTV_DIR . '/inc/readable.php';
require_once OTV_DIR . '/inc/reading.php';
require_once OTV_DIR . '/inc/liveblog.php';
require_once OTV_DIR . '/inc/widgets.php';
require_once OTV_DIR . '/inc/query.php';
require_once OTV_DIR . '/inc/schedule.php';
require_once OTV_DIR . '/inc/excerpt-fill.php';
require_once OTV_DIR . '/inc/color-scheme.php';
require_once OTV_DIR . '/inc/integrations.php';
require_once OTV_DIR . '/inc/campaign.php';
require_once OTV_DIR . '/inc/badges.php';
require_once OTV_DIR . '/inc/cart-link.php';
require_once OTV_DIR . '/inc/live-search.php';
require_once OTV_DIR . '/inc/post-views.php';
require_once OTV_DIR . '/inc/site-options.php';
require_once OTV_DIR . '/inc/forum-topic.php';
require_once OTV_DIR . '/inc/forum-comments.php';
require_once OTV_DIR . '/inc/forum-reply.php';
require_once OTV_DIR . '/inc/forum-language.php';
require_once OTV_DIR . '/inc/subscription-form.php';
require_once OTV_DIR . '/inc/subscription-frequency.php';
require_once OTV_DIR . '/inc/subscription-cart.php';
require_once OTV_DIR . '/inc/subscription-switch.php';
require_once OTV_DIR . '/inc/subscription-roles.php';
require_once OTV_DIR . '/inc/subscription-expiry.php';
require_once OTV_DIR . '/inc/inapp-browser.php';
require_once OTV_DIR . '/inc/mobile-bar.php';
require_once OTV_DIR . '/inc/author-names.php';
require_once OTV_DIR . '/inc/author-credit.php';
require_once OTV_DIR . '/inc/maintenance.php';
require_once OTV_DIR . '/inc/email-switch.php';
require_once OTV_DIR . '/inc/login-page.php';
require_once OTV_DIR . '/inc/popups.php';
require_once OTV_DIR . '/inc/consent.php';
require_once OTV_DIR . '/inc/consent-embeds.php';
require_once OTV_DIR . '/inc/consent-document.php';
require_once OTV_DIR . '/inc/consent-settings.php';
require_once OTV_DIR . '/inc/data-request.php';
require_once OTV_DIR . '/inc/seo.php';
require_once OTV_DIR . '/inc/slugs.php';
require_once OTV_DIR . '/inc/alt-text.php';
require_once OTV_DIR . '/inc/updater.php';
