<?php
/**
 * Details box of a project.
 *
 * Copy this file to `projectarium/details.php` in your theme to change it.
 *
 * Version: 1.3.0
 *
 * @package Projectarium
 *
 * @var array $args {
 *     @type array      $item  Normalized project (see projectarium_get_project()).
 *     @type array[]    $rows  Rows with a value { label, value, url?, list? } (filter projectarium_detail_rows).
 *     @type array[]    $links Buttons { label, url, new_tab, kind: button|trial }, link buttons first.
 *     @type array|null $quote Client quote { text, cite }.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<aside class="projectarium-details">
	<h2 class="projectarium-details__title"><?php esc_html_e( 'Project details', 'projectarium' ); ?></h2>
	<?php if ( $args['rows'] ) : ?>
		<dl class="projectarium-details__list">
			<?php foreach ( $args['rows'] as $projectarium_row ) : ?>
				<div class="projectarium-details__row">
					<dt><?php echo esc_html( $projectarium_row['label'] ); ?></dt>
					<dd>
						<?php if ( ! empty( $projectarium_row['list'] ) ) : ?>
							<ul>
								<?php foreach ( (array) $projectarium_row['list'] as $projectarium_entry ) : ?>
									<li><?php echo esc_html( $projectarium_entry ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php elseif ( ! empty( $projectarium_row['url'] ) ) : ?>
							<a href="<?php echo esc_url( $projectarium_row['url'] ); ?>"><?php echo esc_html( $projectarium_row['value'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $projectarium_row['value'] ); ?>
						<?php endif; ?>
					</dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>
	<?php if ( $args['links'] ) : ?>
		<p class="projectarium-details__links">
			<?php foreach ( $args['links'] as $projectarium_link ) : ?>
				<a class="projectarium-details__link" href="<?php echo esc_url( $projectarium_link['url'] ); ?>"<?php echo $projectarium_link['new_tab'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $projectarium_link['label'] ); ?></a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>
	<?php if ( $args['quote'] ) : ?>
		<blockquote class="projectarium-details__quote">
			<p><?php echo esc_html( $args['quote']['text'] ); ?></p>
			<?php if ( '' !== $args['quote']['cite'] ) : ?>
				<cite><?php echo esc_html( $args['quote']['cite'] ); ?></cite>
			<?php endif; ?>
		</blockquote>
	<?php endif; ?>
</aside>
