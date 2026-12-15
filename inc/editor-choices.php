<?php
/**
 * Editor choices: only the school's colours (four logo colours, their light variants, the
 * text grey) and the two school fonts (Nunito, Playwrite DE Grund).
 *
 * Covers the classic editor (TinyMCE) and the block editor for posts and pages. The site
 * editor keeps the full choice, and so does the front end: colours and fonts already used in
 * content and templates stay as they are.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Editor_Choices;

/** Palette slugs editors may pick: four logo colours, light variants, text grey. */
const ALLOWED = [
	'primary',
	'light-blue',
	'orange',
	'highlight',
	'primary-light',
	'light-blue-light',
	'orange-light',
	'highlight-light',
	'contrast',
];

/** Font family slugs (theme.json) editors may pick. */
const FONTS = [ 'nunito', 'playwrite-de-grund' ];

/** The allowed entries of the theme.json palette, in the order of ALLOWED. */
function palette(): array {
	$colors = array_column( wp_get_global_settings( [ 'color', 'palette', 'theme' ] ) ?: [], null, 'slug' );
	$picked = [];
	foreach ( ALLOWED as $slug ) {
		if ( isset( $colors[ $slug ] ) ) {
			$picked[] = $colors[ $slug ];
		}
	}
	return $picked;
}

/** Classic editor: fixed swatches, one row per group (logo colours, light variants, grey). */
function tinymce_settings( $init ) {
	$map = [];
	foreach ( palette() as $color ) {
		$map[] = strtoupper( ltrim( $color['color'], '#' ) );
		$map[] = $color['name'];
	}
	$init['textcolor_map']  = wp_json_encode( $map, JSON_UNESCAPED_UNICODE );
	$init['textcolor_cols'] = 4;
	$init['textcolor_rows'] = 3;
	// Single quotes: WordPress prints the value inside double quotes.
	$init['font_formats'] = "Nunito=Nunito,sans-serif;Playwrite DE Grund='Playwrite DE Grund',cursive";
	// The "Advanced" tabs of the table dialogs accept any colour value.
	$init['table_advtab']      = false;
	$init['table_row_advtab']  = false;
	$init['table_cell_advtab'] = false;
	return $init;
}
add_filter( 'tiny_mce_before_init', __NAMESPACE__ . '\tinymce_settings', 100 );

/** Classic editor: without this plugin there is no "Custom…" entry below the swatches. */
add_filter( 'tiny_mce_plugins', fn( $plugins ) => array_values( array_diff( (array) $plugins, [ 'colorpicker' ] ) ), 100 );

/** Classic editor: background colour button next to the text colour (same swatches). */
function background_button( $buttons ) {
	$pos = array_search( 'forecolor', (array) $buttons, true );
	if ( false !== $pos && ! in_array( 'backcolor', $buttons, true ) ) {
		array_splice( $buttons, $pos + 1, 0, 'backcolor' );
	}
	return $buttons;
}
add_filter( 'mce_buttons', __NAMESPACE__ . '\background_button', 100 );
add_filter( 'mce_buttons_2', __NAMESPACE__ . '\background_button', 100 );

/** Classic editor: load the two fonts into the writing area, Nunito as default. */
function editor_css( $css ) {
	$url = get_stylesheet_directory_uri() . '/assets/css/editor-classic.css?ver=' . wp_get_theme()->get( 'Version' );
	return $css ? $css . ',' . $url : $url;
}
add_filter( 'mce_css', __NAMESPACE__ . '\editor_css', 100 );

/** Block editor (posts and pages): same colours and fonts, no free colours, gradients or duotones. */
function block_editor_settings( $settings, $context ) {
	if ( empty( $context->post ) ) {
		return $settings;
	}
	$palette = palette();
	$color   = $settings['__experimentalFeatures']['color'] ?? [];

	$settings['__experimentalFeatures']['color'] = array_merge(
		$color,
		[
			'palette'          => [ 'theme' => $palette ],
			'gradients'        => [ 'theme' => [] ],
			'duotone'          => [ 'theme' => [] ],
			'custom'           => false,
			'customGradient'   => false,
			'customDuotone'    => false,
			'defaultPalette'   => false,
			'defaultGradients' => false,
			'defaultDuotone'   => false,
		]
	);

	$settings['colors']                 = $palette;
	$settings['gradients']              = [];
	$settings['disableCustomColors']    = true;
	$settings['disableCustomGradients'] = true;

	$families = $settings['__experimentalFeatures']['typography']['fontFamilies']['theme'] ?? [];
	$settings['__experimentalFeatures']['typography']['fontFamilies'] = [
		'theme' => array_values( array_filter( $families, fn( $font ) => in_array( $font['slug'] ?? '', FONTS, true ) ) ),
	];
	return $settings;
}
add_filter( 'block_editor_settings_all', __NAMESPACE__ . '\block_editor_settings', 100, 2 );
