<?php
/**
 * Registers the no-build `elementary-remote-catalog/carousel` dynamic Gutenberg block.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elementary_RC_Block
 */
class Elementary_RC_Block {

	/**
	 * Hooks block registration and block editor localization.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'localize_editor_data' ) );
	}

	/**
	 * Registers block script, inline editor styles, and dynamic render callback.
	 *
	 * @return void
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'elementary-rc-block-editor',
			ELEMENTARY_RC_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components' ),
			ELEMENTARY_RC_VERSION,
			true
		);

		wp_register_style(
			'elementary-rc-block-editor',
			false,
			array(),
			ELEMENTARY_RC_VERSION
		);
		wp_add_inline_style( 'elementary-rc-block-editor', self::get_editor_css() );

		register_block_type(
			'elementary-remote-catalog/carousel',
			array(
				'api_version'     => 3,
				'editor_script'   => 'elementary-rc-block-editor',
				'editor_style'    => 'elementary-rc-block-editor',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'catalogId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'supports'        => array(
					'html' => false,
				),
			)
		);
	}

	/**
	 * Dynamic frontend render callback shared with `[elementary_remote_catalog]` shortcode.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$catalog_id = isset( $attributes['catalogId'] ) ? absint( $attributes['catalogId'] ) : 0;
		return Elementary_RC_Renderer::render( $catalog_id );
	}

	/**
	 * Passes catalog list, cached cover thumbnails, and UI strings to the block editor.
	 *
	 * @return void
	 */
	public static function localize_editor_data() {
		if ( ! wp_script_is( 'elementary-rc-block-editor', 'registered' ) ) {
			return;
		}

		$query = new WP_Query(
			array(
				'post_type'              => Elementary_RC_CPT::POST_TYPE,
				'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page'         => 100,
				'orderby'                => 'title',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		$catalogs = array();
		$posts    = is_array( $query->posts ) ? $query->posts : array();

		foreach ( $posts as $catalog_post ) {
			if ( ! ( $catalog_post instanceof WP_Post ) ) {
				continue;
			}

			$id       = absint( $catalog_post->ID );
			$settings = Elementary_RC_Sanitize::get_settings( $id );
			$meta     = Elementary_RC_Sync::get_sync_meta( $id );
			$items    = Elementary_RC_Sync::get_items( $id );

			$host = '';
			if ( ! empty( $settings['store_url'] ) ) {
				$parsed = wp_parse_url( $settings['store_url'] );
				$host   = ! empty( $parsed['host'] ) ? $parsed['host'] : $settings['store_url'];
			}

			$thumbs = array();
			foreach ( array_slice( $items, 0, 4 ) as $item ) {
				$thumbs[] = array(
					'title'     => isset( $item['title'] ) ? (string) $item['title'] : '',
					'image_url' => isset( $item['image_url'] ) ? (string) $item['image_url'] : '',
				);
			}

			$title = get_the_title( $id );
			if ( '' === trim( $title ) ) {
				$title = sprintf(
					/* translators: %d: Catalog post ID. */
					__( '(Untitled Catalog #%d)', 'elementary-remote-catalog' ),
					$id
				);
			}

			$item_count = isset( $meta['item_count'] ) ? absint( $meta['item_count'] ) : 0;

			$catalogs[] = array(
				'id'         => $id,
				'title'      => $title,
				'postStatus' => (string) $catalog_post->post_status,
				'storeHost'  => $host,
				'categories' => (string) $settings['categories'],
				'columns'    => sprintf(
					'D:%d · T:%d · M:%d',
					absint( $settings['slides_desktop'] ),
					absint( $settings['slides_tablet'] ),
					absint( $settings['slides_mobile'] )
				),
				'syncStatus' => isset( $meta['status'] ) ? (string) $meta['status'] : 'idle',
				'itemCount'  => $item_count,
				'countLabel' => sprintf(
					/* translators: %d: number of cached products. */
					_n( '%d item', '%d items', $item_count, 'elementary-remote-catalog' ),
					$item_count
				),
				'editUrl'    => (string) get_edit_post_link( $id, 'raw' ),
				'thumbs'     => $thumbs,
			);
		}

		wp_localize_script(
			'elementary-rc-block-editor',
			'elementaryRcBlockData',
			array(
				'catalogs'      => $catalogs,
				'newCatalogUrl' => admin_url( 'post-new.php?post_type=' . Elementary_RC_CPT::POST_TYPE ),
				'manageUrl'     => admin_url( 'edit.php?post_type=' . Elementary_RC_CPT::POST_TYPE ),
				'i18n'          => array(
					'blockTitle'        => __( 'Remote Catalog Carousel', 'elementary-remote-catalog' ),
					'blockDescription'  => __( 'Displays remote store product covers in a persistent-cached, responsive carousel.', 'elementary-remote-catalog' ),
					'panelTitle'        => __( 'Catalog Settings', 'elementary-remote-catalog' ),
					'selectLabel'       => __( 'Select Catalog', 'elementary-remote-catalog' ),
					'selectOption'      => __( '— Select a catalog —', 'elementary-remote-catalog' ),
					'placeholderDesc'   => __( 'Choose a saved Remote Catalog showcase to display on the frontend.', 'elementary-remote-catalog' ),
					'noCatalogsNotice'  => __( 'No Remote Catalog entries have been created yet.', 'elementary-remote-catalog' ),
					'createCatalogBtn'  => __( 'Create New Catalog', 'elementary-remote-catalog' ),
					'editCatalogBtn'    => __( 'Edit Catalog', 'elementary-remote-catalog' ),
					'manageCatalogsBtn' => __( 'All Catalogs', 'elementary-remote-catalog' ),
					'missingCatalog'    => __( 'The selected catalog could not be found or was deleted. Please select another catalog.', 'elementary-remote-catalog' ),
					'draftBadge'        => __( 'Draft', 'elementary-remote-catalog' ),
					'statusOk'          => __( 'Healthy', 'elementary-remote-catalog' ),
					'statusWarning'     => __( 'Preserved', 'elementary-remote-catalog' ),
					'statusError'       => __( 'Error', 'elementary-remote-catalog' ),
					'statusIdle'        => __( 'Pending', 'elementary-remote-catalog' ),
					'itemsSuffix'       => __( 'items', 'elementary-remote-catalog' ),
					'allCategories'     => __( 'All categories', 'elementary-remote-catalog' ),
					'noSource'          => __( 'Store URL not configured', 'elementary-remote-catalog' ),
					'emptyCacheNote'    => __( 'No cached products in this catalog yet. Click "Sync Now" on the catalog edit screen.', 'elementary-remote-catalog' ),
					'noCover'           => __( 'No Cover', 'elementary-remote-catalog' ),
				),
			)
		);
	}

	/**
	 * Returns lightweight scoped CSS injected into the block editor canvas (iframe-safe).
	 *
	 * @return string
	 */
	private static function get_editor_css() {
		return '
		.erc-block-card {
			border: 1px solid #cbd5e1;
			border-radius: 10px;
			background: #ffffff;
			padding: 16px;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
			color: #0f172a;
		}
		.erc-block-header {
			display: flex;
			align-items: center;
			justify-content: space-between;
			flex-wrap: wrap;
			gap: 10px;
			padding-bottom: 12px;
			border-bottom: 1px solid #f1f5f9;
		}
		.erc-block-title-wrap {
			display: flex;
			align-items: center;
			gap: 8px;
			flex-wrap: wrap;
		}
		.erc-block-brand {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 26px;
			height: 26px;
			border-radius: 6px;
			background: #0f172a;
			color: #ffffff;
			flex-shrink: 0;
		}
		.erc-block-brand svg {
			width: 15px;
			height: 15px;
		}
		.erc-block-title {
			font-size: 14px;
			font-weight: 600;
			color: #0f172a;
			margin: 0;
		}
		.erc-block-pill {
			display: inline-flex;
			align-items: center;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 600;
			line-height: 1.4;
		}
		.erc-block-pill-ok { background: #dcfce7; color: #166534; }
		.erc-block-pill-warning { background: #fef9c3; color: #854d0e; }
		.erc-block-pill-error { background: #fee2e2; color: #991b1b; }
		.erc-block-pill-idle { background: #f1f5f9; color: #475569; }
		.erc-block-pill-draft { background: #ffedd5; color: #9a3412; }
		.erc-block-meta {
			display: flex;
			flex-wrap: wrap;
			gap: 12px;
			margin: 10px 0 14px;
			font-size: 12px;
			color: #475569;
		}
		.erc-block-meta code {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 4px;
			padding: 1px 6px;
			font-size: 11.5px;
			color: #0f172a;
		}
		.erc-block-thumbs {
			display: grid;
			grid-template-columns: repeat(4, minmax(0, 1fr));
			gap: 10px;
		}
		.erc-block-thumb {
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			overflow: hidden;
			background: #f8fafc;
		}
		.erc-block-thumb-media {
			aspect-ratio: 4 / 5;
			background: #f1f5f9;
			display: flex;
			align-items: center;
			justify-content: center;
			overflow: hidden;
		}
		.erc-block-thumb-media img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			display: block;
		}
		.erc-block-thumb-empty {
			font-size: 11px;
			color: #94a3b8;
		}
		.erc-block-thumb-title {
			padding: 6px 8px;
			font-size: 11.5px;
			line-height: 1.3;
			color: #1e293b;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
			background: #ffffff;
		}
		.erc-block-empty-note {
			padding: 14px;
			border-radius: 6px;
			background: #f8fafc;
			border: 1px dashed #cbd5e1;
			color: #475569;
			font-size: 12.5px;
			text-align: center;
		}
		.erc-block-edit-link {
			font-size: 12px;
			font-weight: 600;
			color: #2563eb;
			text-decoration: none;
		}
		.erc-block-edit-link:hover {
			text-decoration: underline;
		}
		';
	}
}