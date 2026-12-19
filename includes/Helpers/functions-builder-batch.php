<?php
/**
 * @package CustomProductBuilderProWC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cpbpwc_render_builder_skeleton' ) ) :
	function cpbpwc_render_builder_skeleton( $variant = 'simple' ) {
		$variant = in_array( $variant, array( 'simple', 'advance' ), true ) ? $variant : 'simple';

		$canvas_tools  = '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__tool" aria-hidden="true"></span>';
		$canvas_tools .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__tool" aria-hidden="true"></span>';
		$canvas_tools .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__tool" aria-hidden="true"></span>';
		$canvas_tools .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__tool" aria-hidden="true"></span>';
		$canvas_tools .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__dropdown" aria-hidden="true"></span>';

		// Advance builder: black tab rail + variations panel + dotted canvas stage.
		if ( 'advance' === $variant ) {
			$rail = '';
			for ( $i = 0; $i < 7; $i++ ) {
				$rail .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__rail-item" aria-hidden="true"></span>';
			}

			$panel_tiles = '';
			for ( $i = 0; $i < 4; $i++ ) {
				$panel_tiles .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__panel-tile" aria-hidden="true"></span>';
			}

			$undo_redo  = '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__stage-chip" aria-hidden="true"></span>';
			$undo_redo .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__stage-chip" aria-hidden="true"></span>';
			$view_pills = '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__stage-pill" aria-hidden="true"></span>';
			$view_pills .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__stage-pill cpbpwc-builder-skeleton__stage-pill--muted" aria-hidden="true"></span>';
			$zoom_bar   = '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__stage-zoom" aria-hidden="true"></span>';

			return '<div class="cpbpwc-designer-skeleton cpbpwc-designer-skeleton--advance cpbpwc-skeleton-active" aria-busy="true" aria-label="' . esc_attr__( 'Loading designer', 'cpbpwc' ) . '">'
				. '<div class="cpbpwc-builder-skeleton__shell cpbpwc-builder-skeleton__shell--advance">'
				. '<div class="cpbpwc-builder-skeleton__rail" aria-hidden="true">' . $rail . '</div>'
				. '<div class="cpbpwc-builder-skeleton__panel" aria-hidden="true">'
				. '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__panel-title" aria-hidden="true"></span>'
				. '<div class="cpbpwc-builder-skeleton__panel-grid">' . $panel_tiles . '</div>'
				. '</div>'
				. '<div class="cpbpwc-builder-skeleton__stage">'
				. '<div class="cpbpwc-builder-skeleton__stage-frame">'
				. '<div class="cpbpwc-builder-skeleton__stage-tools-top"><div class="cpbpwc-builder-skeleton__stage-pill-row">' . $undo_redo . '</div></div>'
				. '<div class="cpbpwc-builder-skeleton__preview-wrap">'
				. '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__preview" aria-hidden="true"></span>'
				. '</div>'
				. '<div class="cpbpwc-builder-skeleton__stage-tools-bottom">'
				. '<div class="cpbpwc-builder-skeleton__stage-bottom-view"><div class="cpbpwc-builder-skeleton__stage-pill-row cpbpwc-builder-skeleton__stage-pill-row--views">' . $view_pills . '</div></div>'
				. '<div class="cpbpwc-builder-skeleton__stage-bottom-zoom">' . $zoom_bar . '</div>'
				. '</div>'
				. '</div>'
				. '</div>'
				. '</div>'
				. '</div>';
		}

		$icon_row = str_repeat( '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__icon" aria-hidden="true"></span>', 7 );

		$thumbs = '';
		for ( $i = 0; $i < 4; $i++ ) {
			$thumbs .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__thumb" aria-hidden="true"></span>';
		}

		$assets = '';
		for ( $i = 0; $i < 10; $i++ ) {
			$assets .= '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__asset" aria-hidden="true"></span>';
		}

		return '<div class="cpbpwc-designer-skeleton cpbpwc-designer-skeleton--simple cpbpwc-skeleton-active" aria-busy="true" aria-label="' . esc_attr__( 'Loading designer', 'cpbpwc' ) . '">'
			. '<div class="cpbpwc-builder-skeleton__shell">'
			. '<div class="cpbpwc-builder-skeleton__ops">'
			. '<div class="cpbpwc-builder-skeleton__icon-row">' . $icon_row . '</div>'
			. '<div class="cpbpwc-builder-skeleton__canvas-bar"><div class="cpbpwc-builder-skeleton__canvas-pill">' . $canvas_tools . '</div></div>'
			. '</div>'
			. '<div class="cpbpwc-builder-skeleton__sidebar">' . $thumbs . '</div>'
			. '<div class="cpbpwc-builder-skeleton__preview-wrap">'
			. '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__preview" aria-hidden="true"></span>'
			. '<span class="cpbpwc-builder-skeleton__block cpbpwc-builder-skeleton__expand" aria-hidden="true"></span>'
			. '</div>'
		. '<div class="cpbpwc-builder-skeleton__assets">' . $assets . '</div>'
		. '</div>'
		. '</div>';
	}
endif;

/**
 * Whether multi-size batch ordering is enabled for a product.
 *
 * @param int $product_id Product ID.
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_is_batch_enabled' ) ) :
	function cpbpwc_is_batch_enabled( $product_id = '' ) {
		if ( class_exists( '\CustomProductBuilderProWC\Builder_Features' ) && ! \CustomProductBuilderProWC\Builder_Features::is_module_enabled( 'variations_grid' ) ) {
			return false;
		}

		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$parent_id = wp_get_post_parent_id( $product_id );
			if ( $parent_id ) {
				$product_id = $parent_id;
			}
		}

		$meta = get_post_meta( $product_id, 'cpbpwc_batch_enabled', true );
		if ( '1' === (string) $meta ) {
			return true;
		}
		if ( '0' === (string) $meta ) {
			return false;
		}

		if ( ! function_exists( 'cpbpwc_is_enabled' ) || ! cpbpwc_is_enabled( $product_id ) ) {
			return false;
		}

		// Per-product Global / Individual / Disable choice (Configure Designer).
		if ( class_exists( '\CustomProductBuilderProWC\Builder_Features' ) ) {
			$settings = get_post_meta( $product_id, 'enable_cpbpwc', true );
			$settings = is_array( $settings ) ? $settings : array();
			$mode     = \CustomProductBuilderProWC\Builder_Features::get_product_visibility_mode( 'variations_grid', $settings );
			if ( \CustomProductBuilderProWC\Builder_Features::VISIBILITY_DISABLE === $mode ) {
				return false;
			}
			if (
				\CustomProductBuilderProWC\Builder_Features::VISIBILITY_INDIVIDUAL === $mode
				&& isset( $settings['variations_grid'] )
				&& function_exists( 'cpbpwc_flag_is_on' )
				&& ! cpbpwc_flag_is_on( $settings['variations_grid'] )
			) {
				return false;
			}
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		return $product && is_a( $product, 'WC_Product' ) && $product->is_type( 'variable' );
	}
endif;

/**
 * Whether a variation attribute name looks like a colour or size attribute.
 *
 * Matches the English words anywhere in the name (legacy behaviour) and common
 * translations as whole words of the slug, e.g. "pa_colore", "pa_taglia",
 * "pa_talla", "pa_taille", "pa_groesse".
 *
 * @param string $attr_name Attribute name, e.g. "attribute_pa_taglia".
 * @param string $type      "color" or "size".
 * @return bool
 */
if ( ! function_exists( 'cpbpwc_attribute_name_is' ) ) :
	function cpbpwc_attribute_name_is( $attr_name, $type ) {
		$lower = strtolower( remove_accents( urldecode( (string) $attr_name ) ) );
		if ( 'color' === $type ) {
			$contains = array( 'color', 'colour' );
			$words    = array( 'colore', 'colori', 'colores', 'couleur', 'couleurs', 'farbe', 'farben', 'kleur', 'kleuren', 'cor', 'cores', 'kolor', 'kolory', 'farge', 'farg', 'farve', 'renk', 'culoare', 'barva', 'szin' );
		} else {
			$contains = array( 'size' );
			$words    = array( 'taglia', 'taglie', 'misura', 'misure', 'talla', 'tallas', 'taille', 'tailles', 'grosse', 'groesse', 'grossen', 'maat', 'maten', 'tamanho', 'tamanhos', 'rozmiar', 'storlek', 'storrelse', 'koko', 'beden', 'marime', 'velikost', 'meret' );
		}
		/**
		 * Filter the extra whole-word names used to detect a colour or size attribute.
		 *
		 * @param string[] $words Attribute slug words.
		 * @param string   $type  "color" or "size".
		 */
		$words = (array) apply_filters( 'cpbpwc_attribute_name_words', $words, $type );
		foreach ( $contains as $needle ) {
			if ( false !== strpos( $lower, $needle ) ) {
				return true;
			}
		}
		$tokens = preg_split( '/[^a-z0-9]+/', $lower, -1, PREG_SPLIT_NO_EMPTY );
		return (bool) array_intersect( $tokens, array_map( 'strtolower', $words ) );
	}
endif;

/**
 * Detect the WooCommerce color attribute slug for a variable product.
 *
 * Looks for an attribute named "color" / "colour" or a common translation.
 *
 * @param int $product_id Product ID.
 * @return string Attribute slug (without the pa_ prefix) or empty string.
 */
if ( ! function_exists( 'cpbpwc_detect_color_attribute' ) ) :
	function cpbpwc_detect_color_attribute( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! is_a( $product, 'WC_Product_Variable' ) ) {
			return '';
		}

		$attrs = $product->get_variation_attributes();
		if ( ! is_array( $attrs ) ) {
			return '';
		}

		foreach ( array_keys( $attrs ) as $attr_name ) {
			if ( cpbpwc_attribute_name_is( $attr_name, 'color' ) ) {
				return str_replace( 'attribute_', '', $attr_name );
			}
		}
		return '';
	}
endif;

/**
 * Detect the WooCommerce size attribute slug for a variable product.
 *
 * @param int $product_id Product ID.
 * @return string Attribute slug (without the pa_ prefix) or empty string.
 */
if ( ! function_exists( 'cpbpwc_detect_size_attribute' ) ) :
	function cpbpwc_detect_size_attribute( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! is_a( $product, 'WC_Product_Variable' ) ) {
			return '';
		}

		$attrs = $product->get_variation_attributes();
		if ( ! is_array( $attrs ) ) {
			return '';
		}

		foreach ( array_keys( $attrs ) as $attr_name ) {
			if ( ! cpbpwc_attribute_name_is( $attr_name, 'color' ) && cpbpwc_attribute_name_is( $attr_name, 'size' ) ) {
				return str_replace( 'attribute_', '', $attr_name );
			}
		}
		return '';
	}
endif;

/**
 * Read a variation attribute value from WC's attributes array (handles pa_ / attribute_ keys).
 *
 * @param array<string, string> $attributes Variation attributes.
 * @param string                $attr_slug  Attribute slug from detect_* helpers.
 * @return string Sanitized slug or empty string.
 */
if ( ! function_exists( 'cpbpwc_get_variation_attr_value' ) ) :
	function cpbpwc_get_variation_attr_value( $attributes, $attr_slug ) {
		if ( ! is_array( $attributes ) || '' === (string) $attr_slug ) {
			return '';
		}

		$attr_slug = str_replace( 'attribute_', '', (string) $attr_slug );
		$candidates = array(
			'attribute_' . $attr_slug,
			$attr_slug,
		);
		if ( 0 !== strpos( $attr_slug, 'pa_' ) ) {
			$candidates[] = 'attribute_pa_' . $attr_slug;
			$candidates[] = 'pa_' . $attr_slug;
		}

		foreach ( $candidates as $key ) {
			if ( ! isset( $attributes[ $key ] ) ) {
				continue;
			}
			$val = (string) $attributes[ $key ];
			if ( '' === $val ) {
				continue;
			}
			return sanitize_title( $val );
		}

		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_guess_variation_color_hex' ) ) :
	/**
	 * Best-effort hex from attribute slug or label (B/Y/G, blue, etc.).
	 *
	 * @param string $slug  Sanitized slug.
	 * @param string $label Human label.
	 * @return string Hex or empty.
	 */
	function cpbpwc_guess_variation_color_hex( $slug, $label = '' ) {
		$slug  = sanitize_title( (string) $slug );
		$label = strtolower( trim( (string) $label ) );

		$map = array(
			'b'       => '#2563eb',
			'bl'      => '#2563eb',
			'blue'    => '#2563eb',
			'y'       => '#ca8a04',
			'yl'      => '#ca8a04',
			'yellow'  => '#eab308',
			'g'       => '#16a34a',
			'gr'      => '#16a34a',
			'green'   => '#16a34a',
			'r'       => '#dc2626',
			'red'     => '#dc2626',
			'blk'     => '#1e293b',
			'black'   => '#1e293b',
			'w'       => '#f8fafc',
			'white'   => '#f8fafc',
			'grey'    => '#94a3b8',
			'gray'    => '#94a3b8',
			'purple'  => '#7c3aed',
			'pink'    => '#ec4899',
			'orange'  => '#ea580c',
			'navy'    => '#1e3a8a',
			'maroon'  => '#881337',
		);

		if ( isset( $map[ $slug ] ) ) {
			return $map[ $slug ];
		}

		foreach ( $map as $token => $hex ) {
			if ( strlen( $token ) < 2 ) {
				continue;
			}
			if ( $label && false !== strpos( $label, $token ) ) {
				return $hex;
			}
		}

		if ( 1 === strlen( $label ) && ctype_alpha( $label ) ) {
			$letter = $map[ strtolower( $label ) ] ?? '';
			if ( $letter ) {
				return $letter;
			}
		}

		return '';
	}
endif;

if ( ! function_exists( 'cpbpwc_resolve_color_term_hex' ) ) :
	/**
	 * Hex for a variation color term (Woo term meta or guess).
	 *
	 * @param string $color_attr Attribute slug from detect helper.
	 * @param string $slug       Term slug.
	 * @param string $label      Term label.
	 * @return string
	 */
	function cpbpwc_resolve_color_term_hex( $color_attr, $slug, $label = '' ) {
		$slug  = sanitize_title( (string) $slug );
		$label = (string) $label;

		$taxonomy = '';
		if ( 0 === strpos( (string) $color_attr, 'pa_' ) && taxonomy_exists( (string) $color_attr ) ) {
			$taxonomy = (string) $color_attr;
		} elseif ( taxonomy_exists( 'pa_' . (string) $color_attr ) ) {
			$taxonomy = 'pa_' . (string) $color_attr;
		}

		if ( $taxonomy ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				foreach ( array( 'product_attribute_color', 'color', 'swatch_color' ) as $meta_key ) {
					$meta = get_term_meta( $term->term_id, $meta_key, true );
					if ( is_string( $meta ) && '' !== $meta ) {
						$hex = sanitize_hex_color( $meta );
						if ( $hex ) {
							return $hex;
						}
					}
				}
				if ( ! $label ) {
					$label = $term->name;
				}
			}
		}

		$guessed = cpbpwc_guess_variation_color_hex( $slug, $label );
		return $guessed ? $guessed : '';
	}
endif;

if ( ! defined( 'CPBPWC_BATCH_DEFAULT_COLOR_KEY' ) ) {
	define( 'CPBPWC_BATCH_DEFAULT_COLOR_KEY', '__default__' );
}

/**
 *
 * @param int    $product_id  Parent variable product ID.
 * @param string $color_value Color attribute value (slug, e.g. "black").
 * @param string $size_value  Size attribute value (slug, e.g. "m"). Empty for size-less products.
 * @return int Variation ID, or 0 if not found.
 */
if ( ! function_exists( 'cpbpwc_resolve_variation_for_color_size' ) ) :
	function cpbpwc_resolve_variation_for_color_size( $product_id, $color_value, $size_value = '' ) {
		$product_id   = absint( $product_id );
		$color_value  = sanitize_title( (string) $color_value );
		$size_value   = sanitize_title( (string) $size_value );
		if ( CPBPWC_BATCH_DEFAULT_COLOR_KEY === $color_value || '__default__' === $color_value ) {
			$color_value = '';
		}

		if ( ! $product_id ) {
			return 0;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! is_a( $product, 'WC_Product_Variable' ) ) {
			return 0;
		}

		$color_attr = cpbpwc_detect_color_attribute( $product_id );
		$size_attr  = cpbpwc_detect_size_attribute( $product_id );

		$variations = $product->get_available_variations();
		if ( ! is_array( $variations ) ) {
			return 0;
		}

		foreach ( $variations as $variation ) {
			$attributes = isset( $variation['attributes'] ) ? (array) $variation['attributes'] : array();
			$match      = true;

			if ( $color_attr ) {
				if ( '' === $color_value ) {
					$match = false;
				} else {
					$have = cpbpwc_get_variation_attr_value( $attributes, $color_attr );
					if ( $have !== $color_value ) {
						$match = false;
					}
				}
			}

			if ( $match && $size_attr && '' !== $size_value ) {
				$have = cpbpwc_get_variation_attr_value( $attributes, $size_attr );
				if ( '' === $have ) {
					$vid = isset( $variation['variation_id'] ) ? absint( $variation['variation_id'] ) : 0;
					if ( $vid ) {
						$variation_product = wc_get_product( $vid );
						if ( $variation_product && is_a( $variation_product, 'WC_Product_Variation' ) ) {
							$raw_size = $variation_product->get_attribute( $size_attr );
							if ( is_string( $raw_size ) && '' !== $raw_size ) {
								$have = sanitize_title( $raw_size );
							}
						}
					}
				}
				if ( $have !== $size_value ) {
					$match = false;
				}
			}

			if ( $match ) {
				return absint( isset( $variation['variation_id'] ) ? $variation['variation_id'] : 0 );
			}
		}

		return 0;
	}
endif;

/**
 * Resolve variation ID using the same batch config map as the storefront grid.
 *
 * @param int    $product_id  Parent variable product ID.
 * @param string $color_value Color slug (empty when size-only).
 * @param string $size_value  Size slug.
 * @return int Variation ID or 0.
 */
if ( ! function_exists( 'cpbpwc_get_batch_variation_id' ) ) :
	function cpbpwc_get_batch_variation_id( $product_id, $color_value, $size_value = '' ) {
		$product_id  = absint( $product_id );
		$color_value = sanitize_title( (string) $color_value );
		$size_value  = sanitize_title( (string) $size_value );
		if ( CPBPWC_BATCH_DEFAULT_COLOR_KEY === $color_value || '__default__' === $color_value ) {
			$color_value = '';
		}

		if ( ! $product_id ) {
			return 0;
		}

		$config = cpbpwc_get_batch_config( $product_id );
		if ( empty( $config['enabled'] ) || empty( $config['variations'] ) || ! is_array( $config['variations'] ) ) {
			return cpbpwc_resolve_variation_for_color_size( $product_id, $color_value, $size_value );
		}

		$color_bucket = '' !== $color_value ? $color_value : CPBPWC_BATCH_DEFAULT_COLOR_KEY;
		if ( ! isset( $config['variations'][ $color_bucket ] ) && '' !== $color_value ) {
			foreach ( array_keys( $config['variations'] ) as $key ) {
				if ( strcasecmp( (string) $key, $color_value ) === 0 ) {
					$color_bucket = (string) $key;
					break;
				}
			}
		}

		if ( ! isset( $config['variations'][ $color_bucket ] ) || ! is_array( $config['variations'][ $color_bucket ] ) ) {
			return cpbpwc_resolve_variation_for_color_size( $product_id, $color_value, $size_value );
		}

		$row = $config['variations'][ $color_bucket ];
		if ( isset( $row[ $size_value ]['variation_id'] ) ) {
			return absint( $row[ $size_value ]['variation_id'] );
		}

		foreach ( $row as $slug => $entry ) {
			if ( strcasecmp( (string) $slug, $size_value ) === 0 && is_array( $entry ) && ! empty( $entry['variation_id'] ) ) {
				return absint( $entry['variation_id'] );
			}
		}

		return cpbpwc_resolve_variation_for_color_size( $product_id, $color_value, $size_value );
	}
endif;

if ( ! function_exists( 'cpbpwc_decode_batch_sizes_from_post' ) ) :
	/**
	 * Parse cpbpwc_batch_sizes from POST (JSON string or array).
	 *
	 * @param mixed $raw Raw POST value.
	 * @return array<string, int>
	 */
	function cpbpwc_decode_batch_sizes_from_post( $raw = null ) {
		if ( null === $raw ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Parsed only after AJAX auth in caller.
			$raw = isset( $_POST['cpbpwc_batch_sizes'] ) ? wp_unslash( $_POST['cpbpwc_batch_sizes'] ) : '';
		}

		$decoded = array();
		if ( is_array( $raw ) ) {
			$decoded = $raw;
		} elseif ( is_string( $raw ) && '' !== $raw ) {
			$try = json_decode( wp_unslash( $raw ), true );
			if ( is_array( $try ) ) {
				$decoded = $try;
			} else {
				$try = json_decode( stripslashes( $raw ), true );
				if ( is_array( $try ) ) {
					$decoded = $try;
				}
			}
		}

		$sizes = array();
		foreach ( $decoded as $size_slug => $qty ) {
			$slug = sanitize_title( (string) $size_slug );
			$q    = absint( $qty );
			if ( '' !== $slug && $q > 0 ) {
				$sizes[ $slug ] = $q;
			}
		}

		return $sizes;
	}
endif;

/**
 * Build the batch config for a product (used by frontend + admin save).
 *
 * @param int $product_id Product ID.
 * @return array{
 *   enabled:bool,
 *   color_attr:string,
 *   size_attr:string,
 *   has_sizes:bool,
 *   color_mockups:array,
 *   size_terms:array,
 *   variations:array,
 *   variation_prices:array,
 *   currency_symbol:string
 * }
 */
if ( ! function_exists( 'cpbpwc_batch_option_label' ) ) :
	/**
	 * Display label for a variation option.
	 *
	 * Global attributes return term slugs ("red"); show the term name ("Red") instead.
	 *
	 * @param string $attribute Attribute name, e.g. pa_color.
	 * @param string $option    Option value from the product.
	 * @return string
	 */
	function cpbpwc_batch_option_label( $attribute, $option ) {
		$attribute = (string) $attribute;
		$option    = (string) $option;
		$taxonomy  = 0 === strpos( $attribute, 'attribute_' ) ? substr( $attribute, 10 ) : $attribute;
		if ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) ) {
			$term = get_term_by( 'slug', $option, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
		}
		return $option;
	}
endif;

if ( ! function_exists( 'cpbpwc_get_batch_config' ) ) :
	function cpbpwc_get_batch_config( $product_id = '' ) {
		$product_id = empty( $product_id ) ? get_the_ID() : $product_id;

		$config = array(
			'enabled'          => false,
			'color_attr'        => '',
			'size_attr'         => '',
			'has_sizes'         => false,
			'color_mockups'     => array(),
			'color_terms'       => array(),
			'size_terms'        => array(),
			'variations'        => array(),
			'variation_prices'  => array(),
			'currency_symbol'   => function_exists( 'get_woocommerce_currency_symbol' )
				? html_entity_decode( (string) get_woocommerce_currency_symbol(), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
				: '$',
		);

		if ( ! $product_id || ! cpbpwc_is_batch_enabled( $product_id ) ) {
			return $config;
		}

		$config['enabled']   = true;
		$config['color_attr'] = cpbpwc_detect_color_attribute( $product_id );
		$config['size_attr']  = cpbpwc_detect_size_attribute( $product_id );
		$config['has_sizes']  = '' !== $config['size_attr'];

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		// Color -> mockup mapping saved by admin.
		$mockups = get_post_meta( $product_id, 'cpbpwc_batch_color_mockups', true );
		if ( is_array( $mockups ) ) {
			$clean = array();
			foreach ( $mockups as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$slug = isset( $row['slug'] ) ? sanitize_title( (string) $row['slug'] ) : '';
				if ( '' === $slug ) {
					continue;
				}
				$attachment_id = isset( $row['attachment_id'] ) ? absint( $row['attachment_id'] ) : 0;
				$clean[]       = array(
					'slug'          => $slug,
					'label'         => isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : $slug,
					'hex'           => isset( $row['hex'] ) ? sanitize_hex_color( (string) $row['hex'] ) : '',
					'attachment_id' => $attachment_id,
					'url'           => $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'full' ) : '',
				);
			}
			$config['color_mockups'] = $clean;
		}

		// Color options for the grid (same source as WooCommerce variation attributes).
		if ( $config['color_attr'] && $product && is_a( $product, 'WC_Product_Variable' ) ) {
			$var_attrs = $product->get_variation_attributes();
			$color_key = $config['color_attr'];
			if ( ! isset( $var_attrs[ $color_key ] ) && isset( $var_attrs[ 'attribute_' . $color_key ] ) ) {
				$color_key = 'attribute_' . $color_key;
			}
			$options = isset( $var_attrs[ $color_key ] ) && is_array( $var_attrs[ $color_key ] )
				? $var_attrs[ $color_key ]
				: array();
			foreach ( $options as $option ) {
				$option = (string) $option;
				if ( '' === $option ) {
					continue;
				}
				$config['color_terms'][] = array(
					'slug'  => sanitize_title( $option ),
					'label' => cpbpwc_batch_option_label( $config['color_attr'], $option ),
					'hex'   => cpbpwc_resolve_color_term_hex( $config['color_attr'], sanitize_title( $option ), $option ),
				);
			}
		}

		// Size terms for the size grid (options used on this product only).
		if ( $config['size_attr'] && $product && is_a( $product, 'WC_Product_Variable' ) ) {
			$var_attrs = $product->get_variation_attributes();
			$size_key  = $config['size_attr'];
			if ( ! isset( $var_attrs[ $size_key ] ) && isset( $var_attrs[ 'attribute_' . $size_key ] ) ) {
				$size_key = 'attribute_' . $size_key;
			}
			$options = isset( $var_attrs[ $size_key ] ) && is_array( $var_attrs[ $size_key ] )
				? $var_attrs[ $size_key ]
				: array();
			foreach ( $options as $option ) {
				$option = (string) $option;
				if ( '' === $option ) {
					continue;
				}
				$config['size_terms'][] = array(
					'slug'  => sanitize_title( $option ),
					'label' => cpbpwc_batch_option_label( $config['size_attr'], $option ),
				);
			}
		}

		// Nested variation lookup: color_slug -> size_slug -> {variation_id, price}.
		// For size-less products, size key is the empty string.
		if ( $product && is_a( $product, 'WC_Product_Variable' ) ) {
			$variations = $product->get_available_variations();
			if ( ! is_array( $variations ) || empty( $variations ) ) {
				$variations = array();
				foreach ( $product->get_children() as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( ! $child || ! $child->is_type( 'variation' ) || ! $child->is_purchasable() ) {
						continue;
					}
					$variations[] = array(
						'variation_id'  => $child_id,
						'display_price' => (float) wc_get_price_to_display( $child ),
						'attributes'    => $child->get_variation_attributes(),
					);
				}
			}
			if ( is_array( $variations ) ) {
				foreach ( $variations as $variation ) {
					$vid = isset( $variation['variation_id'] ) ? absint( $variation['variation_id'] ) : 0;
					if ( ! $vid ) {
						continue;
					}
					$price = isset( $variation['display_price'] ) ? (float) $variation['display_price'] : 0;
					$config['variation_prices'][ $vid ] = $price;

					$attributes = isset( $variation['attributes'] ) ? (array) $variation['attributes'] : array();
					$color_val  = $config['color_attr']
						? cpbpwc_get_variation_attr_value( $attributes, $config['color_attr'] )
						: '';
					if ( $config['color_attr'] && '' === $color_val ) {
						$variation_product = wc_get_product( $vid );
						if ( $variation_product && is_a( $variation_product, 'WC_Product_Variation' ) ) {
							$raw_color = $variation_product->get_attribute( $config['color_attr'] );
							if ( is_string( $raw_color ) && '' !== $raw_color ) {
								$color_val = sanitize_title( $raw_color );
							}
						}
					}
					if ( $config['color_attr'] && '' === $color_val && ! empty( $config['color_terms'] ) ) {
						foreach ( $attributes as $attr_val ) {
							if ( ! is_string( $attr_val ) || '' === $attr_val ) {
								continue;
							}
							$candidate = sanitize_title( $attr_val );
							foreach ( $config['color_terms'] as $term ) {
								if ( ! empty( $term['slug'] ) && $term['slug'] === $candidate ) {
									$color_val = $candidate;
									break 2;
								}
							}
						}
					}
					$size_val   = '';
					if ( $config['size_attr'] ) {
						$size_val = cpbpwc_get_variation_attr_value( $attributes, $config['size_attr'] );
						if ( '' === $size_val ) {
							$variation_product = wc_get_product( $vid );
							if ( $variation_product && is_a( $variation_product, 'WC_Product_Variation' ) ) {
								$raw_size = $variation_product->get_attribute( $config['size_attr'] );
								if ( is_string( $raw_size ) && '' !== $raw_size ) {
									$size_val = sanitize_title( $raw_size );
								}
							}
						}
					}

					// Size-only products: stable JS key (wp_localize drops empty string keys).
					$color_bucket = '' !== $color_val ? $color_val : CPBPWC_BATCH_DEFAULT_COLOR_KEY;
					if ( ! isset( $config['variations'][ $color_bucket ] ) ) {
						$config['variations'][ $color_bucket ] = array();
					}
					$in_stock = true;
					$max_qty  = null;
					if ( array_key_exists( 'is_in_stock', $variation ) ) {
						$in_stock = (bool) $variation['is_in_stock'];
					}
					if ( isset( $variation['max_qty'] ) && '' !== $variation['max_qty'] && null !== $variation['max_qty'] ) {
						$max_qty = max( 0, (int) $variation['max_qty'] );
					}
					$variation_product = isset( $variation_product ) && $variation_product && (int) $variation_product->get_id() === $vid
						? $variation_product
						: wc_get_product( $vid );
					if ( $variation_product && is_a( $variation_product, 'WC_Product_Variation' ) ) {
						$in_stock = $variation_product->is_in_stock();
						if ( $variation_product->managing_stock() ) {
							$max_qty = max( 0, (int) $variation_product->get_stock_quantity() );
						}
						if ( ! $in_stock ) {
							$max_qty = 0;
						}
					}
					$config['variations'][ $color_bucket ][ $size_val ] = array(
						'variation_id' => $vid,
						'price'        => $price,
						'in_stock'     => $in_stock,
						'max_qty'      => $max_qty,
					);
				}
			}
		}

		// Ensure color_terms lists every color bucket used in the variation map.
		if ( $config['color_attr'] && ! empty( $config['variations'] ) ) {
			$color_labels = array();
			foreach ( $config['color_terms'] as $term ) {
				if ( ! empty( $term['slug'] ) ) {
					$color_labels[ $term['slug'] ] = isset( $term['label'] ) ? $term['label'] : $term['slug'];
				}
			}
			foreach ( array_keys( $config['variations'] ) as $color_slug ) {
				$color_slug = (string) $color_slug;
				if ( '' === $color_slug || CPBPWC_BATCH_DEFAULT_COLOR_KEY === $color_slug ) {
					continue;
				}
				if ( ! isset( $color_labels[ $color_slug ] ) ) {
					$color_labels[ $color_slug ] = strtoupper( $color_slug );
				}
			}
			if ( ! empty( $color_labels ) ) {
				$config['color_terms'] = array();
				foreach ( $color_labels as $slug => $label ) {
					$config['color_terms'][] = array(
						'slug'  => $slug,
						'label' => $label,
						'hex'   => cpbpwc_resolve_color_term_hex( $config['color_attr'], $slug, $label ),
					);
				}
			}
		}

		// Align size grid slugs with keys used in the variation map (avoids qty/subtotal mismatches).
		if ( $config['has_sizes'] && ! empty( $config['variations'] ) ) {
			$slug_labels = array();
			foreach ( $config['size_terms'] as $term ) {
				if ( ! empty( $term['slug'] ) ) {
					$slug_labels[ $term['slug'] ] = isset( $term['label'] ) ? $term['label'] : $term['slug'];
				}
			}
			foreach ( $config['variations'] as $size_row ) {
				if ( ! is_array( $size_row ) ) {
					continue;
				}
				foreach ( array_keys( $size_row ) as $size_slug ) {
					$size_slug = (string) $size_slug;
					if ( '' === $size_slug ) {
						continue;
					}
					if ( ! isset( $slug_labels[ $size_slug ] ) ) {
						$slug_labels[ $size_slug ] = strtoupper( $size_slug );
					}
				}
			}
			if ( ! empty( $slug_labels ) ) {
				$config['size_terms'] = array();
				foreach ( $slug_labels as $slug => $label ) {
					$config['size_terms'][] = array(
						'slug'  => $slug,
						'label' => $label,
					);
				}
			}
		}

		return $config;
	}
endif;
