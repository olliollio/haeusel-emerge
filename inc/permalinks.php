<?php
/**
 * Internal links as readable addresses.
 *
 * Content, menus and template parts link to pages by id (/?page_id=105). That
 * always finds the page, even after its address changed. On output these links
 * become the page's current permalink, so visitors see readable addresses and
 * no link goes through a redirect.
 *
 * @package haeusel-emerge
 */

defined( 'ABSPATH' ) || exit;

function haeusel_pretty_page_links( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, '?page_id=' ) || ! get_option( 'permalink_structure' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'~(\shref=")(?:' . preg_quote( untrailingslashit( home_url() ), '~' ) . ')?/?\?page_id=(\d+)(#[^"]*)?"~',
		function ( $m ) {
			$id = (int) $m[2];
			if ( 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
				return $m[0];
			}
			return $m[1] . esc_url( get_permalink( $id ) ) . ( $m[3] ?? '' ) . '"';
		},
		$html
	);
}
add_filter( 'the_content', 'haeusel_pretty_page_links', 99 );
add_filter( 'render_block_core/navigation', 'haeusel_pretty_page_links', 99 );
add_filter( 'render_block_core/template-part', 'haeusel_pretty_page_links', 99 );
