<?php
/**
 * Block patterns made of standard blocks bound to the project fields.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * Starting points for the site owner: a grid of projects (the Query Loop variation), the header and the facts of a
 * project page. Every block can then be changed, moved or removed in the editor.
 */
final class Patterns {

	/** Pattern category. */
	const CATEGORY = 'projectarium';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	/**
	 * Markup of a paragraph bound to a field.
	 *
	 * @param string $key   Field key.
	 * @param array  $attrs Other block attributes.
	 * @param string $css   Classes of the paragraph.
	 * @return string
	 */
	private static function bound_paragraph( $key, array $attrs = array(), $css = '' ) {
		$attrs['metadata'] = array(
			'bindings' => array(
				'content' => array(
					'source' => Bindings::SOURCE,
					'args'   => array( 'key' => $key ),
				),
			),
		);
		return '<!-- wp:paragraph ' . wp_json_encode( $attrs ) . " -->\n<p" . ( '' !== $css ? ' class="' . esc_attr( $css ) . '"' : '' ) . "></p>\n<!-- /wp:paragraph -->";
	}

	/**
	 * Markup of a small heading.
	 *
	 * @param string $text Heading text.
	 * @return string
	 */
	private static function heading( $text ) {
		return '<!-- wp:heading {"level":3,"fontSize":"small"} -->' . "\n" . '<h3 class="wp-block-heading has-small-font-size">' . esc_html( $text ) . "</h3>\n<!-- /wp:heading -->";
	}

	/**
	 * The patterns: slug => { title, description, content, blockTypes? }.
	 *
	 * @return array[]
	 */
	public static function patterns() {
		$query = array(
			'queryId'   => 0,
			'query'     => array(
				'perPage'              => 9,
				'pages'                => 0,
				'offset'               => 0,
				'postType'             => Content::POST_TYPE,
				'order'                => 'desc',
				'orderBy'              => 'date',
				'author'               => '',
				'search'               => '',
				'exclude'              => array(),
				'sticky'               => '',
				'inherit'              => false,
				'projectariumKind'     => 'any',
				'projectariumStatus'   => 'active',
				'projectariumFeatured' => false,
			),
			'namespace' => 'projectarium/projects',
		);
		$grid  = '<!-- wp:query ' . wp_json_encode( $query ) . " -->\n<div class=\"wp-block-query\">"
			. '<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->'
			. '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9"} /-->'
			. self::bound_paragraph( 'tag', array( 'fontSize' => 'small' ), 'has-small-font-size' )
			. '<!-- wp:post-title {"level":3,"isLink":true} /-->'
			. self::bound_paragraph( 'text' )
			. '<!-- /wp:post-template -->'
			. "<!-- wp:query-no-results -->\n<!-- wp:paragraph -->\n<p>" . esc_html__( 'No projects yet.', 'projectarium' ) . "</p>\n<!-- /wp:paragraph -->\n<!-- /wp:query-no-results -->"
			. "</div>\n<!-- /wp:query -->";

		$header = "<!-- wp:group {\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group\">"
			. self::bound_paragraph( 'tag', array( 'fontSize' => 'small' ), 'has-small-font-size' )
			. '<!-- wp:post-title {"level":1} /-->'
			. self::bound_paragraph( 'lead', array( 'fontSize' => 'large' ), 'has-large-font-size' )
			. '<!-- wp:projectarium/project-links {"show":"actions"} /-->'
			. "</div>\n<!-- /wp:group -->";

		$facts = "<!-- wp:group {\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group\">"
			. self::heading( __( 'Version', 'projectarium' ) )
			. self::bound_paragraph( 'version' )
			. self::heading( __( 'License', 'projectarium' ) )
			. self::bound_paragraph( 'license' )
			. self::heading( __( 'Platforms', 'projectarium' ) )
			. '<!-- wp:projectarium/project-list {"field":"platforms","layout":"inline"} /-->'
			. self::heading( __( 'Technologies', 'projectarium' ) )
			. '<!-- wp:projectarium/project-list {"field":"technologies","layout":"inline"} /-->'
			. '<!-- wp:projectarium/project-links {"show":"links"} /-->'
			. "</div>\n<!-- /wp:group -->";

		return array(
			'projectarium/projects-grid'  => array(
				'title'       => __( 'Grid of projects', 'projectarium' ),
				'description' => __( 'Projects in three columns: image, label, title and card text.', 'projectarium' ),
				'content'     => $grid,
				'blockTypes'  => array( 'core/query' ),
			),
			'projectarium/project-header' => array(
				'title'       => __( 'Project header', 'projectarium' ),
				'description' => __( 'Label, title, lead and buttons of the project.', 'projectarium' ),
				'content'     => $header,
				'postTypes'   => array( Content::POST_TYPE, 'wp_template' ),
			),
			'projectarium/project-facts'  => array(
				'title'       => __( 'Project facts', 'projectarium' ),
				'description' => __( 'Version, license, platforms, technologies and official links of the project.', 'projectarium' ),
				'content'     => $facts,
				'postTypes'   => array( Content::POST_TYPE, 'wp_template' ),
			),
		);
	}

	/**
	 * Registers the category and the patterns.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category( self::CATEGORY, array( 'label' => __( 'Portfolio', 'projectarium' ) ) );
		foreach ( self::patterns() as $name => $pattern ) {
			register_block_pattern( $name, $pattern + array( 'categories' => array( self::CATEGORY ) ) );
		}
	}
}
