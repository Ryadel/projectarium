<?php
/**
 * Fallback markup for themes without portfolio support.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal markup: the details box of a project and a list of projects, printed by the overridable templates of
 * `templates/`. Themes that declare `add_theme_support( 'projectarium' )` never get it, except through a block placed
 * on purpose.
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
	 * Arguments of the details template: rows, buttons and links, quote.
	 *
	 * @param array $item Normalized item.
	 * @return array { item, rows, links, quote }.
	 */
	public static function details_args( array $item ) {
		$links = array();
		foreach ( $item['buttons'] as $link ) {
			$links[] = self::link( $link, 'button' );
		}
		if ( $item['trial'] ) {
			$links[] = self::link( array_merge( $item['trial'], array( 'new_tab' => false ) ), 'trial' );
		}
		$quote = null;
		if ( $item['quote'] ) {
			$quote = array(
				'text' => $item['quote']['text'],
				'cite' => trim( $item['quote']['author'] . ( '' !== $item['quote']['role'] ? ', ' . $item['quote']['role'] : '' ), ', ' ),
			);
		}
		return array(
			'item'  => $item,
			'rows'  => self::detail_rows( $item ),
			'links' => $links,
			'quote' => $quote,
		);
	}

	/**
	 * A button or link of a project, with the host as label when it has none.
	 *
	 * @param array  $link { label, url, new_tab? }.
	 * @param string $kind button (a link button) or trial.
	 * @return array { label, url, new_tab, kind }.
	 */
	public static function link( array $link, $kind ) {
		$label = isset( $link['label'] ) ? (string) $link['label'] : '';
		return array(
			'label'   => '' !== $label ? $label : (string) wp_parse_url( $link['url'], PHP_URL_HOST ),
			'url'     => (string) $link['url'],
			'new_tab' => ! empty( $link['new_tab'] ),
			'kind'    => $kind,
		);
	}

	/**
	 * The details box of a project (template "details").
	 *
	 * @param array $item Normalized item.
	 * @return string HTML, '' when there is nothing to show.
	 */
	public static function details( array $item ) {
		$args = self::details_args( $item );
		if ( ! $args['rows'] && ! $args['links'] && ! $args['quote'] ) {
			return '';
		}
		return Templates::render( 'details', $args );
	}

	/**
	 * A list of projects (templates "projects" and "card").
	 *
	 * @param array[] $items   Normalized items.
	 * @param array   $options { layout: grid|list, columns: 2-4, show_image: bool }.
	 * @return string HTML.
	 */
	public static function projects( array $items, array $options = array() ) {
		$options               = wp_parse_args(
			$options,
			array(
				'layout'     => 'grid',
				'columns'    => 3,
				'show_image' => true,
			)
		);
		$options['layout']     = 'list' === $options['layout'] ? 'list' : 'grid';
		$options['columns']    = max( 2, min( 4, (int) $options['columns'] ) );
		$options['show_image'] = (bool) $options['show_image'];
		return Templates::render(
			'projects',
			array(
				'items'   => array_values( $items ),
				'options' => $options,
			)
		);
	}

	/**
	 * Which legacy Project Links block (`actions` or `links`) shows the link buttons of a project, by project ID: the
	 * first one rendered in the request.
	 *
	 * @var array<int,string>
	 */
	private static $legacy_owner = array();

	/**
	 * What a Project Links block shows, from its `show` attribute; the values before 1.3.0 are mapped: `actions`
	 * (buttons and trial) is `all`, `links` (official links, now link buttons) is `buttons`. A page made with 1.2 often
	 * has both (the 1.2 "Project page" pattern: `actions` in the heading, `links` among the details), and both would
	 * now show the same buttons: with the project ID, the first legacy block rendered for that project shows them, a
	 * legacy block of the other kind shows what is left (`actions`: the trial version; `links`: nothing).
	 *
	 * @param mixed $show    Attribute value.
	 * @param int   $project Project ID, for the legacy values (0: no check).
	 * @return string all, buttons, trial or none.
	 */
	public static function links_show( $show, $project = 0 ) {
		$legacy = array(
			'actions' => 'all',
			'links'   => 'buttons',
		);
		if ( is_string( $show ) && isset( $legacy[ $show ] ) ) {
			$project = (int) $project;
			if ( $project ) {
				if ( ! isset( self::$legacy_owner[ $project ] ) ) {
					self::$legacy_owner[ $project ] = $show;
				} elseif ( self::$legacy_owner[ $project ] !== $show ) {
					return 'actions' === $show ? 'trial' : 'none';
				}
			}
			return $legacy[ $show ];
		}
		return in_array( $show, array( 'buttons', 'trial' ), true ) ? $show : 'all';
	}

	/**
	 * Buttons of a project (template "links"): the link buttons, then the trial version.
	 *
	 * @param array  $item Normalized item.
	 * @param string $show all, buttons (link buttons only), trial (trial version only) or none; see links_show().
	 * @return string HTML, '' when there is nothing to show.
	 */
	public static function links( array $item, $show = 'all' ) {
		if ( 'none' === $show ) {
			return '';
		}
		$show  = self::links_show( $show );
		$links = array();
		foreach ( self::details_args( $item )['links'] as $link ) {
			if ( 'all' === $show || ( 'buttons' === $show ) === ( 'button' === $link['kind'] ) ) {
				$links[] = $link;
			}
		}
		if ( ! $links ) {
			return '';
		}
		return Templates::render(
			'links',
			array(
				'item'  => $item,
				'links' => $links,
				'show'  => $show,
			)
		);
	}

	/**
	 * The "Fork me on GitHub" ribbon of a project (template "github-ribbon"), when its ribbon is on and its repository
	 * is on github.com.
	 *
	 * @param array $item Normalized item.
	 * @return string HTML, '' when the project has no ribbon.
	 */
	public static function github_ribbon( array $item ) {
		if ( '' === $item['github_ribbon'] ) {
			return '';
		}
		return Templates::render(
			'github-ribbon',
			array(
				'item'  => $item,
				'url'   => $item['github_ribbon'],
				'image' => Plugin::url( 'images/fork-me-on-github.svg' ),
			)
		);
	}

	/**
	 * The fields a list block can show, with their labels.
	 *
	 * @return string[] field => label.
	 */
	public static function list_fields() {
		return array(
			'platforms'    => __( 'Platforms', 'projectarium' ),
			'technologies' => __( 'Technologies', 'projectarium' ),
			'types'        => __( 'Project types', 'projectarium' ),
			'clients'      => __( 'Clients', 'projectarium' ),
			'deliverables' => __( 'What we did', 'projectarium' ),
		);
	}

	/**
	 * A list field of a project (template "list").
	 *
	 * @param array  $item   Normalized item.
	 * @param string $field  platforms, technologies, types, clients or deliverables.
	 * @param string $layout list or inline.
	 * @return string HTML, '' when the field is empty or unknown.
	 */
	public static function field_list( array $item, $field, $layout = 'list' ) {
		if ( ! isset( self::list_fields()[ $field ] ) ) {
			return '';
		}
		$values = in_array( $field, array( 'platforms', 'deliverables' ), true ) ? $item[ $field ] : wp_list_pluck( $item[ $field ], 'name' );
		$values = array_values( array_filter( array_map( 'strval', (array) $values ), 'strlen' ) );
		if ( ! $values ) {
			return '';
		}
		return Templates::render(
			'list',
			array(
				'item'   => $item,
				'field'  => $field,
				'values' => $values,
				'layout' => 'inline' === $layout ? 'inline' : 'list',
			)
		);
	}
}
