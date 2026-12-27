<?php
/**
 * Registers the `elementary_rc` Custom Post Type and custom admin table columns.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_CPT
 */
class Elementary_RC_CPT {

	/**
	 * Post type slug (must not exceed WordPress 20-character limit).
	 */
	const POST_TYPE = 'elementary_rc';

	/**
	 * Hooks CPT registration and admin list table customizations.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'filter_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'filter_updated_messages' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_list_sync_notice' ) );
	}

	/**
	 * Registers the non-public `elementary_rc` Custom Post Type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		$labels = array(
			'name'               => __( 'Remote Catalogs', 'elementary-remote-catalog' ),
			'singular_name'      => __( 'Catalog', 'elementary-remote-catalog' ),
			'menu_name'          => __( 'Remote Catalog', 'elementary-remote-catalog' ),
			'name_admin_bar'     => __( 'Remote Catalog', 'elementary-remote-catalog' ),
			'add_new'            => __( 'Add New Catalog', 'elementary-remote-catalog' ),
			'add_new_item'       => __( 'Add New Catalog', 'elementary-remote-catalog' ),
			'new_item'           => __( 'New Catalog', 'elementary-remote-catalog' ),
			'edit_item'          => __( 'Edit Catalog', 'elementary-remote-catalog' ),
			'view_item'          => __( 'View Catalog', 'elementary-remote-catalog' ),
			'all_items'          => __( 'All Catalogs', 'elementary-remote-catalog' ),
			'search_items'       => __( 'Search Catalogs', 'elementary-remote-catalog' ),
			'not_found'          => __( 'No catalogs found.', 'elementary-remote-catalog' ),
			'not_found_in_trash' => __( 'No catalogs found in Trash.', 'elementary-remote-catalog' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => false,
			'query_var'           => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => 58,
			'menu_icon'           => 'dashicons-slides',
			'supports'            => array( 'title' ),
		);

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Configures custom columns for the `elementary_rc` admin list table.
	 *
	 * @param array<string, string> $columns Default columns.
	 * @return array<string, string>
	 */
	public static function filter_columns( $columns ) {
		$new_columns = array();

		if ( isset( $columns['cb'] ) ) {
			$new_columns['cb'] = $columns['cb'];
		}

		$new_columns['title']       = __( 'Catalog Name', 'elementary-remote-catalog' );
		$new_columns['shortcode']   = __( 'Shortcode', 'elementary-remote-catalog' );
		$new_columns['source']      = __( 'Source Store & Category', 'elementary-remote-catalog' );
		$new_columns['sync_status'] = __( 'Sync Status', 'elementary-remote-catalog' );
		$new_columns['erc_actions'] = __( 'Quick Action', 'elementary-remote-catalog' );

		return $new_columns;
	}

	/**
	 * Renders content for custom list table columns.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Catalog post ID.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		$post_id = absint( $post_id );

		if ( 'shortcode' === $column ) {
			$shortcode = sprintf( '[elementary_remote_catalog id="%d"]', $post_id );
			echo '<div class="erc-shortcode-cell">';
			echo '<code class="erc-shortcode-code">' . esc_html( $shortcode ) . '</code> ';
			echo '<button type="button" class="button button-small erc-copy-shortcode" data-shortcode="' . esc_attr( $shortcode ) . '" data-copied-text="' . esc_attr__( 'Copied', 'elementary-remote-catalog' ) . '">';
			echo esc_html__( 'Copy', 'elementary-remote-catalog' );
			echo '</button>';
			echo '</div>';
			return;
		}

		if ( 'source' === $column ) {
			$settings = Elementary_RC_Sanitize::get_settings( $post_id );
			if ( empty( $settings['store_url'] ) ) {
				echo '<span class="erc-muted">' . esc_html__( 'Store URL not configured', 'elementary-remote-catalog' ) . '</span>';
				return;
			}

			$parsed = wp_parse_url( $settings['store_url'] );
			$host   = ! empty( $parsed['host'] ) ? $parsed['host'] : $settings['store_url'];
			$path   = ! empty( $parsed['path'] ) && '/' !== $parsed['path'] ? $parsed['path'] : '';

			echo '<div class="erc-source-cell">';
			echo '<strong>' . esc_html( $host . $path ) . '</strong>';
			if ( ! empty( $settings['categories'] ) ) {
				echo '<br><span class="erc-source-cats">';
				echo esc_html(
					sprintf(
						/* translators: %s: comma-separated category IDs or slugs. */
						__( 'Category: %s', 'elementary-remote-catalog' ),
						$settings['categories']
					)
				);
				echo '</span>';
			} else {
				echo '<br><span class="erc-muted">' . esc_html__( 'All categories', 'elementary-remote-catalog' ) . '</span>';
			}
			echo '</div>';
			return;
		}

		if ( 'sync_status' === $column ) {
			$meta   = Elementary_RC_Sync::get_sync_meta( $post_id );
			$status = $meta['status'];

			$badge_class = 'erc-badge-idle';
			$badge_label = __( 'Pending', 'elementary-remote-catalog' );

			if ( 'ok' === $status ) {
				$badge_class = 'erc-badge-ok';
				$badge_label = ! empty( $meta['http_code'] ) ? sprintf( 'HTTP %d', absint( $meta['http_code'] ) ) : __( 'Healthy', 'elementary-remote-catalog' );
			} elseif ( 'warning' === $status ) {
				$badge_class = 'erc-badge-warning';
				$badge_label = __( 'Preserved', 'elementary-remote-catalog' );
			} elseif ( 'error' === $status ) {
				$badge_class = 'erc-badge-error';
				$badge_label = ! empty( $meta['http_code'] ) ? sprintf( 'HTTP %d', absint( $meta['http_code'] ) ) : __( 'Error', 'elementary-remote-catalog' );
			}

			echo '<div class="erc-sync-cell" data-erc-status-cell="' . esc_attr( (string) $post_id ) . '">';
			echo '<span class="erc-badge ' . esc_attr( $badge_class ) . '">' . esc_html( $badge_label ) . '</span> ';
			echo '<span class="erc-sync-count">';
			echo esc_html(
				sprintf(
					/* translators: %d: number of cached products. */
					_n( '%d item', '%d items', absint( $meta['item_count'] ), 'elementary-remote-catalog' ),
					absint( $meta['item_count'] )
				)
			);
			echo '</span>';

			if ( ! empty( $meta['last_success'] ) ) {
				$ago = human_time_diff( absint( $meta['last_success'] ), time() );
				echo '<br><span class="erc-muted">';
				echo esc_html(
					sprintf(
						/* translators: %s: human-readable relative time difference. */
						__( 'Last: %s ago', 'elementary-remote-catalog' ),
						$ago
					)
				);
				echo '</span>';
			}

			if ( 'error' === $status && ! empty( $meta['error_message'] ) ) {
				echo '<br><span class="erc-error-note">' . esc_html( $meta['error_message'] ) . '</span>';
			}
			echo '</div>';
			return;
		}

		if ( 'erc_actions' === $column ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			$fallback_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'     => 'elementary_rc_sync_single',
						'catalog_id' => $post_id,
					),
					admin_url( 'admin-post.php' )
				),
				'elementary_rc_sync_single_' . $post_id
			);

			echo '<a href="' . esc_url( $fallback_url ) . '" class="button button-small erc-inline-sync-btn" data-catalog-id="' . esc_attr( (string) $post_id ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'elementary_rc_sync_nonce' ) ) . '">';
			echo esc_html__( 'Sync Now', 'elementary-remote-catalog' );
			echo '</a>';
		}
	}

	/**
	 * Customizes post save feedback messages for catalogs.
	 *
	 * @param array<string, array<int, string>> $messages Default WP post messages.
	 * @return array<string, array<int, string>>
	 */
	public static function filter_updated_messages( $messages ) {
		$messages[ self::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Catalog settings updated.', 'elementary-remote-catalog' ),
			4  => __( 'Catalog settings updated.', 'elementary-remote-catalog' ),
			6  => __( 'Catalog published and ready to embed.', 'elementary-remote-catalog' ),
			7  => __( 'Catalog saved.', 'elementary-remote-catalog' ),
			10 => __( 'Catalog draft updated.', 'elementary-remote-catalog' ),
		);

		return $messages;
	}

	/**
	 * Displays admin notice after a non-AJAX fallback sync from the list table.
	 *
	 * @return void
	 */
	public static function render_list_sync_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . self::POST_TYPE !== $screen->id ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status notice flag after verified admin_post redirect.
		$sync_result = isset( $_GET['erc_synced'] ) ? sanitize_key( wp_unslash( $_GET['erc_synced'] ) ) : '';
		if ( '' === $sync_result ) {
			return;
		}

		if ( 'ok' === $sync_result ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Catalog synchronized.', 'elementary-remote-catalog' ) . '</p></div>';
		} elseif ( 'warning' === $sync_result ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Remote store returned an empty list; existing cached items were preserved.', 'elementary-remote-catalog' ) . '</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Synchronization failed; existing cached items were preserved. Check the Sync Status column for details.', 'elementary-remote-catalog' ) . '</p></div>';
		}
	}
}