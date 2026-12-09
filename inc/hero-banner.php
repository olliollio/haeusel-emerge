<?php
/**
 * Random title banner.
 *
 * A gallery block with the class "haeusel-hero-banner" on the homepage
 * ("Titelbilder (zufällig)") holds the pool of banner photos. Editors add or
 * remove photos there like in any gallery. On the front end only one of them,
 * picked at random on every page load, is shown at full width:
 *
 * - on the homepage in place of that gallery;
 * - on every other page (pages, posts, archives, search, 404) in place of an
 *   empty group block with the class "haeusel-random-banner", which the child
 *   theme's page patterns put above the title.
 *
 * Text never sits on the photo, so it stays legible.
 * Note: with a full-page cache the pick would be frozen until the cache expires.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Hero_Banner;

const POOL_CLASS        = 'haeusel-hero-banner';
const PLACEHOLDER_CLASS = 'haeusel-random-banner';

add_filter( 'pre_render_block', __NAMESPACE__ . '\\render', 10, 2 );

/**
 * Short-circuits the pool gallery and the placeholder group: renders one random image.
 *
 * @param string|null $pre    Pre-rendered content (null to render normally).
 * @param array       $parsed Parsed block.
 * @return string|null
 */
function render( $pre, $parsed ) {
	if ( null !== $pre ) {
		return $pre;
	}
	$name = $parsed['blockName'] ?? '';
	if ( 'core/gallery' === $name && has_class( $parsed, POOL_CLASS ) ) {
		return banner_html( pool_from_gallery( $parsed ), $parsed['attrs']['align'] ?? '' );
	}
	if ( 'core/group' === $name && has_class( $parsed, PLACEHOLDER_CLASS ) ) {
		return banner_html( front_page_pool(), 'full', 'is-page-banner' );
	}
	return $pre;
}

/**
 * Whether a parsed block carries a given custom class.
 *
 * @param array  $parsed Parsed block.
 * @param string $class  Class name.
 * @return bool
 */
function has_class( $parsed, $class ) {
	$classes = preg_split( '/\s+/', (string) ( $parsed['attrs']['className'] ?? '' ) );
	return in_array( $class, $classes, true );
}

/**
 * Image IDs and alt texts of the images in a gallery block.
 *
 * @param array $gallery Parsed gallery block.
 * @return array<int, array{id:int, alt:string}>
 */
function pool_from_gallery( $gallery ) {
	$pool = [];
	foreach ( $gallery['innerBlocks'] ?? [] as $inner ) {
		$id = (int) ( $inner['attrs']['id'] ?? 0 );
		if ( 'core/image' === $inner['blockName'] && $id && wp_attachment_is_image( $id ) ) {
			$pool[] = [ 'id' => $id, 'alt' => alt_from_html( $inner['innerHTML'] ?? '' ) ];
		}
	}
	return $pool;
}

/**
 * The pool gallery on the static front page (searched at any nesting depth).
 *
 * @return array<int, array{id:int, alt:string}>
 */
function front_page_pool() {
	static $pool = null;
	if ( null !== $pool ) {
		return $pool;
	}
	$pool    = [];
	$page_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( ! $page_id ) {
		return $pool;
	}
	$stack = parse_blocks( (string) get_post_field( 'post_content', $page_id, 'raw' ) );
	while ( $stack ) {
		$block = array_shift( $stack );
		if ( 'core/gallery' === $block['blockName'] && has_class( $block, POOL_CLASS ) ) {
			$pool = pool_from_gallery( $block );
			break;
		}
		array_push( $stack, ...( $block['innerBlocks'] ?? [] ) );
	}
	return $pool;
}

/**
 * Markup for one random banner from a pool.
 *
 * @param array  $pool     Pool from pool_from_gallery().
 * @param string $align    Block alignment ('full', 'wide' or '').
 * @param string $modifier Extra class.
 * @return string
 */
function banner_html( $pool, $align = '', $modifier = '' ) {
	if ( ! $pool ) {
		return '';
	}
	$pick = $pool[ array_rand( $pool ) ];
	$img  = wp_get_attachment_image(
		$pick['id'],
		'full',
		false,
		[
			'class'         => 'haeusel-hero-banner__image',
			// Mood picture: decorative unless the editor wrote an alt text in the gallery.
			'alt'           => $pick['alt'],
			'sizes'         => '100vw',
			'loading'       => false,
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		]
	);

	$classes = [ POOL_CLASS ];
	if ( $align ) {
		$classes[] = 'align' . sanitize_html_class( $align );
	}
	if ( $modifier ) {
		$classes[] = sanitize_html_class( $modifier );
	}
	return sprintf( '<figure class="%s">%s</figure>', esc_attr( implode( ' ', $classes ) ), $img );
}

/**
 * Reads the alt text the editor entered on an image inside the gallery.
 *
 * @param string $html Inner image block HTML.
 * @return string
 */
function alt_from_html( $html ) {
	$tags = new \WP_HTML_Tag_Processor( $html );
	return $tags->next_tag( 'img' ) ? (string) $tags->get_attribute( 'alt' ) : '';
}
