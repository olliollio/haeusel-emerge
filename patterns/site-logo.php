<?php
/**
 * Title: Schullogo
 * Slug: haeusel-emerge/site-logo
 * Inserter: no
 *
 * The logo is an SVG shipped with the theme (WordPress does not allow SVG uploads,
 * so it cannot be the Site Logo attachment). It is printed inline so the building
 * blocks can be animated (see "Logo animation" in style.css). Size it via CSS
 * (.haeusel-logo svg).
 *
 * @package haeusel-emerge
 */

$haeusel_home_url = home_url( '/' );
$haeusel_logo_svg = haeusel_emerge_inline_logo();
?>
<!-- wp:html -->
<figure class="wp-block-image size-full haeusel-logo"><a href="<?php echo esc_url( $haeusel_home_url ); ?>" aria-label="<?php echo esc_attr__( 'HäuselGrundschule Zuzenhausen – zur Startseite', 'haeusel-emerge' ); ?>"><?php echo $haeusel_logo_svg; // phpcs:ignore WordPress.Security.EscapeOutput -- theme's own SVG file. ?></a></figure>
<!-- /wp:html -->
