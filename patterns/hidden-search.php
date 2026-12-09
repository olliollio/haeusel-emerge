<?php
/**
 * Title: Hidden Search
 * Slug: emerge-preschool/hidden-search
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
<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|0","bottom":"var:preset|spacing|0"},"blockGap":"var:preset|spacing|60"}},"layout":{"type":"constrained"}} -->
<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--0);padding-bottom:var(--wp--preset--spacing--0)">
	<!-- wp:group {"metadata":{"name":"Titelbild (zufällig aus den Titelbildern der Startseite)"},"align":"full","className":"haeusel-random-banner","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull haeusel-random-banner"></div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"haeusel-page-head","style":{"spacing":{"margin":{"top":"0"},"padding":{"top":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull haeusel-page-head" style="margin-top:0;padding-top:var(--wp--preset--spacing--70)"><!-- wp:query-title {"type":"search","className":"haeusel-page-title"} /--><!-- wp:search {"label":"Suche","showLabel":false,"buttonText":"Suchen","placeholder":"Suchbegriff …"} /--></div>
	<!-- /wp:group -->

	<!-- wp:pattern {"slug":"emerge-preschool/query"} /-->
</main>
<!-- /wp:group -->
