<?php
/**
 * Catalog configuration meta boxes, admin asset loader, and post save handler.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_Admin_Meta
 */
class Elementary_RC_Admin_Meta {

	/**
	 * Registers admin meta box, asset, and save hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Elementary_RC_CPT::POST_TYPE, array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post_' . Elementary_RC_CPT::POST_TYPE, array( __CLASS__, 'save_meta_boxes' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Enqueues admin styles and scripts strictly on `elementary_rc` screens.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Elementary_RC_CPT::POST_TYPE !== $screen->post_type ) {
			return;
		}

		$is_edit_screen = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );

		if ( $is_edit_screen ) {
			wp_enqueue_style( 'wp-color-picker' );
		}

		wp_enqueue_style(
			'elementary-rc-admin',
			ELEMENTARY_RC_URL . 'assets/css/admin.css',
			$is_edit_screen ? array( 'wp-color-picker' ) : array(),
			ELEMENTARY_RC_VERSION
		);

		$script_deps = array( 'jquery' );
		if ( $is_edit_screen ) {
			$script_deps[] = 'wp-color-picker';
		}

		wp_enqueue_script(
			'elementary-rc-admin',
			ELEMENTARY_RC_URL . 'assets/js/admin.js',
			$script_deps,
			ELEMENTARY_RC_VERSION,
			true
		);

		wp_localize_script(
			'elementary-rc-admin',
			'elementaryRcAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'syncNonce' => wp_create_nonce( 'elementary_rc_sync_nonce' ),
				'i18n'      => array(
					'syncing'       => __( 'Syncing…', 'elementary-remote-catalog' ),
					'syncNow'       => __( 'Sync Now', 'elementary-remote-catalog' ),
					'syncSuccess'   => __( 'Synchronization completed.', 'elementary-remote-catalog' ),
					'syncChanged'   => __( 'Dataset updated and page cache purged.', 'elementary-remote-catalog' ),
					'syncUnchanged' => __( 'Connection healthy; no changes in product data.', 'elementary-remote-catalog' ),
					'syncError'     => __( 'Synchronization failed; existing cached items were preserved.', 'elementary-remote-catalog' ),
					'missingUrl'    => __( 'Please enter a valid Target Store URL first.', 'elementary-remote-catalog' ),
					'emptyPreview'  => __( 'No cached products yet.', 'elementary-remote-catalog' ),
					'noCover'       => __( 'No Cover', 'elementary-remote-catalog' ),
					'copied'        => __( 'Copied', 'elementary-remote-catalog' ),
					'copy'          => __( 'Copy', 'elementary-remote-catalog' ),
					'badgeOk'       => __( 'Healthy', 'elementary-remote-catalog' ),
					'badgeWarning'  => __( 'Preserved', 'elementary-remote-catalog' ),
					'badgeError'    => __( 'Error', 'elementary-remote-catalog' ),
					'badgeIdle'     => __( 'Pending', 'elementary-remote-catalog' ),
					'itemsSuffix'   => __( 'items', 'elementary-remote-catalog' ),
					'paletteBtn'    => __( 'Palette', 'elementary-remote-catalog' ),
				),
			)
		);
	}

	/**
	 * Registers main configuration and sidebar usage meta boxes.
	 *
	 * @return void
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'elementary_rc_config_box',
			__( 'Catalog Configuration & Design Settings', 'elementary-remote-catalog' ),
			array( __CLASS__, 'render_config_box' ),
			Elementary_RC_CPT::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'elementary_rc_usage_box',
			__( 'Shortcode & Quick Sync', 'elementary-remote-catalog' ),
			array( __CLASS__, 'render_usage_box' ),
			Elementary_RC_CPT::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Renders the sidebar shortcode & quick sync box.
	 *
	 * @param WP_Post $post Current catalog post object.
	 * @return void
	 */
	public static function render_usage_box( $post ) {
		$post_id   = absint( $post->ID );
		$shortcode = sprintf( '[elementary_remote_catalog id="%d"]', $post_id );
		$meta      = Elementary_RC_Sync::get_sync_meta( $post_id );
		$badge     = self::get_badge_info( $meta );
		?>
		<div class="erc-side-box">
			<p class="erc-side-label"><strong><?php esc_html_e( 'Shortcode (Elementor / Classic)', 'elementary-remote-catalog' ); ?></strong></p>
			<div class="erc-shortcode-box">
				<code class="erc-shortcode-code" id="erc-side-shortcode"><?php echo esc_html( $shortcode ); ?></code>
				<button type="button" class="button button-small erc-copy-shortcode" data-shortcode="<?php echo esc_attr( $shortcode ); ?>" data-copied-text="<?php esc_attr_e( 'Copied', 'elementary-remote-catalog' ); ?>">
					<?php esc_html_e( 'Copy', 'elementary-remote-catalog' ); ?>
				</button>
			</div>
			<p class="description">
				<?php esc_html_e( 'Paste into the Elementor Shortcode widget or insert the "Remote Catalog Carousel" block in the Block Editor.', 'elementary-remote-catalog' ); ?>
			</p>

			<hr class="erc-divider" />

			<div class="erc-side-sync-summary">
				<div class="erc-side-sync-row">
					<span><?php esc_html_e( 'Status:', 'elementary-remote-catalog' ); ?></span>
					<span id="erc-side-badge" class="erc-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
				</div>
				<div class="erc-side-sync-row">
					<span><?php esc_html_e( 'Cached Products:', 'elementary-remote-catalog' ); ?></span>
					<strong id="erc-side-count"><?php echo esc_html( (string) absint( $meta['item_count'] ) ); ?></strong>
				</div>
			</div>

			<button type="button" class="button button-secondary erc-full-btn erc-trigger-sync" data-catalog-id="<?php echo esc_attr( (string) $post_id ); ?>">
				<span class="dashicons dashicons-update"></span>
				<span class="erc-btn-label"><?php esc_html_e( 'Sync Now', 'elementary-remote-catalog' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * Renders the main tabbed configuration meta box.
	 *
	 * @param WP_Post $post Current catalog post object.
	 * @return void
	 */
	public static function render_config_box( $post ) {
		$post_id = absint( $post->ID );
		$s       = Elementary_RC_Sanitize::get_settings( $post_id );
		$meta    = Elementary_RC_Sync::get_sync_meta( $post_id );
		$items   = Elementary_RC_Sync::get_items( $post_id );
		$badge   = self::get_badge_info( $meta );

		wp_nonce_field( 'elementary_rc_save_meta', 'elementary_rc_meta_nonce' );
		?>
		<div class="erc-admin-wrap" data-post-id="<?php echo esc_attr( (string) $post_id ); ?>">
			<div class="erc-tabs-nav" role="tablist">
				<button type="button" class="erc-tab-btn is-active" role="tab" aria-selected="true" data-erc-tab="tab-source">
					<span class="dashicons dashicons-store"></span>
					<?php esc_html_e( '1. Source & Filters', 'elementary-remote-catalog' ); ?>
				</button>
				<button type="button" class="erc-tab-btn" role="tab" aria-selected="false" data-erc-tab="tab-sync">
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e( '2. Sync & Preview', 'elementary-remote-catalog' ); ?>
				</button>
				<button type="button" class="erc-tab-btn" role="tab" aria-selected="false" data-erc-tab="tab-card">
					<span class="dashicons dashicons-id-alt"></span>
					<?php esc_html_e( '3. Card & Excerpt', 'elementary-remote-catalog' ); ?>
				</button>
				<button type="button" class="erc-tab-btn" role="tab" aria-selected="false" data-erc-tab="tab-carousel">
					<span class="dashicons dashicons-slides"></span>
					<?php esc_html_e( '4. Carousel (D | T | M)', 'elementary-remote-catalog' ); ?>
				</button>
				<button type="button" class="erc-tab-btn" role="tab" aria-selected="false" data-erc-tab="tab-style">
					<span class="dashicons dashicons-art"></span>
					<?php esc_html_e( '5. Colors & Style', 'elementary-remote-catalog' ); ?>
				</button>
			</div>

			<!-- TAB 1: SOURCE & FILTERS -->
			<div class="erc-tab-panel is-active" id="tab-source" role="tabpanel">
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Remote Store Connection (Zero API Keys)', 'elementary-remote-catalog' ); ?></h3>
					<p class="erc-section-desc">
						<?php esc_html_e( 'Connects read-only to the remote store\'s public Store API endpoint (/wp-json/wc/store/v1/products). No helper plugin is needed on the target site.', 'elementary-remote-catalog' ); ?>
					</p>

					<div class="erc-field-grid">
						<div class="erc-field erc-col-full">
							<label for="erc_store_url"><?php esc_html_e( 'Target Store Base URL', 'elementary-remote-catalog' ); ?></label>
							<input type="url" id="erc_store_url" name="erc_settings[store_url]" value="<?php echo esc_attr( $s['store_url'] ); ?>" class="regular-text erc-input-wide" placeholder="https://events.example.com" />
							<span class="erc-help"><?php esc_html_e( 'Enter the root URL of the target storefront (e.g. https://events.example.com).', 'elementary-remote-catalog' ); ?></span>
						</div>

						<div class="erc-field erc-col-half">
							<label for="erc_categories"><?php esc_html_e( 'Category Filter (Optional)', 'elementary-remote-catalog' ); ?></label>
							<input type="text" id="erc_categories" name="erc_settings[categories]" value="<?php echo esc_attr( $s['categories'] ); ?>" class="regular-text" placeholder="theatre, workshops or 14, 22" />
							<span class="erc-help"><?php esc_html_e( 'Comma-separated category slugs or numeric IDs. Leave blank to fetch from all categories.', 'elementary-remote-catalog' ); ?></span>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_limit"><?php esc_html_e( 'Product Limit (1 – 50)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_limit" name="erc_settings[limit]" value="<?php echo esc_attr( (string) $s['limit'] ); ?>" min="1" max="50" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_orderby"><?php esc_html_e( 'Order By', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_orderby" name="erc_settings[orderby]">
								<option value="date_desc" <?php selected( $s['orderby'], 'date_desc' ); ?>><?php esc_html_e( 'Newest (Date)', 'elementary-remote-catalog' ); ?></option>
								<option value="title_asc" <?php selected( $s['orderby'], 'title_asc' ); ?>><?php esc_html_e( 'Title (A – Z)', 'elementary-remote-catalog' ); ?></option>
								<option value="menu_order_asc" <?php selected( $s['orderby'], 'menu_order_asc' ); ?>><?php esc_html_e( 'Menu Order', 'elementary-remote-catalog' ); ?></option>
								<option value="rand" <?php selected( $s['orderby'], 'rand' ); ?>><?php esc_html_e( 'Random (Local Shuffle)', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-full">
							<label class="erc-toggle">
								<input type="checkbox" id="erc_in_stock_only" name="erc_settings[in_stock_only]" value="1" <?php checked( ! empty( $s['in_stock_only'] ) ); ?> />
								<span><?php esc_html_e( 'Only display in-stock products (instock)', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>
					</div>
				</div>

				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Background Sync & Cache Protection', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_sync_interval"><?php esc_html_e( 'Auto-Sync Interval', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_sync_interval" name="erc_settings[sync_interval]">
								<option value="4h" <?php selected( $s['sync_interval'], '4h' ); ?>><?php esc_html_e( 'Every 4 Hours (Recommended)', 'elementary-remote-catalog' ); ?></option>
								<option value="6h" <?php selected( $s['sync_interval'], '6h' ); ?>><?php esc_html_e( 'Every 6 Hours', 'elementary-remote-catalog' ); ?></option>
								<option value="12h" <?php selected( $s['sync_interval'], '12h' ); ?>><?php esc_html_e( 'Every 12 Hours', 'elementary-remote-catalog' ); ?></option>
								<option value="24h" <?php selected( $s['sync_interval'], '24h' ); ?>><?php esc_html_e( 'Once Daily (24 Hours)', 'elementary-remote-catalog' ); ?></option>
								<option value="manual" <?php selected( $s['sync_interval'], 'manual' ); ?>><?php esc_html_e( 'Manual Only', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-two-thirds erc-stack-toggles">
							<label class="erc-toggle">
								<input type="checkbox" id="erc_preserve_on_empty" name="erc_settings[preserve_on_empty]" value="1" <?php checked( ! empty( $s['preserve_on_empty'] ) ); ?> />
								<span><?php esc_html_e( 'Preserve existing cached products when remote endpoint returns an empty list ([] / 0 items)', 'elementary-remote-catalog' ); ?></span>
							</label>
							<label class="erc-toggle">
								<input type="checkbox" id="erc_purge_cache_on_change" name="erc_settings[purge_cache_on_change]" value="1" <?php checked( ! empty( $s['purge_cache_on_change'] ) ); ?> />
								<span><?php esc_html_e( 'Purge page cache automatically when product data changes (LiteSpeed, WP Rocket, W3TC, Super Cache, SG)', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 2: SYNC & LIVE PREVIEW -->
			<div class="erc-tab-panel" id="tab-sync" role="tabpanel">
				<div class="erc-section">
					<div class="erc-sync-header">
						<div>
							<h3 class="erc-section-title"><?php esc_html_e( 'Live Synchronization Diagnostics', 'elementary-remote-catalog' ); ?></h3>
							<p class="erc-section-desc"><?php esc_html_e( 'Existing cached product covers remain intact in persistent storage if a network timeout or HTTP error occurs.', 'elementary-remote-catalog' ); ?></p>
						</div>
						<button type="button" class="button button-primary erc-trigger-sync" data-catalog-id="<?php echo esc_attr( (string) $post_id ); ?>">
							<span class="dashicons dashicons-update"></span>
							<span class="erc-btn-label"><?php esc_html_e( 'Sync Now', 'elementary-remote-catalog' ); ?></span>
						</button>
					</div>

					<div id="erc-sync-feedback" class="erc-sync-feedback <?php echo ( 'error' === $meta['status'] && ! empty( $meta['error_message'] ) ) ? 'is-error' : ''; ?>" <?php echo ( 'error' === $meta['status'] && ! empty( $meta['error_message'] ) ) ? '' : 'hidden'; ?>>
						<?php
						if ( ! empty( $meta['error_message'] ) ) {
							echo esc_html( $meta['error_message'] );
						}
						?>
					</div>

					<div class="erc-stats-grid">
						<div class="erc-stat-card">
							<span class="erc-stat-label"><?php esc_html_e( 'HTTP / Connection Status', 'elementary-remote-catalog' ); ?></span>
							<strong class="erc-stat-value">
								<span id="erc-stat-badge" class="erc-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
							</strong>
						</div>
						<div class="erc-stat-card">
							<span class="erc-stat-label"><?php esc_html_e( 'Cached Items', 'elementary-remote-catalog' ); ?></span>
							<strong class="erc-stat-value" id="erc-stat-count"><?php echo esc_html( (string) absint( $meta['item_count'] ) ); ?></strong>
						</div>
						<div class="erc-stat-card">
							<span class="erc-stat-label"><?php esc_html_e( 'Last Successful Sync', 'elementary-remote-catalog' ); ?></span>
							<strong class="erc-stat-value erc-stat-small" id="erc-stat-last-success">
								<?php
								if ( ! empty( $meta['last_success'] ) ) {
									echo esc_html(
										sprintf(
											/* translators: 1: formatted local date/time, 2: relative time ago. */
											__( '%1$s (%2$s ago)', 'elementary-remote-catalog' ),
											wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), absint( $meta['last_success'] ) ),
											human_time_diff( absint( $meta['last_success'] ), time() )
										)
									);
								} else {
									esc_html_e( 'Not synchronized yet', 'elementary-remote-catalog' );
								}
								?>
							</strong>
						</div>
						<div class="erc-stat-card">
							<span class="erc-stat-label"><?php esc_html_e( 'Response Time', 'elementary-remote-catalog' ); ?></span>
							<strong class="erc-stat-value" id="erc-stat-duration">
								<?php echo ! empty( $meta['duration_ms'] ) ? esc_html( absint( $meta['duration_ms'] ) . ' ms' ) : '—'; ?>
							</strong>
						</div>
					</div>
				</div>

				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Cached Cover Thumbnails (Verification Preview)', 'elementary-remote-catalog' ); ?></h3>
					<div id="erc-preview-grid" class="erc-preview-grid">
						<?php if ( empty( $items ) ) : ?>
							<p class="erc-empty-preview"><?php esc_html_e( 'No cached products yet. Enter a Target Store Base URL and click "Sync Now".', 'elementary-remote-catalog' ); ?></p>
						<?php else : ?>
							<?php foreach ( array_slice( $items, 0, 12 ) as $item ) : ?>
								<div class="erc-preview-item">
									<div class="erc-preview-thumb">
										<?php if ( ! empty( $item['image_url'] ) ) : ?>
											<img src="<?php echo esc_url( $item['image_url'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
										<?php else : ?>
											<span class="erc-preview-noimg"><?php esc_html_e( 'No Cover', 'elementary-remote-catalog' ); ?></span>
										<?php endif; ?>
									</div>
									<div class="erc-preview-caption">
										<a href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
											<?php echo esc_html( $item['title'] ); ?>
										</a>
									</div>
								</div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- TAB 3: CARD, EXCERPT & READ MORE -->
			<div class="erc-tab-panel" id="tab-card" role="tabpanel">
				<!-- Media -->
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Cover Image Settings', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_image_ratio"><?php esc_html_e( 'Aspect Ratio', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_image_ratio" name="erc_settings[image_ratio]">
								<option value="original" <?php selected( $s['image_ratio'], 'original' ); ?>><?php esc_html_e( 'Original Ratio', 'elementary-remote-catalog' ); ?></option>
								<option value="2:3" <?php selected( $s['image_ratio'], '2:3' ); ?>><?php esc_html_e( '2:3 (Poster)', 'elementary-remote-catalog' ); ?></option>
								<option value="3:4" <?php selected( $s['image_ratio'], '3:4' ); ?>><?php esc_html_e( '3:4 (Portrait)', 'elementary-remote-catalog' ); ?></option>
								<option value="4:5" <?php selected( $s['image_ratio'], '4:5' ); ?>><?php esc_html_e( '4:5 (Vertical Showcase)', 'elementary-remote-catalog' ); ?></option>
								<option value="1:1" <?php selected( $s['image_ratio'], '1:1' ); ?>><?php esc_html_e( '1:1 (Square)', 'elementary-remote-catalog' ); ?></option>
								<option value="4:3" <?php selected( $s['image_ratio'], '4:3' ); ?>><?php esc_html_e( '4:3 (Standard Landscape)', 'elementary-remote-catalog' ); ?></option>
								<option value="3:2" <?php selected( $s['image_ratio'], '3:2' ); ?>><?php esc_html_e( '3:2 (Classic Landscape)', 'elementary-remote-catalog' ); ?></option>
								<option value="16:9" <?php selected( $s['image_ratio'], '16:9' ); ?>><?php esc_html_e( '16:9 (Widescreen)', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_image_fit"><?php esc_html_e( 'Object Fit', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_image_fit" name="erc_settings[image_fit]">
								<option value="cover" <?php selected( $s['image_fit'], 'cover' ); ?>><?php esc_html_e( 'Cover (Fill Frame)', 'elementary-remote-catalog' ); ?></option>
								<option value="contain" <?php selected( $s['image_fit'], 'contain' ); ?>><?php esc_html_e( 'Contain (Fit Without Cropping)', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_image_radius"><?php esc_html_e( 'Image Border Radius (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_image_radius" name="erc_settings[image_radius]" value="<?php echo esc_attr( (string) $s['image_radius'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-half">
							<label class="erc-toggle">
								<input type="checkbox" name="erc_settings[image_shadow]" value="1" <?php checked( ! empty( $s['image_shadow'] ) ); ?> />
								<span><?php esc_html_e( 'Add subtle drop shadow to cover image', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>

						<div class="erc-field erc-col-half">
							<label class="erc-toggle">
								<input type="checkbox" id="erc_hover_zoom" name="erc_settings[hover_zoom]" value="1" data-erc-toggle-target=".erc-cond-zoom" <?php checked( ! empty( $s['hover_zoom'] ) ); ?> />
								<span><?php esc_html_e( 'Enable cover zoom effect on hover', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>

						<div class="erc-field erc-col-third erc-cond-zoom">
							<label for="erc_hover_zoom_scale"><?php esc_html_e( 'Hover Zoom Scale (1.00 – 1.30)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_hover_zoom_scale" name="erc_settings[hover_zoom_scale]" value="<?php echo esc_attr( Elementary_RC_Sanitize::format_float( (float) $s['hover_zoom_scale'], 2 ) ); ?>" min="1" max="1.3" step="0.01" />
						</div>

						<div class="erc-field erc-col-third erc-cond-zoom">
							<label for="erc_hover_zoom_duration"><?php esc_html_e( 'Zoom Transition Duration (ms)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_hover_zoom_duration" name="erc_settings[hover_zoom_duration]" value="<?php echo esc_attr( (string) $s['hover_zoom_duration'] ); ?>" min="100" max="2000" step="50" />
						</div>
					</div>
				</div>

				<!-- Title -->
				<div class="erc-section">
					<div class="erc-section-head-toggle">
						<h3 class="erc-section-title"><?php esc_html_e( 'Product Title', 'elementary-remote-catalog' ); ?></h3>
						<label class="erc-toggle">
							<input type="checkbox" name="erc_settings[show_title]" value="1" data-erc-toggle-target=".erc-cond-title" <?php checked( ! empty( $s['show_title'] ) ); ?> />
							<span><?php esc_html_e( 'Show Title', 'elementary-remote-catalog' ); ?></span>
						</label>
					</div>

					<div class="erc-field-grid erc-cond-title">
						<div class="erc-field erc-col-quarter">
							<label for="erc_title_tag"><?php esc_html_e( 'HTML Tag', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_title_tag" name="erc_settings[title_tag]">
								<option value="h2" <?php selected( $s['title_tag'], 'h2' ); ?>>H2</option>
								<option value="h3" <?php selected( $s['title_tag'], 'h3' ); ?>>H3</option>
								<option value="h4" <?php selected( $s['title_tag'], 'h4' ); ?>>H4</option>
								<option value="div" <?php selected( $s['title_tag'], 'div' ); ?>>DIV</option>
							</select>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_align"><?php esc_html_e( 'Alignment', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_align_select( 'erc_title_align', 'title_align', $s['title_align'], false ); ?>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_size"><?php esc_html_e( 'Font Size (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_title_size" name="erc_settings[title_size]" value="<?php echo esc_attr( (string) $s['title_size'] ); ?>" min="11" max="48" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_weight"><?php esc_html_e( 'Font Weight', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_weight_select( 'erc_title_weight', 'title_weight', $s['title_weight'] ); ?>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_margin_top"><?php esc_html_e( 'Top Margin (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_title_margin_top" name="erc_settings[title_margin_top]" value="<?php echo esc_attr( (string) $s['title_margin_top'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_margin_bottom"><?php esc_html_e( 'Bottom Margin (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_title_margin_bottom" name="erc_settings[title_margin_bottom]" value="<?php echo esc_attr( (string) $s['title_margin_bottom'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_color"><?php esc_html_e( 'Title Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_title_color', 'title_color', $s['title_color'], '#111827' ); ?>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_title_hover_color"><?php esc_html_e( 'Title Hover Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_title_hover_color', 'title_hover_color', $s['title_hover_color'], '#2563eb' ); ?>
						</div>
					</div>
				</div>

				<!-- Excerpt -->
				<div class="erc-section">
					<div class="erc-section-head-toggle">
						<h3 class="erc-section-title"><?php esc_html_e( 'Short Description (Excerpt)', 'elementary-remote-catalog' ); ?></h3>
						<label class="erc-toggle">
							<input type="checkbox" name="erc_settings[show_excerpt]" value="1" data-erc-toggle-target=".erc-cond-excerpt" <?php checked( ! empty( $s['show_excerpt'] ) ); ?> />
							<span><?php esc_html_e( 'Show Short Description', 'elementary-remote-catalog' ); ?></span>
						</label>
					</div>

					<div class="erc-field-grid erc-cond-excerpt">
						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_words"><?php esc_html_e( 'Word Limit', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_excerpt_words" name="erc_settings[excerpt_words]" value="<?php echo esc_attr( (string) $s['excerpt_words'] ); ?>" min="1" max="120" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_line_clamp"><?php esc_html_e( 'Max Lines (0 = None)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_excerpt_line_clamp" name="erc_settings[excerpt_line_clamp]" value="<?php echo esc_attr( (string) $s['excerpt_line_clamp'] ); ?>" min="0" max="10" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_align"><?php esc_html_e( 'Alignment', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_align_select( 'erc_excerpt_align', 'excerpt_align', $s['excerpt_align'], false ); ?>
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_size"><?php esc_html_e( 'Font Size (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_excerpt_size" name="erc_settings[excerpt_size]" value="<?php echo esc_attr( (string) $s['excerpt_size'] ); ?>" min="10" max="32" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_line_height"><?php esc_html_e( 'Line Height', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_excerpt_line_height" name="erc_settings[excerpt_line_height]" value="<?php echo esc_attr( Elementary_RC_Sanitize::format_float( (float) $s['excerpt_line_height'], 2 ) ); ?>" min="1" max="2.5" step="0.05" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_excerpt_margin_bottom"><?php esc_html_e( 'Bottom Margin (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_excerpt_margin_bottom" name="erc_settings[excerpt_margin_bottom]" value="<?php echo esc_attr( (string) $s['excerpt_margin_bottom'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-half">
							<label for="erc_excerpt_color"><?php esc_html_e( 'Excerpt Text Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_excerpt_color', 'excerpt_color', $s['excerpt_color'], '#4b5563' ); ?>
						</div>
					</div>
				</div>

				<!-- Read More & Link Behavior -->
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Read More & Link Behavior', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_readmore_mode"><?php esc_html_e( 'Read More Mode', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_readmore_mode" name="erc_settings[readmore_mode]">
								<option value="none" <?php selected( $s['readmore_mode'], 'none' ); ?>><?php esc_html_e( 'Off', 'elementary-remote-catalog' ); ?></option>
								<option value="inline" <?php selected( $s['readmore_mode'], 'inline' ); ?>><?php esc_html_e( 'Inline (Embedded After Excerpt)', 'elementary-remote-catalog' ); ?></option>
								<option value="button" <?php selected( $s['readmore_mode'], 'button' ); ?>><?php esc_html_e( 'Separate CTA Button', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-third erc-cond-rm-active">
							<label for="erc_readmore_text"><?php esc_html_e( 'Link / Button Label', 'elementary-remote-catalog' ); ?></label>
							<input type="text" id="erc_readmore_text" name="erc_settings[readmore_text]" value="<?php echo esc_attr( $s['readmore_text'] ); ?>" />
						</div>

						<div class="erc-field erc-col-third erc-align-end">
							<label class="erc-toggle">
								<input type="checkbox" name="erc_settings[open_new_tab]" value="1" <?php checked( ! empty( $s['open_new_tab'] ) ); ?> />
								<span><?php esc_html_e( 'Open product links in a new tab (_blank)', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>
					</div>

					<!-- Inline Mode Sub-panel -->
					<div class="erc-subpanel erc-cond-rm-inline">
						<h4 class="erc-subpanel-title"><?php esc_html_e( 'Inline Link Styling', 'elementary-remote-catalog' ); ?></h4>
						<div class="erc-field-grid">
							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_inline_weight"><?php esc_html_e( 'Font Weight', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_weight_select( 'erc_readmore_inline_weight', 'readmore_inline_weight', $s['readmore_inline_weight'] ); ?>
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_inline_underline"><?php esc_html_e( 'Underline Style', 'elementary-remote-catalog' ); ?></label>
								<select id="erc_readmore_inline_underline" name="erc_settings[readmore_inline_underline]">
									<option value="hover" <?php selected( $s['readmore_inline_underline'], 'hover' ); ?>><?php esc_html_e( 'On Hover Only', 'elementary-remote-catalog' ); ?></option>
									<option value="always" <?php selected( $s['readmore_inline_underline'], 'always' ); ?>><?php esc_html_e( 'Always Underlined', 'elementary-remote-catalog' ); ?></option>
									<option value="none" <?php selected( $s['readmore_inline_underline'], 'none' ); ?>><?php esc_html_e( 'No Underline', 'elementary-remote-catalog' ); ?></option>
								</select>
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_inline_color"><?php esc_html_e( 'Link Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_inline_color', 'readmore_inline_color', $s['readmore_inline_color'], '#111827' ); ?>
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_inline_hover_color"><?php esc_html_e( 'Hover Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_inline_hover_color', 'readmore_inline_hover_color', $s['readmore_inline_hover_color'], '#2563eb' ); ?>
							</div>
						</div>
					</div>

					<!-- Button Mode Sub-panel -->
					<div class="erc-subpanel erc-cond-rm-button">
						<h4 class="erc-subpanel-title"><?php esc_html_e( 'Separate CTA Button Styling', 'elementary-remote-catalog' ); ?></h4>
						<div class="erc-field-grid">
							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_btn_align"><?php esc_html_e( 'Button Alignment', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_align_select( 'erc_readmore_btn_align', 'readmore_btn_align', $s['readmore_btn_align'], true ); ?>
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_btn_size"><?php esc_html_e( 'Font Size (px)', 'elementary-remote-catalog' ); ?></label>
								<input type="number" id="erc_readmore_btn_size" name="erc_settings[readmore_btn_size]" value="<?php echo esc_attr( (string) $s['readmore_btn_size'] ); ?>" min="10" max="28" step="1" />
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_btn_weight"><?php esc_html_e( 'Font Weight', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_weight_select( 'erc_readmore_btn_weight', 'readmore_btn_weight', $s['readmore_btn_weight'] ); ?>
							</div>

							<div class="erc-field erc-col-quarter">
								<label for="erc_readmore_btn_radius"><?php esc_html_e( 'Border Radius (px)', 'elementary-remote-catalog' ); ?></label>
								<input type="number" id="erc_readmore_btn_radius" name="erc_settings[readmore_btn_radius]" value="<?php echo esc_attr( (string) $s['readmore_btn_radius'] ); ?>" min="0" max="60" step="1" />
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_pad_y"><?php esc_html_e( 'Vertical Padding (px)', 'elementary-remote-catalog' ); ?></label>
								<input type="number" id="erc_readmore_btn_pad_y" name="erc_settings[readmore_btn_pad_y]" value="<?php echo esc_attr( (string) $s['readmore_btn_pad_y'] ); ?>" min="0" max="40" step="1" />
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_pad_x"><?php esc_html_e( 'Horizontal Padding (px)', 'elementary-remote-catalog' ); ?></label>
								<input type="number" id="erc_readmore_btn_pad_x" name="erc_settings[readmore_btn_pad_x]" value="<?php echo esc_attr( (string) $s['readmore_btn_pad_x'] ); ?>" min="0" max="60" step="1" />
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_border_width"><?php esc_html_e( 'Border Width (px)', 'elementary-remote-catalog' ); ?></label>
								<input type="number" id="erc_readmore_btn_border_width" name="erc_settings[readmore_btn_border_width]" value="<?php echo esc_attr( (string) $s['readmore_btn_border_width'] ); ?>" min="0" max="10" step="1" />
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_color"><?php esc_html_e( 'Text Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_color', 'readmore_btn_color', $s['readmore_btn_color'], '#ffffff' ); ?>
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_bg"><?php esc_html_e( 'Background Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_bg', 'readmore_btn_bg', $s['readmore_btn_bg'], '#111827' ); ?>
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_border_color"><?php esc_html_e( 'Border Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_border_color', 'readmore_btn_border_color', $s['readmore_btn_border_color'], '#111827' ); ?>
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_hover_color"><?php esc_html_e( 'Hover Text Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_hover_color', 'readmore_btn_hover_color', $s['readmore_btn_hover_color'], '#ffffff' ); ?>
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_hover_bg"><?php esc_html_e( 'Hover Background Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_hover_bg', 'readmore_btn_hover_bg', $s['readmore_btn_hover_bg'], '#2563eb' ); ?>
							</div>

							<div class="erc-field erc-col-third">
								<label for="erc_readmore_btn_hover_border"><?php esc_html_e( 'Hover Border Color', 'elementary-remote-catalog' ); ?></label>
								<?php self::render_color_input( 'erc_readmore_btn_hover_border', 'readmore_btn_hover_border', $s['readmore_btn_hover_border'], '#2563eb' ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 4: RESPONSIVE CAROUSEL (D | T | M) -->
			<div class="erc-tab-panel" id="tab-carousel" role="tabpanel">
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Responsive Breakpoint Matrix (Desktop · Tablet · Mobile)', 'elementary-remote-catalog' ); ?></h3>
					<p class="erc-section-desc">
						<?php esc_html_e( 'Viewport breakpoints: Desktop 1025px+ · Tablet 768px – 1024px · Mobile 0 – 767px.', 'elementary-remote-catalog' ); ?>
					</p>

					<div class="erc-dtm-matrix">
						<div class="erc-dtm-row erc-dtm-head">
							<div class="erc-dtm-label"><?php esc_html_e( 'Carousel Property', 'elementary-remote-catalog' ); ?></div>
							<div><span class="dashicons dashicons-desktop"></span> <?php esc_html_e( 'Desktop', 'elementary-remote-catalog' ); ?></div>
							<div><span class="dashicons dashicons-tablet"></span> <?php esc_html_e( 'Tablet', 'elementary-remote-catalog' ); ?></div>
							<div><span class="dashicons dashicons-smartphone"></span> <?php esc_html_e( 'Mobile', 'elementary-remote-catalog' ); ?></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Visible Cards (Slides Per View)', 'elementary-remote-catalog' ); ?></div>
							<div><input type="number" name="erc_settings[slides_desktop]" value="<?php echo esc_attr( (string) $s['slides_desktop'] ); ?>" min="1" max="8" step="1" aria-label="<?php esc_attr_e( 'Desktop slides per view', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[slides_tablet]" value="<?php echo esc_attr( (string) $s['slides_tablet'] ); ?>" min="1" max="6" step="1" aria-label="<?php esc_attr_e( 'Tablet slides per view', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[slides_mobile]" value="<?php echo esc_attr( (string) $s['slides_mobile'] ); ?>" min="1" max="4" step="1" aria-label="<?php esc_attr_e( 'Mobile slides per view', 'elementary-remote-catalog' ); ?>" /></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Scroll Step (Slides Per Group)', 'elementary-remote-catalog' ); ?></div>
							<div><input type="number" name="erc_settings[group_desktop]" value="<?php echo esc_attr( (string) $s['group_desktop'] ); ?>" min="1" max="8" step="1" aria-label="<?php esc_attr_e( 'Desktop slides per group', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[group_tablet]" value="<?php echo esc_attr( (string) $s['group_tablet'] ); ?>" min="1" max="6" step="1" aria-label="<?php esc_attr_e( 'Tablet slides per group', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[group_mobile]" value="<?php echo esc_attr( (string) $s['group_mobile'] ); ?>" min="1" max="4" step="1" aria-label="<?php esc_attr_e( 'Mobile slides per group', 'elementary-remote-catalog' ); ?>" /></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Gap Between Cards (px)', 'elementary-remote-catalog' ); ?></div>
							<div><input type="number" name="erc_settings[gap_desktop]" value="<?php echo esc_attr( (string) $s['gap_desktop'] ); ?>" min="0" max="80" step="1" aria-label="<?php esc_attr_e( 'Desktop gap between cards', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[gap_tablet]" value="<?php echo esc_attr( (string) $s['gap_tablet'] ); ?>" min="0" max="60" step="1" aria-label="<?php esc_attr_e( 'Tablet gap between cards', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[gap_mobile]" value="<?php echo esc_attr( (string) $s['gap_mobile'] ); ?>" min="0" max="40" step="1" aria-label="<?php esc_attr_e( 'Mobile gap between cards', 'elementary-remote-catalog' ); ?>" /></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Show Navigation Arrows', 'elementary-remote-catalog' ); ?></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[arrows_desktop]" value="1" <?php checked( ! empty( $s['arrows_desktop'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[arrows_tablet]" value="1" <?php checked( ! empty( $s['arrows_tablet'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[arrows_mobile]" value="1" <?php checked( ! empty( $s['arrows_mobile'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Show Pagination Dots', 'elementary-remote-catalog' ); ?></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[dots_desktop]" value="1" <?php checked( ! empty( $s['dots_desktop'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[dots_tablet]" value="1" <?php checked( ! empty( $s['dots_tablet'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
							<div><label class="erc-toggle"><input type="checkbox" name="erc_settings[dots_mobile]" value="1" <?php checked( ! empty( $s['dots_mobile'] ) ); ?> /><span><?php esc_html_e( 'Enabled', 'elementary-remote-catalog' ); ?></span></label></div>
						</div>
					</div>
				</div>

				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Motion, Loop & Arrow Placement', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_arrows_position"><?php esc_html_e( 'Arrow Placement', 'elementary-remote-catalog' ); ?></label>
							<select id="erc_arrows_position" name="erc_settings[arrows_position]">
								<option value="inside" <?php selected( $s['arrows_position'], 'inside' ); ?>><?php esc_html_e( 'Inside (Over Carousel Edges)', 'elementary-remote-catalog' ); ?></option>
								<option value="outside" <?php selected( $s['arrows_position'], 'outside' ); ?>><?php esc_html_e( 'Outside (Beside Carousel Stage)', 'elementary-remote-catalog' ); ?></option>
							</select>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_speed"><?php esc_html_e( 'Transition Speed (ms)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_speed" name="erc_settings[speed]" value="<?php echo esc_attr( (string) $s['speed'] ); ?>" min="100" max="3000" step="50" />
						</div>

						<div class="erc-field erc-col-third erc-align-end">
							<label class="erc-toggle">
								<input type="checkbox" name="erc_settings[loop]" value="1" <?php checked( ! empty( $s['loop'] ) ); ?> />
								<span><?php esc_html_e( 'Infinite Loop', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>

						<div class="erc-field erc-col-third">
							<label class="erc-toggle">
								<input type="checkbox" id="erc_autoplay" name="erc_settings[autoplay]" value="1" data-erc-toggle-target=".erc-cond-autoplay" <?php checked( ! empty( $s['autoplay'] ) ); ?> />
								<span><?php esc_html_e( 'Enable Autoplay', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>

						<div class="erc-field erc-col-third erc-cond-autoplay">
							<label for="erc_autoplay_delay"><?php esc_html_e( 'Autoplay Delay (ms)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_autoplay_delay" name="erc_settings[autoplay_delay]" value="<?php echo esc_attr( (string) $s['autoplay_delay'] ); ?>" min="1000" max="20000" step="250" />
						</div>

						<div class="erc-field erc-col-third erc-cond-autoplay erc-align-end">
							<label class="erc-toggle">
								<input type="checkbox" name="erc_settings[pause_on_hover]" value="1" <?php checked( ! empty( $s['pause_on_hover'] ) ); ?> />
								<span><?php esc_html_e( 'Pause on Mouse Hover', 'elementary-remote-catalog' ); ?></span>
							</label>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 5: VISUAL STYLING -->
			<div class="erc-tab-panel" id="tab-style" role="tabpanel">
				<!-- Card Frame -->
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Card Frame & Padding', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_card_border_width"><?php esc_html_e( 'Border Width (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_card_border_width" name="erc_settings[card_border_width]" value="<?php echo esc_attr( (string) $s['card_border_width'] ); ?>" min="0" max="10" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_card_radius"><?php esc_html_e( 'Card Border Radius (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_card_radius" name="erc_settings[card_radius]" value="<?php echo esc_attr( (string) $s['card_radius'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_card_padding"><?php esc_html_e( 'Card Inner Padding (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_card_padding" name="erc_settings[card_padding]" value="<?php echo esc_attr( (string) $s['card_padding'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_card_bg"><?php esc_html_e( 'Card Background Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_card_bg', 'card_bg', $s['card_bg'], '#ffffff' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_card_border_color"><?php esc_html_e( 'Border Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_card_border_color', 'card_border_color', $s['card_border_color'], '#e5e7eb' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_card_border_hover_color"><?php esc_html_e( 'Hover Border Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_card_border_hover_color', 'card_border_hover_color', $s['card_border_hover_color'], '#d1d5db' ); ?>
						</div>
					</div>
				</div>

				<!-- Navigation Arrows -->
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Navigation Arrows (Dimensions & Colors)', 'elementary-remote-catalog' ); ?></h3>

					<div class="erc-dtm-matrix erc-dtm-compact">
						<div class="erc-dtm-row erc-dtm-head">
							<div class="erc-dtm-label"><?php esc_html_e( 'Arrow Dimensions (px)', 'elementary-remote-catalog' ); ?></div>
							<div><?php esc_html_e( 'Desktop', 'elementary-remote-catalog' ); ?></div>
							<div><?php esc_html_e( 'Tablet', 'elementary-remote-catalog' ); ?></div>
							<div><?php esc_html_e( 'Mobile', 'elementary-remote-catalog' ); ?></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Button Size (px)', 'elementary-remote-catalog' ); ?></div>
							<div><input type="number" name="erc_settings[arrow_btn_size_desktop]" value="<?php echo esc_attr( (string) $s['arrow_btn_size_desktop'] ); ?>" min="24" max="80" step="1" aria-label="<?php esc_attr_e( 'Desktop arrow button size', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[arrow_btn_size_tablet]" value="<?php echo esc_attr( (string) $s['arrow_btn_size_tablet'] ); ?>" min="24" max="80" step="1" aria-label="<?php esc_attr_e( 'Tablet arrow button size', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[arrow_btn_size_mobile]" value="<?php echo esc_attr( (string) $s['arrow_btn_size_mobile'] ); ?>" min="20" max="64" step="1" aria-label="<?php esc_attr_e( 'Mobile arrow button size', 'elementary-remote-catalog' ); ?>" /></div>
						</div>

						<div class="erc-dtm-row">
							<div class="erc-dtm-label"><?php esc_html_e( 'Icon Size (px)', 'elementary-remote-catalog' ); ?></div>
							<div><input type="number" name="erc_settings[arrow_icon_size_desktop]" value="<?php echo esc_attr( (string) $s['arrow_icon_size_desktop'] ); ?>" min="10" max="48" step="1" aria-label="<?php esc_attr_e( 'Desktop arrow icon size', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[arrow_icon_size_tablet]" value="<?php echo esc_attr( (string) $s['arrow_icon_size_tablet'] ); ?>" min="10" max="48" step="1" aria-label="<?php esc_attr_e( 'Tablet arrow icon size', 'elementary-remote-catalog' ); ?>" /></div>
							<div><input type="number" name="erc_settings[arrow_icon_size_mobile]" value="<?php echo esc_attr( (string) $s['arrow_icon_size_mobile'] ); ?>" min="10" max="40" step="1" aria-label="<?php esc_attr_e( 'Mobile arrow icon size', 'elementary-remote-catalog' ); ?>" /></div>
						</div>
					</div>

					<div class="erc-field-grid">
						<div class="erc-field erc-col-quarter">
							<label for="erc_arrow_stroke_width"><?php esc_html_e( 'Icon Stroke Width', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_arrow_stroke_width" name="erc_settings[arrow_stroke_width]" value="<?php echo esc_attr( Elementary_RC_Sanitize::format_float( (float) $s['arrow_stroke_width'], 1 ) ); ?>" min="1" max="4" step="0.1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_arrow_offset"><?php esc_html_e( 'Edge Offset (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_arrow_offset" name="erc_settings[arrow_offset]" value="<?php echo esc_attr( (string) $s['arrow_offset'] ); ?>" min="0" max="80" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_arrow_radius"><?php esc_html_e( 'Border Radius (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_arrow_radius" name="erc_settings[arrow_radius]" value="<?php echo esc_attr( (string) $s['arrow_radius'] ); ?>" min="0" max="60" step="1" />
						</div>

						<div class="erc-field erc-col-quarter">
							<label for="erc_arrow_border_width"><?php esc_html_e( 'Border Width (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_arrow_border_width" name="erc_settings[arrow_border_width]" value="<?php echo esc_attr( (string) $s['arrow_border_width'] ); ?>" min="0" max="6" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_color"><?php esc_html_e( 'Icon Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_color', 'arrow_color', $s['arrow_color'], '#111827' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_bg"><?php esc_html_e( 'Background (HEX / rgba)', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_bg', 'arrow_bg', $s['arrow_bg'], '#ffffff' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_border_color"><?php esc_html_e( 'Border Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_border_color', 'arrow_border_color', $s['arrow_border_color'], '#e5e7eb' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_hover_color"><?php esc_html_e( 'Hover Icon Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_hover_color', 'arrow_hover_color', $s['arrow_hover_color'], '#ffffff' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_hover_bg"><?php esc_html_e( 'Hover Background Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_hover_bg', 'arrow_hover_bg', $s['arrow_hover_bg'], '#111827' ); ?>
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_arrow_hover_border_color"><?php esc_html_e( 'Hover Border Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_arrow_hover_border_color', 'arrow_hover_border_color', $s['arrow_hover_border_color'], '#111827' ); ?>
						</div>
					</div>
				</div>

				<!-- Pagination Dots -->
				<div class="erc-section">
					<h3 class="erc-section-title"><?php esc_html_e( 'Pagination Dots', 'elementary-remote-catalog' ); ?></h3>
					<div class="erc-field-grid">
						<div class="erc-field erc-col-third">
							<label for="erc_dot_size"><?php esc_html_e( 'Dot Size (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_dot_size" name="erc_settings[dot_size]" value="<?php echo esc_attr( (string) $s['dot_size'] ); ?>" min="4" max="24" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_dot_gap"><?php esc_html_e( 'Dot Gap (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_dot_gap" name="erc_settings[dot_gap]" value="<?php echo esc_attr( (string) $s['dot_gap'] ); ?>" min="2" max="30" step="1" />
						</div>

						<div class="erc-field erc-col-third">
							<label for="erc_dot_margin_top"><?php esc_html_e( 'Top Margin (px)', 'elementary-remote-catalog' ); ?></label>
							<input type="number" id="erc_dot_margin_top" name="erc_settings[dot_margin_top]" value="<?php echo esc_attr( (string) $s['dot_margin_top'] ); ?>" min="0" max="80" step="1" />
						</div>

						<div class="erc-field erc-col-half">
							<label for="erc_dot_color"><?php esc_html_e( 'Inactive Dot Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_dot_color', 'dot_color', $s['dot_color'], '#cbd5e1' ); ?>
						</div>

						<div class="erc-field erc-col-half">
							<label for="erc_dot_active_color"><?php esc_html_e( 'Active Dot Color', 'elementary-remote-catalog' ); ?></label>
							<?php self::render_color_input( 'erc_dot_active_color', 'dot_active_color', $s['dot_active_color'], '#111827' ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Validates and saves catalog settings when the CPT post is saved.
	 *
	 * Automatically runs an initial/refresh sync if query parameters changed or cache is empty.
	 *
	 * @param int     $post_id Catalog post ID.
	 * @param WP_Post $post    Catalog post object.
	 * @return void
	 */
	public static function save_meta_boxes( $post_id, $post ) {
		if ( ! isset( $_POST['elementary_rc_meta_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['elementary_rc_meta_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'elementary_rc_save_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! $post || Elementary_RC_CPT::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$previous_settings = Elementary_RC_Sanitize::get_settings( $post_id );

		$raw_input = isset( $_POST['erc_settings'] ) && is_array( $_POST['erc_settings'] )
			? map_deep( wp_unslash( $_POST['erc_settings'] ), 'sanitize_text_field' )
			: array();

		$clean_settings = Elementary_RC_Sanitize::sanitize_settings( $raw_input, true );
		update_post_meta( $post_id, Elementary_RC_Sanitize::META_SETTINGS, $clean_settings );

		// Trigger automatic sync if store_url is valid and either cache is empty or source query filters changed.
		if ( ! empty( $clean_settings['store_url'] ) ) {
			$existing_items = Elementary_RC_Sync::get_items( $post_id );
			$query_keys     = array( 'store_url', 'categories', 'limit', 'orderby', 'in_stock_only' );
			$query_changed  = false;

			foreach ( $query_keys as $q_key ) {
				if ( $previous_settings[ $q_key ] !== $clean_settings[ $q_key ] ) {
					$query_changed = true;
					break;
				}
			}

			// Avoid remote requests when trashing a catalog.
			if ( 'trash' !== $post->post_status && ( empty( $existing_items ) || $query_changed ) ) {
				Elementary_RC_Sync::sync_catalog( $post_id );
			}
		}
	}

	/**
	 * Outputs a color text input ready for WP Color Picker or CSS rgba/var tokens.
	 *
	 * @param string $id            HTML input ID.
	 * @param string $key           Settings array key.
	 * @param string $value         Current color value.
	 * @param string $default_color Default hex fallback for WP Color Picker reset button.
	 * @return void
	 */
	private static function render_color_input( $id, $key, $value, $default_color ) {
		?>
		<input
			type="text"
			id="<?php echo esc_attr( $id ); ?>"
			name="erc_settings[<?php echo esc_attr( $key ); ?>]"
			value="<?php echo esc_attr( (string) $value ); ?>"
			class="erc-color-input"
			data-default-color="<?php echo esc_attr( $default_color ); ?>"
		/>
		<?php
	}

	/**
	 * Outputs a reusable font-weight `<select>`.
	 *
	 * @param string $id    HTML select ID.
	 * @param string $key   Settings array key.
	 * @param string $value Current weight value.
	 * @return void
	 */
	private static function render_weight_select( $id, $key, $value ) {
		?>
		<select id="<?php echo esc_attr( $id ); ?>" name="erc_settings[<?php echo esc_attr( $key ); ?>]">
			<option value="400" <?php selected( $value, '400' ); ?>><?php esc_html_e( '400 (Normal)', 'elementary-remote-catalog' ); ?></option>
			<option value="500" <?php selected( $value, '500' ); ?>><?php esc_html_e( '500 (Medium)', 'elementary-remote-catalog' ); ?></option>
			<option value="600" <?php selected( $value, '600' ); ?>><?php esc_html_e( '600 (Semi-Bold)', 'elementary-remote-catalog' ); ?></option>
			<option value="700" <?php selected( $value, '700' ); ?>><?php esc_html_e( '700 (Bold)', 'elementary-remote-catalog' ); ?></option>
			<option value="800" <?php selected( $value, '800' ); ?>><?php esc_html_e( '800 (Extra-Bold)', 'elementary-remote-catalog' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Outputs a reusable horizontal alignment `<select>`.
	 *
	 * @param string $id              HTML select ID.
	 * @param string $key             Settings array key.
	 * @param string $value           Current alignment value.
	 * @param bool   $include_stretch Whether to add a full-width stretch option.
	 * @return void
	 */
	private static function render_align_select( $id, $key, $value, $include_stretch = false ) {
		?>
		<select id="<?php echo esc_attr( $id ); ?>" name="erc_settings[<?php echo esc_attr( $key ); ?>]">
			<option value="left" <?php selected( $value, 'left' ); ?>><?php esc_html_e( 'Left', 'elementary-remote-catalog' ); ?></option>
			<option value="center" <?php selected( $value, 'center' ); ?>><?php esc_html_e( 'Center', 'elementary-remote-catalog' ); ?></option>
			<option value="right" <?php selected( $value, 'right' ); ?>><?php esc_html_e( 'Right', 'elementary-remote-catalog' ); ?></option>
			<?php if ( $include_stretch ) : ?>
				<option value="stretch" <?php selected( $value, 'stretch' ); ?>><?php esc_html_e( 'Full Width', 'elementary-remote-catalog' ); ?></option>
			<?php endif; ?>
		</select>
		<?php
	}

	/**
	 * Maps sync status meta to badge CSS class and human-readable label.
	 *
	 * @param array<string, mixed> $meta Sync diagnostic meta array.
	 * @return array{class: string, label: string}
	 */
	private static function get_badge_info( $meta ) {
		$status = isset( $meta['status'] ) ? (string) $meta['status'] : 'idle';
		$code   = isset( $meta['http_code'] ) ? absint( $meta['http_code'] ) : 0;

		if ( 'ok' === $status ) {
			return array(
				'class' => 'erc-badge-ok',
				'label' => $code > 0 ? sprintf( 'HTTP %d', $code ) : __( 'Healthy', 'elementary-remote-catalog' ),
			);
		}

		if ( 'warning' === $status ) {
			return array(
				'class' => 'erc-badge-warning',
				'label' => __( 'Preserved', 'elementary-remote-catalog' ),
			);
		}

		if ( 'error' === $status ) {
			return array(
				'class' => 'erc-badge-error',
				'label' => $code > 0 ? sprintf( 'HTTP %d', $code ) : __( 'Error', 'elementary-remote-catalog' ),
			);
		}

		return array(
			'class' => 'erc-badge-idle',
			'label' => __( 'Pending', 'elementary-remote-catalog' ),
		);
	}
}