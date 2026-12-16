<?php
/**
 * Site search in the header: a magnifier button next to "Termine" that opens a small
 * panel with the search field. Built on <details>, so it also works without JS; the
 * script adds focus on the field and closing via Escape or a click elsewhere.
 * The burger overlay shows the same form directly (inc/mobile-nav.php).
 *
 * @package haeusel-emerge
 */

defined( 'ABSPATH' ) || exit;

function haeusel_search_form( $id ) {
	return sprintf(
		'<form role="search" method="get" action="%1$s" class="haeusel-search-form">'
		. '<label class="screen-reader-text" for="%2$s">Suchbegriff</label>'
		. '<input type="search" id="%2$s" name="s" placeholder="Suchbegriff …" required>'
		. '<button type="submit" class="wp-element-button">Suchen</button>'
		. '</form>',
		esc_url( home_url( '/' ) ),
		esc_attr( $id )
	);
}

/* Placeholder group "haeusel-search-slot" in parts/header.html. */
add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( 'haeusel-search-slot' !== ( $block['attrs']['className'] ?? '' ) ) {
			return $html;
		}
		return '<details class="haeusel-search"><summary aria-label="Suche" title="Suche">'
			. '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><line x1="16.2" y1="16.2" x2="20.5" y2="20.5"></line></svg>'
			. '</summary><div class="haeusel-search-panel">' . haeusel_search_form( 'haeusel-search-header' ) . '</div></details>';
	},
	10,
	2
);

add_action(
	'wp_footer',
	function () {
		?>
<script>
(function () {
	var box = document.querySelector('.haeusel-search');
	if (!box) return;
	var button = box.querySelector('summary');
	box.addEventListener('toggle', function () { if (box.open) box.querySelector('input').focus(); });
	box.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && box.open) { box.open = false; button.focus(); }
	});
	document.addEventListener('pointerdown', function (e) { if (!box.contains(e.target)) box.open = false; });
	box.addEventListener('focusout', function (e) { if (e.relatedTarget && !box.contains(e.relatedTarget)) box.open = false; });
})();
</script>
		<?php
	},
	100
);
