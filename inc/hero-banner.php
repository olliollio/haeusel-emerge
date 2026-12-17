<?php
/**
 * Title banner: soft fade slider on the homepage, one random photo everywhere else.
 *
 * A gallery block with the class "haeusel-hero-banner" on the homepage
 * ("Titelbilder (zufällig)") holds the pool of banner photos. Editors add or
 * remove photos there like in any gallery. On the front end they are shown at
 * full width, starting with one picked at random on every page load:
 *
 * - on the homepage in place of that gallery, where the photos then slowly fade into
 *   one another (pause button, see SHOW_TOGGLE; no autoplay with "reduce motion" or data saver); a click on
 *   the photo fades to the next one right away;
 * - without any movement on every other page (pages, posts, archives, search, 404) in place of an
 *   empty group block with the class "haeusel-random-banner", which the child
 *   theme's page patterns put above the title.
 *
 * The other slides wait in a <template>, so the browser only loads each one shortly
 * before it is shown.
 *
 * On phones the photos are less flat: square on the homepage, 3:2 elsewhere. Each format has
 * its own sub-size. WordPress cuts them from the middle on upload; for the current photos
 * hand-picked crops replaced them.
 *
 * Text never sits on the photo, so it stays legible.
 * Note: with a full-page cache the pick would be frozen until the cache expires.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Hero_Banner;

const POOL_CLASS        = 'haeusel-hero-banner';
const PLACEHOLDER_CLASS = 'haeusel-random-banner';
// Pause/play button, hidden for now. WCAG 2.2.2 requires one for photos that change by themselves.
const SHOW_TOGGLE       = false;
// Sub-sizes for phones: 1:1 (homepage) and 3:2 (all other pages).
const SQUARE            = 'haeusel-banner-square';
const LANDSCAPE         = 'haeusel-banner-landscape';

add_filter( 'pre_render_block', __NAMESPACE__ . '\\render', 10, 2 );
add_filter( 'intermediate_image_sizes_advanced', __NAMESPACE__ . '\\phone_sizes', 10, 2 );

/**
 * Adds the phone sub-sizes in full height to wide photos (3:1 and wider), i.e. banner photos.
 *
 * @param array $sizes Sub-sizes to create.
 * @param array $meta  Image meta data with width and height.
 * @return array
 */
function phone_sizes( $sizes, $meta ) {
	$height = (int) ( $meta['height'] ?? 0 );
	if ( $height && ( $meta['width'] ?? 0 ) >= 3 * $height ) {
		$sizes[ SQUARE ]    = [ 'width' => $height, 'height' => $height, 'crop' => true ];
		$sizes[ LANDSCAPE ] = [ 'width' => (int) round( $height * 1.5 ), 'height' => $height, 'crop' => true ];
	}
	return $sizes;
}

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
		return banner_html( pool_from_gallery( $parsed ), $parsed['attrs']['align'] ?? '', '', true );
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
 * Markup for one random banner from a pool, optionally with the others as further slides.
 *
 * @param array  $pool     Pool from pool_from_gallery().
 * @param string $align    Block alignment ('full', 'wide' or '').
 * @param string $modifier Extra class.
 * @param bool   $slider   Whether the other photos follow as a fade slider.
 * @return string
 */
function banner_html( $pool, $align = '', $modifier = '', $slider = false ) {
	if ( ! $pool ) {
		return '';
	}
	shuffle( $pool );
	$html = image_html( array_shift( $pool ), 'high', $slider ? SQUARE : LANDSCAPE );
	if ( $slider && $pool ) {
		$html .= '<template>' . implode( '', array_map( fn( $photo ) => image_html( $photo, 'low', SQUARE ), $pool ) ) . '</template>'
			. '<button type="button" class="haeusel-hero-banner__next" hidden>Nächstes Foto</button>';
		if ( SHOW_TOGGLE ) {
			$html .= '<button type="button" class="haeusel-hero-banner__toggle" hidden>'
			. '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<path class="is-pause" d="M9 6v12M15 6v12"></path><path class="is-play" d="M9 6l9 6-9 6z"></path></svg></button>';
		}
		add_action( 'wp_footer', __NAMESPACE__ . '\\slider_script', 100 );
	}

	$classes = [ POOL_CLASS ];
	if ( $align ) {
		$classes[] = 'align' . sanitize_html_class( $align );
	}
	if ( $modifier ) {
		$classes[] = sanitize_html_class( $modifier );
	}
	return sprintf( '<figure class="%s">%s</figure>', esc_attr( implode( ' ', $classes ) ), $html );
}

/**
 * One banner photo.
 *
 * @param array  $photo    Entry from pool_from_gallery().
 * @param string $priority Value for fetchpriority.
 * @param string $phone    Sub-size for phones.
 * @return string
 */
function image_html( $photo, $priority, $phone ) {
	$file   = image_get_intermediate_size( $photo['id'], $phone );
	$source = $file ? sprintf(
		'<source media="(max-width: 600px)" srcset="%s" width="%d" height="%d">',
		esc_url( $file['url'] ),
		$file['width'],
		$file['height']
	) : '';
	return '<picture class="haeusel-hero-banner__slide">' . $source . wp_get_attachment_image(
		$photo['id'],
		'full',
		false,
		[
			'class'         => 'haeusel-hero-banner__image',
			// Mood picture: decorative unless the editor wrote an alt text in the gallery.
			'alt'           => $photo['alt'],
			'sizes'         => '100vw',
			'loading'       => false,
			'fetchpriority' => $priority,
			'decoding'      => 'async',
		]
	) . '</picture>';
}

/**
 * Fades the homepage banner from photo to photo. Runs only while the banner is visible.
 */
function slider_script() {
	?>
<script>
(function () {
	var HOLD = 7000; // ms per photo, the fade itself is in style.css
	var box = (document.querySelector('.haeusel-hero-banner > template') || {}).parentNode;
	if (!box) return;
	var slides = [box.querySelector('picture')].concat(Array.from(box.querySelector('template').content.children));
	var button = box.querySelector('.haeusel-hero-banner__toggle');
	var nextButton = box.querySelector('.haeusel-hero-banner__next'); // keyboard counterpart of the click on the photo
	var current = 0, timer = 0, busy = false, inView = true, clicked = false, fade = null;
	var calm = matchMedia('(prefers-reduced-motion: reduce)').matches || !!(navigator.connection && navigator.connection.saveData);
	var playing = !calm;
	if (button) try { var saved = sessionStorage.getItem('haeusel-banner'); if (saved) playing = saved === 'play'; } catch (e) {}

	function label() {
		if (!button) return;
		var text = playing ? 'Bildwechsel anhalten' : 'Bildwechsel starten';
		button.setAttribute('aria-label', text);
		button.title = text;
		box.classList.toggle('is-playing', playing);
	}
	function plan(ms) {
		clearTimeout(timer);
		if (playing && inView && !document.hidden) timer = setTimeout(next, ms === undefined ? HOLD : ms);
	}
	function upcoming() {
		var slide = slides[(current + 1) % slides.length];
		if (!slide.isConnected) { slide.classList.add('is-slide'); box.insertBefore(slide, nextButton); }
		return slide;
	}
	function next() {
		if (busy || slides.length < 2) return;
		busy = true;
		clearTimeout(timer);
		var old = slides[current], slide = upcoming();
		// Fade only once the photo is there; drop one that cannot be loaded.
		slide.querySelector('img').decode().then(function () {
			if (!playing && !clicked) return;
			slide.classList.add('is-next');
			fade = slide.animate([{ opacity: 0 }, { opacity: 1 }], { duration: clicked ? 1000 : 1800, easing: 'ease-in-out' });
			clicked = false;
			return fade.finished.then(function () {
				old.classList.remove('is-current');
				slide.classList.replace('is-next', 'is-current');
				current = slides.indexOf(slide);
			});
		}, function () {
			slides.splice(slides.indexOf(slide), 1);
			slide.remove();
			current = slides.indexOf(old);
		}).then(function () {
			busy = false;
			fade = null;
			if (clicked) next(); else plan();
		});
	}
	// Click: fade to the next photo now. During a running fade, finish that one first.
	function advance() {
		clicked = true;
		if (fade) fade.finish(); else next();
	}
	box.addEventListener('click', function (e) { if (!button || !button.contains(e.target)) advance(); });
	box.addEventListener('pointerenter', upcoming);
	if (button) button.addEventListener('click', function () {
		playing = !playing;
		try { sessionStorage.setItem('haeusel-banner', playing ? 'play' : 'pause'); } catch (e) {}
		label();
		plan(600);
	});
	document.addEventListener('visibilitychange', function () { plan(); });
	new IntersectionObserver(function (entries) { inView = entries[entries.length - 1].isIntersecting; plan(); }).observe(box);
	slides[0].classList.add('is-current');
	box.classList.add('has-slides');
	label();
	nextButton.hidden = false;
	if (button) button.hidden = false;
})();
</script>
	<?php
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
