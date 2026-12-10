<?php
/**
 * Meta boxes of the projects in the classic editor.
 *
 * @package Projectarium
 */

namespace Ryadel\Projectarium\Admin;

use Ryadel\Projectarium\Content;
use Ryadel\Projectarium\Fields;
use Ryadel\Projectarium\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * The fields of a project in the classic editor (Classic Editor plugin, or a post type without the block editor): one
 * meta box per group of Fields::groups(), the controls of Fields::ui(), the same as the panels of the block editor.
 *
 * The boxes are registered for back compatibility only (`__back_compat_meta_box`): the block editor does not show them,
 * it has its panels. The values are saved with the registered meta (the same sanitize callbacks as the REST API), so
 * the Polylang synchronization of the common fields runs as for a save from the block editor.
 */
final class Meta_Boxes {

	/** Nonce action and field. */
	const NONCE = 'projectarium_meta_boxes';

	/** Fingerprints of the values shown when the form was opened (only the changed fields are saved). */
	const OPENED = 'projectarium_opened';

	/** Name of the posted fields: projectarium[<field>]. */
	const INPUT = 'projectarium';

	/** Script and style handle. */
	const HANDLE = 'projectarium-classic';

	/**
	 * Adds the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'add_meta_boxes_' . Content::POST_TYPE, array( __CLASS__, 'add' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'nonce' ) );
		add_action( 'save_post_' . Content::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'is_protected_meta', array( __CLASS__, 'protect' ), 10, 3 );
	}

	/**
	 * Adds a meta box per group.
	 *
	 * @return void
	 */
	public static function add() {
		$used = array();
		foreach ( Fields::editor_fields() as $field ) {
			$used[ $field['ui']['group'] ] = true;
		}
		foreach ( Fields::groups() as $group => $title ) {
			if ( empty( $used[ $group ] ) ) {
				continue;
			}
			add_meta_box(
				'projectarium-' . $group,
				Branding::box_title( $title ),
				array( __CLASS__, 'render' ),
				Content::POST_TYPE,
				'project' === $group ? 'side' : 'normal',
				'high',
				array(
					'__back_compat_meta_box' => true,
					'group'                  => $group,
				)
			);
		}
	}

	/**
	 * Prints the nonce once, in the form of the classic editor.
	 *
	 * @param \WP_Post $post Post being edited.
	 * @return void
	 */
	public static function nonce( $post ) {
		if ( Content::POST_TYPE === $post->post_type ) {
			wp_nonce_field( self::NONCE, self::NONCE );
		}
	}

	/**
	 * Prints the fields of a group.
	 *
	 * @param \WP_Post $post Project.
	 * @param array    $box  Meta box, with the group in args.
	 * @return void
	 */
	public static function render( $post, $box ) {
		$group = $box['args']['group'];
		$kind  = Fields::get( $post->ID, 'kind' );
		echo '<div class="projectarium-box" data-group="' . esc_attr( $group ) . '">';
		foreach ( Fields::editor_fields() as $name => $field ) {
			if ( $group !== $field['ui']['group'] ) {
				continue;
			}
			$ui     = $field['ui'];
			$value  = Fields::get( $post->ID, $name );
			$shown  = Fields::applies_to( $field, $kind ) && self::show_if_on( $post->ID, $ui );
			$attrs  = ' data-field="' . esc_attr( $name ) . '" data-kind="' . esc_attr( $field['kind'] ) . '"';
			$attrs .= isset( $ui['show_if'] ) ? ' data-show-if="' . esc_attr( implode( ':', $ui['show_if'] ) ) . '"' : '';
			$attrs .= isset( $ui['requires'] ) ? ' data-requires="' . esc_attr( implode( ':', $ui['requires'] ) ) . '"' : '';
			$attrs .= $shown ? '' : ' hidden';
			echo '<div class="projectarium-field projectarium-control-' . esc_attr( $ui['control'] ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo '<input type="hidden" name="' . esc_attr( self::OPENED . '[' . $name . ']' ) . '" value="' . esc_attr( self::fingerprint( $value ) ) . '">';
			self::control( $post, $name, $field, $value );
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Fingerprint of a value, to tell the fields changed in the form from the untouched ones.
	 *
	 * @param mixed $value Value, in the form of Fields::get().
	 * @return string
	 */
	public static function fingerprint( $value ) {
		return md5( (string) wp_json_encode( $value ) );
	}

	/**
	 * Whether the condition of the `requires` of a control holds (array( field, 'github' ): that field holds a
	 * github.com address).
	 *
	 * @param int   $post_id Project ID.
	 * @param array $ui      Control.
	 * @return bool
	 */
	private static function requires_on( $post_id, array $ui ) {
		if ( empty( $ui['requires'] ) ) {
			return true;
		}
		$value = Fields::get( $post_id, $ui['requires'][0] );
		return 'github' === $ui['requires'][1] ? Fields::is_github_url( (string) $value ) : ! empty( $value );
	}

	/**
	 * Whether the token required by the `show_if` of a control is on.
	 *
	 * @param int   $post_id Project ID.
	 * @param array $ui      Control.
	 * @return bool
	 */
	private static function show_if_on( $post_id, array $ui ) {
		if ( empty( $ui['show_if'] ) ) {
			return true;
		}
		$tokens = preg_split( '/\s+/', (string) Fields::get( $post_id, $ui['show_if'][0] ), -1, PREG_SPLIT_NO_EMPTY );
		return in_array( $ui['show_if'][1], $tokens, true );
	}

	/**
	 * Name of an input.
	 *
	 * @param string   $name Field name.
	 * @param string[] $path Sub-keys.
	 * @return string
	 */
	private static function input( $name, array $path = array() ) {
		return self::INPUT . '[' . $name . ']' . ( $path ? '[' . implode( '][', $path ) . ']' : '' );
	}

	/**
	 * Label and help of a control.
	 *
	 * @param string $id    ID of the input ('' for a group of inputs).
	 * @param string $label Label.
	 * @return void
	 */
	private static function label( $id, $label ) {
		if ( '' === $label ) {
			return;
		}
		if ( '' === $id ) {
			echo '<span class="projectarium-label">' . esc_html( $label ) . '</span>';
		} else {
			echo '<label class="projectarium-label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}
	}

	/**
	 * Help text under a control.
	 *
	 * @param string $text Help.
	 * @param string $id   ID, for aria-describedby.
	 * @return void
	 */
	private static function help( $text, $id = '' ) {
		if ( '' !== (string) $text ) {
			echo '<p class="description"' . ( '' !== $id ? ' id="' . esc_attr( $id ) . '-help"' : '' ) . '>' . esc_html( $text ) . '</p>';
		}
	}

	/**
	 * Prints the control of a field.
	 *
	 * @param \WP_Post $post  Project.
	 * @param string   $name  Field name.
	 * @param array    $field Field, with `ui`.
	 * @param mixed    $value Current value.
	 * @return void
	 */
	private static function control( $post, $name, array $field, $value ) {
		$ui    = $field['ui'];
		$id    = 'projectarium-field-' . str_replace( '_', '-', $name );
		$input = self::input( $name );
		$help  = isset( $ui['help'] ) ? (string) $ui['help'] : '';
		if ( '' === $help && 'lines' === $ui['control'] ) {
			$help = __( 'One per line.', 'projectarium' );
		} elseif ( '' === $help && 'date' === $ui['control'] ) {
			$help = __( 'YYYY, YYYY-MM or YYYY-MM-DD.', 'projectarium' );
		}
		$desc = '' !== $help ? ' aria-describedby="' . esc_attr( $id ) . '-help"' : '';
		switch ( $ui['control'] ) {
			case 'radio':
				echo '<fieldset><legend class="projectarium-label">' . esc_html( $ui['label'] ) . '</legend>';
				foreach ( $ui['options'] as $option => $text ) {
					echo '<label class="projectarium-choice"><input type="radio" name="' . esc_attr( $input ) . '" value="' . esc_attr( $option ) . '"' . checked( $value, $option, false ) . '> ' . esc_html( $text ) . '</label>';
				}
				echo '</fieldset>';
				break;
			case 'select':
				self::label( $id, $ui['label'] );
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				foreach ( $ui['options'] as $option => $text ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select>';
				break;
			case 'primary_type':
				$terms = wp_get_object_terms( $post->ID, Content::TYPE, array( 'fields' => 'id=>name' ) );
				$terms = is_array( $terms ) ? $terms : array();
				self::label( $id, $ui['label'] );
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" data-taxonomy="' . esc_attr( Content::TYPE ) . '" data-empty="' . esc_attr( $ui['empty'] ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				echo '<option value="0">' . esc_html( $ui['empty'] ) . '</option>';
				foreach ( $terms as $term_id => $term_name ) {
					echo '<option value="' . esc_attr( $term_id ) . '"' . selected( (int) $value, (int) $term_id, false ) . '>' . esc_html( $term_name ) . '</option>';
				}
				echo '</select>';
				break;
			case 'toggle':
				$enabled = self::requires_on( $post->ID, $ui );
				echo '<input type="hidden" name="' . esc_attr( $input ) . '" value="0">';
				echo '<label class="projectarium-choice"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="1"' . checked( $enabled && (bool) $value, true, false ) . disabled( $enabled, false, false ) . $desc . '> ' . esc_html( $ui['label'] ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				break;
			case 'switch':
				echo '<input type="hidden" name="' . esc_attr( $input ) . '" value="">';
				echo '<label class="projectarium-choice"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="' . esc_attr( $ui['on'] ) . '"' . checked( $value, $ui['on'], false ) . $desc . '> ' . esc_html( $ui['label'] ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				break;
			case 'tokens':
				$on = preg_split( '/\s+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY );
				echo '<fieldset><legend class="projectarium-label">' . esc_html( $ui['label'] ) . '</legend>';
				echo '<input type="hidden" name="' . esc_attr( $input ) . '[]" value="">';
				foreach ( $ui['options'] as $token => $text ) {
					echo '<label class="projectarium-choice"><input type="checkbox" name="' . esc_attr( $input ) . '[]" value="' . esc_attr( $token ) . '"' . checked( in_array( $token, $on, true ), true, false ) . '> ' . esc_html( $text ) . '</label>';
				}
				echo '</fieldset>';
				break;
			case 'textarea':
			case 'lines':
				$text = 'lines' === $ui['control'] ? implode( "\n", (array) $value ) : (string) $value;
				self::label( $id, $ui['label'] );
				echo '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '"' . $desc . '>' . esc_textarea( $text ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				break;
			case 'image':
				$image = $value ? wp_get_attachment_image( (int) $value, 'medium', false, array( 'style' => 'max-width:100%;height:auto;display:block' ) ) : '';
				self::label( '', $ui['label'] );
				echo '<div class="projectarium-image-preview">' . wp_kses_post( $image ) . '</div>';
				echo '<input type="hidden" class="projectarium-image-id" name="' . esc_attr( $input ) . '" value="' . esc_attr( (int) $value ) . '">';
				echo '<button type="button" class="button projectarium-image-choose" data-replace="' . esc_attr__( 'Replace image', 'projectarium' ) . '" data-choose="' . esc_attr__( 'Choose image', 'projectarium' ) . '">' . esc_html( $value ? __( 'Replace image', 'projectarium' ) : __( 'Choose image', 'projectarium' ) ) . '</button> ';
				echo '<button type="button" class="button-link button-link-delete projectarium-image-remove"' . ( $value ? '' : ' hidden' ) . '>' . esc_html__( 'Remove image', 'projectarium' ) . '</button>';
				break;
			case 'object':
				$value = is_array( $value ) ? $value : array();
				if ( '' !== (string) $ui['label'] ) {
					echo '<fieldset class="projectarium-object"><legend class="projectarium-label">' . esc_html( $ui['label'] ) . '</legend>';
				}
				foreach ( $field['properties'] as $property => $kind ) {
					self::property( $id . '-' . str_replace( '_', '-', $property ), self::input( $name, array( $property ) ), $kind, $ui['properties'][ $property ] ?? $property, $value[ $property ] ?? '', $ui['property_help'][ $property ] ?? '' );
				}
				if ( '' !== (string) $ui['label'] ) {
					echo '</fieldset>';
				}
				break;
			case 'links':
				self::label( '', $ui['label'] );
				echo '<input type="hidden" name="' . esc_attr( self::input( $name, array( 'present' ) ) ) . '" value="">';
				echo '<div class="projectarium-rows">';
				foreach ( array_values( (array) $value ) as $index => $entry ) {
					self::row( $id, $name, $field, (string) $index, is_array( $entry ) ? $entry : array() );
				}
				echo '</div>';
				echo '<script type="text/html" class="projectarium-row-template">';
				self::row( $id, $name, $field, '__INDEX__', array() );
				echo '</script>';
				echo '<button type="button" class="button projectarium-row-add">' . esc_html__( 'Add link button', 'projectarium' ) . '</button>';
				break;
			case 'posts':
				$ids  = array_map( 'absint', (array) $value );
				$type = get_post_type_object( isset( $ui['post_type'] ) ? $ui['post_type'] : 'post' );
				$rest = $type ? rest_get_route_for_post_type_items( $type->name ) : '';
				self::label( $id, $ui['label'] );
				echo '<ul class="projectarium-post-list">';
				echo '<li hidden><input type="hidden" name="' . esc_attr( $input ) . '[]" value=""></li>';
				foreach ( $ids as $post_id ) {
					self::post_item( $input, $post_id, self::readable_title( $post_id, $type ? $type->name : 'post' ) );
				}
				echo '</ul>';
				echo '<div class="projectarium-post-search" data-rest="' . esc_attr( $rest ) . '" data-input="' . esc_attr( $input ) . '" data-exclude="' . esc_attr( $post->ID ) . '" data-remove="' . esc_attr__( 'Remove', 'projectarium' ) . '">';
				echo '<input type="search" class="widefat" id="' . esc_attr( $id ) . '" autocomplete="off" placeholder="' . esc_attr__( 'Search to add…', 'projectarium' ) . '"' . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				echo '<ul class="projectarium-suggestions" role="listbox" hidden></ul>';
				echo '</div>';
				break;
			default: // text, url, date, color.
				// A text input for the addresses too: the browser would block the whole form on a relative URL
				// already stored (e.g. /guide/), even in a hidden field. The server cleans the value.
				$mode        = 'url' === $ui['control'] ? ' inputmode="url" spellcheck="false"' : '';
				$placeholder = 'date' === $ui['control'] ? 'YYYY-MM-DD' : ( $ui['placeholder'] ?? '' );
				self::label( $id, $ui['label'] );
				echo '<input type="text"' . $mode . ' class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '"' . ( '' !== $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '' ) . $desc . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		self::help( $help, $id );
	}

	/**
	 * One property of an object or of a row of a list.
	 *
	 * @param string $id    Input ID.
	 * @param string $input Input name.
	 * @param string $kind  text, url, textarea or boolean.
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @param string $help  Help.
	 * @return void
	 */
	private static function property( $id, $input, $kind, $label, $value, $help = '' ) {
		echo '<div class="projectarium-property">';
		if ( 'boolean' === $kind ) {
			echo '<input type="hidden" name="' . esc_attr( $input ) . '" value="0">';
			echo '<label class="projectarium-choice"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="1"' . checked( (bool) $value, true, false ) . '> ' . esc_html( $label ) . '</label>';
		} elseif ( 'textarea' === $kind ) {
			self::label( $id, $label );
			echo '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
		} else {
			self::label( $id, $label );
			echo '<input type="text"' . ( 'url' === $kind ? ' inputmode="url" spellcheck="false"' : '' ) . ' class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '">';
		}
		self::help( $help );
		echo '</div>';
	}

	/**
	 * One row of a list of objects.
	 *
	 * @param string $id    Base ID.
	 * @param string $name  Field name.
	 * @param array  $field Field, with `ui`.
	 * @param string $index Row index (__INDEX__ in the template).
	 * @param array  $entry Values.
	 * @return void
	 */
	private static function row( $id, $name, array $field, $index, array $entry ) {
		echo '<fieldset class="projectarium-row">';
		foreach ( $field['properties'] as $property => $kind ) {
			self::property( $id . '-' . $index . '-' . $property, self::input( $name, array( $index, $property ) ), $kind, $field['ui']['properties'][ $property ] ?? $property, $entry[ $property ] ?? '', $field['ui']['property_help'][ $property ] ?? '' );
		}
		echo '<p class="projectarium-row-actions">';
		echo '<button type="button" class="button-link projectarium-row-up">' . esc_html__( 'Move up', 'projectarium' ) . '</button> ';
		echo '<button type="button" class="button-link projectarium-row-down">' . esc_html__( 'Move down', 'projectarium' ) . '</button> ';
		echo '<button type="button" class="button-link button-link-delete projectarium-row-remove">' . esc_html__( 'Remove', 'projectarium' ) . '</button>';
		echo '</p></fieldset>';
	}

	/**
	 * Title of a chosen post, only when the user may read it and it is of the expected type: else '' (the item shows
	 * its ID and stays in the list).
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Expected post type.
	 * @return string
	 */
	public static function readable_title( $post_id, $post_type ) {
		$post = get_post( $post_id );
		if ( ! $post || $post_type !== $post->post_type || ! current_user_can( 'read_post', $post->ID ) ) {
			return '';
		}
		return (string) get_the_title( $post );
	}

	/**
	 * One chosen post of a list of posts.
	 *
	 * @param string $input   Input name.
	 * @param int    $post_id Post ID.
	 * @param string $title   Post title.
	 * @return void
	 */
	private static function post_item( $input, $post_id, $title ) {
		echo '<li><input type="hidden" name="' . esc_attr( $input ) . '[]" value="' . esc_attr( $post_id ) . '">';
		echo '<span>' . esc_html( '' !== $title ? $title : '#' . $post_id ) . ' <span class="projectarium-id">(#' . esc_html( $post_id ) . ')</span></span> ';
		echo '<button type="button" class="button-link button-link-delete projectarium-post-remove">' . esc_html__( 'Remove', 'projectarium' ) . '</button></li>';
	}

	/**
	 * Saves the fields posted by the meta boxes: same checks as the REST API (edit_post, registered sanitize callbacks),
	 * after the nonce.
	 *
	 * @param int      $post_id Project ID.
	 * @param \WP_Post $post    Project.
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || Content::POST_TYPE !== $post->post_type ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// Each value is cleaned below by Fields::sanitize() and by the sanitize callback of the registered meta.
		$posted = isset( $_POST[ self::INPUT ] ) && is_array( $_POST[ self::INPUT ] ) ? wp_unslash( $_POST[ self::INPUT ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$opened = isset( $_POST[ self::OPENED ] ) && is_array( $_POST[ self::OPENED ] ) ? array_map( 'sanitize_key', wp_unslash( $_POST[ self::OPENED ] ) ) : array();
		foreach ( Fields::editor_fields() as $name => $field ) {
			if ( ! array_key_exists( $name, $posted ) ) {
				continue;
			}
			$key   = Fields::key( $name );
			$value = Fields::sanitize( self::from_input( $posted[ $name ], $field ), $field );
			if ( isset( $opened[ $name ] ) && self::fingerprint( $value ) === $opened[ $name ] ) {
				continue; // Untouched in the form: a value saved meanwhile (another tab, the REST API) is kept.
			}
			if ( ! metadata_exists( 'post', $post_id, $key ) && Fields::default_value( $field ) === $value ) {
				continue; // Nothing to store: the missing value already reads as the default.
			}
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}

	/**
	 * A posted value in the form of the REST API.
	 *
	 * @param mixed $raw   Posted value (unslashed).
	 * @param array $field Field, with `ui`.
	 * @return mixed
	 */
	public static function from_input( $raw, array $field ) {
		switch ( $field['ui']['control'] ) {
			case 'lines':
				// One entry per line: commas stay (the REST API receives the list as an array, never split on commas).
				$lines = preg_split( '/\r\n|\r|\n/', is_scalar( $raw ) ? (string) $raw : '' );
				return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
			case 'tokens':
				return implode( ' ', array_filter( (array) $raw, 'is_string' ) );
			case 'links':
				$raw = is_array( $raw ) ? $raw : array();
				unset( $raw['present'] );
				return array_values( array_filter( $raw, 'is_array' ) );
			case 'posts':
				return array_values( array_filter( (array) $raw, 'is_scalar' ) );
		}
		return self::newlines( $raw );
	}

	/**
	 * Line breaks as the block editor sends them: a browser posts the text of a textarea with CRLF.
	 *
	 * @param mixed $value Posted value.
	 * @return mixed
	 */
	private static function newlines( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'newlines' ), $value );
		}
		return is_string( $value ) ? str_replace( array( "\r\n", "\r" ), "\n", $value ) : $value;
	}

	/**
	 * Script, style and media library of the boxes, on the project screens of the classic editor.
	 *
	 * @param string $hook Admin page.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || Content::POST_TYPE !== $screen->post_type || $screen->is_block_editor() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( self::HANDLE, Plugin::url( 'js/classic.js' ), array( 'wp-api-fetch', 'wp-i18n' ), Plugin::asset_version( 'js/classic.js' ), true );
		wp_set_script_translations( self::HANDLE, 'projectarium', dirname( PROJECTARIUM_FILE ) . '/languages' );
	}

	/**
	 * The fields of the projects are edited in the meta boxes: not in the "Custom Fields" box as well, where the raw
	 * keys would be shown and saved twice. The REST API is not affected (the registered auth callbacks decide).
	 *
	 * @param bool   $is_protected Whether the key is protected.
	 * @param string $meta_key     Meta key.
	 * @param string $meta_type    Object type.
	 * @return bool
	 */
	public static function protect( $is_protected, $meta_key, $meta_type ) {
		if ( 'post' === $meta_type && 0 === strpos( (string) $meta_key, Fields::PREFIX ) && isset( Fields::post_fields()[ substr( $meta_key, strlen( Fields::PREFIX ) ) ] ) ) {
			return true;
		}
		return $is_protected;
	}
}
