<?php
/**
 * Fields of the projects and of the terms.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium;

defined( 'ABSPATH' ) || exit;

/**
 * One list of fields drives the registration (REST schema, sanitizing), the Polylang synchronization and the editor.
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
			'cta_primary'    => array(
				'type'       => 'object',
				'lang'       => 'language',
				'kind'       => 'any',
				'properties' => $link + array( 'new_tab' => 'boolean' ),
			),
			'cta_secondary'  => array(
				'type'       => 'object',
				'lang'       => 'language',
				'kind'       => 'any',
				'properties' => $link + array( 'new_tab' => 'boolean' ),
			),
			'links'          => array(
				'type'       => 'array',
				'lang'       => 'language',
				'kind'       => 'any',
				'properties' => $link + array( 'type' => 'text' ),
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
				'logo'   => array(
					'type' => 'integer',
					'lang' => 'common',
					'ids'  => 'post',
				),
				'url'    => array(
					'type'   => 'string',
					'format' => 'url',
					'lang'   => 'common',
				),
				'sector' => array(
					'type' => 'string',
					'lang' => 'language',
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
