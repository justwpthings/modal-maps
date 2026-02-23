<?php
/**
 * Admin menu and admin app bootstrap.
 *
 * @package ModalMaps
 */
// phpcs:set WordPress.WP.I18n text_domain modal-maps

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Admin {
	/**
	 * Admin screen slugs handled by this plugin.
	 *
	 * @var string[]
	 */
	private $screens = array(
		'modal-maps',
		'modal-maps-listing-types',
		'modal-maps-fields',
		'modal-maps-listings',
		'modal-maps-taxonomies',
		'modal-maps-maps',
		'modal-maps-import-export',
		'modal-maps-settings',
	);

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the WordPress admin menu tree.
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'Modal Maps', 'modal-maps' ),
			__( 'Modal Maps', 'modal-maps' ),
			'manage_options',
			'modal-maps',
			array( $this, 'render_admin_shell' ),
			'dashicons-location',
			58
		);

		add_submenu_page( 'modal-maps', __( 'Listing Types', 'modal-maps' ), __( 'Listing Types', 'modal-maps' ), 'manage_options', 'modal-maps-listing-types', array( $this, 'render_admin_shell' ) );
		add_submenu_page( 'modal-maps', __( 'Fields & Sections', 'modal-maps' ), __( 'Fields & Sections', 'modal-maps' ), 'manage_options', 'modal-maps-fields', array( $this, 'render_admin_shell' ) );
		add_submenu_page( 'modal-maps', __( 'Listings', 'modal-maps' ), __( 'Listings', 'modal-maps' ), 'manage_options', 'modal-maps-listings', array( $this, 'render_admin_shell' ) );

		$listing_types = Modal_Maps_Fields::instance()->get_listing_types();
		foreach ( $listing_types as $listing_type ) {
			$listing_type_id   = absint( (int) modal_maps_array_get( $listing_type, 'id', 0 ) );
			$listing_type_name = sanitize_text_field( (string) modal_maps_array_get( $listing_type, 'name', '' ) );
			if ( $listing_type_id <= 0 || '' === $listing_type_name ) {
				continue;
			}

			add_submenu_page(
				'modal-maps',
				/* translators: %s: listing type name. */
				sprintf( __( 'All %s', 'modal-maps' ), $listing_type_name ),
				/* translators: %s: listing type name. */
				sprintf( __( 'All %s', 'modal-maps' ), $listing_type_name ),
				'manage_options',
				'modal-maps-listings-type-' . $listing_type_id,
				array( $this, 'render_admin_shell' )
			);

			add_submenu_page(
				'modal-maps',
				/* translators: %s: listing type name. */
				sprintf( __( 'Categories (%s)', 'modal-maps' ), $listing_type_name ),
				'&nbsp;&nbsp;&mdash;&nbsp;' . __( 'Categories', 'modal-maps' ),
				'manage_options',
				'modal-maps-taxonomy-' . $listing_type_id . '-category',
				array( $this, 'render_admin_shell' )
			);

			add_submenu_page(
				'modal-maps',
				/* translators: %s: listing type name. */
				sprintf( __( 'Locations (%s)', 'modal-maps' ), $listing_type_name ),
				'&nbsp;&nbsp;&mdash;&nbsp;' . __( 'Locations', 'modal-maps' ),
				'manage_options',
				'modal-maps-taxonomy-' . $listing_type_id . '-location',
				array( $this, 'render_admin_shell' )
			);

			add_submenu_page(
				'modal-maps',
				/* translators: %s: listing type name. */
				sprintf( __( 'Tags (%s)', 'modal-maps' ), $listing_type_name ),
				'&nbsp;&nbsp;&mdash;&nbsp;' . __( 'Tags', 'modal-maps' ),
				'manage_options',
				'modal-maps-taxonomy-' . $listing_type_id . '-tag',
				array( $this, 'render_admin_shell' )
			);
		}

		add_submenu_page( 'modal-maps', __( 'Maps', 'modal-maps' ), __( 'Maps', 'modal-maps' ), 'manage_options', 'modal-maps-maps', array( $this, 'render_admin_shell' ) );
		add_submenu_page( 'modal-maps', __( 'Import / Export', 'modal-maps' ), __( 'Import / Export', 'modal-maps' ), 'manage_options', 'modal-maps-import-export', array( $this, 'render_admin_shell' ) );
		add_submenu_page( 'modal-maps', __( 'Support Us', 'modal-maps' ), __( 'Support Us', 'modal-maps' ), 'manage_options', 'modal-maps-settings', array( $this, 'render_admin_shell' ) );
	}

	/**
	 * Enqueue admin assets for Modal Maps screens.
	 *
	 * @param string $hook_suffix Screen hook.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! $this->is_modal_maps_screen() && false === strpos( $hook_suffix, 'modal-maps' ) ) {
			return;
		}

		$route_context = $this->resolve_route_context();

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_media();

		wp_enqueue_style(
			'modal-maps-admin',
			MODAL_MAPS_URL . 'assets/admin/admin.css',
			array(),
			MODAL_MAPS_VERSION
		);

		wp_enqueue_script(
			'modal-maps-admin',
			MODAL_MAPS_URL . 'assets/admin/admin.js',
			array( 'wp-element', 'wp-i18n' ),
			MODAL_MAPS_VERSION,
			true
		);

		wp_localize_script(
			'modal-maps-admin',
			'ModalMapsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php', 'relative' ),
				'nonce'   => wp_create_nonce( 'mm_admin' ),
				'screen'  => $route_context['screen'],
				'routeContext' => $route_context,
				'version' => MODAL_MAPS_VERSION,
				'labels'  => array(
					'appTitle' => __( 'Modal Maps Admin', 'modal-maps' ),
					'comingSoon' => __( 'React admin builder can be mounted here.', 'modal-maps' ),
				),
			)
		);
	}

	/**
	 * Render page shell for SPA mount.
	 */
	public function render_admin_shell(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'modal-maps' ) );
		}

		$route_context = $this->resolve_route_context();

		echo '<div class="wrap modal-maps-admin-wrap">';
		echo '<h1>' . esc_html__( 'Modal Maps', 'modal-maps' ) . '</h1>';
		echo '<div id="modal-maps-admin-app" data-screen="' . esc_attr( (string) modal_maps_array_get( $route_context, 'screen', '' ) ) . '"></div>';
		echo '</div>';
	}

	/**
	 * Determine if current admin page belongs to Modal Maps.
	 *
	 * @return bool
	 */
	private function is_modal_maps_screen(): bool {
		$screen = $this->current_screen_slug();
		if ( in_array( $screen, $this->screens, true ) ) {
			return true;
		}

		return '' !== $screen && 0 === strpos( $screen, 'modal-maps-' );
	}

	/**
	 * Read current page slug from request.
	 *
	 * @return string
	 */
	private function current_screen_slug(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $page;
	}

	/**
	 * Resolve dynamic admin route context based on menu slug.
	 *
	 * @return array<string, mixed>
	 */
	private function resolve_route_context(): array {
		$page = $this->current_screen_slug();

		$context = array(
			'screen'          => $page,
			'listing_type_id' => 0,
			'taxonomy'        => '',
		);

		if ( preg_match( '/^modal-maps-listings-type-(\d+)$/', $page, $matches ) ) {
			$context['screen']          = 'modal-maps-listings';
			$context['listing_type_id'] = absint( (int) $matches[1] );
			return $context;
		}

		if ( preg_match( '/^modal-maps-taxonomy-(\d+)-(category|location|tag)$/', $page, $matches ) ) {
			$context['screen']          = 'modal-maps-taxonomies';
			$context['listing_type_id'] = absint( (int) $matches[1] );
			$context['taxonomy']        = sanitize_key( $matches[2] );
		}

		return $context;
	}
}
