<?php
/**
 * Fault-tolerant Store API synchronization, persistent meta storage, WP-Cron, and smart cache purge.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_Sync
 */
class Elementary_RC_Sync {

	/**
	 * Post meta key for normalized cached product items.
	 */
	const META_ITEMS = '_elementary_rc_items';

	/**
	 * Post meta key for SHA-256 digest of normalized items.
	 */
	const META_HASH = '_elementary_rc_data_hash';

	/**
	 * Post meta key for synchronization diagnostic metadata.
	 */
	const META_SYNC = '_elementary_rc_sync_meta';

	/**
	 * Registers cron, AJAX, and fallback admin-post hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( ELEMENTARY_RC_CRON_HOOK, array( __CLASS__, 'run_scheduled_sync' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_cron_scheduled' ) );
		add_action( 'wp_ajax_elementary_rc_sync_now', array( __CLASS__, 'ajax_sync_now' ) );
		add_action( 'admin_post_elementary_rc_sync_single', array( __CLASS__, 'handle_single_sync_redirect' ) );
	}

	/**
	 * Ensures the periodic cron hook remains scheduled even if files were updated manually.
	 *
	 * @return void
	 */
	public static function ensure_cron_scheduled() {
		if ( ! wp_next_scheduled( ELEMENTARY_RC_CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', ELEMENTARY_RC_CRON_HOOK );
		}
	}

	/**
	 * Retrieves cached normalized product items for a catalog.
	 *
	 * @param int $catalog_id Catalog post ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_items( $catalog_id ) {
		$items = get_post_meta( absint( $catalog_id ), self::META_ITEMS, true );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Retrieves sync diagnostic metadata for a catalog.
	 *
	 * @param int $catalog_id Catalog post ID.
	 * @return array<string, mixed>
	 */
	public static function get_sync_meta( $catalog_id ) {
		$catalog_id = absint( $catalog_id );
		$saved      = get_post_meta( $catalog_id, self::META_SYNC, true );
		$items      = self::get_items( $catalog_id );

		$defaults = array(
			'status'        => 'idle',
			'last_attempt'  => 0,
			'last_success'  => 0,
			'http_code'     => 0,
			'duration_ms'   => 0,
			'item_count'    => count( $items ),
			'error_message' => '',
			'changed'       => false,
		);

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$merged               = wp_parse_args( $saved, $defaults );
		$merged['item_count'] = count( $items );

		return $merged;
	}

	/**
	 * Periodic WP-Cron callback: scans published catalogs and syncs due ones.
	 *
	 * @return void
	 */
	public static function run_scheduled_sync() {
		$paged    = 1;
		$per_page = 50;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => Elementary_RC_CPT::POST_TYPE,
					'post_status'            => 'publish',
					'posts_per_page'         => $per_page,
					'paged'                  => $paged,
					'fields'                 => 'ids',
					'no_found_rows'          => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
				)
			);

			$catalog_ids = is_array( $query->posts ) ? $query->posts : array();
			$count       = count( $catalog_ids );

			foreach ( $catalog_ids as $catalog_id ) {
				$catalog_id = absint( $catalog_id );
				if ( self::is_catalog_due( $catalog_id ) ) {
					self::sync_catalog( $catalog_id );
				}
			}

			++$paged;
		} while ( $count === $per_page );
	}

	/**
	 * Checks whether a catalog is due for background synchronization.
	 *
	 * @param int $catalog_id Catalog post ID.
	 * @return bool
	 */
	public static function is_catalog_due( $catalog_id ) {
		$settings = Elementary_RC_Sanitize::get_settings( $catalog_id );
		if ( empty( $settings['store_url'] ) || 'manual' === $settings['sync_interval'] ) {
			return false;
		}

		$map = array(
			'4h'  => 4 * HOUR_IN_SECONDS,
			'6h'  => 6 * HOUR_IN_SECONDS,
			'12h' => 12 * HOUR_IN_SECONDS,
			'24h' => 24 * HOUR_IN_SECONDS,
		);

		$interval = isset( $map[ $settings['sync_interval'] ] ) ? $map[ $settings['sync_interval'] ] : 4 * HOUR_IN_SECONDS;
		$meta     = self::get_sync_meta( $catalog_id );
		$last     = absint( $meta['last_attempt'] );

		if ( 0 === $last ) {
			return true;
		}

		// Allow 90-second grace buffer for WP-Cron jitter.
		return ( time() - $last ) >= ( $interval - 90 );
	}

	/**
	 * Synchronizes a single catalog from its configured remote Store API endpoint.
	 *
	 * Preserves valid cached `_elementary_rc_items` on network, HTTP, or JSON errors.
	 *
	 * @param int $catalog_id Catalog post ID.
	 * @return array<string, mixed> Sync result metadata.
	 */
	public static function sync_catalog( $catalog_id ) {
		$catalog_id = absint( $catalog_id );
		$post       = get_post( $catalog_id );

		if ( ! $post || Elementary_RC_CPT::POST_TYPE !== $post->post_type ) {
			return array(
				'status'        => 'error',
				'http_code'     => 0,
				'duration_ms'   => 0,
				'item_count'    => 0,
				'error_message' => __( 'Invalid catalog post.', 'elementary-remote-catalog' ),
				'changed'       => false,
			);
		}

		$lock_key = 'elementary_rc_lock_' . $catalog_id;
		if ( get_transient( $lock_key ) ) {
			$current                  = self::get_sync_meta( $catalog_id );
			$current['error_message'] = __( 'A synchronization is already in progress for this catalog.', 'elementary-remote-catalog' );
			return $current;
		}

		set_transient( $lock_key, 1, 60 );

		try {
			$settings = Elementary_RC_Sanitize::get_settings( $catalog_id );
			$prev     = self::get_sync_meta( $catalog_id );

			if ( empty( $settings['store_url'] ) ) {
				return self::record_failure(
					$catalog_id,
					$prev,
					0,
					0,
					__( 'Target store URL is not configured.', 'elementary-remote-catalog' )
				);
			}

			$api_url    = self::build_products_endpoint_url( $settings, true );
			$started_at = microtime( true );
			$response   = wp_safe_remote_get( $api_url, self::get_http_args() );
			$duration   = (int) round( ( microtime( true ) - $started_at ) * 1000 );

			if ( is_wp_error( $response ) ) {
				return self::record_failure(
					$catalog_id,
					$prev,
					0,
					$duration,
					$response->get_error_message()
				);
			}

			$http_code = (int) wp_remote_retrieve_response_code( $response );

			// Compatibility retry without stock_status query param if remote schema rejected it with HTTP 400.
			if ( 400 === $http_code && ! empty( $settings['in_stock_only'] ) ) {
				$fallback_api_url = self::build_products_endpoint_url( $settings, false );
				$retry_start      = microtime( true );
				$retry_response   = wp_safe_remote_get( $fallback_api_url, self::get_http_args() );
				$duration        += (int) round( ( microtime( true ) - $retry_start ) * 1000 );

				if ( ! is_wp_error( $retry_response ) ) {
					$response  = $retry_response;
					$http_code = (int) wp_remote_retrieve_response_code( $response );
				}
			}

			if ( 200 !== $http_code ) {
				$msg = sprintf(
					/* translators: %d: HTTP response status code. */
					__( 'Remote store returned an unexpected HTTP %d response.', 'elementary-remote-catalog' ),
					$http_code
				);
				return self::record_failure( $catalog_id, $prev, $http_code, $duration, $msg );
			}

			$body    = wp_remote_retrieve_body( $response );
			$decoded = json_decode( $body, true );

			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
				return self::record_failure(
					$catalog_id,
					$prev,
					$http_code,
					$duration,
					__( 'Received an invalid JSON response from the remote store.', 'elementary-remote-catalog' )
				);
			}

			// Detect WP_Error-shaped associative REST error payload.
			if ( isset( $decoded['code'], $decoded['message'] ) && ! isset( $decoded[0] ) ) {
				return self::record_failure(
					$catalog_id,
					$prev,
					$http_code,
					$duration,
					sanitize_text_field( (string) $decoded['message'] )
				);
			}

			$normalized = self::normalize_products( $decoded, $settings );
			$existing   = self::get_items( $catalog_id );

			// Empty response safety lock: preserve existing items if enabled.
			if ( empty( $normalized ) && ! empty( $existing ) && ! empty( $settings['preserve_on_empty'] ) ) {
				$meta = array(
					'status'        => 'warning',
					'last_attempt'  => time(),
					'last_success'  => absint( $prev['last_success'] ),
					'http_code'     => 200,
					'duration_ms'   => $duration,
					'item_count'    => count( $existing ),
					'error_message' => __( 'Remote store returned 0 products; existing cached items were preserved.', 'elementary-remote-catalog' ),
					'changed'       => false,
				);
				update_post_meta( $catalog_id, self::META_SYNC, $meta );
				return $meta;
			}

			$encoded  = (string) wp_json_encode( $normalized );
			$new_hash = hash( 'sha256', $encoded );
			$old_hash = (string) get_post_meta( $catalog_id, self::META_HASH, true );
			$changed  = ( $new_hash !== $old_hash );

			update_post_meta( $catalog_id, self::META_ITEMS, $normalized );
			update_post_meta( $catalog_id, self::META_HASH, $new_hash );

			$now  = time();
			$meta = array(
				'status'        => 'ok',
				'last_attempt'  => $now,
				'last_success'  => $now,
				'http_code'     => 200,
				'duration_ms'   => $duration,
				'item_count'    => count( $normalized ),
				'error_message' => '',
				'changed'       => $changed,
			);
			update_post_meta( $catalog_id, self::META_SYNC, $meta );

			if ( $changed && ! empty( $settings['purge_cache_on_change'] ) ) {
				self::purge_page_caches( $catalog_id );
			}

			return $meta;
		} finally {
			delete_transient( $lock_key );
		}
	}

	/**
	 * Records a sync failure without modifying `_elementary_rc_items`.
	 *
	 * @param int                  $catalog_id    Catalog post ID.
	 * @param array<string, mixed> $prev_meta     Previous sync meta.
	 * @param int                  $http_code     HTTP response code.
	 * @param int                  $duration_ms   Elapsed time in ms.
	 * @param string               $error_message Clean diagnostic message.
	 * @return array<string, mixed>
	 */
	private static function record_failure( $catalog_id, $prev_meta, $http_code, $duration_ms, $error_message ) {
		$existing = self::get_items( $catalog_id );
		$meta     = array(
			'status'        => 'error',
			'last_attempt'  => time(),
			'last_success'  => isset( $prev_meta['last_success'] ) ? absint( $prev_meta['last_success'] ) : 0,
			'http_code'     => absint( $http_code ),
			'duration_ms'   => absint( $duration_ms ),
			'item_count'    => count( $existing ),
			'error_message' => sanitize_text_field( $error_message ),
			'changed'       => false,
		);

		update_post_meta( $catalog_id, self::META_SYNC, $meta );

		return $meta;
	}

	/**
	 * Standard safe HTTP client arguments.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_http_args() {
		return array(
			'timeout'     => 15,
			'redirection' => 3,
			'sslverify'   => true,
			'headers'     => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'ElementaryRemoteCatalog/' . ELEMENTARY_RC_VERSION . '; ' . home_url( '/' ),
			),
		);
	}

	/**
	 * Builds the public Store API `/wc/store/v1/products` URL with filters.
	 *
	 * @param array<string, mixed> $settings           Sanitized catalog settings.
	 * @param bool                 $include_stock_flag Whether to attach `stock_status=instock`.
	 * @return string
	 */
	private static function build_products_endpoint_url( $settings, $include_stock_flag = true ) {
		$base_url = untrailingslashit( (string) $settings['store_url'] ) . '/wp-json/wc/store/v1/products';

		$orderby = 'date';
		$order   = 'desc';

		if ( 'title_asc' === $settings['orderby'] ) {
			$orderby = 'title';
			$order   = 'asc';
		} elseif ( 'menu_order_asc' === $settings['orderby'] ) {
			$orderby = 'menu_order';
			$order   = 'asc';
		}

		$query_args = array(
			'per_page' => Elementary_RC_Sanitize::clamp_int( $settings['limit'], 1, 50, 12 ),
			'orderby'  => $orderby,
			'order'    => $order,
		);

		if ( ! empty( $settings['categories'] ) ) {
			$resolved_cats = self::resolve_category_param( $settings['store_url'], $settings['categories'] );
			if ( '' !== $resolved_cats ) {
				$query_args['category'] = $resolved_cats;
			}
		}

		if ( $include_stock_flag && ! empty( $settings['in_stock_only'] ) ) {
			$query_args['stock_status'] = 'instock';
		}

		return add_query_arg( $query_args, $base_url );
	}

	/**
	 * Resolves category filter tokens (numeric IDs or slugs) into a Store API `category` parameter.
	 *
	 * Numeric IDs require zero extra requests; slugs are resolved via `/wc/store/v1/products/categories`
	 * and cached in a 1-hour transient per remote store URL.
	 *
	 * @param string $store_url      Sanitized base store URL.
	 * @param string $categories_csv Comma-separated IDs or slugs.
	 * @return string
	 */
	private static function resolve_category_param( $store_url, $categories_csv ) {
		$raw_parts = explode( ',', $categories_csv );
		$ids       = array();
		$slugs     = array();

		foreach ( $raw_parts as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			if ( ctype_digit( $part ) ) {
				$ids[] = (string) absint( $part );
			} else {
				$slugs[] = sanitize_title( $part );
			}
		}

		if ( empty( $slugs ) ) {
			return implode( ',', array_unique( array_filter( $ids ) ) );
		}

		$cache_key = 'elementary_rc_cats_' . substr( md5( $store_url ), 0, 16 );
		$slug_map  = get_transient( $cache_key );

		if ( ! is_array( $slug_map ) ) {
			$slug_map = array();
			$cats_url = add_query_arg(
				array( 'per_page' => 100 ),
				untrailingslashit( $store_url ) . '/wp-json/wc/store/v1/products/categories'
			);

			$response = wp_safe_remote_get( $cats_url, self::get_http_args() );
			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$list = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $list ) ) {
					foreach ( $list as $cat_item ) {
						if ( is_array( $cat_item ) && ! empty( $cat_item['id'] ) && ! empty( $cat_item['slug'] ) ) {
							$slug_map[ sanitize_title( (string) $cat_item['slug'] ) ] = (string) absint( $cat_item['id'] );
						}
					}
					set_transient( $cache_key, $slug_map, HOUR_IN_SECONDS );
				}
			}
		}

		$fallback_tokens = array();
		foreach ( $slugs as $slug ) {
			if ( isset( $slug_map[ $slug ] ) ) {
				$ids[] = $slug_map[ $slug ];
			} else {
				$fallback_tokens[] = $slug;
			}
		}

		$merged = array_unique( array_filter( array_merge( $ids, $fallback_tokens ) ) );

		return implode( ',', $merged );
	}

	/**
	 * Normalizes raw Store API product payloads strictly to the 4 permitted fields.
	 *
	 * @param array<int, mixed>    $raw_items Decoded JSON array.
	 * @param array<string, mixed> $settings  Catalog settings.
	 * @return array<int, array<string, mixed>>
	 */
	private static function normalize_products( $raw_items, $settings ) {
		$limit      = Elementary_RC_Sanitize::clamp_int( $settings['limit'], 1, 50, 12 );
		$normalized = array();

		foreach ( $raw_items as $raw ) {
			if ( ! is_array( $raw ) ) {
				continue;
			}

			// Local stock safety filter.
			if ( ! empty( $settings['in_stock_only'] ) && isset( $raw['is_in_stock'] ) && false === (bool) $raw['is_in_stock'] ) {
				continue;
			}

			$url = isset( $raw['permalink'] ) ? self::sanitize_remote_asset_url( $raw['permalink'] ) : '';
			if ( '' === $url ) {
				continue;
			}

			$title   = isset( $raw['name'] ) ? self::clean_plain_text( $raw['name'] ) : '';
			$excerpt = isset( $raw['short_description'] ) ? self::clean_plain_text( $raw['short_description'] ) : '';

			$image_url    = '';
			$image_alt    = '';
			$image_width  = 0;
			$image_height = 0;

			if ( ! empty( $raw['images'] ) && is_array( $raw['images'] ) && ! empty( $raw['images'][0] ) && is_array( $raw['images'][0] ) ) {
				$cover        = $raw['images'][0];
				$image_url    = isset( $cover['src'] ) ? self::sanitize_remote_asset_url( $cover['src'] ) : '';
				$image_alt    = isset( $cover['alt'] ) ? self::clean_plain_text( $cover['alt'] ) : '';
				$image_width  = isset( $cover['width'] ) ? absint( $cover['width'] ) : 0;
				$image_height = isset( $cover['height'] ) ? absint( $cover['height'] ) : 0;
			}

			if ( '' === $image_alt ) {
				$image_alt = $title;
			}

			$normalized[] = array(
				'id'           => isset( $raw['id'] ) ? absint( $raw['id'] ) : 0,
				'title'        => $title,
				'excerpt'      => $excerpt,
				'url'          => $url,
				'image_url'    => $image_url,
				'image_alt'    => $image_alt,
				'image_width'  => $image_width,
				'image_height' => $image_height,
			);

			if ( count( $normalized ) >= $limit ) {
				break;
			}
		}

		return $normalized;
	}

	/**
	 * Strips HTML tags, decodes HTML entities, and collapses whitespace into clean plain text.
	 *
	 * @param mixed $raw Raw HTML/entity text from Store API.
	 * @return string
	 */
	private static function clean_plain_text( $raw ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$stripped = wp_strip_all_tags( (string) $raw, true );
		$decoded  = html_entity_decode( $stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$compact  = preg_replace( '/\s+/u', ' ', $decoded );

		return trim( is_string( $compact ) ? $compact : $decoded );
	}

	/**
	 * Sanitizes remote product or image URLs (`http`/`https` only), preserving spaces in upload paths.
	 *
	 * @param mixed $raw Raw URL string.
	 * @return string
	 */
	private static function sanitize_remote_asset_url( $raw ) {
		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$trimmed = trim( (string) $raw );
		if ( '' === $trimmed ) {
			return '';
		}

		$encoded = str_replace( ' ', '%20', $trimmed );
		$clean   = esc_url_raw( $encoded, array( 'http', 'https' ) );

		if ( '' === $clean ) {
			return '';
		}

		$scheme = wp_parse_url( $clean, PHP_URL_SCHEME );
		if ( ! is_string( $scheme ) || ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) ) {
			return '';
		}

		return $clean;
	}

	/**
	 * Purges supported full-page cache plugins when catalog product data changes.
	 *
	 * @param int $catalog_id Catalog post ID that triggered the change.
	 * @return void
	 */
	public static function purge_page_caches( $catalog_id ) {
		// LiteSpeed Cache.
		if ( has_action( 'litespeed_purge_all' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache integration hook.
			do_action( 'litespeed_purge_all' );
		}

		// WP Rocket.
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}

		// W3 Total Cache.
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		// WP Super Cache.
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		// WP Fastest Cache.
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache();
		}

		// SiteGround Speed Optimizer.
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}

		/**
		 * Fires after Elementary Remote Catalog triggers conditional page cache purging on data change.
		 *
		 * @param int $catalog_id Catalog post ID.
		 */
		do_action( 'elementary_rc_after_cache_purge', absint( $catalog_id ) );
	}

	/**
	 * AJAX handler for "Sync Now" button in edit screen and list table.
	 *
	 * Also accepts optional live source/sync form fields so a newly created draft catalog
	 * can be tested with one click before hitting Publish.
	 *
	 * @return void
	 */
	public static function ajax_sync_now() {
		check_ajax_referer( 'elementary_rc_sync_nonce', 'nonce' );

		$catalog_id = isset( $_POST['catalog_id'] ) ? absint( wp_unslash( $_POST['catalog_id'] ) ) : 0;
		if ( $catalog_id <= 0 || ! current_user_can( 'edit_post', $catalog_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to synchronize this catalog.', 'elementary-remote-catalog' ) ),
				403
			);
		}

		// Optionally persist live source/sync inputs submitted from the edit screen before syncing.
		if ( isset( $_POST['live_settings'] ) && is_array( $_POST['live_settings'] ) ) {
			$raw_live = map_deep( wp_unslash( $_POST['live_settings'] ), 'sanitize_text_field' );
			$current  = Elementary_RC_Sanitize::get_settings( $catalog_id );

			$live_keys = array(
				'store_url',
				'categories',
				'limit',
				'orderby',
				'in_stock_only',
				'sync_interval',
				'preserve_on_empty',
				'purge_cache_on_change',
			);

			foreach ( $live_keys as $key ) {
				if ( array_key_exists( $key, $raw_live ) ) {
					$current[ $key ] = $raw_live[ $key ];
				}
			}

			$sanitized = Elementary_RC_Sanitize::sanitize_settings( $current, false );
			update_post_meta( $catalog_id, Elementary_RC_Sanitize::META_SETTINGS, $sanitized );
		}

		$meta  = self::sync_catalog( $catalog_id );
		$items = self::get_items( $catalog_id );

		$preview_items = array();
		foreach ( array_slice( $items, 0, 12 ) as $item ) {
			$preview_items[] = array(
				'id'        => isset( $item['id'] ) ? absint( $item['id'] ) : 0,
				'title'     => isset( $item['title'] ) ? (string) $item['title'] : '',
				'image_url' => isset( $item['image_url'] ) ? (string) $item['image_url'] : '',
				'url'       => isset( $item['url'] ) ? (string) $item['url'] : '',
			);
		}

		$last_success_human = '';
		$last_success_ago   = '';
		if ( ! empty( $meta['last_success'] ) ) {
			$ago_diff           = human_time_diff( absint( $meta['last_success'] ), time() );
			$last_success_human = sprintf(
				/* translators: 1: formatted local date/time, 2: relative time ago. */
				__( '%1$s (%2$s ago)', 'elementary-remote-catalog' ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), absint( $meta['last_success'] ) ),
				$ago_diff
			);
			$last_success_ago   = sprintf(
				/* translators: %s: human-readable relative time difference. */
				__( 'Last: %s ago', 'elementary-remote-catalog' ),
				$ago_diff
			);
		}

		$item_count        = isset( $meta['item_count'] ) ? absint( $meta['item_count'] ) : 0;
		$items_count_label = sprintf(
			/* translators: %d: number of cached products. */
			_n( '%d item', '%d items', $item_count, 'elementary-remote-catalog' ),
			$item_count
		);

		wp_send_json_success(
			array(
				'meta'               => $meta,
				'last_success_human' => $last_success_human,
				'last_success_ago'   => $last_success_ago,
				'items_count_label'  => $items_count_label,
				'preview_items'      => $preview_items,
			)
		);
	}

	/**
	 * Non-JS fallback handler for the list table "Sync Now" link.
	 *
	 * @return void
	 */
	public static function handle_single_sync_redirect() {
		$catalog_id = isset( $_GET['catalog_id'] ) ? absint( wp_unslash( $_GET['catalog_id'] ) ) : 0;

		if ( $catalog_id <= 0 || ! current_user_can( 'edit_post', $catalog_id ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'elementary-remote-catalog' ), 403 );
		}

		check_admin_referer( 'elementary_rc_sync_single_' . $catalog_id );

		$meta = self::sync_catalog( $catalog_id );

		$redirect_url = add_query_arg(
			array(
				'post_type'  => Elementary_RC_CPT::POST_TYPE,
				'erc_synced' => isset( $meta['status'] ) ? sanitize_key( $meta['status'] ) : 'error',
			),
			admin_url( 'edit.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}
}