<?php
/**
 * Title: 404
 * Slug: emerge-preschool/404
 * Categories: text
 * Inserter: no
 *
 * Banner: random photo from the homepage's "Titelbilder" gallery, rendered by
 * inc/hero-banner.php in place of the empty "haeusel-random-banner" group.
 *
 * @package haeusel-emerge (German override of emerge-preschool)
 * @since 1.0.0
 */

?>
<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|0","bottom":"var:preset|spacing|0"}}},"layout":{"type":"default"}} -->
<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--0);padding-bottom:var(--wp--preset--spacing--0)">
	<!-- wp:group {"metadata":{"name":"Titelbild (zufällig aus den Titelbildern der Startseite)"},"align":"full","className":"haeusel-random-banner","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull haeusel-random-banner"></div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"haeusel-page-head","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|80"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull haeusel-page-head" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--80)"><!-- wp:heading {"level":1,"className":"haeusel-page-title"} -->
	<h1 class="wp-block-heading haeusel-page-title">Seite nicht gefunden</h1>
	<!-- /wp:heading -->

	<!-- wp:paragraph -->
	<p>Diese Seite gibt es leider nicht (mehr). Vielleicht hilft die Suche weiter?</p>
	<!-- /wp:paragraph -->

	<!-- wp:search {"label":"Suche","showLabel":false,"buttonText":"Suchen","placeholder":"Suchbegriff …"} /--></div>
	<!-- /wp:group -->
</main>
<!-- /wp:group -->
