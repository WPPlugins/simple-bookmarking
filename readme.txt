=== Simple Social Bookmarking Plugin ===
Author: thamizhchelvan
Contributors: thamizhchelvan
Donate link: http://www.online-shopping-reviews.co.uk/
Tags: social, share, seo, facebook, x
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Will add bookmark icon for each post and page to share with popular social bookmarking sites.

== Description ==

Will add bookmark icon for each post and page to share with popular social bookmarking sites.

== Installation ==

1. Upload the `simple-bookmarking` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress

== Changelog ==

= 2.0.0 =
* Added `ABSPATH` direct-access guard.
* Switched `add_action('the_content', ...)` to `add_filter('the_content', ...)` with `in_the_loop()` and `is_main_query()` checks.
* Fixed broken HTML caused by `substr(..., -4)` stripping the closing `>` of `</a>`.
* Replaced hardcoded `siteurl` icon paths with `plugins_url()` and inline `onclick="javascript:window.open(...)"` with escaped `href` + `target="_blank"` + `rel="nofollow noopener noreferrer"`.
* Enqueued front-end CSS via `wp_enqueue_scripts` and added i18n support.
