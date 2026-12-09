<?php
/**
 * Title: Hidden Archive
 * Slug: emerge-preschool/hidden-archive
 * Categories: page
 * Inserter: no
 *
 * Overrides the parent's archive layout (cover photo with the title on it).
 * The banner (a random photo from the homepage's "Titelbilder" gallery) is
 * rendered by inc/hero-banner.php in place of the empty "haeusel-random-banner"
 * group; the title sits below it on white instead of on the photo.
 * Posts are shown as coloured tiles (date + title) like the news list on
 * "Aktuelles"; below them links to the other years and back to "Aktuelles".
 *
 * @package haeusel-emerge
 */

?>
<!-- wp:group {"tagName":"main","style":{"spacing":{"padding":{"top":"var:preset|spacing|0","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|60"}},"layout":{"type":"constrained"}} -->
<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--0);padding-bottom:var(--wp--preset--spacing--70)">
	<!-- wp:group {"metadata":{"name":"Titelbild (zufällig aus den Titelbildern der Startseite)"},"align":"full","className":"haeusel-random-banner","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull haeusel-random-banner"></div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"haeusel-page-head","style":{"spacing":{"margin":{"top":"0"},"padding":{"top":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull haeusel-page-head" style="margin-top:0;padding-top:var(--wp--preset--spacing--70)"><!-- wp:query-title {"type":"archive","showPrefix":false,"className":"haeusel-page-title"} /--><!-- wp:term-description /--></div>
	<!-- /wp:group -->

	<!-- wp:query {"queryId":21,"query":{"perPage":24,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":true},"className":"haeusel-news-archive","layout":{"type":"default"}} -->
	<div class="wp-block-query haeusel-news-archive"><!-- wp:post-template {"layout":{"type":"default"}} -->
	<!-- wp:post-date {"className":"haeusel-news-date"} /-->
	<!-- wp:post-title {"level":2,"isLink":true,"className":"haeusel-news-title"} /-->
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
	<!-- wp:paragraph -->
	<p>Keine Beiträge gefunden.</p>
	<!-- /wp:paragraph -->
	<!-- /wp:query-no-results -->

	<!-- wp:query-pagination {"paginationArrow":"arrow","layout":{"type":"flex","justifyContent":"space-between"}} -->
	<!-- wp:query-pagination-previous {"label":"Neuere Beiträge"} /-->
	<!-- wp:query-pagination-next {"label":"Ältere Beiträge"} /-->
	<!-- /wp:query-pagination --></div>
	<!-- /wp:query -->

	<!-- wp:shortcode -->
	[haeusel_news_years back="1"]
	<!-- /wp:shortcode -->
</main>
<!-- /wp:group -->
