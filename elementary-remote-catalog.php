<?php
/**
 * Plugin Name:       Elementary Remote Catalog – Store Product Carousel
 * Plugin URI:        https://github.com/elementary-agency/elementary-remote-catalog
 * Description:       Displays cover images, clean titles, short descriptions, and product links from a remote public store endpoint in a persistent-cached, responsive carousel without API keys. Independent plugin; not affiliated with WooCommerce or Automattic.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Elementary Agency
 * Author URI:        https://elementary.com.tr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       elementary-remote-catalog
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ELEMENTARY_RC_VERSION', '1.0.0' );
define( 'ELEMENTARY_RC_FILE', __FILE__ );
define( 'ELEMENTARY_RC_PATH', plugin_dir_path( __FILE__ ) );
define( 'ELEMENTARY_RC_URL', plugin_dir_url( __FILE__ ) );
define( 'ELEMENTARY_RC_BASENAME', plugin_basename( __FILE__ ) );
define( 'ELEMENTARY_RC_CRON_HOOK', 'elementary_rc_cron_sync' );

require_once ELEMENTARY_RC_PATH . 'includes/class-sanitize.php';
require_once ELEMENTARY_RC_PATH . 'includes/class-cpt.php';
require_once ELEMENTARY_RC_PATH . 'includes/class-sync.php';
require_once ELEMENTARY_RC_PATH . 'includes/class-admin-meta.php';
require_once ELEMENTARY_RC_PATH . 'includes/class-renderer.php';
require_once ELEMENTARY_RC_PATH . 'includes/class-block.php';

/**
 * Bootstraps all Elementary Remote Catalog modules.
 *
 * @return void
 */
function elementary_rc_bootstrap() {
	if ( class_exists( 'Elementary_RC_CPT' ) ) {
		Elementary_RC_CPT::init();
	}

	if ( class_exists( 'Elementary_RC_Sync' ) ) {
		Elementary_RC_Sync::init();
	}

	if ( is_admin() && class_exists( 'Elementary_RC_Admin_Meta' ) ) {
		Elementary_RC_Admin_Meta::init();
	}

	if ( class_exists( 'Elementary_RC_Renderer' ) ) {
		Elementary_RC_Renderer::init();
	}

	if ( class_exists( 'Elementary_RC_Block' ) ) {
		Elementary_RC_Block::init();
	}
}
add_action( 'plugins_loaded', 'elementary_rc_bootstrap' );

/**
 * Runs on plugin activation: registers CPT and schedules periodic sync cron.
 *
 * @return void
 */
function elementary_rc_activate() {
	if ( class_exists( 'Elementary_RC_CPT' ) ) {
		Elementary_RC_CPT::register_post_type();
	}

	if ( ! wp_next_scheduled( ELEMENTARY_RC_CRON_HOOK ) ) {
		wp_schedule_event( time() + 300, 'hourly', ELEMENTARY_RC_CRON_HOOK );
	}
}
register_activation_hook( __FILE__, 'elementary_rc_activate' );

/**
 * Runs on plugin deactivation: unschedules periodic sync cron.
 *
 * @return void
 */
function elementary_rc_deactivate() {
	wp_clear_scheduled_hook( ELEMENTARY_RC_CRON_HOOK );
}
register_deactivation_hook( __FILE__, 'elementary_rc_deactivate' );