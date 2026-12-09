<?php
/**
 * Termine: eigener Inhaltstyp "Termin" (Titel + Datum von/bis + optionale Uhrzeit).
 *
 * Ersetzt die eingebettete TaskCards-Pinnwand. Ausgabe per Shortcode:
 *   [haeusel_termine]           kommende Termine als Monatskacheln (Termine-Seite)
 *   [haeusel_termine limit="3"] die nächsten Termine als kurze Liste (Seitenleiste)
 *   [haeusel_termine limit="3" style="cards"] die nächsten Termine als Karten (Startseite)
 *
 * Termine bleiben nach ihrem Datum gespeichert, werden aber nicht mehr angezeigt.
 *
 * @package haeusel-emerge
 */

defined( 'ABSPATH' ) || exit;

const HAEUSEL_TERMIN = 'haeusel_termin';

add_action(
	'init',
	function () {
		register_post_type(
			HAEUSEL_TERMIN,
			array(
				'labels'          => array(
					'name'               => 'Termine',
					'singular_name'      => 'Termin',
					'menu_name'          => 'Termine',
					'add_new'            => 'Neuer Termin',
					'add_new_item'       => 'Neuen Termin anlegen',
					'edit_item'          => 'Termin bearbeiten',
					'new_item'           => 'Neuer Termin',
					'view_item'          => 'Termin ansehen',
					'search_items'       => 'Termine durchsuchen',
					'not_found'          => 'Keine Termine gefunden',
					'not_found_in_trash' => 'Keine Termine im Papierkorb',
					'all_items'          => 'Alle Termine',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => true,
				'menu_position'   => 6,
				'menu_icon'       => 'dashicons-calendar-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);

		foreach ( array( 'termin_start', 'termin_end', 'termin_time' ) as $key ) {
			register_post_meta(
				HAEUSEL_TERMIN,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
);

/* ---------- Backend: Eingabefelder ---------- */

add_action(
	'add_meta_boxes_' . HAEUSEL_TERMIN,
	function () {
		add_meta_box( 'haeusel-termin', 'Datum', 'haeusel_termin_metabox', HAEUSEL_TERMIN, 'normal', 'high' );
	}
);

function haeusel_termin_metabox( $post ) {
	wp_nonce_field( 'haeusel_termin_save', 'haeusel_termin_nonce' );
	$start = get_post_meta( $post->ID, 'termin_start', true );
	$end   = get_post_meta( $post->ID, 'termin_end', true );
	$time  = get_post_meta( $post->ID, 'termin_time', true );
	?>
	<p>
		<label for="termin_start"><strong>Datum</strong> (bei mehrtägigen Terminen: erster Tag)</label><br>
		<input type="date" id="termin_start" name="termin_start" value="<?php echo esc_attr( $start ); ?>" required>
	</p>
	<p>
		<label for="termin_end"><strong>bis</strong> (nur bei mehrtägigen Terminen, z. B. Ferien)</label><br>
		<input type="date" id="termin_end" name="termin_end" value="<?php echo esc_attr( $end ); ?>">
	</p>
	<p>
		<label for="termin_time"><strong>Uhrzeit</strong> (optional, z. B. „19:30 Uhr“ oder „8:30–12:10 Uhr“)</label><br>
		<input type="text" id="termin_time" name="termin_time" value="<?php echo esc_attr( $time ); ?>" class="regular-text">
	</p>
	<p class="description">Der Titel oben ist der Text des Termins, z. B. „Elternabend Kl. 3“. Vergangene Termine verschwinden automatisch von der Webseite.</p>
	<?php
}

add_action(
	'save_post_' . HAEUSEL_TERMIN,
	function ( $post_id ) {
		if ( ! isset( $_POST['haeusel_termin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['haeusel_termin_nonce'] ), 'haeusel_termin_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array( 'termin_start', 'termin_end', 'termin_time' ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( in_array( $key, array( 'termin_start', 'termin_end' ), true ) && $value && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				$value = '';
			}
			if ( 'termin_end' === $key && $value && $value <= ( $_POST['termin_start'] ?? '' ) ) {
				$value = ''; // "bis" gleich oder vor dem Start: eintägig.
			}
			update_post_meta( $post_id, $key, $value );
		}
	}
);

/* Backend-Liste: Datum als Spalte, nach Datum sortiert. */
add_filter(
	'manage_' . HAEUSEL_TERMIN . '_posts_columns',
	function ( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => 'Termin',
			'termin_datum' => 'Datum',
		);
	}
);
add_action(
	'manage_' . HAEUSEL_TERMIN . '_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'termin_datum' === $col ) {
			echo esc_html( haeusel_termin_date_label( $post_id, true ) );
		}
	},
	10,
	2
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && HAEUSEL_TERMIN === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', 'termin_start' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
		}
	}
);

/* ---------- Ausgabe ---------- */

/** "Di 13.10." bzw. "19.12. – 10.1." (mit Jahr, wenn $year). */
function haeusel_termin_date_label( $post_id, $year = false ) {
	$start = get_post_meta( $post_id, 'termin_start', true );
	$end   = get_post_meta( $post_id, 'termin_end', true );
	if ( ! $start ) {
		return '';
	}
	$fmt = $year ? 'j.n.Y' : 'j.n.';
	$s   = wp_date( $fmt, strtotime( $start . ' 12:00' ) );
	if ( $end && $end > $start ) {
		return $s . ' – ' . wp_date( $fmt, strtotime( $end . ' 12:00' ) );
	}
	return wp_date( 'D', strtotime( $start . ' 12:00' ) ) . ' ' . $s;
}

/** Kommende Termine (inkl. laufender mehrtägiger), nach Datum. */
function haeusel_termine_upcoming( $limit = -1 ) {
	$today = wp_date( 'Y-m-d' );
	return get_posts(
		array(
			'post_type'      => HAEUSEL_TERMIN,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta_key'       => 'termin_start',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => 'termin_start', 'value' => $today, 'compare' => '>=', 'type' => 'DATE' ),
				array( 'key' => 'termin_end', 'value' => $today, 'compare' => '>=', 'type' => 'DATE' ),
			),
		)
	);
}

function haeusel_termin_item( $post ) {
	$time = get_post_meta( $post->ID, 'termin_time', true );
	$end  = get_post_meta( $post->ID, 'termin_end', true );
	return sprintf(
		'<li class="haeusel-termin%s"><span class="haeusel-termin-date">%s</span><span class="haeusel-termin-text">%s%s</span></li>',
		( $end ? ' is-range' : '' ) . ( false !== mb_stripos( get_the_title( $post ), 'ferien' ) ? ' is-holiday' : '' ),
		esc_html( haeusel_termin_date_label( $post->ID ) ),
		esc_html( get_the_title( $post ) ),
		$time ? ' <span class="haeusel-termin-time">' . esc_html( $time ) . '</span>' : ''
	);
}

/** Karte für die Startseite: großes Datum (Tag + Monat) links, Text rechts. */
function haeusel_termin_card( $post ) {
	$start = strtotime( get_post_meta( $post->ID, 'termin_start', true ) . ' 12:00' );
	$end   = get_post_meta( $post->ID, 'termin_end', true );
	$time  = get_post_meta( $post->ID, 'termin_time', true );
	$sub   = $end ? 'bis ' . wp_date( 'j. F', strtotime( $end . ' 12:00' ) ) : wp_date( 'l', $start );
	if ( $time ) {
		$sub .= ', ' . $time;
	}
	return sprintf(
		'<li class="haeusel-termin-card"><time class="haeusel-termin-badge" datetime="%s"><span class="day">%s</span><span class="month">%s</span></time><div class="haeusel-termin-body"><h3>%s</h3><p>%s</p></div></li>',
		esc_attr( wp_date( 'Y-m-d', $start ) ),
		esc_html( wp_date( 'j', $start ) ),
		esc_html( wp_date( 'M', $start ) ),
		esc_html( get_the_title( $post ) ),
		esc_html( $sub )
	);
}

add_shortcode(
	'haeusel_termine',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'limit' => '', 'style' => '' ), $atts );
		$limit = (int) $atts['limit'];
		$posts = haeusel_termine_upcoming( $limit > 0 ? $limit : -1 );
		if ( ! $posts ) {
			return '<p class="haeusel-termine-empty">Zurzeit sind keine Termine eingetragen.</p>';
		}

		if ( $limit > 0 && 'cards' === $atts['style'] ) {
			return '<ul class="haeusel-termine-cards">' . implode( '', array_map( 'haeusel_termin_card', $posts ) ) . '</ul>';
		}
		if ( $limit > 0 ) {
			return '<ul class="haeusel-termine-short">' . implode( '', array_map( 'haeusel_termin_item', $posts ) ) . '</ul>';
		}

		$months = array();
		foreach ( $posts as $post ) {
			$start = get_post_meta( $post->ID, 'termin_start', true );
			// Laufende Termine (z. B. Ferien) im aktuellen Monat einsortieren.
			$key              = max( substr( $start, 0, 7 ), wp_date( 'Y-m' ) );
			$months[ $key ][] = $post;
		}

		$out = '<div class="haeusel-termine">';
		foreach ( $months as $ym => $items ) {
			$out .= sprintf(
				'<section class="haeusel-termine-month"><h2>%s</h2><ul>%s</ul></section>',
				esc_html( wp_date( 'F Y', strtotime( $ym . '-15 12:00' ) ) ),
				implode( '', array_map( 'haeusel_termin_item', $items ) )
			);
		}
		return $out . '</div>';
	}
);
