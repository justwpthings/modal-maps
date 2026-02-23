<?php
/**
 * Map entities, shortcode rendering, and frontend asset bootstrap.
 *
 * @package ModalMaps
 */
// phpcs:set WordPress.WP.I18n text_domain modal-maps
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Maps {
	/**
	 * @var Modal_Maps_Maps|null
	 */
	private static $instance = null;

	/**
	 * @var array<int, array<string, mixed>>
	 */
	private $instances = array();

	public static function instance(): Modal_Maps_Maps {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_shortcode( 'modal_maps', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
	}

	/**
	 * Register frontend scripts/styles.
	 */
	public function register_assets(): void {
		$leaflet_css = $this->asset_url_with_fallback(
			'assets/frontend/vendor/leaflet/leaflet.css',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'
		);
		$leaflet_js = $this->asset_url_with_fallback(
			'assets/frontend/vendor/leaflet/leaflet.js',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'
		);
		$cluster_css = $this->asset_url_with_fallback(
			'assets/frontend/vendor/leaflet.markercluster/MarkerCluster.css',
			'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css'
		);
		$cluster_default_css = $this->asset_url_with_fallback(
			'assets/frontend/vendor/leaflet.markercluster/MarkerCluster.Default.css',
			'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css'
		);
		$cluster_js = $this->asset_url_with_fallback(
			'assets/frontend/vendor/leaflet.markercluster/leaflet.markercluster.js',
			'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js'
		);

		wp_register_style(
			'modal-maps-leaflet',
			$leaflet_css,
			array(),
			'1.9.4'
		);
		wp_register_script(
			'modal-maps-leaflet',
			$leaflet_js,
			array(),
			'1.9.4',
			true
		);

		wp_register_style(
			'modal-maps-markercluster',
			$cluster_css,
			array( 'modal-maps-leaflet' ),
			'1.5.3'
		);
		wp_register_style(
			'modal-maps-markercluster-default',
			$cluster_default_css,
			array( 'modal-maps-markercluster' ),
			'1.5.3'
		);
		wp_register_script(
			'modal-maps-markercluster',
			$cluster_js,
			array( 'modal-maps-leaflet' ),
			'1.5.3',
			true
		);

		wp_register_style(
			'modal-maps-frontend',
			MODAL_MAPS_URL . 'assets/frontend/map.css',
			array(),
			MODAL_MAPS_VERSION
		);

		wp_register_script(
			'modal-maps-frontend',
			MODAL_MAPS_URL . 'assets/frontend/map.js',
			array( 'modal-maps-leaflet' ),
			MODAL_MAPS_VERSION,
			false
		);
	}

	/**
	 * Create map entity.
	 *
	 * @param array<string, mixed> $data Map payload.
	 * @return int
	 */
	public function create_map( array $data ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$listing_types = $this->normalize_listing_type_ids( (array) modal_maps_array_get( $data, 'listing_types', array() ) );

		$wpdb->insert(
			$tables['maps'],
			array(
				'name'          => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'listing_types' => wp_json_encode( $listing_types ),
				'zoom'          => max( 1, min( 22, (int) modal_maps_array_get( $data, 'zoom', 10 ) ) ),
				'center_lat'    => modal_maps_array_get( $data, 'center_lat', null ),
				'center_lng'    => modal_maps_array_get( $data, 'center_lng', null ),
				'clustering'    => modal_maps_bool_to_int( modal_maps_array_get( $data, 'clustering', 1 ) ),
				'layout'        => $this->sanitize_map_layout( (string) modal_maps_array_get( $data, 'layout', 'full' ) ),
				'settings'      => wp_json_encode( (array) modal_maps_array_get( $data, 'settings', array() ) ),
			),
			array( '%s', '%s', '%d', '%f', '%f', '%d', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update map entity.
	 *
	 * @param int                  $map_id Map id.
	 * @param array<string, mixed> $data Map payload.
	 * @return bool
	 */
	public function update_map( int $map_id, array $data ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$listing_types = $this->normalize_listing_type_ids( (array) modal_maps_array_get( $data, 'listing_types', array() ) );

		$result = $wpdb->update(
			$tables['maps'],
			array(
				'name'          => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'listing_types' => wp_json_encode( $listing_types ),
				'zoom'          => max( 1, min( 22, (int) modal_maps_array_get( $data, 'zoom', 10 ) ) ),
				'center_lat'    => modal_maps_array_get( $data, 'center_lat', null ),
				'center_lng'    => modal_maps_array_get( $data, 'center_lng', null ),
				'clustering'    => modal_maps_bool_to_int( modal_maps_array_get( $data, 'clustering', 1 ) ),
				'layout'        => $this->sanitize_map_layout( (string) modal_maps_array_get( $data, 'layout', 'full' ) ),
				'settings'      => wp_json_encode( (array) modal_maps_array_get( $data, 'settings', array() ) ),
			),
			array( 'id' => $map_id ),
			array( '%s', '%s', '%d', '%f', '%f', '%d', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Fetch map by id.
	 *
	 * @param int $map_id Map id.
	 * @return array<string, mixed>|null
	 */
	public function get_map( int $map_id ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$map    = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$tables['maps']} WHERE id = %d", $map_id ),
			ARRAY_A
		);

		return is_array( $map ) ? $map : null;
	}

	/**
	 * Fetch all maps.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_maps(): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$rows   = $wpdb->get_results( "SELECT * FROM {$tables['maps']} ORDER BY id DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Delete map entity.
	 *
	 * @param int $map_id Map id.
	 * @return bool
	 */
	public function delete_map( int $map_id ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$result = $wpdb->delete( $tables['maps'], array( 'id' => $map_id ), array( '%d' ) );

		return false !== $result;
	}

	/**
	 * Render shortcode output.
	 *
	 * @param array<string, string> $atts Shortcode attrs.
	 * @return string
	 */
	public function render_shortcode( array $atts ): string {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'modal_maps'
		);

		$map_id = absint( $atts['id'] );
		if ( $map_id <= 0 ) {
			return '';
		}

		$map = $this->get_map( $map_id );
		if ( ! is_array( $map ) ) {
			return '';
		}

		wp_enqueue_style( 'modal-maps-leaflet' );
		wp_enqueue_script( 'modal-maps-leaflet' );

		if ( (int) modal_maps_array_get( $map, 'clustering', 1 ) === 1 ) {
			wp_enqueue_style( 'modal-maps-markercluster' );
			wp_enqueue_style( 'modal-maps-markercluster-default' );
			wp_enqueue_script( 'modal-maps-markercluster' );
		}

		wp_enqueue_style( 'modal-maps-frontend' );
		wp_enqueue_script( 'modal-maps-frontend' );

		$container_id      = 'modal-maps-' . $map_id . '-' . wp_generate_uuid4();
		$listing_type_ids  = array_map( 'absint', modal_maps_decode_json( (string) modal_maps_array_get( $map, 'listing_types', '[]' ) ) );
		$filter_schema     = Modal_Maps_Fields::instance()->get_filter_schema_for_listing_types( $listing_type_ids );
		$layout            = $this->sanitize_map_layout( (string) modal_maps_array_get( $map, 'layout', 'full' ) );

		$nonce           = wp_create_nonce( 'mm_frontend_map_' . $map_id );
		$ajax_url        = admin_url( 'admin-ajax.php' );
		$instance_config = array(
			'mapId'       => $map_id,
			'containerId' => $container_id,
			'zoom'        => (int) modal_maps_array_get( $map, 'zoom', 10 ),
			'centerLat'   => (float) modal_maps_array_get( $map, 'center_lat', 37.0902 ),
			'centerLng'   => (float) modal_maps_array_get( $map, 'center_lng', -95.7129 ),
			'layout'      => $layout,
			'clustering'  => (int) modal_maps_array_get( $map, 'clustering', 1 ),
			'nonce'       => $nonce,
			'filters'     => $filter_schema,
		);
		$this->instances[] = $instance_config;

		wp_localize_script(
			'modal-maps-frontend',
			'ModalMapsFrontend',
			array(
				'ajaxUrl' => $ajax_url,
				'maps'    => $this->instances,
				'assetFallback' => $this->get_frontend_asset_fallbacks(),
				'i18n'    => array(
					'searchPlaceholder' => __( 'Search listings', 'modal-maps' ),
					'noResults'         => __( 'No listings found in current map area.', 'modal-maps' ),
					'close'             => __( 'Close', 'modal-maps' ),
				),
			)
		);

		ob_start();
		?>
		<div class="modal-maps-wrapper modal-maps-layout-<?php echo esc_attr( $layout ); ?>" data-mm-ajax-url="<?php echo esc_url( $ajax_url ); ?>">
			<div class="modal-maps-filter-panel" data-mm-filters-for="<?php echo esc_attr( $container_id ); ?>"></div>
			<div id="<?php echo esc_attr( $container_id ); ?>" class="modal-maps-container" data-map-id="<?php echo esc_attr( (string) $map_id ); ?>"></div>
			<script type="application/json" class="mm-map-config" data-mm-for="<?php echo esc_attr( $container_id ); ?>"><?php echo wp_json_encode( $instance_config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
		</div>
		<?php
		modal_maps_do_action_compat( 'modal_maps_after_map_render', 'mm_after_map_render', $map_id, $container_id, $map );
		return (string) ob_get_clean();
	}

	/**
	 * Register Gutenberg block for map embedding.
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			'modal-maps/map',
			array(
				'attributes'      => array(
					'mapId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Enqueue block editor assets.
	 */
	public function enqueue_block_editor_assets(): void {
		wp_enqueue_script(
			'modal-maps-block',
			MODAL_MAPS_URL . 'assets/admin/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
			MODAL_MAPS_VERSION,
			true
		);

		$maps = array_map(
			static function ( array $map ): array {
				return array(
					'id'   => (int) modal_maps_array_get( $map, 'id', 0 ),
					'name' => (string) modal_maps_array_get( $map, 'name', '' ),
				);
			},
			$this->get_maps()
		);

		wp_localize_script(
			'modal-maps-block',
			'ModalMapsBlockData',
			array(
				'maps' => $maps,
			)
		);
	}

	/**
	 * Render block output on frontend.
	 *
	 * @param array<string, mixed> $attributes Block attrs.
	 * @return string
	 */
	public function render_block( array $attributes ): string {
		$map_id = absint( (int) modal_maps_array_get( $attributes, 'mapId', 0 ) );
		if ( $map_id <= 0 ) {
			return '';
		}

		return $this->render_shortcode(
			array(
				'id' => (string) $map_id,
			)
		);
	}

	/**
	 * Use plugin vendor file when present, otherwise fallback URL.
	 *
	 * @param string $relative_path Plugin-relative file path.
	 * @param string $fallback_url Fallback remote URL.
	 * @return string
	 */
	private function asset_url_with_fallback( string $relative_path, string $fallback_url ): string {
		$absolute_path = MODAL_MAPS_DIR . ltrim( $relative_path, '/' );
		if ( file_exists( $absolute_path ) ) {
			return MODAL_MAPS_URL . ltrim( $relative_path, '/' );
		}

		$allow_fallback = (bool) modal_maps_apply_filters_compat( 'modal_maps_allow_external_asset_fallback', 'mm_allow_external_asset_fallback', true, $relative_path, $fallback_url );
		return $allow_fallback ? $fallback_url : '';
	}

	/**
	 * Frontend CDN fallback candidates (filterable, opt-out supported).
	 *
	 * @return array<string, array<int, string>>
	 */
	private function get_frontend_asset_fallbacks(): array {
		$fallbacks = array(
			'leafletScript' => array(
				'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
				'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
				'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js',
			),
			'leafletStyle' => array(
				'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
				'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',
				'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css',
			),
			'clusterScript' => array(
				'https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js',
				'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js',
				'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/leaflet.markercluster.js',
			),
			'clusterStyle' => array(
				'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css',
				'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.css',
				'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.css',
			),
			'clusterDefaultStyle' => array(
				'https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css',
				'https://cdn.jsdelivr.net/npm/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css',
				'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.Default.css',
			),
		);

		$allow_fallback = (bool) modal_maps_apply_filters_compat( 'modal_maps_allow_external_asset_fallback', 'mm_allow_external_asset_fallback', true, 'all', '' );
		if ( ! $allow_fallback ) {
			return array(
				'leafletScript'       => array(),
				'leafletStyle'        => array(),
				'clusterScript'       => array(),
				'clusterStyle'        => array(),
				'clusterDefaultStyle' => array(),
			);
		}

		$local_assets = array(
			'leafletScript'       => 'assets/frontend/vendor/leaflet/leaflet.js',
			'leafletStyle'        => 'assets/frontend/vendor/leaflet/leaflet.css',
			'clusterScript'       => 'assets/frontend/vendor/leaflet.markercluster/leaflet.markercluster.js',
			'clusterStyle'        => 'assets/frontend/vendor/leaflet.markercluster/MarkerCluster.css',
			'clusterDefaultStyle' => 'assets/frontend/vendor/leaflet.markercluster/MarkerCluster.Default.css',
		);

		foreach ( $local_assets as $key => $relative_path ) {
			if ( file_exists( MODAL_MAPS_DIR . $relative_path ) ) {
				$fallbacks[ $key ] = array();
			}
		}

		return $fallbacks;
	}

	/**
	 * Keep map layout values in allowed set.
	 *
	 * @param string $layout Raw layout value.
	 * @return string
	 */
	private function sanitize_map_layout( string $layout ): string {
		$layout = sanitize_key( $layout );
		return in_array( $layout, array( 'full', 'sidebar', 'floating' ), true ) ? $layout : 'full';
	}

	/**
	 * Normalize and deduplicate listing type ids.
	 *
	 * @param array<int, mixed> $listing_type_ids Raw listing type ids.
	 * @return array<int, int>
	 */
	private function normalize_listing_type_ids( array $listing_type_ids ): array {
		$normalized = array_map( 'absint', $listing_type_ids );
		$normalized = array_values(
			array_filter(
				array_unique( $normalized ),
				static function ( int $id ): bool {
					return $id > 0;
				}
			)
		);

		return $normalized;
	}
}
