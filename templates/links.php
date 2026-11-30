<?php
/**
 * Buttons and links of a project (Project Links block). Uses the classes of the Buttons block, so the theme styles
 * them: the first button is filled, the others are outlined.
 *
 * Copy this file to `projectarium/links.php` in your theme to change it.
 *
 * Version: 1.1.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array   $item  Normalized project (see projectarium_get_project()).
 *     @type array[] $links Buttons and links { label, url, new_tab, kind: cta|trial|link }.
 *     @type string  $show  all, actions or links.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wp-block-buttons projectarium-links">
	<?php foreach ( $args['links'] as $projectarium_i => $projectarium_link ) : ?>
		<div class="wp-block-button projectarium-links__item projectarium-links__item--<?php echo esc_attr( $projectarium_link['kind'] ); ?><?php echo $projectarium_i ? ' is-style-outline' : ''; ?>">
			<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $projectarium_link['url'] ); ?>"<?php echo $projectarium_link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $projectarium_link['label'] ); ?></a>
		</div>
	<?php endforeach; ?>
</div>
