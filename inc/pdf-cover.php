<?php
/**
 * PDF covers: a paragraph or list item with the class "haeusel-pdf-cover" (block settings >
 * Advanced > Additional CSS class) shows a small cover of the first PDF it links,
 * taken from the preview image WordPress makes on upload. The cover links to the PDF
 * too, but is hidden from keyboard and screen readers, as the text link says it all.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Pdf_Cover;

defined( 'ABSPATH' ) || exit;

$add_cover = function ( $html, $block ) {
		if ( ! preg_match( '/(^|\s)haeusel-pdf-cover(\s|$)/', $block['attrs']['className'] ?? '' ) ) {
			return $html;
		}
		$p = new \WP_HTML_Tag_Processor( $html );
		$url = null;
		while ( $p->next_tag( 'a' ) ) {
			$href = (string) $p->get_attribute( 'href' );
			if ( preg_match( '/\.pdf($|[?#])/i', $href ) ) {
				$url = $href;
				break;
			}
		}
		$id = 0;
		if ( $url ) {
			$plain = strtok( $url, '?#' );
			// File names with umlauts are linked percent-encoded, and may be stored decomposed (NFD).
			foreach ( array_unique( [ $plain, rawurldecode( $plain ), \Normalizer::normalize( rawurldecode( $plain ), \Normalizer::FORM_D ) ] ) as $try ) {
				$id = $try ? attachment_url_to_postid( $try ) : 0;
				if ( $id ) {
					break;
				}
			}
		}
		$img = $id ? wp_get_attachment_image(
			$id,
			'medium',
			false,
			[
				'alt'     => '',
				'class'   => 'haeusel-pdf-cover__img',
				'sizes'   => '120px',
				'loading' => 'lazy',
			]
		) : '';
		if ( ! $img ) {
			return $html; // external PDF or no preview: plain link as before
		}
		$cover = sprintf(
			'<a class="haeusel-pdf-cover__link" href="%s" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">%s</a>',
			esc_url( $url ),
			$img
		);
		return preg_replace( '/^(\s*<(?:p|li)\b[^>]*>)/', '$1' . str_replace( [ '\\', '$' ], [ '\\\\', '\\$' ], $cover ), $html, 1 );
};
add_filter( 'render_block_core/paragraph', $add_cover, 10, 2 );
add_filter( 'render_block_core/list-item', $add_cover, 10, 2 );
