<?php
/**
 * Audio blocks get the school's own player, so it looks the same in every browser:
 * round play button, time, and a seek bar (a styled range input, so keyboard and screen
 * readers work as usual). Only one player plays at a time. Without JS the browser's own
 * controls stay.
 *
 * @package haeusel-emerge
 */

namespace Haeusel_Emerge\Audio_Player;

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block_core/audio',
	function ( $html ) {
		$p = new \WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'figure' ) ) {
			$p->add_class( 'haeusel-player' );
		}
		if ( $p->next_tag( 'audio' ) && null === $p->get_attribute( 'preload' ) ) {
			$p->set_attribute( 'preload', 'metadata' ); // shows the length before playing
		}
		return $p->get_updated_html();
	}
);

add_action(
	'wp_footer',
	function () {
		?>
<script>
(function () {
	var players = document.querySelectorAll('.haeusel-player');
	if (!players.length) return;
	var PLAY = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l10.5-6.5z"/></svg>';
	var PAUSE = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>';

	function clock(s) {
		s = isFinite(s) ? Math.floor(s) : 0;
		return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
	}

	players.forEach(function (figure) {
		var audio = figure.querySelector('audio');
		if (!audio) return;
		var heading = figure.previousElementSibling;
		var name = heading && /^H\d$/.test(heading.tagName) ? heading.textContent.trim() : '';

		var bar = document.createElement('div');
		bar.className = 'haeusel-player__bar';
		bar.innerHTML = '<button type="button" class="haeusel-player__play"></button>' +
			'<input type="range" class="haeusel-player__seek" min="0" max="0" step="1" value="0">' +
			'<span class="haeusel-player__time"><span>0:00</span> / <span>0:00</span></span>';
		var button = bar.children[0], seek = bar.children[1], times = bar.children[2].children;
		seek.setAttribute('aria-label', 'Position' + (name ? ': ' + name : ''));

		function paint() {
			var playing = !audio.paused && !audio.ended;
			button.innerHTML = playing ? PAUSE : PLAY;
			button.setAttribute('aria-label', (playing ? 'Pause' : 'Abspielen') + (name ? ': ' + name : ''));
			figure.classList.toggle('is-playing', playing);
		}
		function progress() {
			var d = audio.duration;
			if (isFinite(d)) { seek.max = d; times[1].textContent = clock(d); }
			if (!seek.matches(':active')) seek.value = audio.currentTime;
			times[0].textContent = clock(audio.currentTime);
			seek.setAttribute('aria-valuetext', clock(audio.currentTime) + ' von ' + clock(d));
			seek.style.setProperty('--haeusel-done', (isFinite(d) && d ? audio.currentTime / d * 100 : 0) + '%');
		}

		button.addEventListener('click', function () {
			if (audio.paused || audio.ended) { var p = audio.play(); if (p) p.catch(function () {}); } else audio.pause();
		});
		seek.addEventListener('keydown', function (e) { // arrows jump 5 seconds
			var step = { ArrowLeft: -5, ArrowDown: -5, ArrowRight: 5, ArrowUp: 5 }[e.key];
			if (!step || !isFinite(audio.duration)) return;
			e.preventDefault();
			audio.currentTime = Math.min(audio.duration, Math.max(0, audio.currentTime + step));
			progress();
		});
		seek.addEventListener('input', function () {
			audio.currentTime = +seek.value;
			progress();
		});
		audio.addEventListener('play', function () {
			players.forEach(function (other) {
				var a = other.querySelector('audio');
				if (a && a !== audio) a.pause();
			});
		});
		['play', 'pause', 'ended'].forEach(function (e) { audio.addEventListener(e, paint); });
		['loadedmetadata', 'durationchange', 'timeupdate', 'ended'].forEach(function (e) { audio.addEventListener(e, progress); });

		audio.removeAttribute('controls');
		audio.hidden = true;
		figure.appendChild(bar);
		paint();
		progress();
	});
})();
</script>
		<?php
	},
	100
);
