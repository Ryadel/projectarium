<?php
/**
 * Fields of the projects and of the terms.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * One list of fields drives the registration (REST schema, sanitizing), the Polylang synchronization and both editors
 * (ui(): the controls of the block editor panels and of the classic editor meta boxes).
 *
 * Every field is stored as `projectarium_<name>`. `lang` is `common` (same value in every translation, kept in sync)
 * or `language` (copied only when a translation is created). `kind` is `any`, `product` or `solution`: the editor
 * shows the field only for that kind of project. `ids` marks fields holding post or term IDs, translated when copied.
 */
final class Fields {

	/** Prefix of the meta keys. */
	const PREFIX = 'projectarium_';

	/** Image treatment tokens accepted in `media`. */
	const MEDIA_TOKENS = array( 'fit', 'pad', 'plain', 'solid', 'wb', 'top', 'low', 'ph' );

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ), 6 );
	}

	/**
	 * The fields of a project.
	 *
	 * @return array<string,array{type:string,lang:string,kind:string,format?:string,enum?:array,default?:mixed,ids?:string,properties?:array}>
	 */
	public static function post_fields() {
		$link = array(
			'label' => 'text',
			'url'   => 'url',
		);
		return array(
			'kind'           => array(
				'type'    => 'string',
				'lang'    => 'common',
				'kind'    => 'any',
				'enum'    => array( 'product', 'solution' ),
				'default' => 'product',
			),
			'status'         => array(
				'type'    => 'string',
				'lang'    => 'common',
				'kind'    => 'any',
				'enum'    => array( 'active', 'legacy' ),
				'default' => 'active',
			),
			'lead'           => array(
				'type'   => 'string',
				'format' => 'textarea',
				'lang'   => 'language',
				'kind'   => 'any',
			),
			'short_text'     => array(
				'type'   => 'string',
				'format' => 'textarea',
				'lang'   => 'language',
				'kind'   => 'any',
			),
			'label'          => array(
				'type' => 'string',
				'lang' => 'language',
				'kind' => 'any',
			),
			'primary_type'   => array(
				'type' => 'integer',
				'lang' => 'common',
				'kind' => 'any',
				'ids'  => 'term',
			),
			'release_date'   => array(
				'type'   => 'string',
				'format' => 'partial-date',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'featured'       => array(
				'type' => 'boolean',
				'lang' => 'common',
				'kind' => 'any',
			),
			'card_size'      => array(
				'type' => 'string',
				'lang' => 'common',
				'kind' => 'any',
				'enum' => array( '', 'wide' ),
			),
			'media'          => array(
				'type'   => 'string',
				'format' => 'media',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'background'     => array(
				'type'   => 'string',
				'format' => 'color',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'position'       => array(
				'type'   => 'string',
				'format' => 'position',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'image_wide'     => array(
				'type' => 'integer',
				'lang' => 'common',
				'kind' => 'any',
				'ids'  => 'post',
			),
			'logo'           => array(
				'type' => 'integer',
				'lang' => 'common',
				'kind' => 'any',
				'ids'  => 'post',
			),
			'logo_wall'      => array(
				'type'    => 'boolean',
				'lang'    => 'common',
				'kind'    => 'any',
				'default' => true,
			),
			'platforms'      => array(
				'type' => 'array',
				'lang' => 'common',
				'kind' => 'any',
			),
			'version'        => array(
				'type' => 'string',
				'lang' => 'common',
				'kind' => 'product',
			),
			'version_date'   => array(
				'type'   => 'string',
				'format' => 'partial-date',
				'lang'   => 'common',
				'kind'   => 'product',
			),
			'version_url'    => array(
				'type'   => 'string',
				'format' => 'url',
				'lang'   => 'language',
				'kind'   => 'product',
			),
			'usage'          => array(
				'type' => 'string',
				'lang' => 'language',
				'kind' => 'product',
			),
			'license'        => array(
				'type' => 'string',
				'lang' => 'language',
				'kind' => 'product',
			),
			'languages'      => array(
				'type' => 'string',
				'lang' => 'language',
				'kind' => 'product',
			),
			'open_source'    => array(
				'type' => 'boolean',
				'lang' => 'common',
				'kind' => 'any',
			),
			'repository_url' => array(
				'type'   => 'string',
				'format' => 'url',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'website_url'    => array(
				'type'   => 'string',
				'format' => 'url',
				'lang'   => 'common',
				'kind'   => 'any',
			),
			'external_url'   => array(
				'type'   => 'string',
				'format' => 'url',
				'lang'   => 'language',
				'kind'   => 'any',
			),
			'trial'          => array(
				'type'       => 'object',
				'lang'       => 'language',
				'kind'       => 'product',
				'properties' => $link,
			),
			'links'          => array(
				'type'       => 'array',
				'lang'       => 'language',
				'kind'       => 'any',
				'properties' => $link + array(
					'type'    => 'text',
					'new_tab' => 'boolean',
				),
			),
			'github_ribbon'  => array(
				'type' => 'boolean',
				'lang' => 'common',
				'kind' => 'any',
			),
			'deliverables'   => array(
				'type' => 'array',
				'lang' => 'language',
				'kind' => 'solution',
			),
			'quote'          => array(
				'type'       => 'object',
				'lang'       => 'language',
				'kind'       => 'solution',
				'properties' => array(
					'text'   => 'textarea',
					'author' => 'text',
					'role'   => 'text',
				),
			),
			'related'        => array(
				'type' => 'array',
				'lang' => 'common',
				'kind' => 'any',
				'ids'  => 'post',
			),
			'related_posts'  => array(
				'type' => 'array',
				'lang' => 'common',
				'kind' => 'any',
				'ids'  => 'post',
			),
		);
	}

	/**
	 * The groups of the editor: a panel of the block editor and a meta box of the classic editor each, in this order.
	 *
	 * @return array<string,string> Group => title.
	 */
	public static function groups() {
		return array(
			'project' => __( 'Project', 'projectarium' ),
			'card'    => __( 'Card', 'projectarium' ),
			'details' => _x( 'Project details', 'editor panel', 'projectarium' ),
			'quote'   => __( 'Client quote', 'projectarium' ),
			'links'   => __( 'Links and buttons', 'projectarium' ),
			'related' => __( 'Related content', 'projectarium' ),
		);
	}

	/**
	 * How the fields of a project are edited, in the order of the editor; read by both editors (js/editor.js for the
	 * block editor, Admin\Meta_Boxes for the classic one), so a field appears in both from here. A field missing here
	 * still appears, with the control of its type (see editor_fields()).
	 *
	 * `group` (see groups()), `control`, `label`, `help` and the options of the control. Controls: text, url, textarea,
	 * date, color (text with a placeholder), toggle (boolean), switch (a string field on or off: `on` is its value when
	 * on), radio and select (`options`: value => label), tokens (`options`: the image treatment tokens), primary_type,
	 * image (attachment ID), lines (list of texts, one per line), object (`properties`: property => label,
	 * `property_help`), links (list of objects, in order, each movable up and down), posts (list of IDs of
	 * `post_type`). `show_if`: array( field, token ), shown only when that token is on. `requires`: array( field,
	 * 'github' ), enabled only when that field holds a github.com address (see is_github_url()).
	 *
	 * @return array<string,array>
	 */
	public static function ui() {
		$link = array(
			'label' => __( 'Label', 'projectarium' ),
			'url'   => __( 'URL', 'projectarium' ),
		);
		return array(
			// ---- Project.
			'kind'           => array(
				'group'   => 'project',
				'control' => 'radio',
				'label'   => __( 'Kind', 'projectarium' ),
				'options' => array(
					'product'  => __( 'Own product', 'projectarium' ),
					'solution' => __( 'Custom solution for a client', 'projectarium' ),
				),
			),
			'status'         => array(
				'group'   => 'project',
				'control' => 'select',
				'label'   => __( 'Status', 'projectarium' ),
				'options' => array(
					'active' => __( 'Active', 'projectarium' ),
					'legacy' => __( 'Past project', 'projectarium' ),
				),
			),
			'primary_type'   => array(
				'group'   => 'project',
				'control' => 'primary_type',
				'label'   => __( 'Primary type', 'projectarium' ),
				'help'    => __( 'The type shown on the page of the project.', 'projectarium' ),
				'empty'   => __( 'The first one', 'projectarium' ),
			),
			'release_date'   => array(
				'group'   => 'project',
				'control' => 'date',
				'label'   => __( 'Release date', 'projectarium' ),
			),
			'featured'       => array(
				'group'   => 'project',
				'control' => 'toggle',
				'label'   => __( 'Featured', 'projectarium' ),
				'help'    => __( 'Shown among the featured products (ordered by the "Order" attribute).', 'projectarium' ),
			),
			// ---- Card.
			'label'          => array(
				'group'   => 'card',
				'control' => 'text',
				'label'   => __( 'Label', 'projectarium' ),
				'help'    => __( 'Short label on the card, e.g. "VS Code extension".', 'projectarium' ),
			),
			'short_text'     => array(
				'group'   => 'card',
				'control' => 'textarea',
				'label'   => __( 'Short text', 'projectarium' ),
				'help'    => __( 'One or two lines for the cards. Empty: the excerpt.', 'projectarium' ),
			),
			'lead'           => array(
				'group'   => 'card',
				'control' => 'textarea',
				'label'   => __( 'Lead', 'projectarium' ),
				'help'    => __( 'Summary under the title of the page. Empty: the excerpt.', 'projectarium' ),
			),
			'card_size'      => array(
				'group'   => 'card',
				'control' => 'switch',
				'on'      => 'wide',
				'label'   => __( 'Wide card', 'projectarium' ),
			),
			'media'          => array(
				'group'   => 'card',
				'control' => 'tokens',
				'label'   => __( 'Image treatment', 'projectarium' ),
				'options' => array(
					'fit'   => __( 'Fit (whole image)', 'projectarium' ),
					'pad'   => __( 'Padding', 'projectarium' ),
					'plain' => __( 'Plain background', 'projectarium' ),
					'solid' => __( 'Solid colour background', 'projectarium' ),
					'wb'    => __( 'White background', 'projectarium' ),
					'top'   => __( 'Align to top', 'projectarium' ),
					'low'   => __( 'Align to bottom', 'projectarium' ),
					'ph'    => __( 'Placeholder', 'projectarium' ),
				),
			),
			'background'     => array(
				'group'       => 'card',
				'control'     => 'color',
				'label'       => __( 'Background colour', 'projectarium' ),
				'help'        => __( 'Hexadecimal, e.g. #10223B.', 'projectarium' ),
				'placeholder' => '#RRGGBB',
				'show_if'     => array( 'media', 'solid' ),
			),
			'position'       => array(
				'group'   => 'card',
				'control' => 'text',
				'label'   => __( 'Image position', 'projectarium' ),
				'help'    => __( 'CSS object-position, e.g. "center 40%".', 'projectarium' ),
			),
			'image_wide'     => array(
				'group'   => 'card',
				'control' => 'image',
				'label'   => __( 'Wide image', 'projectarium' ),
				'help'    => __( 'Optional wide logo, for narrow screens and related projects.', 'projectarium' ),
			),
			'logo'           => array(
				'group'   => 'card',
				'control' => 'image',
				'label'   => __( 'Logo', 'projectarium' ),
				'help'    => __( 'The logo of the project, ideally on a transparent background: shown in the logo walls.', 'projectarium' ),
			),
			'logo_wall'      => array(
				'group'   => 'card',
				'control' => 'toggle',
				'label'   => __( 'Show in logo walls', 'projectarium' ),
				'help'    => __( 'Off: the project never appears in a logo wall, for example for a confidential client.', 'projectarium' ),
			),
			// ---- Project details.
			'platforms'      => array(
				'group'   => 'details',
				'control' => 'lines',
				'label'   => __( 'Platforms', 'projectarium' ),
			),
			'version'        => array(
				'group'   => 'details',
				'control' => 'text',
				'label'   => __( 'Latest version', 'projectarium' ),
			),
			'version_date'   => array(
				'group'   => 'details',
				'control' => 'date',
				'label'   => __( 'Date of the latest version', 'projectarium' ),
			),
			'version_url'    => array(
				'group'   => 'details',
				'control' => 'url',
				'label'   => __( 'Release notes URL', 'projectarium' ),
			),
			'usage'          => array(
				'group'   => 'details',
				'control' => 'text',
				'label'   => __( 'Usage', 'projectarium' ),
				'help'    => __( 'E.g. "Graphical interface and command line".', 'projectarium' ),
			),
			'license'        => array(
				'group'   => 'details',
				'control' => 'text',
				'label'   => __( 'License', 'projectarium' ),
			),
			'languages'      => array(
				'group'   => 'details',
				'control' => 'text',
				'label'   => __( 'Languages', 'projectarium' ),
			),
			'deliverables'   => array(
				'group'   => 'details',
				'control' => 'lines',
				'label'   => __( 'What we did', 'projectarium' ),
			),
			// ---- Client quote.
			'quote'          => array(
				'group'      => 'quote',
				'control'    => 'object',
				'label'      => '',
				'properties' => array(
					'text'   => __( 'Quote', 'projectarium' ),
					'author' => __( 'Author', 'projectarium' ),
					'role'   => __( 'Role', 'projectarium' ),
				),
			),
			// ---- Links and buttons.
			'website_url'    => array(
				'group'   => 'links',
				'control' => 'url',
				'label'   => __( 'Website', 'projectarium' ),
			),
			'repository_url' => array(
				'group'   => 'links',
				'control' => 'url',
				'label'   => __( 'Source code repository', 'projectarium' ),
				'help'    => __( 'A repository makes the project open source.', 'projectarium' ),
			),
			'open_source'    => array(
				'group'   => 'links',
				'control' => 'toggle',
				'label'   => __( 'Open source', 'projectarium' ),
			),
			'github_ribbon'  => array(
				'group'    => 'links',
				'control'  => 'toggle',
				'label'    => __( 'Show the "Fork me on GitHub" ribbon', 'projectarium' ),
				'help'     => __( 'In the top right corner of the project page. Needs a source code repository on github.com.', 'projectarium' ),
				'requires' => array( 'repository_url', 'github' ),
			),
			'external_url'   => array(
				'group'   => 'links',
				'control' => 'url',
				'label'   => __( 'Card destination', 'projectarium' ),
				'help'    => __( 'Empty: the cards open this page. Filled in: the cards lead to this address, for example an article.', 'projectarium' ),
			),
			'trial'          => array(
				'group'      => 'links',
				'control'    => 'object',
				'label'      => __( 'Trial version', 'projectarium' ),
				'properties' => $link,
			),
			'links'          => array(
				'group'         => 'links',
				'control'       => 'links',
				'label'         => __( 'Link buttons', 'projectarium' ),
				'help'          => __( 'In order: the first one is the main button. With none, the theme may show its own.', 'projectarium' ),
				'properties'    => $link + array(
					'type'    => __( 'Type', 'projectarium' ),
					'new_tab' => __( 'Open in a new tab', 'projectarium' ),
				),
				'property_help' => array( 'type' => __( 'Optional, e.g. app-store, google-play, github.', 'projectarium' ) ),
			),
			// ---- Related content.
			'related'        => array(
				'group'     => 'related',
				'control'   => 'posts',
				'post_type' => Content::POST_TYPE,
				'label'     => __( 'Related projects', 'projectarium' ),
				'help'      => __( 'Shown first, in this order. The places left go to the projects of the same kind with most in common.', 'projectarium' ),
			),
			'related_posts'  => array(
				'group'     => 'related',
				'control'   => 'posts',
				'post_type' => 'post',
				'label'     => __( 'Related posts', 'projectarium' ),
			),
		);
	}

	/**
	 * The fields of a project with how they are edited (`ui`), in the order of the editor: those of ui(), then any
	 * other field with the control of its type in the "Project details" group.
	 *
	 * @return array<string,array>
	 */
	public static function editor_fields() {
		$fields = self::post_fields();
		$groups = self::groups();
		$out    = array();
		foreach ( self::ui() as $name => $ui ) {
			if ( isset( $fields[ $name ] ) && isset( $groups[ $ui['group'] ] ) ) {
				$out[ $name ] = $fields[ $name ] + array( 'ui' => $ui );
			}
		}
		foreach ( $fields as $name => $field ) {
			if ( ! isset( $out[ $name ] ) ) {
				$out[ $name ] = $field + array( 'ui' => self::default_ui( $name, $field ) );
			}
		}
		return $out;
	}

	/**
	 * Control of a field missing from ui(), from its type.
	 *
	 * @param string $name  Field name.
	 * @param array  $field Field definition.
	 * @return array
	 */
	private static function default_ui( $name, array $field ) {
		$ui         = array(
			'group' => 'details',
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
		);
		$properties = array();
		foreach ( (array) ( $field['properties'] ?? array() ) as $property => $kind ) {
			$properties[ $property ] = ucfirst( str_replace( '_', ' ', $property ) );
		}
		switch ( $field['type'] ) {
			case 'boolean':
				$ui['control'] = 'toggle';
				break;
			case 'object':
				$ui['control']    = 'object';
				$ui['properties'] = $properties;
				break;
			case 'array':
				if ( $properties ) {
					$ui['control']    = 'links';
					$ui['properties'] = $properties;
				} elseif ( 'post' === ( $field['ids'] ?? '' ) ) {
					$ui['control']   = 'posts';
					$ui['post_type'] = 'post';
				} else {
					$ui['control'] = 'lines';
				}
				break;
			default:
				if ( isset( $field['enum'] ) ) {
					$ui['control'] = 'select';
					$ui['options'] = array_combine( $field['enum'], $field['enum'] );
				} else {
					$formats       = array(
						'url'          => 'url',
						'textarea'     => 'textarea',
						'partial-date' => 'date',
						'color'        => 'color',
					);
					$ui['control'] = $formats[ $field['format'] ?? '' ] ?? 'text';
				}
		}
		return $ui;
	}

	/**
	 * Whether an address is on github.com (a repository, an organization or a user): what the "Fork me on GitHub"
	 * ribbon needs. Same test as logic.isGithubUrl() in js/editor.js and js/classic.js.
	 *
	 * @param string $url Address.
	 * @return bool
	 */
	public static function is_github_url( $url ) {
		return (bool) preg_match( '#^https?://(www\.)?github\.com/[^/?\#\s]+#i', trim( (string) $url ) );
	}

	/**
	 * Whether a field applies to a kind of project.
	 *
	 * @param array  $field Field definition.
	 * @param string $kind  product or solution ('' is product).
	 * @return bool
	 */
	public static function applies_to( array $field, $kind ) {
		$kind = '' !== (string) $kind ? (string) $kind : 'product';
		return 'any' === $field['kind'] || $kind === $field['kind'];
	}

	/**
	 * The fields of the terms, by taxonomy. The client description is the native term description.
	 *
	 * @return array<string,array<string,array>>
	 */
	public static function term_fields() {
		return array(
			Content::TYPE   => array(
				'singular_label' => array(
					'type' => 'string',
					'lang' => 'language',
				),
				'order'          => array(
					'type' => 'integer',
					'lang' => 'common',
				),
			),
			Content::CLIENT => array(
				'logo'      => array(
					'type' => 'integer',
					'lang' => 'common',
					'ids'  => 'post',
				),
				'url'       => array(
					'type'   => 'string',
					'format' => 'url',
					'lang'   => 'common',
				),
				'sector'    => array(
					'type' => 'string',
					'lang' => 'language',
				),
				'logo_wall' => array(
					'type'    => 'boolean',
					'lang'    => 'common',
					'default' => true,
				),
			),
		);
	}

	/**
	 * Meta key of a field.
	 *
	 * @param string $name Field name.
	 * @return string
	 */
	public static function key( $name ) {
		return self::PREFIX . $name;
	}

	/**
	 * Registers the post and term meta, with schema and sanitizing.
	 *
	 * @return void
	 */
	public static function register() {
		foreach ( self::post_fields() as $name => $field ) {
			register_post_meta(
				Content::POST_TYPE,
				self::key( $name ),
				array(
					'type'              => $field['type'],
					'single'            => true,
					'default'           => self::default_value( $field ),
					'sanitize_callback' => static function ( $value ) use ( $field ) {
						return Fields::sanitize( $value, $field );
					},
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
					'show_in_rest'      => array( 'schema' => self::schema( $field ) ),
				)
			);
		}
		foreach ( self::term_fields() as $taxonomy => $fields ) {
			foreach ( $fields as $name => $field ) {
				register_term_meta(
					$taxonomy,
					self::key( $name ),
					array(
						'type'              => $field['type'],
						'single'            => true,
						'default'           => self::default_value( $field ),
						'sanitize_callback' => static function ( $value ) use ( $field ) {
							return Fields::sanitize( $value, $field );
						},
						'auth_callback'     => static function ( $allowed, $meta_key, $term_id ) {
							return current_user_can( 'edit_term', $term_id );
						},
						'show_in_rest'      => array( 'schema' => self::schema( $field ) ),
					)
				);
			}
		}
	}

	/**
	 * Empty value of a field.
	 *
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public static function default_value( array $field ) {
		if ( isset( $field['default'] ) ) {
			return $field['default'];
		}
		switch ( $field['type'] ) {
			case 'integer':
				return 0;
			case 'boolean':
				return false;
			case 'array':
				return array();
			case 'object':
				return self::sanitize( array(), $field );
			default:
				return '';
		}
	}

	/**
	 * REST schema of a field.
	 *
	 * @param array $field Field definition.
	 * @return array
	 */
	public static function schema( array $field ) {
		$schema = array( 'type' => $field['type'] );
		if ( isset( $field['enum'] ) ) {
			$schema['enum'] = $field['enum'];
		}
		// No 'format' => 'uri': the REST validation would refuse the empty string that clears a URL.
		if ( 'object' === $field['type'] ) {
			$schema['properties']           = self::properties_schema( $field['properties'] );
			$schema['additionalProperties'] = false;
		}
		if ( 'array' === $field['type'] ) {
			if ( isset( $field['properties'] ) ) {
				$schema['items'] = array(
					'type'                 => 'object',
					'properties'           => self::properties_schema( $field['properties'] ),
					'additionalProperties' => false,
				);
			} else {
				$schema['items'] = array( 'type' => isset( $field['ids'] ) ? 'integer' : 'string' );
			}
		}
		return $schema;
	}

	/**
	 * Schema of the properties of an object field.
	 *
	 * @param array<string,string> $properties Property => kind (text, textarea, url, boolean).
	 * @return array
	 */
	private static function properties_schema( array $properties ) {
		$schema = array();
		foreach ( $properties as $property => $kind ) {
			$schema[ $property ] = array( 'type' => 'boolean' === $kind ? 'boolean' : 'string' );
		}
		return $schema;
	}

	/**
	 * Cleans a value for a field. Never fails: what can't be used becomes the empty value.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Field definition.
	 * @return mixed
	 */
	public static function sanitize( $value, array $field ) {
		switch ( $field['type'] ) {
			case 'integer':
				return is_scalar( $value ) ? absint( $value ) : 0;
			case 'boolean':
				return is_string( $value ) ? in_array( strtolower( $value ), array( '1', 'true', 'yes', 'on' ), true ) : (bool) $value;
			case 'object':
				return self::sanitize_object( is_array( $value ) ? $value : array(), $field['properties'] );
			case 'array':
				return self::sanitize_list( $value, $field );
		}
		$value = is_scalar( $value ) ? (string) $value : '';
		if ( isset( $field['enum'] ) ) {
			return in_array( $value, $field['enum'], true ) ? $value : ( $field['default'] ?? '' );
		}
		switch ( $field['format'] ?? '' ) {
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'url':
				return esc_url_raw( trim( $value ) );
			case 'partial-date':
				$value = trim( $value );
				return preg_match( '/^\d{4}(-(0[1-9]|1[0-2])(-(0[1-9]|[12]\d|3[01]))?)?$/', $value ) ? $value : '';
			case 'color':
				return (string) sanitize_hex_color( trim( $value ) );
			case 'media':
				$tokens = preg_split( '/\s+/', strtolower( trim( $value ) ), -1, PREG_SPLIT_NO_EMPTY );
				return implode( ' ', array_values( array_unique( array_intersect( $tokens, self::MEDIA_TOKENS ) ) ) );
			case 'position':
				$value = strtolower( trim( $value ) );
				return preg_match( '/^[a-z0-9.%\s-]{0,40}$/', $value ) ? preg_replace( '/\s+/', ' ', $value ) : '';
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Cleans an object value: only the known properties, each cleaned for its kind.
	 *
	 * @param array                $value      Raw value.
	 * @param array<string,string> $properties Property => kind.
	 * @return array
	 */
	private static function sanitize_object( array $value, array $properties ) {
		$clean = array();
		foreach ( $properties as $property => $kind ) {
			$raw = isset( $value[ $property ] ) ? $value[ $property ] : '';
			switch ( $kind ) {
				case 'boolean':
					$clean[ $property ] = self::sanitize( $raw, array( 'type' => 'boolean' ) );
					break;
				case 'url':
					$clean[ $property ] = is_scalar( $raw ) ? esc_url_raw( trim( (string) $raw ) ) : '';
					break;
				case 'textarea':
					$clean[ $property ] = is_scalar( $raw ) ? sanitize_textarea_field( (string) $raw ) : '';
					break;
				default:
					$clean[ $property ] = is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : '';
			}
		}
		return $clean;
	}

	/**
	 * Cleans a list value: strings, IDs or objects; empty entries are dropped.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Field definition.
	 * @return array
	 */
	private static function sanitize_list( $value, array $field ) {
		if ( is_string( $value ) ) {
			$value = preg_split( '/\r\n|\r|\n|,/', $value );
		}
		$clean = array();
		foreach ( is_array( $value ) ? $value : array() as $entry ) {
			if ( isset( $field['properties'] ) ) {
				$entry = self::sanitize_object( is_array( $entry ) ? $entry : array(), $field['properties'] );
				if ( '' !== $entry['url'] || '' !== $entry['label'] ) {
					$clean[] = $entry;
				}
			} elseif ( isset( $field['ids'] ) ) {
				$id = is_scalar( $entry ) ? absint( $entry ) : 0;
				if ( $id && ! in_array( $id, $clean, true ) ) {
					$clean[] = $id;
				}
			} else {
				$entry = is_scalar( $entry ) ? sanitize_text_field( (string) $entry ) : '';
				if ( '' !== $entry ) {
					$clean[] = $entry;
				}
			}
		}
		return $clean;
	}

	/**
	 * Value of a field of a project, cleaned (defaults for missing values).
	 *
	 * @param int    $post_id Project ID.
	 * @param string $name    Field name.
	 * @return mixed
	 */
	public static function get( $post_id, $name ) {
		$fields = self::post_fields();
		if ( ! isset( $fields[ $name ] ) ) {
			return null;
		}
		if ( ! metadata_exists( 'post', $post_id, self::key( $name ) ) ) {
			return self::default_value( $fields[ $name ] );
		}
		return self::sanitize( get_post_meta( $post_id, self::key( $name ), true ), $fields[ $name ] );
	}

	/**
	 * Value of a field of a term, cleaned.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param string $name     Field name.
	 * @return mixed
	 */
	public static function get_term( $term_id, $taxonomy, $name ) {
		$fields = self::term_fields();
		if ( ! isset( $fields[ $taxonomy ][ $name ] ) ) {
			return null;
		}
		$field = $fields[ $taxonomy ][ $name ];
		if ( ! metadata_exists( 'term', $term_id, self::key( $name ) ) ) {
			return self::default_value( $field );
		}
		return self::sanitize( get_term_meta( $term_id, self::key( $name ), true ), $field );
	}
}
