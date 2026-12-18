<?php
/**
 * HäuselGrundschule child theme for Emerge Preschool.
 *
 * The parent enqueues get_stylesheet_uri(), which in a child theme points at
 * this theme's style.css — so the parent's own style.css has to be loaded here.
 *
 * @package haeusel-emerge
 */

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'emerge-preschool-parent-style',
			get_template_directory_uri() . '/style.css',
			[],
			wp_get_theme( get_template() )->get( 'Version' )
		);
	},
	5
);

/*
 * The parent loads its editor script with get_stylesheet_directory_uri(), which
 * under a child theme points here, where the file does not exist (404 in the editor).
 * Point it back at the parent theme.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$scripts = wp_scripts();
		if ( isset( $scripts->registered['emerge-preschool-unregister'] ) ) {
			$scripts->registered['emerge-preschool-unregister']->src = get_template_directory_uri() . '/assets/js/unregister.js';
		}
	},
	20
);

// Map Emerge's hard-coded purple/yellow and fonts in its patterns to the logo palette.
require_once get_stylesheet_directory() . '/inc/legacy-colors.php';

// Homepage title banner: one random photo from the "Titelbilder" gallery per page load.
require_once get_stylesheet_directory() . '/inc/hero-banner.php';

// Mobile menu overlay: Termine button + contact below the menu, sub-menus as accordion.
require_once get_stylesheet_directory() . '/inc/mobile-nav.php';

// Search: magnifier in the header, form in the mobile menu.
require_once get_stylesheet_directory() . '/inc/search.php';

// Slim navigation bar that follows the page: hidden on scroll down, back on scroll up.
require_once get_stylesheet_directory() . '/inc/sticky-nav.php';

// Editors can only pick the school's colours (plus light variants and text grey) and fonts.
require_once get_stylesheet_directory() . '/inc/editor-choices.php';

// Page links (?page_id=…) as readable addresses.
require_once get_stylesheet_directory() . '/inc/permalinks.php';

// Soft fade-in and smooth scrolling, switchable under Settings > Reading.
require_once get_stylesheet_directory() . '/inc/motion.php';

// Own audio player design, the same in every browser.
require_once get_stylesheet_directory() . '/inc/audio-player.php';

// Small PDF covers next to linked PDFs (paragraph class haeusel-pdf-cover).
require_once get_stylesheet_directory() . '/inc/pdf-cover.php';

/*
 * SVG favicon for browsers that support it (sharp, transparent). The PNG site icon
 * (Settings → Site Icon) stays as fallback for Safari and home-screen icons; the SVG
 * is printed after WordPress's icon links, so Firefox and Chrome pick it.
 */
add_action(
	'wp_head',
	function () {
		printf(
			'<link rel="icon" href="%s" type="image/svg+xml" sizes="any" />' . "\n",
			esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) )
		);
	},
	100
);

/**
 * Pages get the "Textauszug" field: it is the short text on the overview tiles,
 * maintained by the school in the editor sidebar.
 */
add_action( 'init', fn() => add_post_type_support( 'page', 'excerpt' ) );

/**
 * Menu icons with round-capped lines: burger (Feather "menu") and close (Feather "x")
 * instead of core's thin bars and angular "×".
 */
add_filter(
	'render_block_core/navigation',
	function ( $html ) {
		$icon = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>';
		$close = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
		return preg_replace(
			array(
				'#(<button\b[^>]*\bwp-block-navigation__responsive-container-open\b[^>]*>)\s*<svg\b.*?</svg>#s',
				'#(<button\b[^>]*\bwp-block-navigation__responsive-container-close\b[^>]*>)\s*<svg\b.*?</svg>#s',
			),
			array( '$1' . $icon, '$1' . $close ),
			$html,
			1
		);
	}
);

/**
 * Blocks hidden in the editor ("Ausblenden", metadata.blockVisibility = false):
 * core removes them only after rendering, so inner blocks still leak data into
 * the page source (e.g. an image's lightbox URLs and alt text). Skip them before
 * rendering instead.
 */
add_filter(
	'pre_render_block',
	function ( $pre, $block ) {
		if ( false === ( $block['attrs']['metadata']['blockVisibility'] ?? null ) ) {
			return '';
		}
		return $pre;
	},
	10,
	2
);

/**
 * Classic [gallery] shortcodes render as the homepage gallery: a core gallery
 * block with class haeusel-gallery (3 columns, 4:3 tiles, lightbox). Posts stay
 * in the classic editor; "Galerie erstellen" there gets the same look.
 */
add_filter(
	'post_gallery',
	function ( $output, $attr, $instance ) {
		if ( '' !== $output || is_feed() ) {
			return $output;
		}
		$attr = (array) $attr;
		$post = get_post();
		$args = array(
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'posts_per_page' => -1,
		);
		if ( ! empty( $attr['ids'] ) ) {
			$args['post__in'] = wp_parse_id_list( $attr['ids'] );
			$args['orderby']  = 'post__in';
		} elseif ( ! empty( $attr['include'] ) ) {
			$args['post__in'] = wp_parse_id_list( $attr['include'] );
			$args['orderby']  = 'post__in';
		} else {
			$args['post_parent'] = (int) ( $attr['id'] ?? ( $post ? $post->ID : 0 ) );
			$args['orderby']     = 'menu_order ID';
			$args['order']       = 'ASC';
			if ( ! empty( $attr['exclude'] ) ) {
				$args['post__not_in'] = wp_parse_id_list( $attr['exclude'] );
			}
		}
		$images = get_posts( $args );
		if ( ! $images ) {
			return '';
		}
		$columns = max( 1, min( 8, (int) ( $attr['columns'] ?? 3 ) ) );
		$inner   = '';
		foreach ( $images as $image ) {
			$src = wp_get_attachment_image_src( $image->ID, 'large' );
			if ( ! $src ) {
				continue;
			}
			$alt    = (string) get_post_meta( $image->ID, '_wp_attachment_image_alt', true );
			$inner .= sprintf(
				'<!-- wp:image {"lightbox":{"enabled":true},"id":%1$d,"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure><!-- /wp:image -->',
				$image->ID,
				esc_url( $src[0] ),
				esc_attr( $alt )
			);
		}
		$markup = sprintf(
			'<!-- wp:gallery {"columns":%1$d,"linkTo":"none","sizeSlug":"large","className":"haeusel-gallery"} --><figure class="wp-block-gallery has-nested-images columns-%1$d is-cropped haeusel-gallery">%2$s</figure><!-- /wp:gallery -->',
			$columns,
			$inner
		);
		return do_blocks( $markup );
	},
	10,
	3
);

/**
 * Footer link "Cookie-Einstellungen" reopens the cookie bar (plugin cookie-law-info).
 * The plugin's own floating "show again" tab is hidden in style.css; its click
 * handler is what brings the bar back, so the link just triggers it.
 */
add_action(
	'wp_footer',
	function () {
		?>
<script>
document.addEventListener('click', function (e) {
	var link = e.target.closest('.haeusel-cookie-settings');
	if (!link) return;
	e.preventDefault();
	var again = document.getElementById('cookie-law-info-again');
	var bar = document.getElementById('cookie-law-info-bar');
	if (window.jQuery && again) {
		window.jQuery(again).trigger('click');
	} else if (bar) {
		bar.style.display = 'block';
	}
	if (bar) {
		bar.setAttribute('tabindex', '-1');
		setTimeout(function () { bar.focus(); }, 600);
	}
});
</script>
		<?php
	},
	100
);

/**
 * Logo as inline SVG, so its building blocks can be animated with CSS.
 *
 * The file's <style> block is dropped (its .b/.c/... classes would leak into the
 * page) and each shape gets its fill and a named class instead.
 */
function haeusel_emerge_inline_logo() {
	static $svg = null;
	if ( null !== $svg ) {
		return $svg;
	}
	$svg = (string) file_get_contents( get_theme_file_path( 'assets/images/logo.svg' ) );
	$svg = preg_replace( '#<defs>.*?</defs>#s', '', $svg );
	$map = array(
		'd' => array( 'haeusel-logo-arch', '#9bbbd6' ),
		'c' => array( 'haeusel-logo-orange', '#f99556' ),
		'e' => array( 'haeusel-logo-yellow', '#ffcb00' ),
		'b' => array( 'haeusel-logo-roof', '#3cd6cd' ),
		'f' => array( 'haeusel-logo-word', '#404040' ),
	);
	foreach ( $map as $old => $new ) {
		$svg = str_replace(
			'<path class="' . $old . '"',
			'<path class="' . $new[0] . '" fill="' . $new[1] . '" fill-rule="evenodd"',
			$svg
		);
	}
	$svg = str_replace( '<svg ', '<svg class="haeusel-logo-svg" aria-hidden="true" focusable="false" ', $svg );
	return $svg;
}

/*
 * Logo intro: play the drop-in on every page load, never with reduced motion.
 * The class is removed when the intro ends (or the logo is hovered/focused first),
 * otherwise ending the hover wobble would restart the intro. Runs in <head> so the class is there before the header paints.
 */
add_action(
	'wp_head',
	function () {
		echo "<script>try{if(!matchMedia('(prefers-reduced-motion: reduce)').matches){var h=document.documentElement;h.classList.add('haeusel-logo-intro');var done=function(){h.classList.remove('haeusel-logo-intro');};document.addEventListener('animationend',function(e){if(e.animationName==='haeusel-logo-fade')done();});document.addEventListener('pointerover',function(e){if(e.target.closest&&e.target.closest('.haeusel-logo'))done();});document.addEventListener('focusin',function(e){if(e.target.closest&&e.target.closest('.haeusel-logo'))done();});}}catch(e){}</script>\n";
	},
	1
);

/*
 * News list (Category Posts widget in the SiteOrigin layout of "Aktuelles"):
 * show the post date above each title. The widget settings live in the page's
 * panels_data; they are adjusted here at render time so the database stays as is.
 */
add_filter(
	'siteorigin_panels_data',
	function ( $data ) {
		if ( empty( $data['widgets'] ) || ! is_array( $data['widgets'] ) ) {
			return $data;
		}
		foreach ( $data['widgets'] as &$widget ) {
			if ( isset( $widget['panels_info']['class'] ) && 'categoryPosts\Widget' === $widget['panels_info']['class'] ) {
				$widget['template']           = "%date%\n%title%";
				$widget['preset_date_format'] = 'sitedate';
			}
		}
		unset( $widget );
		return $data;
	}
);

/*
 * The plugin's own CSS for that list (selected by id, so stronger than the theme)
 * would remove the padding of the tiles. With readable addresses SiteOrigin announces
 * the widget early enough for the plugin to print it; the tiles are styled in style.css.
 */
add_action(
	'wp_head',
	function () {
		remove_action( 'wp_head', 'categoryPosts\\wp_head' );
	},
	1
);

/*
 * News archive links: one button per year that has posts ("Beiträge aus 2025"),
 * optionally plus "Zurück zu Aktuelles". Used below the news list on "Aktuelles"
 * (only years before the list's start date) and on the year archive pages.
 */
function haeusel_news_year_buttons( $years, $back = false ) {
	$out = '';
	foreach ( $years as $year ) {
		$current = is_year() && (int) get_query_var( 'year' ) === (int) $year;
		$out    .= sprintf(
			'<div class="wp-block-button"><a class="wp-block-button__link has-light-blue-light-background-color has-background wp-element-button"%s href="%s">Beiträge aus %d</a></div>',
			$current ? ' aria-current="page"' : '',
			esc_url( get_year_link( $year ) ),
			(int) $year
		);
	}
	if ( $back ) {
		$out .= sprintf(
			'<div class="wp-block-button"><a class="wp-block-button__link has-primary-light-background-color has-background wp-element-button" href="%s">Zurück zu Aktuelles</a></div>',
			esc_url( get_permalink( 149 ) )
		);
	}
	return $out ? '<nav class="wp-block-buttons haeusel-news-years is-layout-flex" aria-label="Beitragsarchiv">' . $out . '</nav>' : '';
}

function haeusel_news_years() {
	global $wpdb;
	$years = $wpdb->get_col( "SELECT DISTINCT YEAR(post_date) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' ORDER BY 1 DESC" );
	return array_map( 'intval', $years );
}

add_shortcode(
	'haeusel_news_years',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'back' => '' ), $atts );
		return haeusel_news_year_buttons( haeusel_news_years(), (bool) $atts['back'] );
	}
);

/* Below the news list on "Aktuelles": buttons for the years the list leaves out. */
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_page( 149 ) || ! in_the_loop() ) {
			return $content;
		}
		$start = '';
		$data  = get_post_meta( 149, 'panels_data', true );
		foreach ( (array) ( $data['widgets'] ?? array() ) as $widget ) {
			if ( ! empty( $widget['start_date'] ) && 'between_dates' === ( $widget['date_range'] ?? '' ) ) {
				$start = (int) substr( $widget['start_date'], 0, 4 );
			}
		}
		if ( ! $start ) {
			return $content;
		}
		$older = array_filter( haeusel_news_years(), fn( $y ) => $y < $start );
		if ( ! $older ) {
			return $content;
		}
		return $content . '<h2 class="wp-block-heading haeusel-news-years-head">Ältere Beiträge</h2>' . haeusel_news_year_buttons( $older );
	},
	20
);

/* Shortcode blocks in templates/patterns are not run through do_shortcode by core. */
add_filter( 'render_block_core/shortcode', 'do_shortcode' );

/* Termine (eigener Inhaltstyp statt TaskCards-Pinnwand). */
require_once get_stylesheet_directory() . '/inc/termine.php';

/**
 * Link tiles (group with class haeusel-link-tiles): say in words what a tile opens,
 * "PDF, 240 KB" or "Externe Website", so the icon is not the only cue. The text is
 * part of the link and is therefore also read out, including "öffnet in neuem Tab".
 */
function haeusel_link_tile_hints( $html, $block ) {
	if ( ! in_array( 'haeusel-link-tiles', explode( ' ', $block['attrs']['className'] ?? '' ), true ) ) {
		return $html;
	}

	$result = preg_replace_callback(
		'#(<a\s[^>]*?href="([^"]*)"[^>]*>)(.*?)</a>#is',
		static function ( $m ) {
			$url      = html_entity_decode( $m[2] );
			$host     = wp_parse_url( $url, PHP_URL_HOST );
			$external = $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host;
			$label    = $m[3];
			$hints    = array();

			if ( preg_match( '/\.pdf$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
				// The hint names the format, so drop a trailing "(PDF)" or ", PDF)" from the label.
				$label   = preg_replace( array( '/\s*\(PDF\)\s*$/i', '/,\s*PDF\)\s*$/i' ), array( '', ')' ), $label );
				$hints[] = 'PDF';
				$uploads = wp_get_upload_dir();
				$path    = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
				$base    = (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH );
				if ( ! $external && 0 === strpos( $path, $base . '/' ) && false === strpos( $path, '..' ) ) {
					$file = $uploads['basedir'] . substr( $path, strlen( $base ) );
					if ( is_file( $file ) ) {
						$hints[] = size_format( filesize( $file ) );
					}
				}
			}
			if ( $external ) {
				$hints[] = $hints ? 'externe Website' : 'Externe Website';
			}

			$hint = esc_html( implode( ', ', $hints ) );
			if ( preg_match( '/target="_blank"/i', $m[1] ) ) {
				$hint .= '<span class="screen-reader-text"> (öffnet in neuem Tab)</span>';
			}
			return $m[1] . $label . ( $hint ? ' <span class="haeusel-tile-hint">' . $hint . '</span>' : '' ) . '</a>';
		},
		$html
	);

	return null === $result ? $html : $result;
}
add_filter( 'render_block_core/group', 'haeusel_link_tile_hints', 10, 2 );
