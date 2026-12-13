<?php
/**
 * Plugin Name:       Simple Bookmarking
 * Plugin URI:        https://kalam.games/
 * Description:       This is a simple social bookmarking sharing widget, which will be available in each post & pages with link icon to share your post and pages with popular social bookmarking engines.
 * Version:           2.0.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            Thamizhchelvan
 * Author URI:        http://thamizhchelvan.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-bookmarking
 *
 * @package Simple_Bookmarking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SIMPLE_BOOKMARKING_VERSION', '2.0.0' );

/**
 * Enqueue front-end styles for the bookmarking bar on singular posts and pages.
 *
 * @return void
 */
function simple_bookmarking_enqueue_styles() {
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return;
	}

	wp_enqueue_style(
		'simple-bookmarking',
		plugins_url( 'assets/css/simple-bookmarking.css', __FILE__ ),
		array(),
		SIMPLE_BOOKMARKING_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'simple_bookmarking_enqueue_styles' );

/**
 * Append social bookmarking icons to post and page content.
 *
 * @param string $content Post content.
 * @return string
 */
function simple_bookmarking_add_icons( $content ) {
	if ( is_admin() || is_feed() || ! is_singular( array( 'post', 'page' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post = get_post();
	if ( ! $post instanceof WP_Post ) {
		return $content;
	}

	$post_title = rawurlencode( wp_strip_all_tags( get_the_title( $post ) ) );
	$permalink  = get_permalink( $post );

	if ( ! $permalink ) {
		return $content;
	}

	$post_url   = rawurlencode( $permalink );
	$media_url  = has_post_thumbnail( $post ) ? rawurlencode( (string) get_the_post_thumbnail_url( $post, 'full' ) ) : '';

	$pinterest_url = 'https://pinterest.com/pin/create/button/?url=' . $post_url . '&description=' . $post_title;
	if ( '' !== $media_url ) {
		$pinterest_url .= '&media=' . $media_url;
	}

	$social_sites = array(
		'facebook'  => array(
			'label' => __( 'Facebook', 'simple-bookmarking' ),
			'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $post_url,
		),
		'x'         => array(
			'label' => __( 'X', 'simple-bookmarking' ),
			'url'   => 'https://x.com/intent/tweet?url=' . $post_url . '&text=' . $post_title,
		),
		'reddit'    => array(
			'label' => __( 'Reddit', 'simple-bookmarking' ),
			'url'   => 'https://www.reddit.com/submit?url=' . $post_url . '&title=' . $post_title,
		),
		'pinterest' => array(
			'label' => __( 'Pinterest', 'simple-bookmarking' ),
			'url'   => $pinterest_url,
		),
	);

	/**
	 * Filter the social bookmarking sites list.
	 *
	 * @param array   $social_sites Associative array of site slug => array( 'label' => ..., 'url' => ... ).
	 * @param WP_Post $post         Current post object.
	 */
	$social_sites = apply_filters( 'simple_bookmarking_sites', $social_sites, $post );

	if ( ! is_array( $social_sites ) || empty( $social_sites ) ) {
		return $content;
	}

	$links = array();

	foreach ( $social_sites as $site => $data ) {
		if ( ! is_array( $data ) || empty( $data['url'] ) ) {
			continue;
		}

		$site_slug = sanitize_key( $site );
		$label     = ! empty( $data['label'] ) ? $data['label'] : ucfirst( $site_slug );
		$icon_html = simple_bookmarking_get_icon_html( $site_slug, $label, $data );

		$links[] = sprintf(
			'<a class="simple-bookmarking-link simple-bookmarking-link--%1$s" rel="nofollow noopener noreferrer" target="_blank" href="%2$s" title="%3$s" aria-label="%3$s">%4$s</a>',
			esc_attr( $site_slug ),
			esc_url( $data['url'] ),
			/* translators: %s: social media site name. */
			esc_attr( sprintf( __( 'Share on %s', 'simple-bookmarking' ), $label ) ),
			$icon_html
		);
	}

	if ( empty( $links ) ) {
		return $content;
	}

	$widget = '<div class="simple-bookmarking-bar">' . implode( ' <span class="simple-bookmarking-sep" aria-hidden="true">|</span> ', $links ) . '</div>';

	return $content . $widget;
}
add_filter( 'the_content', 'simple_bookmarking_add_icons' );

/**
 * Return inline SVG icon markup for built-in social sites, or an img fallback for custom sites.
 *
 * @param string $site_slug Sanitized site slug.
 * @param string $label     Human-readable site label.
 * @param array  $data      Site config array.
 * @return string
 */
function simple_bookmarking_get_icon_html( $site_slug, $label, $data = array() ) {
	$icons = array(
		'facebook'  => '<svg class="simple-bookmarking-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.77l-.44 2.89h-2.33v6.99A10 10 0 0 0 22 12Z"/></svg>',
		'x'         => '<svg class="simple-bookmarking-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.24 2.25h3.31l-7.23 8.26L22.82 21.75h-6.66l-5.22-6.82-5.97 6.82H1.66l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23Zm-1.16 17.52h1.83L7.08 4.13H5.11l11.97 15.64Z"/></svg>',
		'instagram' => '<svg class="simple-bookmarking-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2Zm0 1.5A4.25 4.25 0 0 0 3.5 7.75v8.5a4.25 4.25 0 0 0 4.25 4.25h8.5a4.25 4.25 0 0 0 4.25-4.25v-8.5a4.25 4.25 0 0 0-4.25-4.25h-8.5Zm8.95 2.3a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 1.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/></svg>',
		'reddit'    => '<svg class="simple-bookmarking-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm5.8 11.4a1.5 1.5 0 0 1-.44 1.07c.04.22.06.45.06.68 0 2.35-2.43 4.25-5.42 4.25s-5.42-1.9-5.42-4.25c0-.23.02-.46.06-.68A1.52 1.52 0 0 1 6.2 13.4a1.54 1.54 0 0 1 2.48-1.22 6.8 6.8 0 0 1 3.1-.88l.59-2.76a.38.38 0 0 1 .45-.29l1.94.41a1.08 1.08 0 1 1-.16.75l-1.56-.33-.5 2.34a6.75 6.75 0 0 1 3.04.88 1.54 1.54 0 0 1 2.22 1.1ZM9.8 13.6a1.05 1.05 0 1 0 1.05 1.05 1.05 1.05 0 0 0-1.05-1.05Zm4.4 0a1.05 1.05 0 1 0 1.05 1.05 1.05 1.05 0 0 0-1.05-1.05Zm-4.18 3.24a.38.38 0 0 0 .53.01 3.36 3.36 0 0 0 2.9 0 .38.38 0 1 0-.52-.55 2.61 2.61 0 0 1-2.38 0 .38.38 0 0 0-.53.54Z"/></svg>',
		'pinterest' => '<svg class="simple-bookmarking-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 0 0-3.64 19.31c-.05-.82-.1-2.08.02-2.97.11-.81.72-5.12.72-5.12s-.18-.37-.18-.92c0-.86.5-1.51 1.12-1.51.53 0 .78.4.78.87 0 .53-.34 1.32-.51 2.06-.15.61.31 1.11.91 1.11 1.09 0 1.93-1.15 1.93-2.81 0-1.47-1.06-2.5-2.57-2.5a2.65 2.65 0 0 0-2.77 2.66c0 .53.2 1.09.46 1.4a.18.18 0 0 1 .04.18l-.17.7c-.03.11-.09.14-.21.08-.79-.37-1.28-1.52-1.28-2.45 0-1.99 1.45-3.82 4.18-3.82 2.19 0 3.9 1.56 3.9 3.65 0 2.18-1.37 3.93-3.28 3.93-.64 0-1.24-.33-1.45-.73l-.39 1.5c-.14.55-.53 1.24-.79 1.66A10 10 0 1 0 12 2Z"/></svg>',
	);

	if ( isset( $icons[ $site_slug ] ) ) {
		return $icons[ $site_slug ];
	}

	if ( ! empty( $data['icon'] ) ) {
		return sprintf(
			'<img src="%1$s" alt="%2$s" class="simple-bookmarking-icon" />',
			esc_url( $data['icon'] ),
			esc_attr( $label )
		);
	}

	return esc_html( $label );
}

/**
 * Backwards-compatible alias for add_bookmark_icons().
 *
 * @param string $content Post content.
 * @return string
 */
function add_bookmark_icons( $content ) {
	return simple_bookmarking_add_icons( $content );
}
