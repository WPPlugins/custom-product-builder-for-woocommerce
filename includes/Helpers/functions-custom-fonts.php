<?php
/**
 * Merchant-uploaded fonts (TTF, OTF, WOFF, WOFF2) for the text tool.
 *
 * Files live in uploads/cpbpwc-fonts/. The option `cpbpwc_custom_fonts` keeps one
 * entry per family with its style files, so the storefront can print @font-face
 * rules and add the family to the builder font list next to the Google Fonts.
 *
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_custom_fonts_dir' ) ) :
	/**
	 * Storage folder (path and URL) for uploaded fonts.
	 *
	 * @param bool $create Create the folder (with an index.php) when missing.
	 * @return array{path:string,url:string}
	 */
	function cpbpwc_custom_fonts_dir( $create = false ) {
		$uploads = wp_upload_dir( null, false );
		$path    = trailingslashit( $uploads['basedir'] ) . 'cpbpwc-fonts';
		$url     = trailingslashit( $uploads['baseurl'] ) . 'cpbpwc-fonts';

		if ( $create && ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
			if ( is_dir( $path ) && ! file_exists( $path . '/index.php' ) ) {
				file_put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Tiny guard file in our own uploads folder.
			}
		}

		return array(
			'path' => $path,
			'url'  => set_url_scheme( $url ),
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_get_custom_fonts' ) ) :
	/**
	 * Uploaded font families.
	 *
	 * @return array<int, array{family:string, files:array<int, array{file:string, weight:int, style:string, format:string, label:string}>}>
	 */
	function cpbpwc_get_custom_fonts() {
		$fonts = get_option( 'cpbpwc_custom_fonts', array() );
		if ( ! is_array( $fonts ) ) {
			return array();
		}

		$out = array();
		foreach ( $fonts as $font ) {
			if ( empty( $font['family'] ) || empty( $font['files'] ) || ! is_array( $font['files'] ) ) {
				continue;
			}
			$out[] = $font;
		}
		return $out;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_custom_font_families' ) ) :
	/**
	 * Uploaded family names.
	 *
	 * @return string[]
	 */
	function cpbpwc_get_custom_font_families() {
		return array_values( wp_list_pluck( cpbpwc_get_custom_fonts(), 'family' ) );
	}
endif;

if ( ! function_exists( 'cpbpwc_get_builder_fonts' ) ) :
	/**
	 * Fonts offered in the storefront text tool: the Google selection plus uploads.
	 *
	 * @param string[]|null $google Google Fonts selection (defaults to the saved list).
	 * @return string[]
	 */
	function cpbpwc_get_builder_fonts( $google = null ) {
		if ( null === $google ) {
			$google = function_exists( 'cpbpwc_get_textbox_fonts' ) ? cpbpwc_get_textbox_fonts() : array();
		}
		$custom = cpbpwc_get_custom_font_families();
		$merged = array();
		foreach ( array_merge( (array) $google, $custom ) as $family ) {
			$key = strtolower( (string) $family );
			if ( '' !== $key && ! isset( $merged[ $key ] ) ) {
				$merged[ $key ] = (string) $family;
			}
		}
		return array_values( $merged );
	}
endif;

if ( ! function_exists( 'cpbpwc_get_google_only_fonts' ) ) :
	/**
	 * Google selection without families that are served from uploads instead.
	 *
	 * @param string[] $google Google Fonts selection.
	 * @return string[]
	 */
	function cpbpwc_get_google_only_fonts( $google ) {
		$custom = array_map( 'strtolower', cpbpwc_get_custom_font_families() );
		return array_values(
			array_filter(
				(array) $google,
				static function ( $family ) use ( $custom ) {
					return ! in_array( strtolower( (string) $family ), $custom, true );
				}
			)
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_sanitize_font_family_name' ) ) :
	/**
	 * Family names end up inside CSS; keep letters, numbers, spaces and - _ . ' & only.
	 *
	 * @param string $name Raw name.
	 * @return string
	 */
	function cpbpwc_sanitize_font_family_name( $name ) {
		$name = sanitize_text_field( (string) $name );
		$name = preg_replace( "/[^\p{L}\p{N} \-_.'&]/u", '', $name );
		$name = trim( preg_replace( '/\s+/', ' ', (string) $name ) );
		return mb_substr( $name, 0, 60 );
	}
endif;

if ( ! function_exists( 'cpbpwc_font_format_from_bytes' ) ) :
	/**
	 * Font format from the file signature (never trust the extension alone).
	 *
	 * @param string $head First bytes of the file.
	 * @return string truetype|opentype|woff|woff2|'' when not a font.
	 */
	function cpbpwc_font_format_from_bytes( $head ) {
		$sig = substr( (string) $head, 0, 4 );
		if ( "\x00\x01\x00\x00" === $sig || 'true' === $sig ) {
			return 'truetype';
		}
		if ( 'OTTO' === $sig ) {
			return 'opentype';
		}
		if ( 'wOFF' === $sig ) {
			return 'woff';
		}
		if ( 'wOF2' === $sig ) {
			return 'woff2';
		}
		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_read_font_names' ) ) :
	/**
	 * Family / subfamily from a TrueType or OpenType `name` table.
	 *
	 * Uses the legacy family (ID 1) and subfamily (ID 2) so styles map onto the
	 * Regular / Bold / Italic / Bold Italic model (e.g. "Arial Narrow" stays its
	 * own family). WOFF files are compressed, so callers fall back to the file name.
	 *
	 * @param string $data Raw font bytes.
	 * @return array{family:string, subfamily:string}
	 */
	function cpbpwc_read_font_names( $data ) {
		$result = array(
			'family'    => '',
			'subfamily' => '',
		);
		if ( strlen( $data ) < 12 ) {
			return $result;
		}
		$num_tables = unpack( 'n', substr( $data, 4, 2 ) )[1];
		$name_off   = null;
		for ( $i = 0; $i < $num_tables; $i++ ) {
			$rec = substr( $data, 12 + 16 * $i, 16 );
			if ( strlen( $rec ) < 16 ) {
				break;
			}
			if ( 'name' === substr( $rec, 0, 4 ) ) {
				$name_off = unpack( 'N', substr( $rec, 8, 4 ) )[1];
				break;
			}
		}
		if ( null === $name_off || strlen( $data ) < $name_off + 6 ) {
			return $result;
		}
		$hdr     = unpack( 'nformat/ncount/nstorage', substr( $data, $name_off, 6 ) );
		$storage = $name_off + $hdr['storage'];
		$found   = array();
		for ( $i = 0; $i < $hdr['count']; $i++ ) {
			$rec = substr( $data, $name_off + 6 + 12 * $i, 12 );
			if ( strlen( $rec ) < 12 ) {
				break;
			}
			$r = unpack( 'nplatform/nencoding/nlanguage/nname/nlength/noffset', $rec );
			if ( ! in_array( $r['name'], array( 1, 2 ), true ) ) {
				continue;
			}
			$raw = substr( $data, $storage + $r['offset'], $r['length'] );
			if ( 3 === $r['platform'] || 0 === $r['platform'] ) {
				$text = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $raw, 'UTF-8', 'UTF-16BE' ) : preg_replace( '/\x00/', '', $raw );
				$rank = ( 3 === $r['platform'] && 0x409 === $r['language'] ) ? 3 : 2;
			} else {
				$text = $raw;
				$rank = 1;
			}
			if ( ! isset( $found[ $r['name'] ] ) || $found[ $r['name'] ]['rank'] < $rank ) {
				$found[ $r['name'] ] = array(
					'text' => trim( (string) $text ),
					'rank' => $rank,
				);
			}
		}
		$result['family']    = isset( $found[1] ) ? $found[1]['text'] : '';
		$result['subfamily'] = isset( $found[2] ) ? $found[2]['text'] : '';
		return $result;
	}
endif;

if ( ! function_exists( 'cpbpwc_font_style_from_subfamily' ) ) :
	/**
	 * CSS weight and style from a subfamily name such as "Bold Italic" or "Light".
	 *
	 * @param string $subfamily Subfamily / style name.
	 * @return array{weight:int, style:string}
	 */
	function cpbpwc_font_style_from_subfamily( $subfamily ) {
		$s      = strtolower( (string) $subfamily );
		$weight = 400;
		$map    = array(
			'thin'        => 100,
			'extralight'  => 200,
			'extra light' => 200,
			'light'       => 300,
			'medium'      => 500,
			'semibold'    => 600,
			'semi bold'   => 600,
			'demibold'    => 600,
			'extrabold'   => 800,
			'extra bold'  => 800,
			'black'       => 900,
			'heavy'       => 900,
			'bold'        => 700,
		);
		foreach ( $map as $needle => $value ) {
			if ( false !== strpos( $s, $needle ) ) {
				$weight = $value;
				break;
			}
		}
		$style = ( false !== strpos( $s, 'italic' ) || false !== strpos( $s, 'oblique' ) ) ? 'italic' : 'normal';
		return array(
			'weight' => $weight,
			'style'  => $style,
		);
	}
endif;

if ( ! function_exists( 'cpbpwc_custom_fonts_css' ) ) :
	/**
	 * @font-face rules for every uploaded file.
	 *
	 * @return string
	 */
	function cpbpwc_custom_fonts_css() {
		$dir = cpbpwc_custom_fonts_dir();
		$css = '';
		foreach ( cpbpwc_get_custom_fonts() as $font ) {
			$family = cpbpwc_sanitize_font_family_name( $font['family'] );
			if ( '' === $family ) {
				continue;
			}
			foreach ( $font['files'] as $file ) {
				$name = isset( $file['file'] ) ? sanitize_file_name( $file['file'] ) : '';
				if ( '' === $name || ! file_exists( $dir['path'] . '/' . $name ) ) {
					continue;
				}
				$format = in_array( $file['format'] ?? '', array( 'truetype', 'opentype', 'woff', 'woff2' ), true ) ? $file['format'] : 'truetype';
				$weight = isset( $file['weight'] ) ? max( 100, min( 900, (int) $file['weight'] ) ) : 400;
				$style  = ( isset( $file['style'] ) && 'italic' === $file['style'] ) ? 'italic' : 'normal';
				$css   .= sprintf(
					"@font-face{font-family:'%s';src:url('%s') format('%s');font-weight:%d;font-style:%s;font-display:swap;}\n",
					str_replace( "'", "\\'", $family ),
					esc_url_raw( $dir['url'] . '/' . rawurlencode( $name ) ),
					$format,
					$weight,
					$style
				);
			}
		}
		return $css;
	}
endif;

if ( ! function_exists( 'cpbpwc_enqueue_custom_fonts' ) ) :
	/**
	 * Print the @font-face rules on a builder page.
	 *
	 * @return void
	 */
	function cpbpwc_enqueue_custom_fonts() {
		$css = cpbpwc_custom_fonts_css();
		if ( '' === $css ) {
			return;
		}
		if ( ! wp_style_is( 'cpbpwc-custom-fonts', 'registered' ) ) {
			wp_register_style( 'cpbpwc-custom-fonts', false, array(), CPBPWC_VERSION );
		}
		wp_enqueue_style( 'cpbpwc-custom-fonts' );
		wp_add_inline_style( 'cpbpwc-custom-fonts', $css );
	}
endif;

if ( ! function_exists( 'cpbpwc_add_custom_font_file' ) ) :
	/**
	 * Validate and store one uploaded font file.
	 *
	 * @param string $tmp_path Uploaded temp file.
	 * @param string $orig     Original file name.
	 * @return array|\WP_Error Updated family entry.
	 */
	function cpbpwc_add_custom_font_file( $tmp_path, $orig ) {
		$ext = strtolower( pathinfo( (string) $orig, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'ttf', 'otf', 'woff', 'woff2' ), true ) ) {
			return new \WP_Error( 'cpbpwc_font_type', __( 'Only TTF, OTF, WOFF and WOFF2 font files can be uploaded.', 'cpbpwc' ), array( 'status' => 400 ) );
		}
		$size = (int) filesize( $tmp_path );
		if ( $size <= 0 || $size > 8 * MB_IN_BYTES ) {
			return new \WP_Error( 'cpbpwc_font_size', __( 'Font files must be smaller than 8 MB.', 'cpbpwc' ), array( 'status' => 400 ) );
		}
		$data   = file_get_contents( $tmp_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local uploaded temp file.
		$format = cpbpwc_font_format_from_bytes( $data );
		if ( '' === $format ) {
			return new \WP_Error( 'cpbpwc_font_invalid', __( 'This file is not a valid font.', 'cpbpwc' ), array( 'status' => 400 ) );
		}

		$names = in_array( $format, array( 'truetype', 'opentype' ), true ) ? cpbpwc_read_font_names( $data ) : array(
			'family'    => '',
			'subfamily' => '',
		);
		$family = cpbpwc_sanitize_font_family_name( $names['family'] );
		if ( '' === $family ) {
			$family = cpbpwc_sanitize_font_family_name( ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( (string) $orig, PATHINFO_FILENAME ) ) ) );
		}
		if ( '' === $family ) {
			return new \WP_Error( 'cpbpwc_font_name', __( 'Could not read the font name.', 'cpbpwc' ), array( 'status' => 400 ) );
		}
		$sub   = '' !== $names['subfamily'] ? $names['subfamily'] : 'Regular';
		$style = cpbpwc_font_style_from_subfamily( $sub );

		$dir = cpbpwc_custom_fonts_dir( true );
		if ( ! is_dir( $dir['path'] ) || ! wp_is_writable( $dir['path'] ) ) {
			return new \WP_Error( 'cpbpwc_font_dir', __( 'The uploads folder is not writable.', 'cpbpwc' ), array( 'status' => 500 ) );
		}

		$fonts = cpbpwc_get_custom_fonts();
		$index = null;
		foreach ( $fonts as $i => $font ) {
			if ( 0 === strcasecmp( $font['family'], $family ) ) {
				$index = $i;
				break;
			}
		}
		if ( null === $index ) {
			$fonts[] = array(
				'family' => $family,
				'files'  => array(),
			);
			$index   = count( $fonts ) - 1;
		}

		// One file per weight + style; a re-upload replaces it. WOFF2 beats TTF/OTF for the same style.
		$rank      = array(
			'woff2'    => 4,
			'woff'     => 3,
			'opentype' => 2,
			'truetype' => 1,
		);
		$file_name = sanitize_file_name( sanitize_title( $family ) . '-' . $style['weight'] . ( 'italic' === $style['style'] ? 'i' : '' ) . '.' . $ext );
		foreach ( $fonts[ $index ]['files'] as $j => $existing ) {
			if ( (int) $existing['weight'] === $style['weight'] && $existing['style'] === $style['style'] ) {
				if ( $rank[ $existing['format'] ] > $rank[ $format ] ) {
					return $fonts[ $index ]; // Keep the better format already stored.
				}
				if ( $existing['file'] !== $file_name ) {
					wp_delete_file( $dir['path'] . '/' . $existing['file'] );
				}
				unset( $fonts[ $index ]['files'][ $j ] );
			}
		}

		if ( ! @copy( $tmp_path, $dir['path'] . '/' . $file_name ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Failure is reported below.
			return new \WP_Error( 'cpbpwc_font_save', __( 'Could not save the font file.', 'cpbpwc' ), array( 'status' => 500 ) );
		}

		$fonts[ $index ]['files'][] = array(
			'file'   => $file_name,
			'weight' => $style['weight'],
			'style'  => $style['style'],
			'format' => $format,
			'label'  => sanitize_text_field( $sub ),
		);
		$fonts[ $index ]['files']   = array_values( $fonts[ $index ]['files'] );
		usort(
			$fonts[ $index ]['files'],
			static function ( $a, $b ) {
				$by_weight = $a['weight'] <=> $b['weight'];
				if ( 0 !== $by_weight ) {
					return $by_weight;
				}
				// Upright before italic.
				return ( 'italic' === $a['style'] ? 1 : 0 ) - ( 'italic' === $b['style'] ? 1 : 0 );
			}
		);
		usort(
			$fonts,
			static function ( $a, $b ) {
				return strcasecmp( $a['family'], $b['family'] );
			}
		);

		update_option( 'cpbpwc_custom_fonts', array_values( $fonts ), false );

		foreach ( $fonts as $font ) {
			if ( 0 === strcasecmp( $font['family'], $family ) ) {
				return $font;
			}
		}
		return array();
	}
endif;

if ( ! function_exists( 'cpbpwc_delete_custom_font_family' ) ) :
	/**
	 * Remove a family and its files.
	 *
	 * @param string $family Family name.
	 * @return bool Whether it existed.
	 */
	function cpbpwc_delete_custom_font_family( $family ) {
		$dir     = cpbpwc_custom_fonts_dir();
		$fonts   = cpbpwc_get_custom_fonts();
		$removed = false;
		foreach ( $fonts as $i => $font ) {
			if ( 0 === strcasecmp( $font['family'], (string) $family ) ) {
				foreach ( $font['files'] as $file ) {
					$name = sanitize_file_name( $file['file'] );
					if ( '' !== $name ) {
						wp_delete_file( $dir['path'] . '/' . $name );
					}
				}
				unset( $fonts[ $i ] );
				$removed = true;
			}
		}
		if ( $removed ) {
			update_option( 'cpbpwc_custom_fonts', array_values( $fonts ), false );
		}
		return $removed;
	}
endif;
