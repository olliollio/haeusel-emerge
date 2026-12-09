<?php
/**
 * Maps Emerge's hard-coded demo colours and fonts to the school's logo palette.
 *
 * The parent's patterns hard-code its original purple (#92278f) and yellow (#ffc000)
 * plus Amatic SC / Jost. They are rewritten when WordPress loads them, so the
 * inserter, the site editor and any template that renders them only ever show the
 * logo colours, also after a parent theme update. transform() also works on any
 * other block markup (post content, template parts).
 *
 * The logo colours are all light, so whatever ends up on them gets the dark text grey.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Legacy;

/** Palette slugs that need dark text on top. */
const LIGHT_BACKGROUNDS = [ 'primary', 'highlight', 'orange', 'light-blue', 'base', 'alter' ];

const FONT_MAP = [
	'amatic-sc' => 'playwrite-de-grund',
	'jost'      => 'nunito',
];

/** Strings that mark a pattern as needing the rewrite. */
const TRIGGERS = [ '#92278f', '#ffc000', 'amatic-sc', 'jost', '"overlayColor":"black"' ];

/**
 * Purple surfaces do not all become the same colour: sections get a calmer logo
 * colour of their own, buttons and everything else get turquoise.
 */
function purple_to_slug( array $block, string $context ): string {
	if ( 'core/button' === $block['blockName'] ) {
		return 'primary';
	}
	$sections = [
		'emerge-preschool/callback' => 'orange',
		'emerge-preschool/classes'  => 'light-blue',
	];
	return $sections[ $context ] ?? 'primary';
}

function map_html( array &$block, callable $fn ): void {
	foreach ( $block['innerContent'] as $i => $piece ) {
		if ( is_string( $piece ) ) {
			$block['innerContent'][ $i ] = $fn( $piece );
		}
	}
	if ( isset( $block['innerHTML'] ) ) {
		$block['innerHTML'] = $fn( $block['innerHTML'] );
	}
}

/** Removes one inline declaration ("prop:value") from style attributes. */
function remove_declaration( string $html, string $decl ): string {
	$q    = preg_quote( $decl, '/' );
	$html = preg_replace( '/style="' . $q . ';?/i', 'style="', $html );
	$html = preg_replace( '/;' . $q . '(?=[;"])/i', '', $html );
	return str_replace( ' style=""', '', $html );
}

/** Puts $class in front of the first $before class token (both whole tokens). */
function add_class_before( string $html, string $class, string $before ): string {
	return preg_replace( '/(?<=[" ])' . preg_quote( $before, '/' ) . '(?=[" ])/', $class . ' ' . $before, $html, 1 );
}

function unset_empty( array &$attrs, array $path ): void {
	$ref = &$attrs;
	foreach ( array_slice( $path, 0, -1 ) as $key ) {
		if ( ! isset( $ref[ $key ] ) || ! is_array( $ref[ $key ] ) ) {
			return;
		}
		$ref = &$ref[ $key ];
	}
	unset( $ref[ end( $path ) ] );
	// Drop parents that became empty, deepest first.
	for ( $depth = count( $path ) - 1; $depth > 0; $depth-- ) {
		$ref = &$attrs;
		$sub = array_slice( $path, 0, $depth );
		foreach ( array_slice( $sub, 0, -1 ) as $key ) {
			$ref = &$ref[ $key ];
		}
		if ( isset( $ref[ end( $sub ) ] ) && array() === $ref[ end( $sub ) ] ) {
			unset( $ref[ end( $sub ) ] );
		}
	}
}

/**
 * @param array  $block      Parsed block.
 * @param string $context    Pattern slug (decides which colour purple sections get).
 * @param string $parent_bg  Palette slug of the surface the block sits on, or 'dark'.
 */
function fix_block( array $block, string $context, string $parent_bg = 'base' ): array {
	if ( empty( $block['blockName'] ) ) {
		return $block;
	}
	$a = $block['attrs'];

	// 1. Hard-coded backgrounds -> palette slugs.
	$own_bg = null;
	$bg     = strtolower( $a['style']['color']['background'] ?? '' );
	if ( '#92278f' === $bg || '#ffc000' === $bg ) {
		$own_bg = '#ffc000' === $bg ? 'highlight' : purple_to_slug( $block, $context );
		unset_empty( $a, [ 'style', 'color', 'background' ] );
		$a['backgroundColor'] = $own_bg;
		map_html(
			$block,
			function ( $h ) use ( $bg, $own_bg ) {
				$h = remove_declaration( $h, 'background-color:' . $bg );
				if ( false !== strpos( $h, ' has-text-color has-background' ) ) {
					return add_class_before( $h, "has-$own_bg-background-color", 'has-text-color' );
				}
				return add_class_before( $h, "has-$own_bg-background-color", 'has-background' );
			}
		);
	} elseif ( ! empty( $a['backgroundColor'] ) ) {
		$own_bg = $a['backgroundColor'];
	} elseif ( 'core/cover' === $block['blockName'] ) {
		$own_bg = ( $a['isDark'] ?? true ) ? 'dark' : 'base';
	}
	// 1b. No pure black: cover overlays use the text grey instead.
	if ( 'core/cover' === $block['blockName'] && 'black' === ( $a['overlayColor'] ?? '' ) ) {
		$a['overlayColor'] = 'contrast';
		map_html( $block, fn( $h ) => str_replace( 'has-black-background-color', 'has-contrast-background-color', $h ) );
	}

	$bg_here = $own_bg ?? $parent_bg;
	$light   = in_array( $bg_here, LIGHT_BACKGROUNDS, true );

	// 2. White text on a light surface -> dark text.
	if ( $light && 'base' === ( $a['textColor'] ?? '' ) ) {
		$a['textColor'] = 'accent';
		map_html( $block, fn( $h ) => str_replace( 'has-base-color', 'has-accent-color', $h ) );
	}
	if ( $light && 'var:preset|color|base' === ( $a['style']['elements']['link']['color']['text'] ?? '' ) ) {
		$a['style']['elements']['link']['color']['text'] = 'var:preset|color|accent';
	}

	// 3. Yellow text: unreadable on white, fine on dark.
	if ( '#ffc000' === strtolower( $a['style']['color']['text'] ?? '' ) ) {
		$slug = 'base' === $bg_here ? 'secondary' : ( $light ? 'accent' : 'highlight' );
		unset_empty( $a, [ 'style', 'color', 'text' ] );
		$a['textColor'] = $slug;
		map_html(
			$block,
			fn( $h ) => add_class_before( remove_declaration( $h, 'color:#ffc000' ), "has-$slug-color", 'has-text-color' )
		);
	}

	// 4. Light turquoise ("primary") as text colour on white -> dark turquoise.
	if ( 'base' === $bg_here && 'primary' === ( $a['textColor'] ?? '' ) ) {
		$a['textColor'] = 'secondary';
		map_html( $block, fn( $h ) => str_replace( 'has-primary-color', 'has-secondary-color', $h ) );
	}

	// 5. Fonts. Playwrite DE Grund has no bold: drop a 700 weight.
	$font = $a['fontFamily'] ?? '';
	if ( isset( FONT_MAP[ $font ] ) ) {
		$new             = FONT_MAP[ $font ];
		$a['fontFamily'] = $new;
		map_html( $block, fn( $h ) => str_replace( "has-$font-font-family", "has-$new-font-family", $h ) );
		if ( 'playwrite-de-grund' === $new && '700' === ( $a['style']['typography']['fontWeight'] ?? '' ) ) {
			unset_empty( $a, [ 'style', 'typography', 'fontWeight' ] );
			map_html( $block, fn( $h ) => remove_declaration( $h, 'font-weight:700' ) );
		}
	}

	$block['attrs'] = $a;
	foreach ( $block['innerBlocks'] as $i => $inner ) {
		$block['innerBlocks'][ $i ] = fix_block( $inner, $context, $bg_here );
	}
	return $block;
}

function transform( string $content, string $context = '' ): string {
	$blocks = parse_blocks( $content );
	foreach ( $blocks as $i => $block ) {
		$blocks[ $i ] = fix_block( $block, $context );
	}
	return serialize_blocks( $blocks );
}

function needs_transform( string $content ): bool {
	foreach ( TRIGGERS as $needle ) {
		if ( false !== stripos( $content, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Re-registers the parent's patterns with the rewritten markup. Only patterns whose
 * source file contains one of the legacy values are loaded and touched; patterns the
 * child theme overrides (same slug) are left alone.
 */
function recolor_parent_patterns(): void {
	if ( ! is_child_theme() ) {
		return;
	}
	$registry = \WP_Block_Patterns_Registry::get_instance();
	foreach ( glob( get_template_directory() . '/patterns/*.php' ) ?: [] as $file ) {
		$source = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! $source || ! needs_transform( $source ) || ! preg_match( '/^\s*\*\s*Slug:\s*(\S+)/m', $source, $m ) ) {
			continue;
		}
		$slug    = $m[1];
		$pattern = $registry->get_registered( $slug );
		// Skip if the child theme overrides the slug (the registered file is not this one).
		if ( empty( $pattern['content'] ) || realpath( (string) ( $pattern['filePath'] ?? '' ) ) !== realpath( $file ) ) {
			continue;
		}
		$pattern['content'] = transform( $pattern['content'], $slug );
		unset( $pattern['name'], $pattern['filePath'] );
		$registry->unregister( $slug );
		$registry->register( $slug, $pattern );
	}
}
add_action( 'init', __NAMESPACE__ . '\recolor_parent_patterns', 20 );
