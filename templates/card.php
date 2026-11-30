<?php
/**
 * One project in a list of projects.
 *
 * Copy this file to `projectarium/card.php` in your theme to change it.
 *
 * Version: 1.1.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array $item    Normalized project (see projectarium_get_project()).
 *     @type array $options { layout: grid|list, columns: 2-4, show_image: bool }.
 * }
 */

defined( 'ABSPATH' ) || exit;

$projectarium_item       = $args['item'];
$projectarium_meta       = array_filter( array( $projectarium_item['tag'], $projectarium_item['year'] ) );
$projectarium_image_attr = array(
	'alt'     => '',
	'loading' => 'lazy',
);
?>
<article class="projectarium-card projectarium-card--<?php echo esc_attr( $projectarium_item['kind'] ); ?>">
	<?php if ( $args['options']['show_image'] && $projectarium_item['image'] ) : ?>
		<a class="projectarium-card__image" href="<?php echo esc_url( $projectarium_item['url'] ); ?>" tabindex="-1" aria-hidden="true"><?php echo wp_get_attachment_image( $projectarium_item['image']['id'], 'medium_large', false, $projectarium_image_attr ); ?></a>
	<?php endif; ?>
	<h3 class="projectarium-card__title"><a href="<?php echo esc_url( $projectarium_item['url'] ); ?>"><?php echo esc_html( $projectarium_item['title'] ); ?></a></h3>
	<?php if ( $projectarium_meta ) : ?>
		<p class="projectarium-card__meta"><?php echo esc_html( implode( ' · ', $projectarium_meta ) ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $projectarium_item['text'] ) : ?>
		<p class="projectarium-card__text"><?php echo esc_html( $projectarium_item['text'] ); ?></p>
	<?php endif; ?>
</article>
