<?php
/**
 * Sticky navigation: once the header has scrolled out of view, menu and "Termine"
 * button become a slim bar at the top edge. It hides while scrolling down and comes
 * back when scrolling up or when the keyboard focus enters it. The logo stays in the
 * header, so the bar costs little height. Without JS the header just scrolls away.
 *
 * The bar slides with "top", not with a transform: a transformed parent would trap the
 * mobile menu overlay (position: fixed) inside the bar.
 *
 * @package haeusel-emerge
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_footer',
	function () {
		?>
<script>
(function () {
	var header = document.querySelector('.site-header');
	var nav = header && header.querySelector('.wp-block-navigation');
	var bar = nav && nav.closest('.wp-block-group');
	if (!bar || bar === header || !bar.parentElement) return;
	var row = bar.parentElement; // logo + menu, keeps its height through the logo
	var root = document.documentElement;
	var lastY = Math.max(0, window.scrollY);
	var queued = false;
	bar.classList.add('haeusel-navbar');

	function searching() { return !!bar.querySelector('.haeusel-search[open]'); }
	function show(visible) { bar.classList.toggle('is-visible', visible); }

	function update() {
		queued = false;
		if (root.classList.contains('has-modal-open')) return; // mobile menu is open
		var y = Math.max(0, window.scrollY);
		var stuck = bar.classList.contains('is-stuck');

		if (!stuck) {
			if (header.getBoundingClientRect().bottom <= 0) {
				bar.classList.add('is-stuck');
				show(searching() || bar.contains(document.activeElement));
			}
			lastY = y;
			return;
		}

		// Back at the header: let go where the menu row meets the bar, so nothing jumps.
		var r = row.getBoundingClientRect();
		var top = parseFloat(getComputedStyle(root).getPropertyValue('--haeusel-navbar-top')) || 0;
		if (r.top + r.height / 2 >= top + bar.offsetHeight / 2 || y === 0) {
			bar.classList.remove('is-stuck');
			show(false);
			lastY = y;
			return;
		}

		if (searching()) { lastY = y; return; } // keep the open search field in place
		if (Math.abs(y - lastY) < 6) return; // ignore jitter
		show(y < lastY);
		lastY = y;
	}

	function queue() {
		if (!queued) { queued = true; requestAnimationFrame(update); }
	}

	window.addEventListener('scroll', queue, { passive: true });
	window.addEventListener('resize', queue);
	bar.addEventListener('focusin', function () { if (bar.classList.contains('is-stuck')) show(true); });
	update();
})();
</script>
		<?php
	},
	100
);
