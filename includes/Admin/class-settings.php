<?php

namespace CustomProductBuilderProWC;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private static $_instance;

	/**
	 * Suggested Google Font families for the TextBox picker.
	 */
	const SUGGESTED_FONTS = array(
		'Roboto',
		'Open Sans',
		'Poppins',
		'Lato',
		'Montserrat',
		'Oswald',
		'Raleway',
		'Ubuntu',
		'Nunito',
		'Inter',
		'Playfair Display',
		'Merriweather',
	);

	/**
	 * Get the instance of the class
	 */
	public static function get_instance() {
		if ( null === self::$_instance ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting(
			'cpbpwc_settings_group',
			'cpbpwc_textbox_font_family',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize_font_families' ),
				'show_in_rest'      => false,
				'default'           => array( 'Roboto' ),
			)
		);
		register_setting(
			'cpbpwc_settings_group',
			'cpbpwc_ai_enabled',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_ai_enabled' ),
				'show_in_rest'      => false,
				'default'           => 'no',
			)
		);
		register_setting(
			'cpbpwc_settings_group',
			'cpbpwc_openai_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_openai_api_key' ),
				'show_in_rest'      => false,
				'default'           => '',
			)
		);
		register_setting(
			'cpbpwc_settings_group',
			'cpbpwc_ai_prompt_prefix',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'show_in_rest'      => false,
				'default'           => 'Premium product design: ',
			)
		);
		register_setting(
			'cpbpwc_settings_group',
			'cpbpwc_delete_data_on_uninstall',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'cpbpwc_sanitize_delete_data_on_uninstall',
				'show_in_rest'      => false,
				'default'           => 'no',
			)
		);
	}

	/**
	 * Sanitize font family list.
	 *
	 * @param mixed $fonts Raw value.
	 * @return string[]
	 */
	public static function sanitize_font_families( $fonts ) {
		if ( ! is_array( $fonts ) ) {
			$fonts = array( $fonts );
		}

		$fonts = array_values( array_filter( array_map( 'sanitize_text_field', $fonts ) ) );

		if ( empty( $fonts ) ) {
			return array( 'Roboto' );
		}

		return $fonts;
	}

	/**
	 * Sanitize AI enabled flag.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_ai_enabled( $value ) {
		if ( true === $value || 'yes' === $value || '1' === $value || 1 === $value ) {
			return 'yes';
		}

		return 'no';
	}

	/**
	 * Preserve OpenAI API key characters while trimming whitespace.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_openai_api_key( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		return preg_replace( '/\s+/', '', trim( $value ) );
	}

	/**
	 * Mask a stored API key for display in admin UI.
	 *
	 * @param string $key Raw API key.
	 * @return string
	 */
	public static function mask_openai_api_key( $key ) {
		$key = self::sanitize_openai_api_key( $key );

		if ( '' === $key ) {
			return '';
		}

		$length = strlen( $key );

		if ( $length <= 8 ) {
			return str_repeat( '•', $length );
		}

		return substr( $key, 0, 7 ) . str_repeat( '•', max( 8, $length - 11 ) ) . substr( $key, -4 );
	}

	/**
	 * Settings payload for React admin.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings_data() {
		$fonts = function_exists( 'cpbpwc_get_textbox_fonts' ) ? cpbpwc_get_textbox_fonts() : array( 'Roboto', 'Open Sans', 'Poppins' );

		$api_key = (string) get_option( 'cpbpwc_openai_api_key', '' );

		return array(
			'textbox_font_family'        => $fonts,
			'ai_enabled'                 => get_option( 'cpbpwc_ai_enabled', 'no' ) === 'yes',
			'has_openai_api_key'         => '' !== $api_key,
			'openai_api_key_masked'      => self::mask_openai_api_key( $api_key ),
			'ai_prompt_prefix'           => (string) get_option( 'cpbpwc_ai_prompt_prefix', 'Premium product design: ' ),
			'delete_data_on_uninstall'   => get_option( 'cpbpwc_delete_data_on_uninstall', 'no' ) === 'yes',
			'suggested_fonts'            => self::SUGGESTED_FONTS,
		);
	}

	/**
	 * Save settings from REST / bootstrap.
	 *
	 * @param array<string, mixed> $params Request body.
	 * @return true|\WP_Error
	 */
	public static function save_settings_data( $params ) {
		if ( isset( $params['textbox_font_family'] ) ) {
			$fonts = $params['textbox_font_family'];
			if ( ! is_array( $fonts ) ) {
				$fonts = array( $fonts );
			}
			$fonts = array_values( array_filter( array_map( 'sanitize_text_field', $fonts ) ) );
			if ( empty( $fonts ) ) {
				return new \WP_Error( 'cpbpwc_invalid_fonts', __( 'Select at least one font family.', 'cpbpwc' ), array( 'status' => 400 ) );
			}
			update_option( 'cpbpwc_textbox_font_family', $fonts );
		}

		if ( isset( $params['ai_enabled'] ) ) {
			update_option( 'cpbpwc_ai_enabled', self::sanitize_ai_enabled( $params['ai_enabled'] ) );
		}

		if ( ! empty( $params['clear_openai_api_key'] ) ) {
			delete_option( 'cpbpwc_openai_api_key' );
			wp_cache_delete( 'cpbpwc_openai_api_key', 'options' );
			wp_cache_delete( 'alloptions', 'options' );
		} elseif ( array_key_exists( 'openai_api_key', $params ) ) {
			$key = self::sanitize_openai_api_key( $params['openai_api_key'] );
			if ( '' !== $key ) {
				$updated = update_option( 'cpbpwc_openai_api_key', $key, false );
				wp_cache_delete( 'cpbpwc_openai_api_key', 'options' );
				wp_cache_delete( 'alloptions', 'options' );

				if ( false === $updated && self::sanitize_openai_api_key( (string) get_option( 'cpbpwc_openai_api_key', '' ) ) !== $key ) {
					return new \WP_Error(
						'cpbpwc_openai_key_save_failed',
						__( 'Could not save the OpenAI API key. Please try again.', 'cpbpwc' ),
						array( 'status' => 500 )
					);
				}
			}
		}

		if ( isset( $params['ai_prompt_prefix'] ) ) {
			update_option( 'cpbpwc_ai_prompt_prefix', sanitize_text_field( (string) $params['ai_prompt_prefix'] ) );
		}

		if ( isset( $params['delete_data_on_uninstall'] ) ) {
			update_option(
				'cpbpwc_delete_data_on_uninstall',
				cpbpwc_sanitize_delete_data_on_uninstall( $params['delete_data_on_uninstall'] )
			);
		}

		return true;
	}

	/**
	 * Google Font families for the admin picker (cached).
	 *
	 * @return string[]
	 */
	public static function get_google_fonts_list() {
		$cached = get_transient( 'cpbpwc_google_fonts_list' );

		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_get(
			'https://fonts.google.com/metadata/fonts',
			array(
				'timeout' => 20,
			)
		);

		if ( is_wp_error( $response ) ) {
			return self::SUGGESTED_FONTS;
		}

		$body = wp_remote_retrieve_body( $response );
		$body = preg_replace( '/^\)\]\}\'\s*/', '', $body );
		$data = json_decode( $body, true );
		$fonts = array();

		if ( ! empty( $data['familyMetadataList'] ) && is_array( $data['familyMetadataList'] ) ) {
			foreach ( $data['familyMetadataList'] as $font ) {
				if ( ! empty( $font['family'] ) ) {
					$fonts[] = sanitize_text_field( $font['family'] );
				}
			}
		}

		$fonts = array_values( array_unique( array_filter( $fonts ) ) );
		sort( $fonts, SORT_NATURAL | SORT_FLAG_CASE );

		if ( empty( $fonts ) ) {
			return self::SUGGESTED_FONTS;
		}

		set_transient( 'cpbpwc_google_fonts_list', $fonts, DAY_IN_SECONDS );

		return $fonts;
	}
}

\CustomProductBuilderProWC\Settings::get_instance();
