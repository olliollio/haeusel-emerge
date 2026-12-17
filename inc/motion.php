<?php
/**
 * Soft motion, each part with its own switch under Settings > Reading:
 *
 * - Fade-in: content below the fold goes from 25% to full opacity when it scrolls into
 *   view. The script builds the sections itself: an h2 with everything up to the next h2
 *   or box; groups, columns and galleries count as boxes, and boxes taller than the
 *   screen are split into their parts. Pages without h2 fade block by block.
 * - Smooth scrolling with Lenis (assets/js/lenis.min.js, MIT licence, self-hosted). Only
 *   for mouse and trackpad; touch screens scroll natively and never load the file.
 *
 * Neither runs with "reduce motion"; without JS everything is simply visible.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Motion;

defined( 'ABSPATH' ) || exit;

const OPTIONS = [
	'haeusel_fade_in'       => 'Inhalte beim Scrollen sanft einblenden',
	'haeusel_smooth_scroll' => 'Weiches Scrollen mit Maus und Touchpad',
];

function is_on( $option ) {
	return (bool) get_option( $option, 1 );
}

add_action(
	'admin_init',
	function () {
		foreach ( OPTIONS as $option => $label ) {
			register_setting(
				'reading',
				$option,
				[
					'type'              => 'integer',
					'default'           => 1,
					'sanitize_callback' => fn( $value ) => $value ? 1 : 0,
				]
			);
		}
		add_settings_field(
			'haeusel_motion',
			'Bewegung auf der Website',
			function () {
				echo '<fieldset><legend class="screen-reader-text">Bewegung auf der Website</legend>';
				foreach ( OPTIONS as $option => $label ) {
					printf(
						'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>',
						esc_attr( $option ),
						checked( is_on( $option ), true, false ),
						esc_html( $label )
					);
				}
				echo '<p class="description">Wer am eigenen Gerät „Bewegung reduzieren“ eingestellt hat, sieht beides nie.</p></fieldset>';
			},
			'reading'
		);
	}
);

add_action(
	'wp_footer',
	function () {
		$fade   = is_on( 'haeusel_fade_in' );
		$smooth = is_on( 'haeusel_smooth_scroll' );
		if ( ! $fade && ! $smooth ) {
			return;
		}
		echo "<script>\n(function () {\n\tif (matchMedia('(prefers-reduced-motion: reduce)').matches) return;\n";
		if ( $fade ) {
			fade_script();
		}
		if ( $smooth ) {
			smooth_script();
		}
		echo "})();\n</script>\n";
	},
	100
);

function fade_script() {
	?>

	var FROM = 0.25, DURATION = 1500, EASING = 'cubic-bezier(.245, .22, 0, 1)';
	var units = new Map(); // element => all elements of its section

	function add(elements) { elements.forEach(function (el) { units.set(el, elements); }); }
	function isBox(el) {
		return /^(DIV|SECTION|FIGURE|ARTICLE|DL)$/.test(el.tagName) || (el.tagName === 'UL' && getComputedStyle(el).listStyleType === 'none');
	}
	function collect(parent) {
		var children = Array.from(parent.children).filter(function (el) { return el.offsetHeight && !/^(SCRIPT|STYLE)$/.test(el.tagName); });
		var byHeading = children.some(function (el) { return el.tagName === 'H2'; });
		var section = [];
		function close() { if (section.length) add(section); section = []; }
		children.forEach(function (el) {
			if (el.matches('.haeusel-hero-banner')) return;
			if (isBox(el)) {
				close();
				if (el.offsetHeight > innerHeight * 0.9 && el.children.length) collect(el); else add([el]);
			} else if (byHeading) {
				if (el.tagName === 'H2') close();
				section.push(el);
			} else {
				add([el]);
			}
		});
		close();
	}
	document.querySelectorAll('.wp-block-post-content, .haeusel-news-archive').forEach(function (root) {
		if (!root.parentElement.closest('.wp-block-post-content, .haeusel-news-archive')) collect(root);
	});

	// Whatever is on screen already, or above it, stays as it is, together with its section.
	units.forEach(function (elements, el) {
		if (el.getBoundingClientRect().top < innerHeight) elements.seen = true;
	});
	// The huge top margin counts everything above the screen as seen, e.g. after a jump to the end.
	var observer = new IntersectionObserver(function (entries) {
		entries.forEach(function (entry) {
			var elements = units.get(entry.target);
			if (!entry.isIntersecting || elements.seen) return;
			elements.seen = true;
			elements.forEach(function (el) {
				observer.unobserve(el);
				el.classList.remove('haeusel-fade');
				if (entry.boundingClientRect.bottom > 0) el.animate([{ opacity: FROM }, { opacity: 1 }], { duration: DURATION, easing: EASING });
			});
		});
	}, { rootMargin: '1000000px 0px -8% 0px' });
	units.forEach(function (elements, el) {
		if (elements.seen) return;
		el.classList.add('haeusel-fade');
		observer.observe(el);
	});
	<?php
}

function smooth_script() {
	$file = '/assets/js/lenis.min.js';
	?>

	if (matchMedia('(pointer: fine)').matches) {
		var script = document.createElement('script');
		script.src = <?php echo wp_json_encode( get_stylesheet_directory_uri() . $file . '?ver=1.3.30', JSON_UNESCAPED_SLASHES ); ?>;
		script.onload = function () {
			new Lenis({
				autoRaf: true,
				duration: 1.6,
				easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
				smoothWheel: true,
				wheelMultiplier: 1,
				allowNestedScroll: true,
				stopInertiaOnNavigate: true,
				// Open mobile menu: leave the wheel alone.
				prevent: function () { return document.documentElement.classList.contains('has-modal-open'); }
			});
		};
		document.head.appendChild(script);
	}
	<?php
}
