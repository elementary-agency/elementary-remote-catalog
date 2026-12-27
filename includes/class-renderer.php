<?php
/**
 * Shared frontend renderer for `[elementary_remote_catalog]` shortcode and `elementary-remote-catalog/carousel` block.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_Renderer
 */
class Elementary_RC_Renderer {

	/**
	 * Monotonic instance counter for unique DOM IDs when multiple catalogs render on one page.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Hooks shortcode registration and conditional asset pre-detection.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'elementary_remote_catalog', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_pre_enqueue_assets' ), 20 );
	}

	/**
	 * Registers local Swiper (MIT) and Elementary Remote Catalog frontend handles without enqueueing them.
	 *
	 * @return void
	 */
	public static function register_assets() {
		if ( ! wp_style_is( 'elementary-rc-swiper', 'registered' ) ) {
			wp_register_style(
				'elementary-rc-swiper',
				ELEMENTARY_RC_URL . 'assets/vendor/swiper/swiper-bundle.min.css',
				array(),
				ELEMENTARY_RC_VERSION
			);
		}

		if ( ! wp_style_is( 'elementary-rc-frontend', 'registered' ) ) {
			wp_register_style(
				'elementary-rc-frontend',
				ELEMENTARY_RC_URL . 'assets/css/frontend.css',
				array( 'elementary-rc-swiper' ),
				ELEMENTARY_RC_VERSION
			);
		}

		if ( ! wp_script_is( 'elementary-rc-swiper', 'registered' ) ) {
			wp_register_script(
				'elementary-rc-swiper',
				ELEMENTARY_RC_URL . 'assets/vendor/swiper/swiper-bundle.min.js',
				array(),
				ELEMENTARY_RC_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( ! wp_script_is( 'elementary-rc-frontend', 'registered' ) ) {
			wp_register_script(
				'elementary-rc-frontend',
				ELEMENTARY_RC_URL . 'assets/js/frontend.js',
				array( 'elementary-rc-swiper' ),
				ELEMENTARY_RC_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Pre-enqueues frontend CSS/JS in document head when a singular post contains the shortcode or block,
	 * or when Elementor's preview iframe is active.
	 *
	 * @return void
	 */
	public static function maybe_pre_enqueue_assets() {
		if (
			class_exists( '\Elementor\Plugin' ) &&
			isset( \Elementor\Plugin::$instance->preview ) &&
			is_object( \Elementor\Plugin::$instance->preview ) &&
			method_exists( \Elementor\Plugin::$instance->preview, 'is_preview_mode' ) &&
			\Elementor\Plugin::$instance->preview->is_preview_mode()
		) {
			self::enqueue_assets();
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) || empty( $post->post_content ) ) {
			return;
		}

		if ( has_shortcode( $post->post_content, 'elementary_remote_catalog' ) || has_block( 'elementary-remote-catalog/carousel', $post ) ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Enqueues registered frontend styles and scripts on demand.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		if ( ! did_action( 'wp_enqueue_scripts' ) && ! did_action( 'admin_enqueue_scripts' ) ) {
			return;
		}

		self::register_assets();
		wp_enqueue_style( 'elementary-rc-frontend' );
		wp_enqueue_script( 'elementary-rc-frontend' );
	}

	/**
	 * Shortcode callback for `[elementary_remote_catalog id="123"]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$parsed     = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'elementary_remote_catalog'
		);
		$catalog_id = absint( $parsed['id'] );

		return self::render( $catalog_id );
	}

	/**
	 * Shared HTML renderer for a catalog carousel.
	 *
	 * @param int $catalog_id Catalog CPT post ID.
	 * @return string
	 */
	public static function render( $catalog_id ) {
		$catalog_id = absint( $catalog_id );
		if ( $catalog_id <= 0 ) {
			return self::render_editor_notice(
				0,
				__( 'Elementary Remote Catalog: No valid catalog selected.', 'elementary-remote-catalog' )
			);
		}

		$post = get_post( $catalog_id );
		if ( ! $post || Elementary_RC_CPT::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return self::render_editor_notice(
				0,
				__( 'Elementary Remote Catalog: The specified catalog could not be found or is in Trash.', 'elementary-remote-catalog' )
			);
		}

		$can_edit = current_user_can( 'edit_post', $catalog_id );

		// Non-published catalogs are visible only to editors previewing their layout.
		if ( 'publish' !== $post->post_status && ! $can_edit ) {
			return '';
		}

		$items = Elementary_RC_Sync::get_items( $catalog_id );
		if ( empty( $items ) ) {
			if ( ! $can_edit ) {
				return '';
			}

			return self::render_editor_notice(
				$catalog_id,
				__( 'Elementary Remote Catalog: No cached products found in this catalog yet. Verify the Target Store Base URL and click "Sync Now".', 'elementary-remote-catalog' )
			);
		}

		$s = Elementary_RC_Sanitize::get_settings( $catalog_id );

		// Apply catalog limit and optional cache-friendly local shuffle (`rand`).
		$limit = Elementary_RC_Sanitize::clamp_int( $s['limit'], 1, 50, 12 );
		$items = array_slice( $items, 0, $limit );

		if ( 'rand' === $s['orderby'] && count( $items ) > 1 ) {
			shuffle( $items );
		}

		self::enqueue_assets();

		++self::$instance_counter;
		$instance_id = sprintf( 'elementary-rc-%d-%d', $catalog_id, self::$instance_counter );

		$root_classes = self::build_root_classes( $s );
		$inline_style = self::build_scoped_css_vars( $s );
		$js_config    = self::build_js_config( $s, count( $items ) );

		$has_any_arrows = ! empty( $s['arrows_desktop'] ) || ! empty( $s['arrows_tablet'] ) || ! empty( $s['arrows_mobile'] );
		$has_any_dots   = ! empty( $s['dots_desktop'] ) || ! empty( $s['dots_tablet'] ) || ! empty( $s['dots_mobile'] );
		$open_new_tab   = ! empty( $s['open_new_tab'] );
		$title_tag      = in_array( $s['title_tag'], array( 'h2', 'h3', 'h4', 'div' ), true ) ? $s['title_tag'] : 'h3';

		ob_start();
		?>
		<div
			id="<?php echo esc_attr( $instance_id ); ?>"
			class="<?php echo esc_attr( implode( ' ', $root_classes ) ); ?>"
			style="<?php echo esc_attr( $inline_style ); ?>"
			data-erc-catalog-id="<?php echo esc_attr( (string) $catalog_id ); ?>"
			data-erc-config="<?php echo esc_attr( (string) wp_json_encode( $js_config ) ); ?>"
		>
			<div class="erc-stage">
				<div class="swiper erc-swiper">
					<div class="swiper-wrapper">
						<?php foreach ( $items as $item ) : ?>
							<div class="swiper-slide erc-slide">
								<?php self::render_card( $item, $s, $title_tag, $open_new_tab ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<?php if ( $has_any_arrows ) : ?>
					<button
						type="button"
						class="erc-nav-btn erc-nav-prev"
						aria-label="<?php esc_attr_e( 'Previous products', 'elementary-remote-catalog' ); ?>"
					>
						<svg class="erc-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<polyline points="15 18 9 12 15 6"></polyline>
						</svg>
					</button>
					<button
						type="button"
						class="erc-nav-btn erc-nav-next"
						aria-label="<?php esc_attr_e( 'Next products', 'elementary-remote-catalog' ); ?>"
					>
						<svg class="erc-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<polyline points="9 18 15 12 9 6"></polyline>
						</svg>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( $has_any_dots ) : ?>
				<div class="erc-pagination"></div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Renders a single HTML5 `<article class="erc-card">` without nested anchors.
	 *
	 * @param array<string, mixed> $item         Normalized product record.
	 * @param array<string, mixed> $s            Sanitized catalog settings.
	 * @param string               $title_tag    Validated heading tag (`h2`, `h3`, `h4`, `div`).
	 * @param bool                 $open_new_tab Whether external links open in `_blank`.
	 * @return void
	 */
	private static function render_card( $item, $s, $title_tag, $open_new_tab ) {
		$url          = isset( $item['url'] ) ? (string) $item['url'] : '';
		$title        = isset( $item['title'] ) ? (string) $item['title'] : '';
		$image_url    = isset( $item['image_url'] ) ? (string) $item['image_url'] : '';
		$image_alt    = isset( $item['image_alt'] ) && '' !== $item['image_alt'] ? (string) $item['image_alt'] : $title;
		$image_width  = isset( $item['image_width'] ) ? absint( $item['image_width'] ) : 0;
		$image_height = isset( $item['image_height'] ) ? absint( $item['image_height'] ) : 0;

		$aria_label = '' !== $title ? $title : __( 'View product', 'elementary-remote-catalog' );

		$show_title    = ! empty( $s['show_title'] ) && '' !== $title;
		$readmore_mode = (string) $s['readmore_mode'];
		$readmore_text = trim( (string) $s['readmore_text'] );
		$has_readmore  = 'none' !== $readmore_mode && '' !== $readmore_text;

		$excerpt_text = '';
		if ( ! empty( $s['show_excerpt'] ) && ! empty( $item['excerpt'] ) ) {
			$excerpt_text = self::format_excerpt(
				(string) $item['excerpt'],
				absint( $s['excerpt_words'] ),
				'inline' === $readmore_mode && $has_readmore
			);
		}

		$show_inline_rm  = $has_readmore && 'inline' === $readmore_mode;
		$show_button_rm  = $has_readmore && 'button' === $readmore_mode;
		$show_excerpt_el = ( '' !== $excerpt_text ) || $show_inline_rm;
		$show_body       = $show_title || $show_excerpt_el || $show_button_rm;
		?>
		<article class="erc-card">
			<a
				class="erc-card-media-link<?php echo '' === $image_url ? ' erc-card-media-empty' : ''; ?>"
				href="<?php echo esc_url( $url ); ?>"
				aria-label="<?php echo esc_attr( $aria_label ); ?>"
				<?php if ( $open_new_tab ) : ?>
					target="_blank" rel="noopener noreferrer"
				<?php endif; ?>
			>
				<?php if ( '' !== $image_url ) : ?>
					<img
						class="erc-card-image"
						src="<?php echo esc_url( $image_url ); ?>"
						alt="<?php echo esc_attr( $image_alt ); ?>"
						<?php if ( $image_width > 0 && $image_height > 0 ) : ?>
							width="<?php echo esc_attr( (string) $image_width ); ?>"
							height="<?php echo esc_attr( (string) $image_height ); ?>"
						<?php endif; ?>
						loading="lazy"
						decoding="async"
					/>
				<?php else : ?>
					<span class="erc-card-placeholder" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
							<rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
							<circle cx="8.5" cy="8.5" r="1.5"></circle>
							<polyline points="21 15 16 10 5 21"></polyline>
						</svg>
					</span>
				<?php endif; ?>
			</a>

			<?php if ( $show_body ) : ?>
				<div class="erc-card-body">
					<?php if ( $show_title ) : ?>
						<<?php echo tag_escape( $title_tag ); ?> class="erc-card-title">
							<a
								class="erc-card-title-link"
								href="<?php echo esc_url( $url ); ?>"
								<?php if ( $open_new_tab ) : ?>
									target="_blank" rel="noopener noreferrer"
								<?php endif; ?>
							><?php echo esc_html( $title ); ?></a>
						</<?php echo tag_escape( $title_tag ); ?>>
					<?php endif; ?>

					<?php if ( $show_excerpt_el ) : ?>
						<p class="erc-card-excerpt">
							<?php if ( '' !== $excerpt_text ) : ?>
								<span class="erc-card-excerpt-text"><?php echo esc_html( $excerpt_text ); ?></span>
							<?php endif; ?>
							<?php if ( $show_inline_rm ) : ?>
								<?php if ( '' !== $excerpt_text ) : ?>
									<?php echo ' '; ?>
								<?php endif; ?>
								<a
									class="erc-readmore-inline"
									href="<?php echo esc_url( $url ); ?>"
									<?php if ( $open_new_tab ) : ?>
										target="_blank" rel="noopener noreferrer"
									<?php endif; ?>
								><?php echo esc_html( $readmore_text ); ?></a>
							<?php endif; ?>
						</p>
					<?php endif; ?>

					<?php if ( $show_button_rm ) : ?>
						<div class="erc-card-actions">
							<a
								class="erc-readmore-btn"
								href="<?php echo esc_url( $url ); ?>"
								<?php if ( $open_new_tab ) : ?>
									target="_blank" rel="noopener noreferrer"
								<?php endif; ?>
							><?php echo esc_html( $readmore_text ); ?></a>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</article>
		<?php
	}

	/**
	 * Trims plain-text excerpt to word limit and normalizes trailing ellipsis for inline links.
	 *
	 * @param string $raw_excerpt   Plain-text short description.
	 * @param int    $word_limit    Maximum number of words.
	 * @param bool   $append_inline Whether an inline "Read More" link follows immediately.
	 * @return string
	 */
	private static function format_excerpt( $raw_excerpt, $word_limit, $append_inline ) {
		$raw_excerpt = trim( $raw_excerpt );
		if ( '' === $raw_excerpt ) {
			return '';
		}

		$word_limit = max( 1, $word_limit );
		$trimmed    = wp_trim_words( $raw_excerpt, $word_limit, '…' );

		if ( $append_inline && '' !== $trimmed && ! preg_match( '/[.!?…]$/u', $trimmed ) ) {
			$trimmed .= '…';
		}

		return $trimmed;
	}

	/**
	 * Builds modifier CSS classes on `.erc-carousel-root`.
	 *
	 * @param array<string, mixed> $s Sanitized catalog settings.
	 * @return array<int, string>
	 */
	private static function build_root_classes( $s ) {
		$classes = array(
			'erc-carousel-root',
			'original' === $s['image_ratio'] ? 'erc-ratio-original' : 'erc-ratio-fixed',
			'outside' === $s['arrows_position'] ? 'erc-arrows-outside' : 'erc-arrows-inside',
			! empty( $s['arrows_desktop'] ) ? 'erc-arrows-d-on' : 'erc-arrows-d-off',
			! empty( $s['arrows_tablet'] ) ? 'erc-arrows-t-on' : 'erc-arrows-t-off',
			! empty( $s['arrows_mobile'] ) ? 'erc-arrows-m-on' : 'erc-arrows-m-off',
			! empty( $s['dots_desktop'] ) ? 'erc-dots-d-on' : 'erc-dots-d-off',
			! empty( $s['dots_tablet'] ) ? 'erc-dots-t-on' : 'erc-dots-t-off',
			! empty( $s['dots_mobile'] ) ? 'erc-dots-m-on' : 'erc-dots-m-off',
		);

		if ( ! empty( $s['image_shadow'] ) ) {
			$classes[] = 'erc-has-img-shadow';
		}

		if ( ! empty( $s['hover_zoom'] ) ) {
			$classes[] = 'erc-has-hover-zoom';
		}

		if ( absint( $s['excerpt_line_clamp'] ) > 0 ) {
			$classes[] = 'erc-has-line-clamp';
		}

		$ul_mode   = in_array( $s['readmore_inline_underline'], array( 'none', 'always', 'hover' ), true )
			? $s['readmore_inline_underline']
			: 'hover';
		$classes[] = 'erc-rm-ul-' . $ul_mode;

		$btn_align = in_array( $s['readmore_btn_align'], array( 'left', 'center', 'right', 'stretch' ), true )
			? $s['readmore_btn_align']
			: 'left';
		$classes[] = 'erc-btn-align-' . $btn_align;

		return $classes;
	}

	/**
	 * Compiles scoped `--erc-*` CSS custom properties for the catalog wrapper.
	 *
	 * @param array<string, mixed> $s Sanitized catalog settings.
	 * @return string
	 */
	private static function build_scoped_css_vars( $s ) {
		$ratio_map = array(
			'2:3'  => '2 / 3',
			'3:4'  => '3 / 4',
			'4:5'  => '4 / 5',
			'1:1'  => '1 / 1',
			'4:3'  => '4 / 3',
			'3:2'  => '3 / 2',
			'16:9' => '16 / 9',
		);

		$css_ratio = isset( $ratio_map[ $s['image_ratio'] ] ) ? $ratio_map[ $s['image_ratio'] ] : 'auto';

		$vars = array(
			// Responsive layout tokens (D / T / M).
			'--erc-slides-d'            => (string) absint( $s['slides_desktop'] ),
			'--erc-slides-t'            => (string) absint( $s['slides_tablet'] ),
			'--erc-slides-m'            => (string) absint( $s['slides_mobile'] ),
			'--erc-gap-d'               => absint( $s['gap_desktop'] ) . 'px',
			'--erc-gap-t'               => absint( $s['gap_tablet'] ) . 'px',
			'--erc-gap-m'               => absint( $s['gap_mobile'] ) . 'px',

			// Card frame.
			'--erc-card-bg'             => (string) $s['card_bg'],
			'--erc-card-border'         => (string) $s['card_border_color'],
			'--erc-card-hover-border'   => (string) $s['card_border_hover_color'],
			'--erc-card-bw'             => absint( $s['card_border_width'] ) . 'px',
			'--erc-card-radius'         => absint( $s['card_radius'] ) . 'px',
			'--erc-card-pad'            => absint( $s['card_padding'] ) . 'px',

			// Cover media.
			'--erc-img-ratio'           => $css_ratio,
			'--erc-img-fit'             => 'contain' === $s['image_fit'] ? 'contain' : 'cover',
			'--erc-img-radius'          => absint( $s['image_radius'] ) . 'px',
			'--erc-zoom-scale'          => Elementary_RC_Sanitize::format_float( (float) $s['hover_zoom_scale'], 2 ),
			'--erc-zoom-duration'       => absint( $s['hover_zoom_duration'] ) . 'ms',

			// Title typography.
			'--erc-title-align'         => (string) $s['title_align'],
			'--erc-title-size'          => absint( $s['title_size'] ) . 'px',
			'--erc-title-weight'        => (string) $s['title_weight'],
			'--erc-title-color'         => (string) $s['title_color'],
			'--erc-title-hover-color'   => (string) $s['title_hover_color'],
			'--erc-title-mt'            => absint( $s['title_margin_top'] ) . 'px',
			'--erc-title-mb'            => absint( $s['title_margin_bottom'] ) . 'px',

			// Excerpt typography.
			'--erc-excerpt-align'       => (string) $s['excerpt_align'],
			'--erc-excerpt-size'        => absint( $s['excerpt_size'] ) . 'px',
			'--erc-excerpt-lh'          => Elementary_RC_Sanitize::format_float( (float) $s['excerpt_line_height'], 2 ),
			'--erc-excerpt-color'       => (string) $s['excerpt_color'],
			'--erc-excerpt-mb'          => absint( $s['excerpt_margin_bottom'] ) . 'px',
			'--erc-excerpt-clamp'       => (string) max( 1, absint( $s['excerpt_line_clamp'] ) ),

			// Inline Read More.
			'--erc-rm-inline-weight'    => (string) $s['readmore_inline_weight'],
			'--erc-rm-inline-color'     => (string) $s['readmore_inline_color'],
			'--erc-rm-inline-hover'     => (string) $s['readmore_inline_hover_color'],

			// Button Read More.
			'--erc-rm-btn-size'         => absint( $s['readmore_btn_size'] ) . 'px',
			'--erc-rm-btn-weight'       => (string) $s['readmore_btn_weight'],
			'--erc-rm-btn-py'           => absint( $s['readmore_btn_pad_y'] ) . 'px',
			'--erc-rm-btn-px'           => absint( $s['readmore_btn_pad_x'] ) . 'px',
			'--erc-rm-btn-bw'           => absint( $s['readmore_btn_border_width'] ) . 'px',
			'--erc-rm-btn-radius'       => absint( $s['readmore_btn_radius'] ) . 'px',
			'--erc-rm-btn-color'        => (string) $s['readmore_btn_color'],
			'--erc-rm-btn-bg'           => (string) $s['readmore_btn_bg'],
			'--erc-rm-btn-border'       => (string) $s['readmore_btn_border_color'],
			'--erc-rm-btn-hover-color'  => (string) $s['readmore_btn_hover_color'],
			'--erc-rm-btn-hover-bg'     => (string) $s['readmore_btn_hover_bg'],
			'--erc-rm-btn-hover-border' => (string) $s['readmore_btn_hover_border'],

			// Navigation arrows.
			'--erc-arrow-btn-d'         => absint( $s['arrow_btn_size_desktop'] ) . 'px',
			'--erc-arrow-btn-t'         => absint( $s['arrow_btn_size_tablet'] ) . 'px',
			'--erc-arrow-btn-m'         => absint( $s['arrow_btn_size_mobile'] ) . 'px',
			'--erc-arrow-icon-d'        => absint( $s['arrow_icon_size_desktop'] ) . 'px',
			'--erc-arrow-icon-t'        => absint( $s['arrow_icon_size_tablet'] ) . 'px',
			'--erc-arrow-icon-m'        => absint( $s['arrow_icon_size_mobile'] ) . 'px',
			'--erc-arrow-stroke'        => Elementary_RC_Sanitize::format_float( (float) $s['arrow_stroke_width'], 1 ),
			'--erc-arrow-offset'        => absint( $s['arrow_offset'] ) . 'px',
			'--erc-arrow-radius'        => absint( $s['arrow_radius'] ) . 'px',
			'--erc-arrow-bw'            => absint( $s['arrow_border_width'] ) . 'px',
			'--erc-arrow-color'         => (string) $s['arrow_color'],
			'--erc-arrow-bg'            => (string) $s['arrow_bg'],
			'--erc-arrow-border'        => (string) $s['arrow_border_color'],
			'--erc-arrow-hover-color'   => (string) $s['arrow_hover_color'],
			'--erc-arrow-hover-bg'      => (string) $s['arrow_hover_bg'],
			'--erc-arrow-hover-border'  => (string) $s['arrow_hover_border_color'],

			// Pagination dots.
			'--erc-dot-size'            => absint( $s['dot_size'] ) . 'px',
			'--erc-dot-gap'             => absint( $s['dot_gap'] ) . 'px',
			'--erc-dot-mt'              => absint( $s['dot_margin_top'] ) . 'px',
			'--erc-dot-color'           => (string) $s['dot_color'],
			'--erc-dot-active-color'    => (string) $s['dot_active_color'],
		);

		$declarations = array();
		foreach ( $vars as $prop => $val ) {
			$declarations[] = $prop . ':' . $val;
		}

		return implode( ';', $declarations ) . ';';
	}

	/**
	 * Builds JSON configuration payload consumed by `assets/js/frontend.js`.
	 *
	 * @param array<string, mixed> $s          Sanitized catalog settings.
	 * @param int                  $item_count Number of rendered slides.
	 * @return array<string, mixed>
	 */
	private static function build_js_config( $s, $item_count ) {
		return array(
			'itemCount'     => absint( $item_count ),
			'slidesDesktop' => absint( $s['slides_desktop'] ),
			'slidesTablet'  => absint( $s['slides_tablet'] ),
			'slidesMobile'  => absint( $s['slides_mobile'] ),
			'groupDesktop'  => absint( $s['group_desktop'] ),
			'groupTablet'   => absint( $s['group_tablet'] ),
			'groupMobile'   => absint( $s['group_mobile'] ),
			'gapDesktop'    => absint( $s['gap_desktop'] ),
			'gapTablet'     => absint( $s['gap_tablet'] ),
			'gapMobile'     => absint( $s['gap_mobile'] ),
			'loop'          => ! empty( $s['loop'] ),
			'autoplay'      => ! empty( $s['autoplay'] ),
			'autoplayDelay' => absint( $s['autoplay_delay'] ),
			'speed'         => absint( $s['speed'] ),
			'pauseOnHover'  => ! empty( $s['pause_on_hover'] ),
			'hasArrows'     => ! empty( $s['arrows_desktop'] ) || ! empty( $s['arrows_tablet'] ) || ! empty( $s['arrows_mobile'] ),
			'hasDots'       => ! empty( $s['dots_desktop'] ) || ! empty( $s['dots_tablet'] ) || ! empty( $s['dots_mobile'] ),
			'i18n'          => array(
				'prevSlide'        => __( 'Previous products', 'elementary-remote-catalog' ),
				'nextSlide'        => __( 'Next products', 'elementary-remote-catalog' ),
				'firstSlide'       => __( 'This is the first product card', 'elementary-remote-catalog' ),
				'lastSlide'        => __( 'This is the last product card', 'elementary-remote-catalog' ),
				/* translators: {{index}} is replaced by Swiper with the 1-based pagination bullet number. */
				'paginationBullet' => __( 'Go to page {{index}}', 'elementary-remote-catalog' ),
			),
		);
	}

	/**
	 * Renders a subtle diagnostic notice visible strictly to logged-in editors.
	 *
	 * Public visitors receive an empty string.
	 *
	 * @param int    $catalog_id Catalog post ID (0 if unknown/invalid).
	 * @param string $message    Diagnostic text.
	 * @return string
	 */
	private static function render_editor_notice( $catalog_id, $message ) {
		$allowed = $catalog_id > 0 ? current_user_can( 'edit_post', $catalog_id ) : current_user_can( 'edit_posts' );
		if ( ! $allowed ) {
			return '';
		}

		self::enqueue_assets();

		ob_start();
		?>
		<div class="erc-editor-notice" role="status">
			<span class="erc-editor-notice-text"><?php echo esc_html( $message ); ?></span>
			<?php if ( $catalog_id > 0 ) : ?>
				<?php $edit_link = get_edit_post_link( $catalog_id, 'raw' ); ?>
				<?php if ( ! empty( $edit_link ) ) : ?>
					<a class="erc-editor-notice-link" href="<?php echo esc_url( $edit_link ); ?>">
						<?php esc_html_e( 'Edit Catalog', 'elementary-remote-catalog' ); ?>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}