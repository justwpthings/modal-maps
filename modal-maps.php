<?php
/**
 * Plugin Name: Modal Maps
 * Plugin URI: https://justwpthings.com/modal-maps
 * Description: A lightweight, modal-based map engine for structured data in WordPress.
 * Version: 1.0.44
 * Author: Just WP Things
 * Author URI: https://justwpthings.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: modal-maps
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'MODAL_MAPS_VERSION', '1.0.44' );
define( 'MODAL_MAPS_FILE', __FILE__ );
define( 'MODAL_MAPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'MODAL_MAPS_URL', plugin_dir_url( __FILE__ ) );

require_once MODAL_MAPS_DIR . 'includes/helpers.php';
require_once MODAL_MAPS_DIR . 'includes/class-db.php';
require_once MODAL_MAPS_DIR . 'includes/class-fields.php';
require_once MODAL_MAPS_DIR . 'includes/class-taxonomies.php';
require_once MODAL_MAPS_DIR . 'includes/class-listings.php';
require_once MODAL_MAPS_DIR . 'includes/class-maps.php';
require_once MODAL_MAPS_DIR . 'includes/class-import-export.php';
require_once MODAL_MAPS_DIR . 'includes/class-api.php';
require_once MODAL_MAPS_DIR . 'includes/class-admin.php';

register_activation_hook( MODAL_MAPS_FILE, array( 'Modal_Maps_DB', 'activate' ) );
register_deactivation_hook( MODAL_MAPS_FILE, array( 'Modal_Maps_DB', 'deactivate' ) );

final class Modal_Maps {
	/**
	 * @var Modal_Maps|null
	 */
	private static $instance = null;

	/**
	 * @var Modal_Maps_Admin
	 */
	private $admin;

	/**
	 * @var Modal_Maps_API
	 */
	private $api;

	/**
	 * @var Modal_Maps_Maps
	 */
	private $maps;

	/**
	 * @var Modal_Maps_Import_Export
	 */
	private $import_export;

	public static function instance(): Modal_Maps {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->boot_services();
	}

	private function boot_services(): void {
		Modal_Maps_DB::maybe_upgrade();
		Modal_Maps_Fields::instance();
		Modal_Maps_Taxonomies::instance();
		Modal_Maps_Listings::instance();

		$this->maps          = Modal_Maps_Maps::instance();
		$this->import_export = Modal_Maps_Import_Export::instance();
		$this->api           = new Modal_Maps_API();
		$this->admin         = new Modal_Maps_Admin();
	}
}

add_action(
	'plugins_loaded',
	static function () {
		Modal_Maps::instance();
	}
);
