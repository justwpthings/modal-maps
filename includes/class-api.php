<?php
/**
 * AJAX endpoints for frontend map querying and admin CRUD routes.
 *
 * @package ModalMaps
 */
// phpcs:set WordPress.WP.I18n text_domain modal-maps
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

defined( 'ABSPATH' ) || exit;

class Modal_Maps_API {
	const ACTIVE_IMPORT_META_KEY = '_mm_csv_import_active_session';
	const PUBLIC_RATE_LIMIT_WINDOW = 30;
	const PUBLIC_RATE_LIMIT_MAX_REQUESTS = 90;

	public function __construct() {
		add_action( 'wp_ajax_mm_get_map_data', array( $this, 'get_map_data' ) );
		add_action( 'wp_ajax_nopriv_mm_get_map_data', array( $this, 'get_map_data' ) );
		add_action( 'wp_ajax_mm_admin_request', array( $this, 'admin_request' ) );
	}

	/**
	 * Handle authenticated admin request dispatch.
	 */
	public function admin_request(): void {
		$this->assert_admin_request();

		$route = isset( $_POST['route'] ) ? sanitize_key( wp_unslash( $_POST['route'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$data  = $this->read_payload_data();

		switch ( $route ) {
			case 'bootstrap':
				wp_send_json_success( $this->admin_bootstrap() );
				break;

			case 'listing_type_schema':
				$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
				wp_send_json_success( Modal_Maps_Fields::instance()->get_listing_type_schema( $listing_type_id ) );
				break;

			case 'save_listing_type':
				wp_send_json_success( $this->save_listing_type( $data ) );
				break;

			case 'delete_listing_type':
				$listing_type_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'deleted' => Modal_Maps_Fields::instance()->delete_listing_type( $listing_type_id ),
					)
				);
				break;

			case 'save_section':
				wp_send_json_success( $this->save_section( $data ) );
				break;

			case 'delete_section':
				$section_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'deleted' => Modal_Maps_Fields::instance()->delete_section( $section_id ),
					)
				);
				break;

			case 'save_field':
				wp_send_json_success( $this->save_field( $data ) );
				break;

			case 'delete_field':
				$field_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'deleted' => Modal_Maps_Fields::instance()->delete_field( $field_id ),
					)
				);
				break;

			case 'save_map':
				wp_send_json_success( $this->save_map( $data ) );
				break;

			case 'delete_map':
				$map_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'deleted' => Modal_Maps_Maps::instance()->delete_map( $map_id ),
					)
				);
				break;

			case 'save_listing':
				wp_send_json_success( $this->save_listing( $data ) );
				break;

			case 'delete_listing':
				$listing_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'deleted' => Modal_Maps_Listings::instance()->delete_listing( $listing_id ),
					)
				);
				break;

			case 'bulk_delete_listings':
				wp_send_json_success( $this->bulk_delete_listings( $data ) );
				break;

			case 'get_listing':
				$listing_id = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
				wp_send_json_success(
					array(
						'listing' => Modal_Maps_Listings::instance()->get_listing( $listing_id ),
					)
				);
				break;

			case 'listings':
				$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
				wp_send_json_success(
					array(
						'listings' => Modal_Maps_Listings::instance()->get_listings( $listing_type_id, 500 ),
					)
				);
				break;

			case 'taxonomy_terms':
				$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
				wp_send_json_success(
					array(
						'terms' => Modal_Maps_Taxonomies::instance()->get_terms_grouped( $listing_type_id ),
					)
				);
				break;

			case 'save_taxonomy_term':
				wp_send_json_success( $this->save_taxonomy_term( $data ) );
				break;

			case 'delete_taxonomy_term':
				wp_send_json_success( $this->delete_taxonomy_term( $data ) );
				break;

			case 'bulk_delete_taxonomy_terms':
				wp_send_json_success( $this->bulk_delete_taxonomy_terms( $data ) );
				break;

			case 'export_listings_csv':
				$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
				$csv             = Modal_Maps_Import_Export::instance()->export_listings_csv( $listing_type_id );

				wp_send_json_success(
					array(
						'filename' => 'modal-maps-listings-' . gmdate( 'Ymd-His' ) . '.csv',
						'content'  => $csv,
						'mime'     => 'text/csv;charset=utf-8',
					)
				);
				break;

			case 'export_structure_json':
				$json = Modal_Maps_Import_Export::instance()->export_structure_json();
				wp_send_json_success(
					array(
						'filename' => 'modal-maps-structure-' . gmdate( 'Ymd-His' ) . '.json',
						'content'  => $json,
						'mime'     => 'application/json;charset=utf-8',
					)
				);
				break;

			case 'import_csv':
				wp_send_json_success( $this->import_csv( $data ) );
				break;

			case 'import_csv_prepare':
				wp_send_json_success( $this->import_csv_prepare( $data ) );
				break;

			case 'import_csv_process_chunk':
				wp_send_json_success( $this->import_csv_process_chunk( $data ) );
				break;

			case 'import_csv_cancel':
				wp_send_json_success( $this->import_csv_cancel( $data ) );
				break;

			default:
				wp_send_json_error(
					array(
						'message' => __( 'Unknown admin route.', 'modal-maps' ),
					),
					400
				);
		}
	}

	/**
	 * Handle map marker data requests.
	 */
	public function get_map_data(): void {
		if ( 'POST' !== $this->read_request_method() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid request method.', 'modal-maps' ),
				),
				405
			);
		}

		$map_id = absint( (int) $this->read_post_scalar( 'map_id', 0 ) );
		if ( $map_id <= 0 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Missing map id.', 'modal-maps' ),
				),
				400
			);
		}

		$nonce = sanitize_text_field( (string) $this->read_post_scalar( 'nonce', '' ) );
		if ( ! wp_verify_nonce( $nonce, 'mm_frontend_map_' . $map_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid request nonce.', 'modal-maps' ),
				),
				403
			);
		}

		$this->assert_public_map_rate_limit( $map_id );

		$bounds = $this->read_bounds();
		$filters = $this->read_filters(
			max( 1, (int) modal_maps_apply_filters_compat( 'modal_maps_public_map_max_filters', 'mm_public_map_max_filters', 12 ) ),
			max( 1, (int) modal_maps_apply_filters_compat( 'modal_maps_public_map_max_filter_values', 'mm_public_map_max_filter_values', 30 ) )
		);
		$search = sanitize_text_field( (string) $this->read_post_scalar( 'search', '' ) );
		$search = substr( $search, 0, 120 );
		$limit  = max( 1, min( 500, absint( (int) $this->read_post_scalar( 'limit', 500 ) ) ) );

		$data = Modal_Maps_Listings::instance()->query_map_data( $map_id, $bounds, $filters, $search, $limit );
		wp_send_json_success( $data );
	}

	/**
	 * Build data payload for initial admin app mount.
	 *
	 * @return array<string, mixed>
	 */
	private function admin_bootstrap(): array {
		global $wpdb;

		$tables        = Modal_Maps_DB::table_names();
		$fields_service = Modal_Maps_Fields::instance();

		$listing_types = $fields_service->get_listing_types();
		$sections      = $fields_service->get_sections();
		$maps          = Modal_Maps_Maps::instance()->get_maps();

		$field_rows = $wpdb->get_results( "SELECT * FROM {$tables['fields']} ORDER BY listing_type_id ASC, sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$field_rows = is_array( $field_rows ) ? $field_rows : array();
		foreach ( $field_rows as &$field ) {
			$field['options'] = $fields_service->get_field_options( (int) $field['id'] );
		}
		unset( $field );

		return array(
			'listing_types' => $listing_types,
			'sections'      => $sections,
			'fields'        => $field_rows,
			'maps'          => $maps,
			'taxonomy_types'=> Modal_Maps_Taxonomies::instance()->get_taxonomy_config(),
			'active_import_session' => $this->get_active_import_session_payload(),
			'counts'        => array(
				'listing_types' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['listing_types']}" ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'sections'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['sections']}" ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'fields'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['fields']}" ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'listings'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['listings']}" ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'maps'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tables['maps']}" ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			),
			'field_types'   => array(
				'text',
				'textarea',
				'number',
				'url',
				'select',
				'radio',
				'checkbox',
				'date',
				'time',
				'image',
			),
			'layouts'       => array( 'full', 'sidebar', 'floating' ),
		);
	}

	/**
	 * Save listing type (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_listing_type( array $data ): array {
		$fields = Modal_Maps_Fields::instance();
		$id     = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
		$icon_raw = sanitize_text_field( (string) modal_maps_array_get( $data, 'icon', '' ) );

		$payload = array(
			'name'     => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
			'slug'     => sanitize_title( (string) modal_maps_array_get( $data, 'slug', '' ) ),
			'icon'     => $this->normalize_dashicon_slug( $icon_raw ),
			'settings' => (array) modal_maps_array_get( $data, 'settings', array() ),
		);
		if ( '' === $payload['slug'] ) {
			$payload['slug'] = sanitize_title( $payload['name'] );
		}

		if ( $id > 0 ) {
			$fields->update_listing_type( $id, $payload );
			return array(
				'id' => $id,
				'listing_type' => $fields->get_listing_type( $id ),
			);
		}

		$new_id = $fields->create_listing_type( $payload );
		return array(
			'id' => $new_id,
			'listing_type' => $fields->get_listing_type( $new_id ),
		);
	}

	/**
	 * Save section (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_section( array $data ): array {
		$fields  = Modal_Maps_Fields::instance();
		$id      = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );

		$payload = array(
			'name'       => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
			'sort_order' => (int) modal_maps_array_get( $data, 'sort_order', 0 ),
		);

		if ( $id > 0 ) {
			$fields->update_section( $id, $payload );
			return array(
				'id'      => $id,
				'section' => $fields->get_section( $id ),
			);
		}

		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		$new_id          = $fields->create_section( $listing_type_id, $payload );

		return array(
			'id'      => $new_id,
			'section' => $fields->get_section( $new_id ),
		);
	}

	/**
	 * Save field (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_field( array $data ): array {
		$fields = Modal_Maps_Fields::instance();
		$id     = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );

		$payload = array(
			'listing_type_id' => absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) ),
			'section_id'      => absint( (int) modal_maps_array_get( $data, 'section_id', 0 ) ),
			'field_key'       => sanitize_key( (string) modal_maps_array_get( $data, 'field_key', '' ) ),
			'label'           => sanitize_text_field( (string) modal_maps_array_get( $data, 'label', '' ) ),
			'type'            => sanitize_key( (string) modal_maps_array_get( $data, 'type', 'text' ) ),
			'is_filterable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_filterable', 0 ) ),
			'is_searchable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_searchable', 0 ) ),
			'sort_order'      => (int) modal_maps_array_get( $data, 'sort_order', 0 ),
			'options'         => $this->read_field_options( (array) modal_maps_array_get( $data, 'options', array() ) ),
		);

		if ( $id > 0 ) {
			$fields->update_field( $id, $payload );
			return array(
				'id'    => $id,
				'field' => $fields->get_field( $id ),
			);
		}

		$new_id = $fields->create_field( $payload );
		$fields->replace_field_options( $new_id, $payload['options'] );

		return array(
			'id'    => $new_id,
			'field' => $fields->get_field( $new_id ),
		);
	}

	/**
	 * Save map (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_map( array $data ): array {
		$maps = Modal_Maps_Maps::instance();
		$id   = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );

		$payload = array(
			'name'          => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
			'listing_types' => $this->normalize_listing_type_ids( (array) modal_maps_array_get( $data, 'listing_types', array() ) ),
			'zoom'          => max( 1, min( 22, (int) modal_maps_array_get( $data, 'zoom', 10 ) ) ),
			'center_lat'    => modal_maps_sanitize_float( modal_maps_array_get( $data, 'center_lat', 37.0902 ) ),
			'center_lng'    => modal_maps_sanitize_float( modal_maps_array_get( $data, 'center_lng', -95.7129 ) ),
			'clustering'    => modal_maps_bool_to_int( modal_maps_array_get( $data, 'clustering', 1 ) ),
			'layout'        => $this->sanitize_map_layout( (string) modal_maps_array_get( $data, 'layout', 'full' ) ),
			'settings'      => (array) modal_maps_array_get( $data, 'settings', array() ),
		);

		if ( $id > 0 ) {
			$maps->update_map( $id, $payload );
			return array(
				'id'  => $id,
				'map' => $maps->get_map( $id ),
			);
		}

		$new_id = $maps->create_map( $payload );
		return array(
			'id'  => $new_id,
			'map' => $maps->get_map( $new_id ),
		);
	}

	/**
	 * Save listing (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_listing( array $data ): array {
		$listings = Modal_Maps_Listings::instance();
		$id       = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );

		$values = array();
		foreach ( (array) modal_maps_array_get( $data, 'values', array() ) as $field_id => $value ) {
			$clean_id = absint( (int) $field_id );
			if ( $clean_id <= 0 ) {
				continue;
			}
			$values[ $clean_id ] = is_array( $value )
				? array_map( 'sanitize_text_field', $value )
				: sanitize_text_field( (string) $value );
		}

		$payload = array(
			'listing_type_id' => absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) ),
			'title'           => sanitize_text_field( (string) modal_maps_array_get( $data, 'title', '' ) ),
			'status'          => $this->sanitize_listing_status( (string) modal_maps_array_get( $data, 'status', 'publish' ) ),
			'excerpt'         => sanitize_textarea_field( (string) modal_maps_array_get( $data, 'excerpt', '' ) ),
			'description'     => sanitize_textarea_field( (string) modal_maps_array_get( $data, 'description', '' ) ),
			'featured_image'  => esc_url_raw( (string) modal_maps_array_get( $data, 'featured_image', '' ) ),
			'values'          => $values,
			'taxonomies'      => $this->read_taxonomies_payload( (array) modal_maps_array_get( $data, 'taxonomies', array() ) ),
			'coordinates'     => array(
				'latitude'  => modal_maps_sanitize_float( modal_maps_array_get( $data, 'latitude', 0 ) ),
				'longitude' => modal_maps_sanitize_float( modal_maps_array_get( $data, 'longitude', 0 ) ),
				'address'   => sanitize_text_field( (string) modal_maps_array_get( $data, 'address', '' ) ),
			),
		);

		if ( $id > 0 ) {
			$listings->update_listing( $id, $payload );
			return array(
				'id'      => $id,
				'listing' => $listings->get_listing( $id ),
			);
		}

		$new_id = $listings->create_listing( $payload );
		return array(
			'id'      => $new_id,
			'listing' => $listings->get_listing( $new_id ),
		);
	}

	/**
	 * Bulk delete listings.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, int>
	 */
	private function bulk_delete_listings( array $data ): array {
		$listing_ids = array_values(
			array_filter(
				array_unique(
					array_map(
						'absint',
						(array) modal_maps_array_get( $data, 'ids', array() )
					)
				),
				static function ( int $listing_id ): bool {
					return $listing_id > 0;
				}
			)
		);

		if ( empty( $listing_ids ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'No listings selected for bulk delete.', 'modal-maps' ),
				),
				400
			);
		}

		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		return Modal_Maps_Listings::instance()->delete_listings( $listing_ids, $listing_type_id );
	}

	/**
	 * Save taxonomy term (create/update).
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function save_taxonomy_term( array $data ): array {
		$service         = Modal_Maps_Taxonomies::instance();
		$term_id         = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		$taxonomy        = sanitize_key( (string) modal_maps_array_get( $data, 'taxonomy', '' ) );
		$name            = sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) );

		$term = $service->save_term( $listing_type_id, $taxonomy, $name, $term_id );
		if ( ! is_array( $term ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Unable to save taxonomy term.', 'modal-maps' ),
				),
				400
			);
		}

		return array(
			'id'   => (int) modal_maps_array_get( $term, 'id', 0 ),
			'term' => $term,
		);
	}

	/**
	 * Delete taxonomy term.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, mixed>
	 */
	private function delete_taxonomy_term( array $data ): array {
		$service         = Modal_Maps_Taxonomies::instance();
		$term_id         = absint( (int) modal_maps_array_get( $data, 'id', 0 ) );
		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		$taxonomy        = sanitize_key( (string) modal_maps_array_get( $data, 'taxonomy', '' ) );

		return array(
			'deleted' => $service->delete_term( $term_id, $listing_type_id, $taxonomy ),
		);
	}

	/**
	 * Bulk delete taxonomy terms.
	 *
	 * @param array<string, mixed> $data Input data.
	 * @return array<string, int>
	 */
	private function bulk_delete_taxonomy_terms( array $data ): array {
		$term_ids = array_values(
			array_filter(
				array_unique(
					array_map(
						'absint',
						(array) modal_maps_array_get( $data, 'ids', array() )
					)
				),
				static function ( int $term_id ): bool {
					return $term_id > 0;
				}
			)
		);

		if ( empty( $term_ids ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'No terms selected for bulk delete.', 'modal-maps' ),
				),
				400
			);
		}

		$service         = Modal_Maps_Taxonomies::instance();
		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		$taxonomy        = sanitize_key( (string) modal_maps_array_get( $data, 'taxonomy', '' ) );
		return $service->delete_terms( $term_ids, $listing_type_id, $taxonomy );
	}

	/**
	 * Import CSV upload with mapping configuration.
	 *
	 * @param array<string, mixed> $data Request data.
	 * @return array<string, mixed>
	 */
	private function import_csv( array $data ): array {
		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		if ( $listing_type_id <= 0 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Listing type is required for CSV import.', 'modal-maps' ),
				),
				400
			);
		}

		if ( ! isset( $_FILES['csv_file'] ) || ! is_array( $_FILES['csv_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_error(
				array(
					'message' => __( 'CSV file is required.', 'modal-maps' ),
				),
				400
			);
		}

		$file_info = $this->read_uploaded_csv();
		$mapping   = $this->read_import_mapping( $data );
		$options   = $this->read_import_options( $data );

		$results = Modal_Maps_Import_Export::instance()->import_csv(
			$file_info['tmp_name'],
			$mapping,
			$listing_type_id,
			$options
		);

		return array(
			'results' => $results,
		);
	}

	/**
	 * Prepare a background CSV import session.
	 *
	 * @param array<string, mixed> $data Request data.
	 * @return array<string, mixed>
	 */
	private function import_csv_prepare( array $data ): array {
		$listing_type_id = absint( (int) modal_maps_array_get( $data, 'listing_type_id', 0 ) );
		if ( $listing_type_id <= 0 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Listing type is required for CSV import.', 'modal-maps' ),
				),
				400
			);
		}

		$upload = $this->upload_csv_for_background_job();
		$mapping = $this->read_import_mapping( $data );
		$options = $this->read_import_options( $data );

		// Ensure one active background import per admin user.
		$existing_session_id = $this->get_active_import_session_id();
		if ( '' !== $existing_session_id ) {
			$existing_state = get_transient( $this->get_import_transient_key( $existing_session_id ) );
			if ( is_array( $existing_state ) && (int) modal_maps_array_get( $existing_state, 'user_id', 0 ) === get_current_user_id() ) {
				$this->cleanup_import_file( (string) modal_maps_array_get( $existing_state, 'file_path', '' ) );
			}
			delete_transient( $this->get_import_transient_key( $existing_session_id ) );
			$this->clear_active_import_session_id();
		}

		$inspection = Modal_Maps_Import_Export::instance()->inspect_csv_file( $upload['path'] );
		$headers    = (array) modal_maps_array_get( $inspection, 'headers', array() );
		if ( empty( $headers ) ) {
			$this->cleanup_import_file( $upload['path'] );
			wp_send_json_error(
				array(
					'message' => __( 'CSV file appears empty or invalid.', 'modal-maps' ),
				),
				400
			);
		}

		$header_index = array();
		foreach ( $headers as $index => $column_name ) {
			$header_index[ sanitize_key( strtolower( (string) $column_name ) ) ] = (int) $index;
		}

		$session_id = wp_generate_uuid4();
		$state = array(
			'session_id'      => $session_id,
			'user_id'         => get_current_user_id(),
			'listing_type_id' => $listing_type_id,
			'mapping'         => $mapping,
			'options'         => $options,
			'headers'         => $headers,
			'header_index'    => $header_index,
			'file_path'       => $upload['path'],
			'file_name'       => $upload['filename'],
			'byte_offset'     => (int) modal_maps_array_get( $inspection, 'data_offset', 0 ),
			'total_rows'      => (int) modal_maps_array_get( $inspection, 'total_rows', 0 ),
			'processed_rows'  => 0,
			'imported'        => 0,
			'skipped'         => 0,
			'failed'          => 0,
			'done'            => false,
			'created_at'      => time(),
			'updated_at'      => time(),
		);

		if ( 0 === $state['total_rows'] ) {
			$state['done'] = true;
			$this->cleanup_import_file( $state['file_path'] );
			$state['file_path'] = '';
		}

		$this->persist_import_state( $session_id, $state, HOUR_IN_SECONDS * 12 );
		if ( ! $state['done'] ) {
			$this->set_active_import_session_id( $session_id );
		}

		return array(
			'session_id' => $session_id,
			'headers'    => $headers,
			'done'       => (bool) $state['done'],
			'progress'   => $this->format_import_progress( $state ),
		);
	}

	/**
	 * Process one background CSV import chunk.
	 *
	 * @param array<string, mixed> $data Request data.
	 * @return array<string, mixed>
	 */
	private function import_csv_process_chunk( array $data ): array {
		$session_id = sanitize_text_field( (string) modal_maps_array_get( $data, 'session_id', '' ) );
		if ( '' === $session_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'Missing import session id.', 'modal-maps' ),
				),
				400
			);
		}

		$state = $this->read_import_state( $session_id );
		if ( (int) modal_maps_array_get( $state, 'user_id', 0 ) !== get_current_user_id() ) {
			wp_send_json_error(
				array(
					'message' => __( 'You cannot access this import session.', 'modal-maps' ),
				),
				403
			);
		}

		if ( (bool) modal_maps_array_get( $state, 'done', false ) ) {
			$this->clear_active_import_session_id();
			return array(
				'session_id' => $session_id,
				'done'       => true,
				'progress'   => $this->format_import_progress( $state ),
			);
		}

		$chunk_size = max( 20, min( 1000, (int) modal_maps_array_get( $data, 'chunk_size', 200 ) ) );
		$chunk = Modal_Maps_Import_Export::instance()->process_csv_chunk(
			(string) modal_maps_array_get( $state, 'file_path', '' ),
			(array) modal_maps_array_get( $state, 'header_index', array() ),
			(array) modal_maps_array_get( $state, 'mapping', array() ),
			(int) modal_maps_array_get( $state, 'listing_type_id', 0 ),
			(array) modal_maps_array_get( $state, 'options', array() ),
			(int) modal_maps_array_get( $state, 'byte_offset', 0 ),
			$chunk_size
		);

		$state['byte_offset'] = (int) modal_maps_array_get( $chunk, 'next_offset', (int) $state['byte_offset'] );
		$state['processed_rows'] = (int) modal_maps_array_get( $state, 'processed_rows', 0 ) + (int) modal_maps_array_get( $chunk, 'processed', 0 );
		$state['imported'] = (int) modal_maps_array_get( $state, 'imported', 0 ) + (int) modal_maps_array_get( $chunk, 'imported', 0 );
		$state['skipped'] = (int) modal_maps_array_get( $state, 'skipped', 0 ) + (int) modal_maps_array_get( $chunk, 'skipped', 0 );
		$state['failed'] = (int) modal_maps_array_get( $state, 'failed', 0 ) + (int) modal_maps_array_get( $chunk, 'failed', 0 );
		$state['updated_at'] = time();
		$state['done'] = (bool) modal_maps_array_get( $chunk, 'done', false ) || (int) $state['processed_rows'] >= (int) modal_maps_array_get( $state, 'total_rows', 0 );

		if ( $state['done'] ) {
			$this->cleanup_import_file( (string) modal_maps_array_get( $state, 'file_path', '' ) );
			$state['file_path'] = '';
			$this->persist_import_state( $session_id, $state, HOUR_IN_SECONDS );
			$this->clear_active_import_session_id();
		} else {
			$this->persist_import_state( $session_id, $state, HOUR_IN_SECONDS * 12 );
			$this->set_active_import_session_id( $session_id );
		}

		return array(
			'session_id' => $session_id,
			'done'       => (bool) $state['done'],
			'progress'   => $this->format_import_progress( $state ),
		);
	}

	/**
	 * Cancel and clean up a CSV import session.
	 *
	 * @param array<string, mixed> $data Request data.
	 * @return array<string, mixed>
	 */
	private function import_csv_cancel( array $data ): array {
		$session_id = sanitize_text_field( (string) modal_maps_array_get( $data, 'session_id', '' ) );
		if ( '' === $session_id ) {
			return array(
				'canceled' => false,
			);
		}

		$state = get_transient( $this->get_import_transient_key( $session_id ) );
		if ( is_array( $state ) && (int) modal_maps_array_get( $state, 'user_id', 0 ) === get_current_user_id() ) {
			$this->cleanup_import_file( (string) modal_maps_array_get( $state, 'file_path', '' ) );
		}

		delete_transient( $this->get_import_transient_key( $session_id ) );
		$this->clear_active_import_session_id();

		return array(
			'canceled' => true,
		);
	}

	/**
	 * Read uploaded CSV from request.
	 *
	 * @return array<string, string>
	 */
	private function read_uploaded_csv(): array {
		if ( ! isset( $_FILES['csv_file'] ) || ! is_array( $_FILES['csv_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_error(
				array(
					'message' => __( 'CSV file is required.', 'modal-maps' ),
				),
				400
			);
		}

		$file = $_FILES['csv_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		if ( isset( $file['error'] ) && (int) $file['error'] !== UPLOAD_ERR_OK ) {
			wp_send_json_error(
				array(
					'message' => __( 'File upload failed.', 'modal-maps' ),
				),
				400
			);
		}

		if ( ! isset( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || '' === $file['tmp_name'] ) {
			wp_send_json_error(
				array(
					'message' => __( 'Uploaded file is invalid.', 'modal-maps' ),
				),
				400
			);
		}

		if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Upload check failed.', 'modal-maps' ),
				),
				400
			);
		}

		$filename = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : '';
		if ( ! preg_match( '/\.csv$/i', $filename ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Only CSV files are supported.', 'modal-maps' ),
				),
				400
			);
		}

		$file_size = isset( $file['size'] ) ? (int) $file['size'] : 0;
		if ( $file_size <= 0 || $file_size > $this->get_max_csv_upload_size() ) {
			wp_send_json_error(
				array(
					'message' => __( 'CSV file is too large.', 'modal-maps' ),
				),
				400
			);
		}

		$filetype = wp_check_filetype_and_ext( $file['tmp_name'], $filename );
		$file_ext = isset( $filetype['ext'] ) ? sanitize_key( (string) $filetype['ext'] ) : '';
		$mime     = isset( $filetype['type'] ) ? sanitize_text_field( (string) $filetype['type'] ) : '';
		if ( '' === $file_ext || '' === $mime ) {
			$fallback_filetype = wp_check_filetype( $filename );
			if ( '' === $file_ext ) {
				$file_ext = isset( $fallback_filetype['ext'] ) ? sanitize_key( (string) $fallback_filetype['ext'] ) : $file_ext;
			}
			if ( '' === $mime ) {
				$mime = isset( $fallback_filetype['type'] ) ? sanitize_text_field( (string) $fallback_filetype['type'] ) : $mime;
			}
		}
		if ( 'csv' !== $file_ext || ! $this->is_allowed_csv_mime( $mime ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Uploaded file type is not allowed.', 'modal-maps' ),
				),
				400
			);
		}

		return array(
			'tmp_name' => $file['tmp_name'],
			'filename' => $filename,
		);
	}

	/**
	 * Move uploaded CSV into wp-content/uploads for chunk processing.
	 *
	 * @return array<string, string>
	 */
	private function upload_csv_for_background_job(): array {
		$this->read_uploaded_csv();
		require_once ABSPATH . 'wp-admin/includes/file.php';

		if ( ! isset( $_FILES['csv_file'] ) || ! is_array( $_FILES['csv_file'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_send_json_error(
				array(
					'message' => __( 'CSV file is required.', 'modal-maps' ),
				),
				400
			);
		}

		$overrides = array(
			'test_form' => false,
			'mimes'     => array(
				'csv' => 'text/csv',
			),
			'unique_filename_callback' => array( $this, 'build_import_upload_filename' ),
		);

		$upload = wp_handle_upload( $_FILES['csv_file'], $overrides ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			wp_send_json_error(
				array(
					'message' => is_array( $upload ) && ! empty( $upload['error'] )
						? sanitize_text_field( (string) $upload['error'] )
						: __( 'Unable to store uploaded CSV file.', 'modal-maps' ),
				),
				400
			);
		}

		$file_path = (string) $upload['file'];
		if ( ! $this->is_import_file_accessible( $file_path ) ) {
			$this->cleanup_import_file( $file_path );
			wp_send_json_error(
				array(
					'message' => __( 'Stored CSV file cannot be accessed.', 'modal-maps' ),
				),
				400
			);
		}

		$path_is_safe                 = $this->is_import_file_path_safe( $file_path );
		$allow_nonstandard_file_paths = (bool) modal_maps_apply_filters_compat( 'modal_maps_allow_nonstandard_import_file_path', 'mm_allow_nonstandard_import_file_path', true, $file_path, $upload, $path_is_safe );
		if ( ! $path_is_safe && ! $allow_nonstandard_file_paths ) {
			$this->cleanup_import_file( $file_path );
			wp_send_json_error(
				array(
					'message' => __( 'Stored CSV path is invalid.', 'modal-maps' ),
				),
				400
			);
		}

		$filetype = wp_check_filetype_and_ext( $file_path, basename( $file_path ) );
		$file_ext = sanitize_key( (string) modal_maps_array_get( $filetype, 'ext', '' ) );
		if ( '' === $file_ext ) {
			$fallback_filetype = wp_check_filetype( basename( $file_path ) );
			$file_ext = sanitize_key( (string) modal_maps_array_get( $fallback_filetype, 'ext', '' ) );
		}
		if ( 'csv' !== $file_ext ) {
			$this->cleanup_import_file( $file_path );
			wp_send_json_error(
				array(
					'message' => __( 'Stored CSV format is invalid.', 'modal-maps' ),
				),
				400
			);
		}

		$filename  = sanitize_file_name( basename( $file_path ) );

		return array(
			'path'     => $file_path,
			'filename' => $filename,
		);
	}

	/**
	 * Normalize import mapping payload.
	 *
	 * @param array<string, mixed> $data Request payload.
	 * @return array<string, mixed>
	 */
	private function read_import_mapping( array $data ): array {
		$mapping_input = (array) modal_maps_array_get( $data, 'mapping', array() );
		$taxonomy_service = Modal_Maps_Taxonomies::instance();
		$mapping       = array(
			'title'     => sanitize_key( (string) modal_maps_array_get( $mapping_input, 'title', 'title' ) ),
			'latitude'  => sanitize_key( (string) modal_maps_array_get( $mapping_input, 'latitude', 'latitude' ) ),
			'longitude' => sanitize_key( (string) modal_maps_array_get( $mapping_input, 'longitude', 'longitude' ) ),
			'address'   => sanitize_key( (string) modal_maps_array_get( $mapping_input, 'address', 'address' ) ),
			'fields'    => array(),
			'taxonomies'=> array(
				'category' => '',
				'location' => '',
				'tag'      => '',
			),
		);

		foreach ( (array) modal_maps_array_get( $mapping_input, 'fields', array() ) as $field_id => $column_name ) {
			$clean_field_id = absint( (int) $field_id );
			$clean_column   = sanitize_key( (string) $column_name );
			if ( $clean_field_id <= 0 || '' === $clean_column ) {
				continue;
			}
			$mapping['fields'][ $clean_field_id ] = $clean_column;
		}

		$taxonomy_mapping_input = (array) modal_maps_array_get( $mapping_input, 'taxonomies', array() );
		$taxonomy_aliases = array(
			'category' => array( 'category', 'categories' ),
			'location' => array( 'location', 'locations' ),
			'tag'      => array( 'tag', 'tags' ),
		);

		foreach ( (array) $taxonomy_service->get_taxonomy_config() as $taxonomy_config ) {
			$taxonomy_key = $taxonomy_service->normalize_taxonomy_key( (string) modal_maps_array_get( $taxonomy_config, 'key', '' ) );
			if ( '' === $taxonomy_key ) {
				continue;
			}

			$mapped_column = sanitize_key( (string) modal_maps_array_get( $taxonomy_mapping_input, $taxonomy_key, '' ) );
			if ( '' === $mapped_column ) {
				foreach ( (array) modal_maps_array_get( $taxonomy_aliases, $taxonomy_key, array() ) as $alias ) {
					$mapped_column = sanitize_key( (string) modal_maps_array_get( $mapping_input, (string) $alias, '' ) );
					if ( '' !== $mapped_column ) {
						break;
					}
				}
			}

			if ( '' !== $mapped_column ) {
				$mapping['taxonomies'][ $taxonomy_key ] = $mapped_column;
			}
		}

		return $mapping;
	}

	/**
	 * Normalize import option payload.
	 *
	 * @param array<string, mixed> $data Request payload.
	 * @return array<string, mixed>
	 */
	private function read_import_options( array $data ): array {
		$options = (array) modal_maps_array_get( $data, 'options', array() );

		return array(
			'dedupe_field_id' => absint( (int) modal_maps_array_get( $options, 'dedupe_field_id', 0 ) ),
		);
	}

	/**
	 * Read an import session by id.
	 *
	 * @param string $session_id Session id.
	 * @return array<string, mixed>
	 */
	private function read_import_state( string $session_id ): array {
		$state = get_transient( $this->get_import_transient_key( $session_id ) );
		if ( ! is_array( $state ) ) {
			$active = $this->get_active_import_session_id();
			if ( $active === $session_id ) {
				$this->clear_active_import_session_id();
			}
			wp_send_json_error(
				array(
					'message' => __( 'Import session not found or expired.', 'modal-maps' ),
				),
				404
			);
		}

		return $state;
	}

	/**
	 * Persist import session state.
	 *
	 * @param string               $session_id Session id.
	 * @param array<string, mixed> $state Import state.
	 * @param int                  $ttl Time to live in seconds.
	 */
	private function persist_import_state( string $session_id, array $state, int $ttl ): void {
		set_transient( $this->get_import_transient_key( $session_id ), $state, $ttl );
	}

	/**
	 * Build transient key for import session.
	 *
	 * @param string $session_id Session id.
	 * @return string
	 */
	private function get_import_transient_key( string $session_id ): string {
		return 'mm_csv_import_' . sanitize_key( str_replace( '-', '_', $session_id ) );
	}

	/**
	 * Persist active import session id for current user.
	 *
	 * @param string $session_id Session id.
	 */
	private function set_active_import_session_id( string $session_id ): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		update_user_meta( $user_id, self::ACTIVE_IMPORT_META_KEY, sanitize_text_field( $session_id ) );
	}

	/**
	 * Clear active import session id for current user.
	 */
	private function clear_active_import_session_id(): void {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		delete_user_meta( $user_id, self::ACTIVE_IMPORT_META_KEY );
	}

	/**
	 * Get active import session id for current user.
	 *
	 * @return string
	 */
	private function get_active_import_session_id(): string {
		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return '';
		}

		$session_id = (string) get_user_meta( $user_id, self::ACTIVE_IMPORT_META_KEY, true );
		return sanitize_text_field( $session_id );
	}

	/**
	 * Build active import payload for admin bootstrap.
	 *
	 * @return array<string, mixed>|null
	 */
	private function get_active_import_session_payload(): ?array {
		$session_id = $this->get_active_import_session_id();
		if ( '' === $session_id ) {
			return null;
		}

		$state = get_transient( $this->get_import_transient_key( $session_id ) );
		if ( ! is_array( $state ) ) {
			$this->clear_active_import_session_id();
			return null;
		}

		if ( (int) modal_maps_array_get( $state, 'user_id', 0 ) !== get_current_user_id() ) {
			$this->clear_active_import_session_id();
			return null;
		}

		$done = (bool) modal_maps_array_get( $state, 'done', false );
		if ( $done ) {
			$this->clear_active_import_session_id();
			return null;
		}

		return array(
			'session_id' => $session_id,
			'done'       => false,
			'progress'   => $this->format_import_progress( $state ),
		);
	}

	/**
	 * Format progress payload for frontend polling.
	 *
	 * @param array<string, mixed> $state Import state.
	 * @return array<string, int|float>
	 */
	private function format_import_progress( array $state ): array {
		$total     = max( 0, (int) modal_maps_array_get( $state, 'total_rows', 0 ) );
		$processed = max( 0, (int) modal_maps_array_get( $state, 'processed_rows', 0 ) );
		$percent   = $total > 0 ? min( 100, round( ( $processed / $total ) * 100, 2 ) ) : 100;

		return array(
			'total_rows'    => $total,
			'processed_rows'=> $processed,
			'imported'      => max( 0, (int) modal_maps_array_get( $state, 'imported', 0 ) ),
			'skipped'       => max( 0, (int) modal_maps_array_get( $state, 'skipped', 0 ) ),
			'failed'        => max( 0, (int) modal_maps_array_get( $state, 'failed', 0 ) ),
			'percent'       => $percent,
		);
	}

	/**
	 * Remove import file from disk if present.
	 *
	 * @param string $file_path File path.
	 */
	private function cleanup_import_file( string $file_path ): void {
		if ( ! $this->is_import_file_accessible( $file_path ) ) {
			return;
		}

		$path_is_safe                    = $this->is_import_file_path_safe( $file_path );
		$allow_nonstandard_import_delete = (bool) modal_maps_apply_filters_compat( 'modal_maps_allow_nonstandard_import_file_cleanup', 'mm_allow_nonstandard_import_file_cleanup', true, $file_path, $path_is_safe );

		if ( $path_is_safe || $allow_nonstandard_import_delete ) {
			wp_delete_file( $file_path );
		}
	}

	/**
	 * Confirm import CSV file is readable and a regular CSV file.
	 *
	 * @param string $file_path File path.
	 * @return bool
	 */
	private function is_import_file_accessible( string $file_path ): bool {
		if ( '' === $file_path || ! is_string( $file_path ) ) {
			return false;
		}

		$filename = sanitize_file_name( basename( $file_path ) );
		if ( '' === $filename || ! preg_match( '/\.csv$/i', $filename ) ) {
			return false;
		}

		return file_exists( $file_path ) && is_file( $file_path ) && is_readable( $file_path );
	}

	/**
	 * Normalize dashicon input into stored slug form.
	 *
	 * @param string $icon_raw Raw icon value.
	 * @return string
	 */
	private function normalize_dashicon_slug( string $icon_raw ): string {
		$icon = trim( strtolower( $icon_raw ) );
		if ( '' === $icon ) {
			return '';
		}

		$icon = preg_replace( '/^dashicons\s+/', '', $icon );
		$icon = preg_replace( '/^dashicons-/', '', $icon );
		$icon = preg_replace( '/[^a-z0-9_-]/', '', $icon );

		return is_string( $icon ) ? $icon : '';
	}

	/**
	 * Read and sanitize map bounds payload.
	 *
	 * @return array<string, float>
	 */
	private function read_bounds(): array {
		$bounds     = $this->read_post_array( 'bounds' );
		$north_east = (array) modal_maps_array_get( $bounds, 'northEast', array() );
		$south_west = (array) modal_maps_array_get( $bounds, 'southWest', array() );

		$north = modal_maps_sanitize_float( modal_maps_array_get( $north_east, 'lat', 90.0 ) );
		$east  = modal_maps_sanitize_float( modal_maps_array_get( $north_east, 'lng', 180.0 ) );
		$south = modal_maps_sanitize_float( modal_maps_array_get( $south_west, 'lat', -90.0 ) );
		$west  = modal_maps_sanitize_float( modal_maps_array_get( $south_west, 'lng', -180.0 ) );

		return array(
			'north' => $north,
			'east'  => $east,
			'south' => $south,
			'west'  => $west,
		);
	}

	/**
	 * Read and sanitize filter payload.
	 *
	 * @return array<int|string, mixed>
	 */
	private function read_filters( int $max_filters = 12, int $max_values_per_filter = 30 ): array {
		$raw_filters = $this->read_post_array( 'filters' );
		if ( empty( $raw_filters ) ) {
			return array();
		}
		$filters     = array();
		$processed   = 0;

		foreach ( $raw_filters as $field_id => $value ) {
			if ( $processed >= $max_filters ) {
				break;
			}

			$field_key = is_numeric( $field_id ) ? (int) $field_id : sanitize_text_field( (string) $field_id );

			if ( is_array( $value ) ) {
				if ( isset( $value['min'] ) && isset( $value['max'] ) ) {
					$min = modal_maps_sanitize_float( $value['min'] );
					$max = modal_maps_sanitize_float( $value['max'] );
					if ( $min > $max ) {
						$temp = $min;
						$min  = $max;
						$max  = $temp;
					}

					$filters[ $field_key ] = array(
						'min' => $min,
						'max' => $max,
					);
				} else {
					$sanitized_values = array();
					foreach ( array_slice( $value, 0, $max_values_per_filter ) as $item ) {
						if ( is_numeric( $item ) ) {
							$sanitized_values[] = modal_maps_sanitize_float( $item );
							continue;
						}

						$item_text = sanitize_text_field( (string) $item );
						$sanitized_values[] = substr( $item_text, 0, 100 );
					}
					$filters[ $field_key ] = $sanitized_values;
				}
				++$processed;
				continue;
			}

			if ( is_numeric( $value ) ) {
				$filters[ $field_key ] = modal_maps_sanitize_float( $value );
			} else {
				$value_text            = sanitize_text_field( (string) $value );
				$filters[ $field_key ] = substr( $value_text, 0, 100 );
			}
			++$processed;
		}

		return $filters;
	}

	/**
	 * Apply request throttling for public frontend map endpoint.
	 *
	 * @param int $map_id Requested map id.
	 */
	private function assert_public_map_rate_limit( int $map_id ): void {
		$window = max( 5, (int) modal_maps_apply_filters_compat( 'modal_maps_public_map_rate_limit_window', 'mm_public_map_rate_limit_window', self::PUBLIC_RATE_LIMIT_WINDOW ) );
		$limit  = max( 10, (int) modal_maps_apply_filters_compat( 'modal_maps_public_map_rate_limit_max_requests', 'mm_public_map_rate_limit_max_requests', self::PUBLIC_RATE_LIMIT_MAX_REQUESTS ) );
		$key    = 'mm_rate_' . md5( $this->get_public_request_fingerprint() . '|' . $map_id );

		$current_count = (int) get_transient( $key );
		if ( $current_count >= $limit ) {
			wp_send_json_error(
				array(
					'message' => __( 'Too many requests. Please wait a moment and try again.', 'modal-maps' ),
				),
				429
			);
		}

		set_transient( $key, $current_count + 1, $window );
	}

	/**
	 * Build a best-effort request fingerprint for public endpoint rate limiting.
	 *
	 * @return string
	 */
	private function get_public_request_fingerprint(): string {
		$ip = $this->read_server_value( 'REMOTE_ADDR' );
		$ua = $this->read_server_value( 'HTTP_USER_AGENT' );

		if ( '' === $ip ) {
			$ip = 'unknown';
		}

		return $ip . '|' . substr( $ua, 0, 120 );
	}

	/**
	 * Parse admin data payload from request.
	 *
	 * @return array<string, mixed>
	 */
	private function read_payload_data(): array {
		$raw = $this->read_post_scalar( 'data', null );
		if ( is_array( $raw ) ) {
			return $this->sanitize_recursive_payload( $raw );
		}

		$decoded = json_decode( (string) $raw, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			return array();
		}

		return $this->sanitize_recursive_payload( $decoded );
	}

	/**
	 * Assert valid admin request context.
	 */
	private function assert_admin_request(): void {
		if ( 'POST' !== $this->read_request_method() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid request method.', 'modal-maps' ),
				),
				405
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Insufficient permission.', 'modal-maps' ),
				),
				403
			);
		}

		$nonce = sanitize_text_field( (string) $this->read_post_scalar( 'nonce', '' ) );
		if ( ! wp_verify_nonce( $nonce, 'mm_admin' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid admin nonce.', 'modal-maps' ),
				),
				403
			);
		}
	}

	/**
	 * Read request method in a sanitized form.
	 *
	 * @return string
	 */
	private function read_request_method(): string {
		return strtoupper( $this->read_server_value( 'REQUEST_METHOD' ) );
	}

	/**
	 * Read one key from $_SERVER safely.
	 *
	 * @param string $key Server key.
	 * @return string
	 */
	private function read_server_value( string $key ): string {
		if ( ! isset( $_SERVER[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return '';
		}

		return sanitize_text_field( wp_unslash( (string) $_SERVER[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Read one key from $_POST safely.
	 *
	 * @param string $key Post key.
	 * @param mixed  $default Default return value.
	 * @return mixed
	 */
	private function read_post_scalar( string $key, $default = '' ) {
		if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $default;
		}

		$value = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return null === $value ? $default : $value;
	}

	/**
	 * Read one array key from $_POST safely.
	 *
	 * @param string $key Post key.
	 * @return array<string, mixed>
	 */
	private function read_post_array( string $key ): array {
		$value = $this->read_post_scalar( $key, array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Recursively sanitize decoded payload values.
	 *
	 * @param mixed $value Payload value.
	 * @return mixed
	 */
	private function sanitize_recursive_payload( $value ) {
		if ( is_array( $value ) ) {
			$sanitized = array();
			foreach ( $value as $key => $nested_value ) {
				$safe_key               = is_string( $key ) ? sanitize_text_field( $key ) : $key;
				$sanitized[ $safe_key ] = $this->sanitize_recursive_payload( $nested_value );
			}

			return $sanitized;
		}

		if ( is_string( $value ) ) {
			return sanitize_text_field( $value );
		}

		return $value;
	}

	/**
	 * Normalize field option rows.
	 *
	 * @param array<int, mixed> $options Raw options payload.
	 * @return array<int, array<string, mixed>>
	 */
	private function read_field_options( array $options ): array {
		$normalized = array();

		foreach ( $options as $index => $option ) {
			if ( ! is_array( $option ) ) {
				continue;
			}

			$label = sanitize_text_field( (string) modal_maps_array_get( $option, 'label', '' ) );
			$value = sanitize_text_field( (string) modal_maps_array_get( $option, 'value', '' ) );
			if ( '' === $label && '' === $value ) {
				continue;
			}

			if ( '' === $value ) {
				$value = sanitize_title( $label );
			}

			$normalized[] = array(
				'label'      => $label,
				'value'      => $value,
				'sort_order' => (int) modal_maps_array_get( $option, 'sort_order', $index ),
			);
		}

		return $normalized;
	}

	/**
	 * Normalize taxonomy assignment payload.
	 *
	 * @param array<string, mixed> $taxonomies Raw taxonomy payload.
	 * @return array<string, array<int, string>>
	 */
	private function read_taxonomies_payload( array $taxonomies ): array {
		$service = Modal_Maps_Taxonomies::instance();
		$normalized = $service->empty_buckets();

		foreach ( $normalized as $taxonomy => $unused ) {
			$raw_values = modal_maps_array_get( $taxonomies, $taxonomy, array() );
			if ( ! is_array( $raw_values ) ) {
				$raw_values = array( $raw_values );
			}

			$names = array();
			foreach ( $raw_values as $raw_value ) {
				$name = sanitize_text_field( trim( (string) $raw_value ) );
				if ( '' === $name ) {
					continue;
				}
				$names[] = preg_replace( '/\s+/', ' ', $name );
			}

			$normalized[ $taxonomy ] = array_values( array_unique( array_filter( $names ) ) );
		}

		return $normalized;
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

	/**
	 * Sanitize map layout to known allowed values.
	 *
	 * @param string $layout Raw layout value.
	 * @return string
	 */
	private function sanitize_map_layout( string $layout ): string {
		$layout = sanitize_key( $layout );
		return in_array( $layout, array( 'full', 'sidebar', 'floating' ), true ) ? $layout : 'full';
	}

	/**
	 * Sanitize listing status to known allowed values.
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	private function sanitize_listing_status( string $status ): string {
		$status = sanitize_key( $status );
		return in_array( $status, array( 'publish', 'draft' ), true ) ? $status : 'publish';
	}

	/**
	 * Maximum CSV upload size (bytes).
	 *
	 * @return int
	 */
	private function get_max_csv_upload_size(): int {
		$max_size = (int) modal_maps_apply_filters_compat( 'modal_maps_import_max_csv_size', 'mm_import_max_csv_size', 20 * MB_IN_BYTES );
		return max( MB_IN_BYTES, $max_size );
	}

	/**
	 * Validate CSV mime against allow-list.
	 *
	 * @param string $mime Uploaded mime.
	 * @return bool
	 */
	private function is_allowed_csv_mime( string $mime ): bool {
		$allowed_mimes = (array) modal_maps_apply_filters_compat(
			'modal_maps_import_allowed_csv_mimes',
			'mm_import_allowed_csv_mimes',
			array(
				'text/csv',
				'text/plain',
				'application/csv',
				'application/vnd.ms-excel',
				'text/comma-separated-values',
			)
		);

		$allowed_mimes = array_values(
			array_filter(
				array_map( 'sanitize_text_field', $allowed_mimes ),
				static function ( string $candidate ): bool {
					return '' !== $candidate;
				}
			)
		);

		return in_array( $mime, $allowed_mimes, true );
	}

	/**
	 * Build sanitized import filename in uploads.
	 *
	 * @param string $dir Directory path.
	 * @param string $name Base name without extension.
	 * @param string $ext File extension with dot.
	 * @return string
	 */
	private function build_import_upload_filename( string $dir, string $name, string $ext ): string {
		$ext  = strtolower( (string) $ext );
		$seed = sanitize_key( $name );
		if ( '' === $seed ) {
			$seed = 'import';
		}

		$base_name = 'mm-import-' . gmdate( 'Ymd-His' ) . '-' . $seed;
		return wp_unique_filename( $dir, $base_name . $ext );
	}

	/**
	 * Confirm import file path is under uploads and plugin-managed.
	 *
	 * @param string $file_path File path.
	 * @return bool
	 */
	private function is_import_file_path_safe( string $file_path ): bool {
		if ( '' === $file_path ) {
			return false;
		}

		$uploads = wp_upload_dir();
		$base    = isset( $uploads['basedir'] ) ? (string) $uploads['basedir'] : '';
		if ( '' === $base ) {
			return false;
		}

		$filename = sanitize_file_name( basename( $file_path ) );
		if ( 0 !== strpos( $filename, 'mm-import-' ) || ! preg_match( '/\.csv$/i', $filename ) ) {
			return false;
		}

		$normalized_file = wp_normalize_path( $file_path );
		$normalized_base = trailingslashit( wp_normalize_path( $base ) );

		// Accept direct normalized paths first (works on hosts where realpath differs from uploads path).
		if ( 0 === strpos( $normalized_file, $normalized_base ) ) {
			return true;
		}

		$real_file = realpath( $file_path );
		$real_base = realpath( $base );
		if ( false === $real_file || false === $real_base ) {
			return false;
		}

		$normalized_real_file = wp_normalize_path( $real_file );
		$normalized_real_base = trailingslashit( wp_normalize_path( $real_base ) );

		return 0 === strpos( $normalized_real_file, $normalized_real_base );
	}
}
