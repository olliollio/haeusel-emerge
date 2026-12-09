<?php
/**
 * Title: Hidden Page
 * Slug: emerge-preschool/hidden-page
 * Categories: page
 * Inserter: no
 *
 * Overrides the parent's page layout (cover photo with the title on it).
 * The banner (a random photo from the homepage's "Titelbilder" gallery) is
 * rendered by inc/hero-banner.php in place of the empty "haeusel-random-banner"
 * group; the title sits below it on white instead of on the photo.
 *
 * @package haeusel-emerge
 */

?>
<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|0","bottom":"var:preset|spacing|0"}}},"layout":{"type":"default"}} -->
<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--0);padding-bottom:var(--wp--preset--spacing--0)">
	<!-- wp:group {"metadata":{"name":"Titelbild (zufällig aus den Titelbildern der Startseite)"},"align":"full","className":"haeusel-random-banner","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull haeusel-random-banner"></div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"haeusel-page-head","style":{"spacing":{"padding":{"top":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull haeusel-page-head" style="padding-top:var(--wp--preset--spacing--70)"><!-- wp:post-title {"level":1,"className":"haeusel-page-title"} /--></div>
	<!-- /wp:group -->

	<!-- wp:post-content {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} /-->
	<!-- wp:pattern {"slug":"emerge-preschool/comments"} /-->
</main>
<!-- /wp:group -->
