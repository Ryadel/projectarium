<?php
/**
 * Block bindings source of the project fields.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * The source `projectarium/field`: standard blocks (paragraph, heading, button, image) take a value of the project
 * from the block context (`postId`), so they work on the project page and in a Query Loop of projects. The values
 * come from the normalized item, in the language of the project. The block editor reads the same values from the
 * REST field `projectarium_fields` (js/bindings.js).
 */
final class Bindings {

	/** Name of the source. */
	const SOURCE = 'projectarium/field';

	/** Handle of the editor script. */
	const SCRIPT = 'projectarium-bindings';

	/** REST field with the values of every bindable field. */
	const REST_FIELD = 'projectarium_fields';

	/**
	 * Items already built in this request, by project ID.
	 *
	 * @var array[]
	 */
	private static $items = array();

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_field' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor' ) );
		add_action( 'clean_post_cache', array( __CLASS__, 'forget' ) );
	}

	/**
	 * The bindable fields.
	 *
	 * @return array[] key => { label, type: string|number, meta: name of the editable field or '' }.
	 */
	public static function fields() {
		$fields = array(
			'text'           => array( __( 'Card text', 'projectarium' ), 'string', 'short_text' ),
			'lead'           => array( __( 'Lead', 'projectarium' ), 'string', 'lead' ),
			'tag'            => array( __( 'Label', 'projectarium' ), 'string', 'label' ),
			'kind'           => array( __( 'Kind', 'projectarium' ), 'string', '' ),
			'status'         => array( __( 'Status', 'projectarium' ), 'string', '' ),
			'type'           => array( __( 'Project type', 'projectarium' ), 'string', '' ),
			'technologies'   => array( __( 'Technologies', 'projectarium' ), 'string', '' ),
			'platforms'      => array( __( 'Platforms', 'projectarium' ), 'string', '' ),
			'year'           => array( __( 'Year', 'projectarium' ), 'string', '' ),
			'first_release'  => array( __( 'First release', 'projectarium' ), 'string', '' ),
			'version'        => array( __( 'Version', 'projectarium' ), 'string', 'version' ),
			'version_date'   => array( __( 'Version date', 'projectarium' ), 'string', 'version_date' ),
			'version_url'    => array( __( 'Release notes URL', 'projectarium' ), 'string', 'version_url' ),
			'usage'          => array( __( 'Usage', 'projectarium' ), 'string', 'usage' ),
			'license'        => array( __( 'License', 'projectarium' ), 'string', 'license' ),
			'languages'      => array( __( 'Languages', 'projectarium' ), 'string', 'languages' ),
			'url'            => array( __( 'Project link', 'projectarium' ), 'string', '' ),
			'website_url'    => array( __( 'Website URL', 'projectarium' ), 'string', 'website_url' ),
			'repository_url' => array( __( 'Repository URL', 'projectarium' ), 'string', 'repository_url' ),
			'client'         => array( __( 'Client', 'projectarium' ), 'string', '' ),
			'client_url'     => array( __( 'Client website', 'projectarium' ), 'string', '' ),
			'client_sector'  => array( __( 'Client sector', 'projectarium' ), 'string', '' ),
			'cta_label'      => array( __( 'Main button: text', 'projectarium' ), 'string', '' ),
			'cta_url'        => array( __( 'Main button: link', 'projectarium' ), 'string', '' ),
			'cta2_label'     => array( __( 'Second button: text', 'projectarium' ), 'string', '' ),
			'cta2_url'       => array( __( 'Second button: link', 'projectarium' ), 'string', '' ),
			'trial_label'    => array( __( 'Trial: text', 'projectarium' ), 'string', '' ),
			'trial_url'      => array( __( 'Trial: link', 'projectarium' ), 'string', '' ),
			'quote_text'     => array( __( 'Quote', 'projectarium' ), 'string', '' ),
			'quote_author'   => array( __( 'Quote: author', 'projectarium' ), 'string', '' ),
			'quote_role'     => array( __( 'Quote: role', 'projectarium' ), 'string', '' ),
			'image_wide_id'  => array( __( 'Wide image', 'projectarium' ), 'number', '' ),
			'image_wide_url' => array( __( 'Wide image: address', 'projectarium' ), 'string', '' ),
			'image_wide_alt' => array( __( 'Wide image: alternative text', 'projectarium' ), 'string', '' ),
		);
		$list   = array();
		foreach ( $fields as $key => $field ) {
			$list[ $key ] = array(
				'label' => $field[0],
				'type'  => $field[1],
				'meta'  => $field[2],
			);
		}
		return $list;
	}

	/**
	 * Values of every bindable field of an item, as plain text (URLs not escaped).
	 *
	 * @param array $item Normalized item.
	 * @return array key => string|int.
	 */
	public static function values( array $item ) {
		$names = static function ( array $terms ) {
			return implode( ', ', wp_list_pluck( $terms, 'name' ) );
		};
		$cta   = array_values( $item['cta'] );
		$quote = $item['quote'] ? $item['quote'] : array(
			'text'   => '',
			'author' => '',
			'role'   => '',
		);
		$wide  = $item['image_wide'] ? $item['image_wide'] : array();
		return array(
			'text'           => $item['text'],
			'lead'           => $item['lead'],
			'tag'            => $item['tag'],
			'kind'           => 'solution' === $item['kind'] ? __( 'Custom solution', 'projectarium' ) : __( 'Product', 'projectarium' ),
			'status'         => 'legacy' === $item['status'] ? __( 'Past project', 'projectarium' ) : __( 'Active', 'projectarium' ),
			'type'           => $item['type'] ? $item['type']['singular'] : '',
			'technologies'   => $names( $item['technologies'] ),
			'platforms'      => implode( ', ', $item['platforms'] ),
			'year'           => $item['year'],
			'first_release'  => $item['first_release'],
			'version'        => $item['version'],
			'version_date'   => $item['version_date'],
			'version_url'    => $item['version_url'],
			'usage'          => $item['usage'],
			'license'        => $item['license'],
			'languages'      => $item['languages'],
			'url'            => $item['url'],
			'website_url'    => $item['website_url'],
			'repository_url' => $item['repository_url'],
			'client'         => $names( $item['clients'] ),
			'client_url'     => $item['client'] ? $item['client']['url'] : '',
			'client_sector'  => $item['client'] ? $item['client']['sector'] : '',
			'cta_label'      => isset( $cta[0] ) ? Render::link( $cta[0], 'cta' )['label'] : '',
			'cta_url'        => isset( $cta[0] ) ? $cta[0]['url'] : '',
			'cta2_label'     => isset( $cta[1] ) ? Render::link( $cta[1], 'cta' )['label'] : '',
			'cta2_url'       => isset( $cta[1] ) ? $cta[1]['url'] : '',
			'trial_label'    => $item['trial'] ? Render::link( $item['trial'], 'trial' )['label'] : '',
			'trial_url'      => $item['trial'] ? $item['trial']['url'] : '',
			'quote_text'     => $quote['text'],
			'quote_author'   => $quote['author'],
			'quote_role'     => $quote['role'],
			'image_wide_id'  => isset( $wide['id'] ) ? (int) $wide['id'] : 0,
			'image_wide_url' => isset( $wide['id'] ) ? (string) wp_get_attachment_image_url( $wide['id'], 'full' ) : '',
			'image_wide_alt' => isset( $wide['alt'] ) ? (string) $wide['alt'] : '',
		);
	}

	/**
	 * Registers the source (WordPress 6.5 and later).
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			self::SOURCE,
			array(
				'label'              => __( 'Project field', 'projectarium' ),
				'get_value_callback' => array( __CLASS__, 'value' ),
				'uses_context'       => array( 'postId', 'postType' ),
			)
		);
	}

	/**
	 * The item of a project the current user may see, null otherwise.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	public static function item( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || Content::POST_TYPE !== $post->post_type ) {
			return null;
		}
		if ( ! is_post_publicly_viewable( $post ) && ! current_user_can( 'read_post', $post->ID ) ) {
			return null;
		}
		if ( post_password_required( $post ) ) {
			return null;
		}
		if ( ! isset( self::$items[ $post->ID ] ) ) {
			self::$items[ $post->ID ] = Items::build( $post );
		}
		return self::$items[ $post->ID ];
	}

	/**
	 * Forgets the item of a post whose cache is cleaned.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function forget( $post_id ) {
		unset( self::$items[ (int) $post_id ] );
	}

	/**
	 * Value of a bound attribute: plain text escaped for the rich text attributes, a clean URL for links, an ID for
	 * images, raw text for the other attributes (WordPress escapes them).
	 *
	 * @param array     $args      Binding arguments { key }.
	 * @param \WP_Block $block     Block instance.
	 * @param string    $attribute Bound attribute.
	 * @return string|int|null Null when the field or the project is not available: the block keeps its content.
	 */
	public static function value( $args, $block, $attribute ) {
		$key = isset( $args['key'] ) ? (string) $args['key'] : '';
		if ( ! isset( self::fields()[ $key ] ) ) {
			return null;
		}
		$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : (int) get_the_ID();
		$item    = $post_id ? self::item( $post_id ) : null;
		if ( ! $item ) {
			return null;
		}
		$value = self::values( $item )[ $key ];
		switch ( $attribute ) {
			case 'id':
				return (int) $value ? (int) $value : null;
			case 'url':
				return esc_url_raw( (string) $value );
			case 'content':
			case 'text':
			case 'caption':
				return esc_html( (string) $value );
			default:
				return (string) $value;
		}
	}

	/**
	 * The REST field with the values of every bindable field, for the block editor.
	 *
	 * @return void
	 */
	public static function register_rest_field() {
		$properties = array();
		foreach ( self::fields() as $key => $field ) {
			$properties[ $key ] = array( 'type' => 'number' === $field['type'] ? 'integer' : 'string' );
		}
		register_rest_field(
			Content::POST_TYPE,
			self::REST_FIELD,
			array(
				'get_callback' => static function ( $post ) {
					$item = Items::build( get_post( (int) $post['id'] ) );
					return self::values( $item );
				},
				'schema'       => array(
					'description' => __( 'Values of the project fields that blocks can be bound to.', 'projectarium' ),
					'type'        => 'object',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
					'properties'  => $properties,
				),
			)
		);
	}

	/**
	 * Loads the editor side of the source and the Query Loop variation.
	 *
	 * @return void
	 */
	public static function enqueue_editor() {
		wp_enqueue_script(
			self::SCRIPT,
			Plugin::url( 'js/bindings.js' ),
			array( 'wp-blocks', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-hooks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose' ),
			Plugin::asset_version( 'js/bindings.js' ),
			true
		);
		wp_set_script_translations( self::SCRIPT, 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );
		$fields = array();
		foreach ( self::fields() as $key => $field ) {
			$fields[] = array(
				'key'     => $key,
				'label'   => $field['label'],
				'type'    => $field['type'],
				'metaKey' => '' !== $field['meta'] ? Fields::key( $field['meta'] ) : '',
			);
		}
		wp_add_inline_script(
			self::SCRIPT,
			'window.projectariumBindings = ' . wp_json_encode(
				array(
					'source'   => self::SOURCE,
					'postType' => Content::POST_TYPE,
					'restKey'  => self::REST_FIELD,
					'fields'   => $fields,
				)
			) . ';',
			'before'
		);
	}
}
