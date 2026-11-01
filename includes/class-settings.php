<?php
/**
 * Plugin settings registration and admin UI.
 *
 * @package CustomProductBuilderWC
 */

namespace CustomProductBuilderWC;

/**
 * TextBox and font settings for the product builder.
 */
final class Settings {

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
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance;

	/**
	 * Get the instance of the class
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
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
		register_setting( 'cpbwc_settings_group', 'cpbwc_textbox_font_family' );
	}

	/**
	 * Settings payload for React admin.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings_data() {
		$fonts = get_option( 'cpbwc_textbox_font_family', array( 'Roboto' ) );

		if ( ! is_array( $fonts ) ) {
			$fonts = array( $fonts );
		}

		$fonts = array_values( array_filter( array_map( 'sanitize_text_field', $fonts ) ) );

		if ( empty( $fonts ) ) {
			$fonts = array( 'Roboto' );
		}

		return array(
			'textbox_font_family' => $fonts,
			'ai_enabled'          => false,
			'has_openai_api_key'  => false,
			'ai_prompt_prefix'    => 'Premium product design: ',
			'suggested_fonts'     => self::SUGGESTED_FONTS,
		);
	}

	/**
	 * Google Font families for the admin picker (cached).
	 *
	 * @return string[]
	 */
	public static function get_google_fonts_list() {
		$cached = get_transient( 'cpbwc_google_fonts_list' );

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

		$body  = wp_remote_retrieve_body( $response );
		$body  = preg_replace( '/^\)\]\}\'\s*/', '', $body );
		$data  = json_decode( $body, true );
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

		set_transient( 'cpbwc_google_fonts_list', $fonts, DAY_IN_SECONDS );

		return $fonts;
	}
}

\CustomProductBuilderWC\Settings::get_instance();
