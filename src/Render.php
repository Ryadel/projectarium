<?php
/**
 * Fallback markup for themes without portfolio support.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal, escaped markup: the details box of a project and a list of projects. Themes that declare
 * `add_theme_support( 'projectarium' )` never get it, except through a block placed on purpose.
 */
final class Render {

	/** Style handle of the fallback CSS. */
	const STYLE = 'projectarium';

	/**
	 * Enqueues the fallback CSS (only without theme support).
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		if ( current_theme_supports( 'projectarium' ) ) {
			return;
		}
		wp_enqueue_style( self::STYLE, Plugin::url( 'css/projectarium.css' ), array(), Plugin::asset_version( 'css/projectarium.css' ) );
	}

	/**
	 * Rows of the details box of a project; rows without a value are left out.
	 *
	 * @param array $item Normalized item.
	 * @return array[] { label, value, url?, list? }.
	 */
	public static function detail_rows( array $item ) {
		$names        = static function ( array $terms ) {
			return implode( ', ', wp_list_pluck( $terms, 'name' ) );
		};
		$rows         = array();
		$platforms    = implode( ', ', $item['platforms'] );
		$technologies = $names( $item['technologies'] );
		if ( 'solution' === $item['kind'] ) {
			if ( $item['client'] ) {
				$rows[] = array(
					'label' => __( 'Client', 'projectarium' ),
					'value' => $names( $item['clients'] ),
					'url'   => 1 === count( $item['clients'] ) ? $item['client']['url'] : '',
				);
				$rows[] = array(
					'label' => __( 'Sector', 'projectarium' ),
					'value' => $item['client']['sector'],
				);
			}
			$rows[] = array(
				'label' => __( 'Year', 'projectarium' ),
				'value' => $item['year'],
			);
			$rows[] = array(
				'label' => __( 'Platforms', 'projectarium' ),
				'value' => $platforms,
			);
			$rows[] = array(
				'label' => __( 'Technologies', 'projectarium' ),
				'value' => $technologies,
			);
			$rows[] = array(
				'label' => __( 'What we did', 'projectarium' ),
				'value' => '',
				'list'  => $item['deliverables'],
			);
		} else {
			$rows[] = array(
				'label' => __( 'Type', 'projectarium' ),
				'value' => $item['type'] ? $item['type']['singular'] : '',
			);
			$rows[] = array(
				'label' => __( 'Platforms', 'projectarium' ),
				'value' => $platforms,
			);
			$rows[] = array(
				'label' => __( 'Technologies', 'projectarium' ),
				'value' => $technologies,
			);
			$rows[] = array(
				'label' => __( 'Usage', 'projectarium' ),
				'value' => $item['usage'],
			);
			$rows[] = array(
				'label' => __( 'License', 'projectarium' ),
				'value' => $item['license'],
			);
			$rows[] = array(
				'label' => __( 'First release', 'projectarium' ),
				'value' => $item['first_release'],
			);
			$rows[] = array(
				'label' => __( 'Version', 'projectarium' ),
				'value' => trim( $item['version'] . ( '' !== $item['version_date'] && '' !== $item['version'] ? ' (' . $item['version_date'] . ')' : '' ) ),
				'url'   => $item['version_url'],
			);
			$rows[] = array(
				'label' => __( 'Languages', 'projectarium' ),
				'value' => $item['languages'],
			);
		}
		$rows[] = array(
			'label' => __( 'Website', 'projectarium' ),
			'value' => '' !== $item['website_url'] ? wp_parse_url( $item['website_url'], PHP_URL_HOST ) : '',
			'url'   => $item['website_url'],
		);
		$rows[] = array(
			'label' => __( 'Source code', 'projectarium' ),
			'value' => '' !== $item['repository_url'] ? wp_parse_url( $item['repository_url'], PHP_URL_HOST ) : '',
			'url'   => $item['repository_url'],
		);
		$rows   = array_values(
			array_filter(
				$rows,
				static function ( array $row ) {
					return '' !== (string) $row['value'] || ! empty( $row['list'] );
				}
			)
		);
		/**
		 * Filters the rows of the fallback details box.
		 *
		 * @param array[] $rows Rows { label, value, url?, list? }.
		 * @param array   $item Normalized item.
		 */
		return (array) apply_filters( 'projectarium_detail_rows', $rows, $item );
	}

	/**
	 * The details box of a project.
	 *
	 * @param array $item Normalized item.
	 * @return string HTML, '' when there is nothing to show.
	 */
	public static function details( array $item ) {
		$rows = self::detail_rows( $item );
		$cta  = $item['cta'];
		if ( $item['trial'] ) {
			$cta[] = array(
				'label'   => $item['trial']['label'],
				'url'     => $item['trial']['url'],
				'new_tab' => false,
			);
		}
		if ( ! $rows && ! $cta && ! $item['links'] && ! $item['quote'] ) {
			return '';
		}
		$html = '<aside class="projectarium-details"><h2 class="projectarium-details__title">' . esc_html__( 'Project details', 'projectarium' ) . '</h2>';
		if ( $rows ) {
			$html .= '<dl class="projectarium-details__list">';
			foreach ( $rows as $row ) {
				$html .= '<div class="projectarium-details__row"><dt>' . esc_html( $row['label'] ) . '</dt><dd>';
				if ( ! empty( $row['list'] ) ) {
					$html .= '<ul>';
					foreach ( (array) $row['list'] as $entry ) {
						$html .= '<li>' . esc_html( $entry ) . '</li>';
					}
					$html .= '</ul>';
				} elseif ( ! empty( $row['url'] ) ) {
					$html .= '<a href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['value'] ) . '</a>';
				} else {
					$html .= esc_html( $row['value'] );
				}
				$html .= '</dd></div>';
			}
			$html .= '</dl>';
		}
		$links = array();
		foreach ( array_merge( $cta, $item['links'] ) as $link ) {
			$label   = '' !== $link['label'] ? $link['label'] : wp_parse_url( $link['url'], PHP_URL_HOST );
			$target  = ! empty( $link['new_tab'] ) ? ' target="_blank" rel="noopener"' : '';
			$links[] = '<a class="projectarium-details__link" href="' . esc_url( $link['url'] ) . '"' . $target . '>' . esc_html( $label ) . '</a>';
		}
		if ( $links ) {
			$html .= '<p class="projectarium-details__links">' . implode( ' ', $links ) . '</p>';
		}
		if ( $item['quote'] ) {
			$cite  = trim( $item['quote']['author'] . ( '' !== $item['quote']['role'] ? ', ' . $item['quote']['role'] : '' ), ', ' );
			$html .= '<blockquote class="projectarium-details__quote"><p>' . esc_html( $item['quote']['text'] ) . '</p>';
			$html .= '' !== $cite ? '<cite>' . esc_html( $cite ) . '</cite>' : '';
			$html .= '</blockquote>';
		}
		return $html . '</aside>';
	}

	/**
	 * A list of projects.
	 *
	 * @param array[] $items   Normalized items.
	 * @param array   $options { layout: grid|list, columns: 2-4, show_image: bool }.
	 * @return string HTML.
	 */
	public static function projects( array $items, array $options = array() ) {
		$options = wp_parse_args(
			$options,
			array(
				'layout'     => 'grid',
				'columns'    => 3,
				'show_image' => true,
			)
		);
		if ( ! $items ) {
			return '<p class="projectarium-projects__empty">' . esc_html__( 'No projects yet.', 'projectarium' ) . '</p>';
		}
		$layout  = 'list' === $options['layout'] ? 'list' : 'grid';
		$columns = max( 2, min( 4, (int) $options['columns'] ) );
		$html    = sprintf( '<div class="projectarium-projects projectarium-projects--%1$s projectarium-projects--columns-%2$d">', esc_attr( $layout ), $columns );
		foreach ( $items as $item ) {
			$meta  = array_filter( array( $item['tag'], $item['year'] ) );
			$html .= '<article class="projectarium-card projectarium-card--' . esc_attr( $item['kind'] ) . '">';
			if ( $options['show_image'] && $item['image'] ) {
				$html .= '<a class="projectarium-card__image" href="' . esc_url( $item['url'] ) . '" tabindex="-1" aria-hidden="true">';
				$html .= wp_get_attachment_image(
					$item['image']['id'],
					'medium_large',
					false,
					array(
						'alt'     => '',
						'loading' => 'lazy',
					)
				);
				$html .= '</a>';
			}
			$html .= '<h3 class="projectarium-card__title"><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['title'] ) . '</a></h3>';
			if ( $meta ) {
				$html .= '<p class="projectarium-card__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}
			if ( '' !== $item['text'] ) {
				$html .= '<p class="projectarium-card__text">' . esc_html( $item['text'] ) . '</p>';
			}
			$html .= '</article>';
		}
		return $html . '</div>';
	}
}
