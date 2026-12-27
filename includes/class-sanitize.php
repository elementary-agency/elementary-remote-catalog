<?php
/**
 * Central defaults, validation, and sanitization helpers.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_Sanitize
 */
class Elementary_RC_Sanitize {

	/**
	 * Post meta key for catalog configuration.
	 */
	const META_SETTINGS = '_elementary_rc_settings';

	/**
	 * Returns default configuration values for a catalog.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			// 1. Source & Query Filters.
			'store_url'                   => '',
			'categories'                  => '',
			'limit'                       => 12,
			'orderby'                     => 'date_desc',
			'in_stock_only'               => false,

			// 2. Sync & Cache Rules.
			'sync_interval'               => '4h',
			'preserve_on_empty'           => true,
			'purge_cache_on_change'       => true,

			// 3. Card Media.
			'image_ratio'                 => '4:5',
			'image_fit'                   => 'cover',
			'image_radius'                => 8,
			'image_shadow'                => false,
			'hover_zoom'                  => true,
			'hover_zoom_scale'            => 1.05,
			'hover_zoom_duration'         => 350,

			// 4. Card Title.
			'show_title'                  => true,
			'title_tag'                   => 'h3',
			'title_align'                 => 'left',
			'title_size'                  => 18,
			'title_weight'                => '600',
			'title_color'                 => '#111827',
			'title_hover_color'           => '#2563eb',
			'title_margin_top'            => 14,
			'title_margin_bottom'         => 8,

			// 5. Card Excerpt.
			'show_excerpt'                => true,
			'excerpt_words'               => 18,
			'excerpt_line_clamp'          => 0,
			'excerpt_align'               => 'left',
			'excerpt_size'                => 14,
			'excerpt_line_height'         => 1.55,
			'excerpt_color'               => '#4b5563',
			'excerpt_margin_bottom'       => 12,

			// 6. Read More & Link Behavior.
			'readmore_mode'               => 'inline',
			'readmore_text'               => __( 'Read More', 'elementary-remote-catalog' ),
			'open_new_tab'                => true,
			'readmore_inline_weight'      => '600',
			'readmore_inline_color'       => '#111827',
			'readmore_inline_hover_color' => '#2563eb',
			'readmore_inline_underline'   => 'hover',
			'readmore_btn_align'          => 'left',
			'readmore_btn_size'           => 14,
			'readmore_btn_weight'         => '600',
			'readmore_btn_pad_y'          => 9,
			'readmore_btn_pad_x'          => 18,
			'readmore_btn_border_width'   => 1,
			'readmore_btn_radius'         => 6,
			'readmore_btn_color'          => '#ffffff',
			'readmore_btn_bg'             => '#111827',
			'readmore_btn_border_color'   => '#111827',
			'readmore_btn_hover_color'    => '#ffffff',
			'readmore_btn_hover_bg'       => '#2563eb',
			'readmore_btn_hover_border'   => '#2563eb',

			// 7. Responsive Carousel (D / T / M).
			'slides_desktop'              => 3,
			'slides_tablet'               => 2,
			'slides_mobile'               => 1,
			'group_desktop'               => 1,
			'group_tablet'                => 1,
			'group_mobile'                => 1,
			'gap_desktop'                 => 24,
			'gap_tablet'                  => 16,
			'gap_mobile'                  => 12,
			'arrows_desktop'              => true,
			'arrows_tablet'               => true,
			'arrows_mobile'               => false,
			'arrows_position'             => 'inside',
			'dots_desktop'                => true,
			'dots_tablet'                 => true,
			'dots_mobile'                 => true,
			'loop'                        => true,
			'autoplay'                    => false,
			'autoplay_delay'              => 4000,
			'speed'                       => 500,
			'pause_on_hover'              => true,

			// 8. Visual Styling (Card, Arrows, Dots).
			'card_bg'                     => '#ffffff',
			'card_border_color'           => '#e5e7eb',
			'card_border_hover_color'     => '#d1d5db',
			'card_border_width'           => 1,
			'card_radius'                 => 12,
			'card_padding'                => 14,

			'arrow_btn_size_desktop'      => 40,
			'arrow_btn_size_tablet'       => 36,
			'arrow_btn_size_mobile'       => 32,
			'arrow_icon_size_desktop'     => 18,
			'arrow_icon_size_tablet'      => 16,
			'arrow_icon_size_mobile'      => 14,
			'arrow_stroke_width'          => 2.0,
			'arrow_offset'                => 12,
			'arrow_radius'                => 40,
			'arrow_border_width'          => 1,
			'arrow_color'                 => '#111827',
			'arrow_bg'                    => 'rgba(255, 255, 255, 0.92)',
			'arrow_border_color'          => '#e5e7eb',
			'arrow_hover_color'           => '#ffffff',
			'arrow_hover_bg'              => '#111827',
			'arrow_hover_border_color'    => '#111827',

			'dot_size'                    => 8,
			'dot_gap'                     => 8,
			'dot_margin_top'              => 20,
			'dot_color'                   => '#cbd5e1',
			'dot_active_color'            => '#111827',
		);
	}

	/**
	 * Allowed enum maps for select controls.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function get_enums() {
		return array(
			'orderby'                   => array( 'date_desc', 'title_asc', 'menu_order_asc', 'rand' ),
			'sync_interval'             => array( '4h', '6h', '12h', '24h', 'manual' ),
			'image_ratio'               => array( 'original', '2:3', '3:4', '4:5', '1:1', '4:3', '3:2', '16:9' ),
			'image_fit'                 => array( 'cover', 'contain' ),
			'title_tag'                 => array( 'h2', 'h3', 'h4', 'div' ),
			'align'                     => array( 'left', 'center', 'right' ),
			'btn_align'                 => array( 'left', 'center', 'right', 'stretch' ),
			'font_weight'               => array( '400', '500', '600', '700', '800' ),
			'readmore_mode'             => array( 'none', 'inline', 'button' ),
			'readmore_inline_underline' => array( 'none', 'always', 'hover' ),
			'arrows_position'           => array( 'inside', 'outside' ),
		);
	}

	/**
	 * Retrieves merged settings for a catalog post.
	 *
	 * @param int $post_id Catalog post ID.
	 * @return array<string, mixed>
	 */
	public static function get_settings( $post_id ) {
		$defaults = self::get_defaults();
		$saved    = get_post_meta( absint( $post_id ), self::META_SETTINGS, true );

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Sanitizes a raw settings array against strict constraints.
	 *
	 * @param array<string, mixed> $input     Raw input array.
	 * @param bool                 $from_form Whether input comes from an HTML form where unchecked boxes are absent.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input, $from_form = true ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::get_defaults();
		$enums    = self::get_enums();
		$clean    = array();

		$get_bool = static function ( $key ) use ( $input, $defaults, $from_form ) {
			if ( $from_form ) {
				return ! empty( $input[ $key ] );
			}
			return array_key_exists( $key, $input ) ? rest_sanitize_boolean( $input[ $key ] ) : (bool) $defaults[ $key ];
		};

		// 1. Source & Query Filters.
		$clean['store_url']     = self::sanitize_store_url( isset( $input['store_url'] ) ? $input['store_url'] : '' );
		$clean['categories']    = self::sanitize_categories( isset( $input['categories'] ) ? $input['categories'] : '' );
		$clean['limit']         = self::clamp_int( isset( $input['limit'] ) ? $input['limit'] : null, 1, 50, $defaults['limit'] );
		$clean['orderby']       = self::sanitize_enum( isset( $input['orderby'] ) ? $input['orderby'] : null, $enums['orderby'], $defaults['orderby'] );
		$clean['in_stock_only'] = $get_bool( 'in_stock_only' );

		// 2. Sync & Cache Rules.
		$clean['sync_interval']         = self::sanitize_enum( isset( $input['sync_interval'] ) ? $input['sync_interval'] : null, $enums['sync_interval'], $defaults['sync_interval'] );
		$clean['preserve_on_empty']     = $get_bool( 'preserve_on_empty' );
		$clean['purge_cache_on_change'] = $get_bool( 'purge_cache_on_change' );

		// 3. Card Media.
		$clean['image_ratio']         = self::sanitize_enum( isset( $input['image_ratio'] ) ? $input['image_ratio'] : null, $enums['image_ratio'], $defaults['image_ratio'] );
		$clean['image_fit']           = self::sanitize_enum( isset( $input['image_fit'] ) ? $input['image_fit'] : null, $enums['image_fit'], $defaults['image_fit'] );
		$clean['image_radius']        = self::clamp_int( isset( $input['image_radius'] ) ? $input['image_radius'] : null, 0, 60, $defaults['image_radius'] );
		$clean['image_shadow']        = $get_bool( 'image_shadow' );
		$clean['hover_zoom']          = $get_bool( 'hover_zoom' );
		$clean['hover_zoom_scale']    = self::clamp_float( isset( $input['hover_zoom_scale'] ) ? $input['hover_zoom_scale'] : null, 1.0, 1.3, 2, $defaults['hover_zoom_scale'] );
		$clean['hover_zoom_duration'] = self::clamp_int( isset( $input['hover_zoom_duration'] ) ? $input['hover_zoom_duration'] : null, 100, 2000, $defaults['hover_zoom_duration'] );

		// 4. Card Title.
		$clean['show_title']          = $get_bool( 'show_title' );
		$clean['title_tag']           = self::sanitize_enum( isset( $input['title_tag'] ) ? $input['title_tag'] : null, $enums['title_tag'], $defaults['title_tag'] );
		$clean['title_align']         = self::sanitize_enum( isset( $input['title_align'] ) ? $input['title_align'] : null, $enums['align'], $defaults['title_align'] );
		$clean['title_size']          = self::clamp_int( isset( $input['title_size'] ) ? $input['title_size'] : null, 11, 48, $defaults['title_size'] );
		$clean['title_weight']        = self::sanitize_enum( isset( $input['title_weight'] ) ? $input['title_weight'] : null, $enums['font_weight'], $defaults['title_weight'] );
		$clean['title_color']         = self::sanitize_color( isset( $input['title_color'] ) ? $input['title_color'] : null, $defaults['title_color'] );
		$clean['title_hover_color']   = self::sanitize_color( isset( $input['title_hover_color'] ) ? $input['title_hover_color'] : null, $defaults['title_hover_color'] );
		$clean['title_margin_top']    = self::clamp_int( isset( $input['title_margin_top'] ) ? $input['title_margin_top'] : null, 0, 60, $defaults['title_margin_top'] );
		$clean['title_margin_bottom'] = self::clamp_int( isset( $input['title_margin_bottom'] ) ? $input['title_margin_bottom'] : null, 0, 60, $defaults['title_margin_bottom'] );

		// 5. Card Excerpt.
		$clean['show_excerpt']          = $get_bool( 'show_excerpt' );
		$clean['excerpt_words']         = self::clamp_int( isset( $input['excerpt_words'] ) ? $input['excerpt_words'] : null, 1, 120, $defaults['excerpt_words'] );
		$clean['excerpt_line_clamp']    = self::clamp_int( isset( $input['excerpt_line_clamp'] ) ? $input['excerpt_line_clamp'] : null, 0, 10, $defaults['excerpt_line_clamp'] );
		$clean['excerpt_align']         = self::sanitize_enum( isset( $input['excerpt_align'] ) ? $input['excerpt_align'] : null, $enums['align'], $defaults['excerpt_align'] );
		$clean['excerpt_size']          = self::clamp_int( isset( $input['excerpt_size'] ) ? $input['excerpt_size'] : null, 10, 32, $defaults['excerpt_size'] );
		$clean['excerpt_line_height']   = self::clamp_float( isset( $input['excerpt_line_height'] ) ? $input['excerpt_line_height'] : null, 1.0, 2.5, 2, $defaults['excerpt_line_height'] );
		$clean['excerpt_color']         = self::sanitize_color( isset( $input['excerpt_color'] ) ? $input['excerpt_color'] : null, $defaults['excerpt_color'] );
		$clean['excerpt_margin_bottom'] = self::clamp_int( isset( $input['excerpt_margin_bottom'] ) ? $input['excerpt_margin_bottom'] : null, 0, 60, $defaults['excerpt_margin_bottom'] );

		// 6. Read More & Link Behavior.
		$clean['readmore_mode'] = self::sanitize_enum( isset( $input['readmore_mode'] ) ? $input['readmore_mode'] : null, $enums['readmore_mode'], $defaults['readmore_mode'] );
		$readmore_text          = isset( $input['readmore_text'] ) ? sanitize_text_field( (string) $input['readmore_text'] ) : '';
		$clean['readmore_text'] = '' !== $readmore_text ? $readmore_text : $defaults['readmore_text'];
		$clean['open_new_tab']  = $get_bool( 'open_new_tab' );

		$clean['readmore_inline_weight']      = self::sanitize_enum( isset( $input['readmore_inline_weight'] ) ? $input['readmore_inline_weight'] : null, $enums['font_weight'], $defaults['readmore_inline_weight'] );
		$clean['readmore_inline_color']       = self::sanitize_color( isset( $input['readmore_inline_color'] ) ? $input['readmore_inline_color'] : null, $defaults['readmore_inline_color'] );
		$clean['readmore_inline_hover_color'] = self::sanitize_color( isset( $input['readmore_inline_hover_color'] ) ? $input['readmore_inline_hover_color'] : null, $defaults['readmore_inline_hover_color'] );
		$clean['readmore_inline_underline']   = self::sanitize_enum( isset( $input['readmore_inline_underline'] ) ? $input['readmore_inline_underline'] : null, $enums['readmore_inline_underline'], $defaults['readmore_inline_underline'] );

		$clean['readmore_btn_align']        = self::sanitize_enum( isset( $input['readmore_btn_align'] ) ? $input['readmore_btn_align'] : null, $enums['btn_align'], $defaults['readmore_btn_align'] );
		$clean['readmore_btn_size']         = self::clamp_int( isset( $input['readmore_btn_size'] ) ? $input['readmore_btn_size'] : null, 10, 28, $defaults['readmore_btn_size'] );
		$clean['readmore_btn_weight']       = self::sanitize_enum( isset( $input['readmore_btn_weight'] ) ? $input['readmore_btn_weight'] : null, $enums['font_weight'], $defaults['readmore_btn_weight'] );
		$clean['readmore_btn_pad_y']        = self::clamp_int( isset( $input['readmore_btn_pad_y'] ) ? $input['readmore_btn_pad_y'] : null, 0, 40, $defaults['readmore_btn_pad_y'] );
		$clean['readmore_btn_pad_x']        = self::clamp_int( isset( $input['readmore_btn_pad_x'] ) ? $input['readmore_btn_pad_x'] : null, 0, 60, $defaults['readmore_btn_pad_x'] );
		$clean['readmore_btn_border_width'] = self::clamp_int( isset( $input['readmore_btn_border_width'] ) ? $input['readmore_btn_border_width'] : null, 0, 10, $defaults['readmore_btn_border_width'] );
		$clean['readmore_btn_radius']       = self::clamp_int( isset( $input['readmore_btn_radius'] ) ? $input['readmore_btn_radius'] : null, 0, 60, $defaults['readmore_btn_radius'] );
		$clean['readmore_btn_color']        = self::sanitize_color( isset( $input['readmore_btn_color'] ) ? $input['readmore_btn_color'] : null, $defaults['readmore_btn_color'] );
		$clean['readmore_btn_bg']           = self::sanitize_color( isset( $input['readmore_btn_bg'] ) ? $input['readmore_btn_bg'] : null, $defaults['readmore_btn_bg'] );
		$clean['readmore_btn_border_color'] = self::sanitize_color( isset( $input['readmore_btn_border_color'] ) ? $input['readmore_btn_border_color'] : null, $defaults['readmore_btn_border_color'] );
		$clean['readmore_btn_hover_color']  = self::sanitize_color( isset( $input['readmore_btn_hover_color'] ) ? $input['readmore_btn_hover_color'] : null, $defaults['readmore_btn_hover_color'] );
		$clean['readmore_btn_hover_bg']     = self::sanitize_color( isset( $input['readmore_btn_hover_bg'] ) ? $input['readmore_btn_hover_bg'] : null, $defaults['readmore_btn_hover_bg'] );
		$clean['readmore_btn_hover_border'] = self::sanitize_color( isset( $input['readmore_btn_hover_border'] ) ? $input['readmore_btn_hover_border'] : null, $defaults['readmore_btn_hover_border'] );

		// 7. Responsive Carousel (D / T / M).
		$clean['slides_desktop']  = self::clamp_int( isset( $input['slides_desktop'] ) ? $input['slides_desktop'] : null, 1, 8, $defaults['slides_desktop'] );
		$clean['slides_tablet']   = self::clamp_int( isset( $input['slides_tablet'] ) ? $input['slides_tablet'] : null, 1, 6, $defaults['slides_tablet'] );
		$clean['slides_mobile']   = self::clamp_int( isset( $input['slides_mobile'] ) ? $input['slides_mobile'] : null, 1, 4, $defaults['slides_mobile'] );
		$clean['group_desktop']   = self::clamp_int( isset( $input['group_desktop'] ) ? $input['group_desktop'] : null, 1, 8, $defaults['group_desktop'] );
		$clean['group_tablet']    = self::clamp_int( isset( $input['group_tablet'] ) ? $input['group_tablet'] : null, 1, 6, $defaults['group_tablet'] );
		$clean['group_mobile']    = self::clamp_int( isset( $input['group_mobile'] ) ? $input['group_mobile'] : null, 1, 4, $defaults['group_mobile'] );
		$clean['gap_desktop']     = self::clamp_int( isset( $input['gap_desktop'] ) ? $input['gap_desktop'] : null, 0, 80, $defaults['gap_desktop'] );
		$clean['gap_tablet']      = self::clamp_int( isset( $input['gap_tablet'] ) ? $input['gap_tablet'] : null, 0, 60, $defaults['gap_tablet'] );
		$clean['gap_mobile']      = self::clamp_int( isset( $input['gap_mobile'] ) ? $input['gap_mobile'] : null, 0, 40, $defaults['gap_mobile'] );
		$clean['arrows_desktop']  = $get_bool( 'arrows_desktop' );
		$clean['arrows_tablet']   = $get_bool( 'arrows_tablet' );
		$clean['arrows_mobile']   = $get_bool( 'arrows_mobile' );
		$clean['arrows_position'] = self::sanitize_enum( isset( $input['arrows_position'] ) ? $input['arrows_position'] : null, $enums['arrows_position'], $defaults['arrows_position'] );
		$clean['dots_desktop']    = $get_bool( 'dots_desktop' );
		$clean['dots_tablet']     = $get_bool( 'dots_tablet' );
		$clean['dots_mobile']     = $get_bool( 'dots_mobile' );
		$clean['loop']            = $get_bool( 'loop' );
		$clean['autoplay']        = $get_bool( 'autoplay' );
		$clean['autoplay_delay']  = self::clamp_int( isset( $input['autoplay_delay'] ) ? $input['autoplay_delay'] : null, 1000, 20000, $defaults['autoplay_delay'] );
		$clean['speed']           = self::clamp_int( isset( $input['speed'] ) ? $input['speed'] : null, 100, 3000, $defaults['speed'] );
		$clean['pause_on_hover']  = $get_bool( 'pause_on_hover' );

		// 8. Visual Styling (Card, Arrows, Dots).
		$clean['card_bg']                 = self::sanitize_color( isset( $input['card_bg'] ) ? $input['card_bg'] : null, $defaults['card_bg'] );
		$clean['card_border_color']       = self::sanitize_color( isset( $input['card_border_color'] ) ? $input['card_border_color'] : null, $defaults['card_border_color'] );
		$clean['card_border_hover_color'] = self::sanitize_color( isset( $input['card_border_hover_color'] ) ? $input['card_border_hover_color'] : null, $defaults['card_border_hover_color'] );
		$clean['card_border_width']       = self::clamp_int( isset( $input['card_border_width'] ) ? $input['card_border_width'] : null, 0, 10, $defaults['card_border_width'] );
		$clean['card_radius']             = self::clamp_int( isset( $input['card_radius'] ) ? $input['card_radius'] : null, 0, 60, $defaults['card_radius'] );
		$clean['card_padding']            = self::clamp_int( isset( $input['card_padding'] ) ? $input['card_padding'] : null, 0, 60, $defaults['card_padding'] );

		$clean['arrow_btn_size_desktop']   = self::clamp_int( isset( $input['arrow_btn_size_desktop'] ) ? $input['arrow_btn_size_desktop'] : null, 24, 80, $defaults['arrow_btn_size_desktop'] );
		$clean['arrow_btn_size_tablet']    = self::clamp_int( isset( $input['arrow_btn_size_tablet'] ) ? $input['arrow_btn_size_tablet'] : null, 24, 80, $defaults['arrow_btn_size_tablet'] );
		$clean['arrow_btn_size_mobile']    = self::clamp_int( isset( $input['arrow_btn_size_mobile'] ) ? $input['arrow_btn_size_mobile'] : null, 20, 64, $defaults['arrow_btn_size_mobile'] );
		$clean['arrow_icon_size_desktop']  = self::clamp_int( isset( $input['arrow_icon_size_desktop'] ) ? $input['arrow_icon_size_desktop'] : null, 10, 48, $defaults['arrow_icon_size_desktop'] );
		$clean['arrow_icon_size_tablet']   = self::clamp_int( isset( $input['arrow_icon_size_tablet'] ) ? $input['arrow_icon_size_tablet'] : null, 10, 48, $defaults['arrow_icon_size_tablet'] );
		$clean['arrow_icon_size_mobile']   = self::clamp_int( isset( $input['arrow_icon_size_mobile'] ) ? $input['arrow_icon_size_mobile'] : null, 10, 40, $defaults['arrow_icon_size_mobile'] );
		$clean['arrow_stroke_width']       = self::clamp_float( isset( $input['arrow_stroke_width'] ) ? $input['arrow_stroke_width'] : null, 1.0, 4.0, 1, $defaults['arrow_stroke_width'] );
		$clean['arrow_offset']             = self::clamp_int( isset( $input['arrow_offset'] ) ? $input['arrow_offset'] : null, 0, 80, $defaults['arrow_offset'] );
		$clean['arrow_radius']             = self::clamp_int( isset( $input['arrow_radius'] ) ? $input['arrow_radius'] : null, 0, 60, $defaults['arrow_radius'] );
		$clean['arrow_border_width']       = self::clamp_int( isset( $input['arrow_border_width'] ) ? $input['arrow_border_width'] : null, 0, 6, $defaults['arrow_border_width'] );
		$clean['arrow_color']              = self::sanitize_color( isset( $input['arrow_color'] ) ? $input['arrow_color'] : null, $defaults['arrow_color'] );
		$clean['arrow_bg']                 = self::sanitize_color( isset( $input['arrow_bg'] ) ? $input['arrow_bg'] : null, $defaults['arrow_bg'] );
		$clean['arrow_border_color']       = self::sanitize_color( isset( $input['arrow_border_color'] ) ? $input['arrow_border_color'] : null, $defaults['arrow_border_color'] );
		$clean['arrow_hover_color']        = self::sanitize_color( isset( $input['arrow_hover_color'] ) ? $input['arrow_hover_color'] : null, $defaults['arrow_hover_color'] );
		$clean['arrow_hover_bg']           = self::sanitize_color( isset( $input['arrow_hover_bg'] ) ? $input['arrow_hover_bg'] : null, $defaults['arrow_hover_bg'] );
		$clean['arrow_hover_border_color'] = self::sanitize_color( isset( $input['arrow_hover_border_color'] ) ? $input['arrow_hover_border_color'] : null, $defaults['arrow_hover_border_color'] );

		$clean['dot_size']         = self::clamp_int( isset( $input['dot_size'] ) ? $input['dot_size'] : null, 4, 24, $defaults['dot_size'] );
		$clean['dot_gap']          = self::clamp_int( isset( $input['dot_gap'] ) ? $input['dot_gap'] : null, 2, 30, $defaults['dot_gap'] );
		$clean['dot_margin_top']   = self::clamp_int( isset( $input['dot_margin_top'] ) ? $input['dot_margin_top'] : null, 0, 80, $defaults['dot_margin_top'] );
		$clean['dot_color']        = self::sanitize_color( isset( $input['dot_color'] ) ? $input['dot_color'] : null, $defaults['dot_color'] );
		$clean['dot_active_color'] = self::sanitize_color( isset( $input['dot_active_color'] ) ? $input['dot_active_color'] : null, $defaults['dot_active_color'] );

		return $clean;
	}

	/**
	 * Validates and normalizes the target store base URL.
	 *
	 * @param mixed $url Raw store URL.
	 * @return string
	 */
	public static function sanitize_store_url( $url ) {
		if ( ! is_scalar( $url ) ) {
			return '';
		}

		$raw = trim( (string) $url );
		if ( '' === $raw ) {
			return '';
		}

		// Strip accidental /wp-json/... suffix if pasted directly.
		$wp_json_pos = strpos( $raw, '/wp-json' );
		if ( false !== $wp_json_pos ) {
			$raw = substr( $raw, 0, $wp_json_pos );
		}

		$clean = esc_url_raw( $raw, array( 'http', 'https' ) );
		if ( '' === $clean ) {
			return '';
		}

		$parsed = wp_parse_url( $clean );
		if ( empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return '';
		}

		if ( ! in_array( strtolower( $parsed['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}

		return untrailingslashit( $clean );
	}

	/**
	 * Sanitizes a comma-separated list of category IDs or slugs.
	 *
	 * @param mixed $raw Raw category filter string.
	 * @return string
	 */
	public static function sanitize_categories( $raw ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$parts  = explode( ',', (string) $raw );
		$tokens = array();

		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}

			if ( ctype_digit( $part ) ) {
				$id = absint( $part );
				if ( $id > 0 ) {
					$tokens[] = (string) $id;
				}
			} else {
				$slug = sanitize_title( $part );
				if ( '' !== $slug ) {
					$tokens[] = $slug;
				}
			}
		}

		$tokens = array_values( array_unique( $tokens ) );

		return implode( ', ', $tokens );
	}

	/**
	 * Validates a CSS color token (#hex, rgb/rgba, hsl/hsla, transparent, WP preset var).
	 *
	 * @param mixed  $value    Raw color string.
	 * @param string $fallback Fallback safe color.
	 * @return string
	 */
	public static function sanitize_color( $value, $fallback ) {
		if ( ! is_scalar( $value ) ) {
			return $fallback;
		}

		$color = trim( (string) $value );
		if ( '' === $color ) {
			return $fallback;
		}

		if ( 'transparent' === strtolower( $color ) ) {
			return 'transparent';
		}

		// Hex (#rgb, #rgba, #rrggbb, #rrggbbaa).
		if ( preg_match( '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color ) ) {
			return strtolower( $color );
		}

		// rgb() or rgba().
		if ( preg_match( '/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/i', $color ) ) {
			return $color;
		}

		// hsl() or hsla().
		if ( preg_match( '/^hsla?\(\s*\d{1,3}(?:deg)?\s*,\s*\d{1,3}%\s*,\s*\d{1,3}%(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/i', $color ) ) {
			return $color;
		}

		// WordPress FSE preset variable.
		if ( preg_match( '/^var\(--wp--preset--[a-z0-9-]+\)$/i', $color ) ) {
			return $color;
		}

		return $fallback;
	}

	/**
	 * Clamps an integer within inclusive bounds.
	 *
	 * @param mixed $value    Raw numeric input.
	 * @param int   $min      Minimum allowed integer.
	 * @param int   $max      Maximum allowed integer.
	 * @param int   $fallback Fallback integer.
	 * @return int
	 */
	public static function clamp_int( $value, $min, $max, $fallback ) {
		if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
			return (int) $fallback;
		}

		$num = (int) $value;
		if ( $num < $min ) {
			return (int) $min;
		}
		if ( $num > $max ) {
			return (int) $max;
		}

		return $num;
	}

	/**
	 * Clamps a float within inclusive bounds.
	 *
	 * @param mixed $value    Raw float input.
	 * @param float $min      Minimum allowed value.
	 * @param float $max      Maximum allowed value.
	 * @param int   $decimals Decimal precision.
	 * @param float $fallback Fallback float.
	 * @return float
	 */
	public static function clamp_float( $value, $min, $max, $decimals, $fallback ) {
		if ( null === $value || '' === $value ) {
			return (float) $fallback;
		}

		$normalized = is_string( $value ) ? str_replace( ',', '.', trim( $value ) ) : $value;
		if ( ! is_numeric( $normalized ) ) {
			return (float) $fallback;
		}

		$num = round( (float) $normalized, $decimals );
		if ( $num < $min ) {
			return (float) $min;
		}
		if ( $num > $max ) {
			return (float) $max;
		}

		return $num;
	}

	/**
	 * Formats a float using a locale-independent dot separator for CSS output.
	 *
	 * @param float $value    Numeric value.
	 * @param int   $decimals Decimal places.
	 * @return string
	 */
	public static function format_float( $value, $decimals = 2 ) {
		return number_format( (float) $value, absint( $decimals ), '.', '' );
	}

	/**
	 * Validates a value against an allowed whitelist.
	 *
	 * @param mixed              $value    Raw value.
	 * @param array<int, string> $allowed  Allowed strings.
	 * @param string             $fallback Fallback string.
	 * @return string
	 */
	public static function sanitize_enum( $value, $allowed, $fallback ) {
		if ( ! is_scalar( $value ) ) {
			return $fallback;
		}

		$str = (string) $value;
		return in_array( $str, $allowed, true ) ? $str : $fallback;
	}
}