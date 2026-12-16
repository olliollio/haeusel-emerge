<?php
/**
 * Mobile menu overlay extras (header navigation only):
 * - Search, "Termine" button and contact details below the menu (on phones the header
 *   button is hidden). Rendered into the overlay, shown only while it is open.
 * - Accordion: sub-menus collapsed, a chevron button per group opens them. The
 *   group of the current page starts open. Without JS everything stays expanded.
 *   Switch off with: add_filter( 'haeusel_nav_accordion', '__return_false' );
 *
 * @package haeusel-emerge
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block_core/navigation',
	function ( $html ) {
		if ( false === strpos( $html, 'wp-block-navigation__responsive-container-content' ) ) {
			return $html;
		}
		$extras = sprintf(
			'<div class="haeusel-nav-extras">%2$s'
			. '<a class="wp-block-button__link wp-element-button has-highlight-light-background-color has-accent-color has-background has-text-color has-playwrite-de-grund-font-family" href="%1$s">Termine</a>'
			. '<p>Häuselgrundweg 17<br>74939 Zuzenhausen<br>Telefon: <a href="tel:+4962267344">06226 / 7344</a><br>E-Mail: <a href="mailto:info@hgsz.de">info@hgsz.de</a></p>'
			. '</div>',
			esc_url( get_permalink( 2960 ) ),
			haeusel_search_form( 'haeusel-search-menu' )
		);
		// After the menu list, inside the overlay's content container.
		return preg_replace(
			'#(<div class="wp-block-navigation__responsive-container-content"[^>]*>.*</ul>)(\s*</div>)#s',
			'$1' . $extras . '$2',
			$html,
			1
		);
	},
	20
);

add_action(
	'wp_footer',
	function () {
		if ( ! apply_filters( 'haeusel_nav_accordion', true ) ) {
			return;
		}
		?>
<script>
(function () {
	var groups = document.querySelectorAll('.site-header .wp-block-navigation__responsive-container-content > .wp-block-navigation__container > .has-child');
	if (!groups.length) return;
	document.documentElement.classList.add('haeusel-nav-accordion');
	groups.forEach(function (li, i) {
		var link = li.querySelector(':scope > .wp-block-navigation-item__content');
		var sub = li.querySelector(':scope > .wp-block-navigation__submenu-container');
		if (!link || !sub) return;
		sub.id = sub.id || 'haeusel-subnav-' + i;
		var label = link.textContent.trim();
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'haeusel-nav-toggle';
		btn.setAttribute('aria-controls', sub.id);
		btn.innerHTML = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>';
		function set(open) {
			li.classList.toggle('haeusel-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			btn.setAttribute('aria-label', label + (open ? ' zuklappen' : ' aufklappen'));
		}
		set(li.classList.contains('current-menu-ancestor') || li.classList.contains('current-menu-item') || link.getAttribute('aria-current') === 'page' || !!sub.querySelector('[aria-current="page"]'));
		btn.addEventListener('click', function () { set(!li.classList.contains('haeusel-open')); });
		link.insertAdjacentElement('afterend', btn);
	});
})();
</script>
		<?php
	},
	100
);
