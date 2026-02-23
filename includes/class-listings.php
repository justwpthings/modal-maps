<?php
/**
 * Listing CRUD and map query engine.
 *
 * @package ModalMaps
 */
// phpcs:set WordPress.WP.I18n text_domain modal-maps
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Listings {
	/**
	 * @var Modal_Maps_Listings|null
	 */
	private static $instance = null;

	public static function instance(): Modal_Maps_Listings {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Create listing and related values + coordinates.
	 *
	 * @param array<string, mixed> $data Listing payload.
	 * @return int
	 */
	public function create_listing( array $data ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$taxonomies = Modal_Maps_Taxonomies::instance();

		$listing_payload = modal_maps_apply_filters_compat( 'modal_maps_before_listing_save', 'mm_before_listing_save', $data );

		$wpdb->insert(
			$tables['listings'],
			array(
				'listing_type_id' => (int) modal_maps_array_get( $listing_payload, 'listing_type_id', 0 ),
				'title'           => sanitize_text_field( (string) modal_maps_array_get( $listing_payload, 'title', '' ) ),
				'status'          => sanitize_key( (string) modal_maps_array_get( $listing_payload, 'status', 'publish' ) ),
				'excerpt'         => sanitize_textarea_field( (string) modal_maps_array_get( $listing_payload, 'excerpt', '' ) ),
				'description'     => sanitize_textarea_field( (string) modal_maps_array_get( $listing_payload, 'description', '' ) ),
				'featured_image'  => esc_url_raw( (string) modal_maps_array_get( $listing_payload, 'featured_image', '' ) ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		$listing_id = (int) $wpdb->insert_id;
		if ( $listing_id <= 0 ) {
			return 0;
		}

		$this->replace_listing_values( $listing_id, (array) modal_maps_array_get( $listing_payload, 'values', array() ) );

		$coordinates = (array) modal_maps_array_get( $listing_payload, 'coordinates', array() );
		if ( ! empty( $coordinates ) ) {
			$this->save_coordinates(
				$listing_id,
				modal_maps_sanitize_float( modal_maps_array_get( $coordinates, 'latitude', 0 ) ),
				modal_maps_sanitize_float( modal_maps_array_get( $coordinates, 'longitude', 0 ) ),
				sanitize_text_field( (string) modal_maps_array_get( $coordinates, 'address', '' ) )
			);
		}

		$taxonomies->set_listing_terms(
			$listing_id,
			(int) modal_maps_array_get( $listing_payload, 'listing_type_id', 0 ),
			(array) modal_maps_array_get( $listing_payload, 'taxonomies', array() )
		);

		modal_maps_do_action_compat( 'modal_maps_after_listing_save', 'mm_after_listing_save', $listing_id, $listing_payload );
		return $listing_id;
	}

	/**
	 * Update listing record.
	 *
	 * @param int                  $listing_id Listing id.
	 * @param array<string, mixed> $data Listing payload.
	 * @return bool
	 */
	public function update_listing( int $listing_id, array $data ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$taxonomies = Modal_Maps_Taxonomies::instance();

		$listing_payload = modal_maps_apply_filters_compat( 'modal_maps_before_listing_save', 'mm_before_listing_save', $data, $listing_id );

		$result = $wpdb->update(
			$tables['listings'],
			array(
				'listing_type_id' => (int) modal_maps_array_get( $listing_payload, 'listing_type_id', 0 ),
				'title'          => sanitize_text_field( (string) modal_maps_array_get( $listing_payload, 'title', '' ) ),
				'status'         => sanitize_key( (string) modal_maps_array_get( $listing_payload, 'status', 'publish' ) ),
				'excerpt'        => sanitize_textarea_field( (string) modal_maps_array_get( $listing_payload, 'excerpt', '' ) ),
				'description'    => sanitize_textarea_field( (string) modal_maps_array_get( $listing_payload, 'description', '' ) ),
				'featured_image' => esc_url_raw( (string) modal_maps_array_get( $listing_payload, 'featured_image', '' ) ),
			),
			array(
				'id' => $listing_id,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		$this->replace_listing_values( $listing_id, (array) modal_maps_array_get( $listing_payload, 'values', array() ) );

		$coordinates = (array) modal_maps_array_get( $listing_payload, 'coordinates', array() );
		if ( ! empty( $coordinates ) ) {
			$this->save_coordinates(
				$listing_id,
				modal_maps_sanitize_float( modal_maps_array_get( $coordinates, 'latitude', 0 ) ),
				modal_maps_sanitize_float( modal_maps_array_get( $coordinates, 'longitude', 0 ) ),
				sanitize_text_field( (string) modal_maps_array_get( $coordinates, 'address', '' ) )
			);
		}

		$taxonomies->set_listing_terms(
			$listing_id,
			(int) modal_maps_array_get( $listing_payload, 'listing_type_id', 0 ),
			(array) modal_maps_array_get( $listing_payload, 'taxonomies', array() )
		);

		modal_maps_do_action_compat( 'modal_maps_after_listing_save', 'mm_after_listing_save', $listing_id, $listing_payload );
		return false !== $result;
	}

	/**
	 * Delete listing.
	 *
	 * @param int $listing_id Listing id.
	 * @return bool
	 */
	public function delete_listing( int $listing_id ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$result = $wpdb->delete( $tables['listings'], array( 'id' => $listing_id ), array( '%d' ) );
		return false !== $result;
	}

	/**
	 * Bulk delete listings and dependent rows.
	 *
	 * @param array<int, int> $listing_ids Listing ids to delete.
	 * @param int             $listing_type_id Optional listing type scope.
	 * @return array<string, int>
	 */
	public function delete_listings( array $listing_ids, int $listing_type_id = 0 ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$listing_ids = array_values(
			array_filter(
				array_unique( array_map( 'absint', $listing_ids ) ),
				static function ( int $listing_id ): bool {
					return $listing_id > 0;
				}
			)
		);

		$result = array(
			'requested' => count( $listing_ids ),
			'matched'   => 0,
			'deleted'   => 0,
			'failed'    => 0,
			'skipped'   => 0,
		);

		if ( empty( $listing_ids ) ) {
			return $result;
		}

		$placeholders = implode( ',', array_fill( 0, count( $listing_ids ), '%d' ) );
		if ( $listing_type_id > 0 ) {
			$query_args = array_merge( $listing_ids, array( $listing_type_id ) );
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['listings']} WHERE id IN ({$placeholders}) AND listing_type_id = %d",
						...$query_args
					)
				)
			);
		} else {
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['listings']} WHERE id IN ({$placeholders})",
						...$listing_ids
					)
				)
			);
		}
		$result['matched'] = count( $matched_ids );
		$result['skipped'] = max( 0, $result['requested'] - $result['matched'] );

		if ( empty( $matched_ids ) ) {
			return $result;
		}

		$matched_placeholders = implode( ',', array_fill( 0, count( $matched_ids ), '%d' ) );

		$cleanup_queries = array(
			$tables['listing_values'],
			$tables['coordinates'],
			$tables['listing_term_relationships'],
		);

		foreach ( $cleanup_queries as $table_name ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table_name} WHERE listing_id IN ({$matched_placeholders})",
					...$matched_ids
				)
			);
		}

		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$tables['listings']} WHERE id IN ({$matched_placeholders})",
				...$matched_ids
			)
		);
		$deleted    = false === $deleted ? 0 : (int) $deleted;

		$result['deleted'] = max( 0, $deleted );
		$result['failed']  = max( 0, $result['matched'] - $result['deleted'] );

		return $result;
	}

	/**
	 * Get listing by id.
	 *
	 * @param int $listing_id Listing id.
	 * @return array<string, mixed>|null
	 */
	public function get_listing( int $listing_id ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$listing = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$tables['listings']} WHERE id = %d", $listing_id ),
			ARRAY_A
		);

		if ( ! is_array( $listing ) ) {
			return null;
		}

		$coords    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT latitude, longitude, address FROM {$tables['coordinates']} WHERE listing_id = %d",
				$listing_id
			),
			ARRAY_A
		);

		$values = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT lv.field_id, f.field_key, lv.value
				FROM {$tables['listing_values']} lv
				INNER JOIN {$tables['fields']} f ON f.id = lv.field_id
				WHERE lv.listing_id = %d",
				$listing_id
			),
			ARRAY_A // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter
		);

		$listing['coordinates'] = is_array( $coords ) ? $coords : array();
		$listing['excerpt']     = sanitize_textarea_field( (string) modal_maps_array_get( $listing, 'excerpt', '' ) );
		$listing['description'] = sanitize_textarea_field( (string) modal_maps_array_get( $listing, 'description', '' ) );
		$listing['featured_image'] = esc_url_raw( (string) modal_maps_array_get( $listing, 'featured_image', '' ) );
		$listing['values']      = array();
		$listing['values_by_field_id'] = array();
		$listing['taxonomies']  = Modal_Maps_Taxonomies::instance()->get_terms_for_listing( $listing_id );

		foreach ( (array) $values as $value ) {
			$listing['values'][ (string) $value['field_key'] ] = $value['value'];
			$listing['values_by_field_id'][ (int) $value['field_id'] ] = $value['value'];
		}

		return $listing;
	}

	/**
	 * List listings for admin views.
	 *
	 * @param int $listing_type_id Optional listing type id.
	 * @param int $limit Max rows.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_listings( int $listing_type_id = 0, int $limit = 200 ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$limit  = max( 1, min( 1000, $limit ) );

		if ( $listing_type_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT l.*, c.latitude, c.longitude, c.address
					FROM {$tables['listings']} l
					LEFT JOIN {$tables['coordinates']} c ON c.listing_id = l.id
					WHERE l.listing_type_id = %d
					ORDER BY l.id DESC
					LIMIT %d",
					$listing_type_id,
					$limit
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT l.*, c.latitude, c.longitude, c.address
					FROM {$tables['listings']} l
					LEFT JOIN {$tables['coordinates']} c ON c.listing_id = l.id
					ORDER BY l.id DESC
					LIMIT %d",
					$limit
				),
				ARRAY_A
			);
		}
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array();
		}

		$listing_ids = array_map(
			static function ( array $row ): int {
				return (int) modal_maps_array_get( $row, 'id', 0 );
			},
			$rows
		);
		$taxonomy_map = Modal_Maps_Taxonomies::instance()->get_terms_for_listings( $listing_ids );

		foreach ( $rows as &$row ) {
			$listing_id = (int) modal_maps_array_get( $row, 'id', 0 );
			$row['excerpt'] = sanitize_textarea_field( (string) modal_maps_array_get( $row, 'excerpt', '' ) );
			$row['description'] = sanitize_textarea_field( (string) modal_maps_array_get( $row, 'description', '' ) );
			$row['featured_image'] = esc_url_raw( (string) modal_maps_array_get( $row, 'featured_image', '' ) );
			$row['taxonomies'] = (array) modal_maps_array_get( $taxonomy_map, $listing_id, Modal_Maps_Taxonomies::instance()->empty_buckets() );
		}
		unset( $row );

		return $rows;
	}

	/**
	 * Query listing markers for map rendering.
	 *
	 * @param int                  $map_id Map id.
	 * @param array<string, float> $bounds Current viewport bounds.
	 * @param array<int|string, mixed> $filters Current active filters.
	 * @param string               $search Free-text search.
	 * @param int                  $limit Record limit.
	 * @return array<int, array<string, mixed>>
	 */
	public function query_map_data( int $map_id, array $bounds, array $filters, string $search = '', int $limit = 500 ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$map = Modal_Maps_Maps::instance()->get_map( $map_id );
		if ( ! is_array( $map ) ) {
			return array();
		}

		$cache_bounds = array_map(
			static function ( $value ): float {
				return round( (float) $value, 3 );
			},
			$bounds
		);

		$cache_key = 'mm_map_' . md5(
			wp_json_encode(
					array(
						'cache_schema' => 'popup-sections-v3',
						'map_id'  => $map_id,
						'bounds'  => $cache_bounds,
						'filters' => $this->normalize_filters_for_cache( $filters ),
					'search'  => $search,
					'limit'   => $limit,
				)
			)
		);
		$cached = get_transient( $cache_key );
		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}

		$north = (float) modal_maps_array_get( $bounds, 'north', 90.0 );
		$south = (float) modal_maps_array_get( $bounds, 'south', -90.0 );
		$east  = (float) modal_maps_array_get( $bounds, 'east', 180.0 );
		$west  = (float) modal_maps_array_get( $bounds, 'west', -180.0 );

		$where_parts = array(
			"l.status = 'publish'",
			'c.latitude BETWEEN %f AND %f',
			'c.longitude BETWEEN %f AND %f',
		);
		$params      = array( $south, $north, $west, $east );

		$listing_type_ids = array_values(
			array_filter(
				array_map( 'absint', modal_maps_decode_json( (string) modal_maps_array_get( $map, 'listing_types', '[]' ) ) ),
				static function ( int $id ): bool {
					return $id > 0;
				}
			)
		);

		if ( ! empty( $listing_type_ids ) ) {
			$placeholders  = implode( ',', array_fill( 0, count( $listing_type_ids ), '%d' ) );
			$where_parts[] = "l.listing_type_id IN ({$placeholders})";
			$params        = array_merge( $params, $listing_type_ids );
		}

		$this->apply_filter_clauses( $where_parts, $params, $filters, $tables );

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			$where_parts[] = "(l.title LIKE %s OR EXISTS (
				SELECT 1
				FROM {$tables['listing_values']} lv_search
				INNER JOIN {$tables['fields']} f_search ON f_search.id = lv_search.field_id
				WHERE lv_search.listing_id = l.id
				AND f_search.is_searchable = 1
				AND lv_search.value LIKE %s
			) OR EXISTS (
				SELECT 1
				FROM {$tables['listing_term_relationships']} rel_search
				INNER JOIN {$tables['taxonomy_terms']} t_search ON t_search.id = rel_search.term_id
				WHERE rel_search.listing_id = l.id
				AND t_search.name LIKE %s
			))";
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$query_args = modal_maps_apply_filters_compat(
			'modal_maps_listing_query_args',
			'mm_listing_query_args',
			array(
				'where_parts' => $where_parts,
				'params'      => $params,
				'limit'       => $limit,
			),
			$map_id,
			$bounds,
			$filters
		);

		$where_parts = is_array( modal_maps_array_get( $query_args, 'where_parts', array() ) ) ? (array) $query_args['where_parts'] : $where_parts;
		$params      = is_array( modal_maps_array_get( $query_args, 'params', array() ) ) ? (array) $query_args['params'] : $params;
		$limit       = max( 1, min( 1000, (int) modal_maps_array_get( $query_args, 'limit', $limit ) ) );

		$params[] = $limit;
		$where_sql = implode( ' AND ', $where_parts );

		$sql = "SELECT l.id, l.title, l.excerpt, l.description, l.featured_image, c.latitude, c.longitude, c.address
			FROM {$tables['listings']} l
			INNER JOIN {$tables['coordinates']} c ON c.listing_id = l.id
			WHERE {$where_sql}
			ORDER BY l.id DESC
			LIMIT %d";

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

		if ( ! is_array( $rows ) || empty( $rows ) ) {
			set_transient( $cache_key, array(), MINUTE_IN_SECONDS );
			return array();
		}

		$listing_ids = array_map(
			static function ( array $row ): int {
				return (int) $row['id'];
			},
			$rows
		);

		$field_values = $this->get_field_values_for_listings( $listing_ids );
		$taxonomy_map = Modal_Maps_Taxonomies::instance()->get_terms_for_listings( $listing_ids );
		$output       = array();

		foreach ( $rows as $row ) {
			$listing_id = (int) $row['id'];
			$field_rows = (array) modal_maps_array_get( $field_values, $listing_id, array() );
			$fields     = array();
			$popup_rows = array();
			$excerpt    = sanitize_textarea_field( (string) modal_maps_array_get( $row, 'excerpt', '' ) );
			$description = sanitize_textarea_field( (string) modal_maps_array_get( $row, 'description', '' ) );
			$featured_image = esc_url_raw( (string) modal_maps_array_get( $row, 'featured_image', '' ) );

			foreach ( $field_rows as $field_row ) {
				if ( ! is_array( $field_row ) ) {
					continue;
				}

				$field_key   = sanitize_key( (string) modal_maps_array_get( $field_row, 'key', '' ) );
				$field_value = (string) modal_maps_array_get( $field_row, 'value', '' );
				$field_label = sanitize_text_field( (string) modal_maps_array_get( $field_row, 'label', '' ) );
				if ( '' === $field_key ) {
					continue;
				}
				if ( '' === $field_label ) {
					$field_label = ucwords( str_replace( '_', ' ', $field_key ) );
				}

				$fields[ $field_key ] = $field_value;
				$popup_rows[]         = array(
					'label'        => $field_label,
					'value'        => $field_value,
					'section_id'   => (int) modal_maps_array_get( $field_row, 'section_id', 0 ),
					'section_name' => sanitize_text_field( (string) modal_maps_array_get( $field_row, 'section_name', '' ) ),
				);
			}

			$taxonomies = (array) modal_maps_array_get( $taxonomy_map, $listing_id, Modal_Maps_Taxonomies::instance()->empty_buckets() );
			$listing_context = array(
				'excerpt'        => $excerpt,
				'description'    => $description,
				'featured_image' => $featured_image,
				'taxonomies'     => $taxonomies,
				'location'       => array(
					'address'   => sanitize_text_field( (string) modal_maps_array_get( $row, 'address', '' ) ),
					'latitude'  => (float) modal_maps_array_get( $row, 'latitude', 0.0 ),
					'longitude' => (float) modal_maps_array_get( $row, 'longitude', 0.0 ),
				),
			);
			$popup_html = $this->build_popup_html( (string) $row['title'], $popup_rows, $listing_context );
			$popup_html = (string) modal_maps_apply_filters_compat( 'modal_maps_map_popup_template', 'mm_map_popup_template', $popup_html, $listing_id, $fields, $listing_context );

			$output[] = array(
				'listing_id' => $listing_id,
				'title'      => (string) $row['title'],
				'lat'        => (float) $row['latitude'],
				'lng'        => (float) $row['longitude'],
				'excerpt'    => $excerpt,
				'description'=> $description,
				'featured_image' => $featured_image,
				'fields'     => $fields,
				'taxonomies' => $taxonomies,
				'popup_html' => $this->sanitize_popup_html( $popup_html ),
			);
		}

		set_transient( $cache_key, $output, MINUTE_IN_SECONDS );
		return $output;
	}

	/**
	 * Replace all listing values for a listing id.
	 *
	 * @param int                 $listing_id Listing id.
	 * @param array<int, mixed>   $values Field values keyed by field id.
	 */
	public function replace_listing_values( int $listing_id, array $values ): void {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$wpdb->delete( $tables['listing_values'], array( 'listing_id' => $listing_id ), array( '%d' ) );

		foreach ( $values as $field_id => $value ) {
			$field_id = absint( $field_id );
			if ( $field_id <= 0 ) {
				continue;
			}

			if ( is_array( $value ) ) {
				$stored_value = wp_json_encode( $value );
			} else {
				$stored_value = sanitize_textarea_field( (string) $value );
			}

			$wpdb->insert(
				$tables['listing_values'],
				array(
					'listing_id' => $listing_id,
					'field_id'   => $field_id,
					'value'      => $stored_value,
				),
				array( '%d', '%d', '%s' )
			);
		}
	}

	/**
	 * Upsert coordinates for listing.
	 *
	 * @param int    $listing_id Listing id.
	 * @param float  $latitude Latitude.
	 * @param float  $longitude Longitude.
	 * @param string $address Address.
	 */
	public function save_coordinates( int $listing_id, float $latitude, float $longitude, string $address = '' ): void {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT listing_id FROM {$tables['coordinates']} WHERE listing_id = %d",
				$listing_id
			)
		);

		if ( $exists ) {
			$wpdb->update(
				$tables['coordinates'],
				array(
					'latitude'  => $latitude,
					'longitude' => $longitude,
					'address'   => sanitize_text_field( $address ),
				),
				array( 'listing_id' => $listing_id ),
				array( '%f', '%f', '%s' ),
				array( '%d' )
			);
			return;
		}

		$wpdb->insert(
			$tables['coordinates'],
			array(
				'listing_id' => $listing_id,
				'latitude'   => $latitude,
				'longitude'  => $longitude,
				'address'    => sanitize_text_field( $address ),
			),
			array( '%d', '%f', '%f', '%s' )
		);
	}

	/**
	 * Append SQL clauses for field-based filters.
	 *
	 * @param array<int, string>               $where_parts Where clauses.
	 * @param array<int, mixed>                $params Prepared query params.
	 * @param array<int|string, mixed>         $filters Frontend filters.
	 * @param array<string, string>            $tables Table map.
	 */
	private function apply_filter_clauses( array &$where_parts, array &$params, array $filters, array $tables ): void {
		$taxonomies = Modal_Maps_Taxonomies::instance();
		foreach ( $filters as $filter_key => $raw_value ) {
			$field_id = absint( (int) $filter_key );
			if ( $field_id <= 0 ) {
				$taxonomy_key = '';
				if ( is_string( $filter_key ) && 0 === strpos( $filter_key, 'taxonomy:' ) ) {
					$taxonomy_key = $taxonomies->normalize_taxonomy_key( substr( $filter_key, 9 ) );
				}
				if ( '' === $taxonomy_key ) {
					continue;
				}

				$values = is_array( $raw_value ) ? $raw_value : array( $raw_value );
				$slugs  = array_values(
					array_filter(
						array_map(
							static function ( $value ): string {
								return sanitize_title( (string) $value );
							},
							$values
						),
						static function ( string $value ): bool {
							return '' !== $value;
						}
					)
				);
				if ( empty( $slugs ) ) {
					continue;
				}
				$slugs = array_slice( $slugs, 0, 50 );

				$in_placeholders = implode( ',', array_fill( 0, count( $slugs ), '%s' ) );
				$where_parts[] = "EXISTS (
					SELECT 1
					FROM {$tables['listing_term_relationships']} rel_filter
					INNER JOIN {$tables['taxonomy_terms']} t_filter ON t_filter.id = rel_filter.term_id
					WHERE rel_filter.listing_id = l.id
					AND t_filter.taxonomy = %s
					AND t_filter.slug IN ({$in_placeholders})
				)";
				$params[] = $taxonomy_key;
				$params   = array_merge( $params, $slugs );
				continue;
			}

			if ( is_array( $raw_value ) && isset( $raw_value['min'] ) && isset( $raw_value['max'] ) ) {
				$where_parts[] = "EXISTS (
					SELECT 1
					FROM {$tables['listing_values']} lv_filter
					WHERE lv_filter.listing_id = l.id
					AND lv_filter.field_id = %d
					AND CAST(lv_filter.value AS DECIMAL(20,6)) BETWEEN %f AND %f
				)";
				$params[] = $field_id;
				$params[] = (float) $raw_value['min'];
				$params[] = (float) $raw_value['max'];
				continue;
			}

			$values = is_array( $raw_value ) ? $raw_value : array( $raw_value );
			$values = array_values(
				array_filter(
					array_map(
						static function ( $value ): string {
							return sanitize_text_field( (string) $value );
						},
						$values
					),
					static function ( string $value ): bool {
						return '' !== $value;
					}
				)
			);

			if ( empty( $values ) ) {
				continue;
			}
			$values = array_slice( $values, 0, 50 );

			$in_placeholders = implode( ',', array_fill( 0, count( $values ), '%s' ) );
			$where_parts[]   = "EXISTS (
				SELECT 1
				FROM {$tables['listing_values']} lv_filter
				WHERE lv_filter.listing_id = l.id
				AND lv_filter.field_id = %d
				AND lv_filter.value IN ({$in_placeholders})
			)";
			$params[]        = $field_id;
			$params          = array_merge( $params, $values );
		}
	}

	/**
	 * Fetch all field values for listing ids in a single query.
	 *
	 * @param int[] $listing_ids Listing ids.
	 * @return array<int, array<int, array<string, mixed>>>
	 */
	private function get_field_values_for_listings( array $listing_ids ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		if ( empty( $listing_ids ) ) {
			return array();
		}

		$listing_ids = array_values( array_map( 'absint', $listing_ids ) );
		$placeholders = implode( ',', array_fill( 0, count( $listing_ids ), '%d' ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT lv.listing_id, f.field_key, f.label, lv.value, s.id AS section_id, s.name AS section_name
				FROM {$tables['listing_values']} lv
				INNER JOIN {$tables['fields']} f ON f.id = lv.field_id
				LEFT JOIN {$tables['sections']} s ON s.id = f.section_id
				WHERE lv.listing_id IN ({$placeholders})
				ORDER BY lv.listing_id ASC, (s.id IS NULL) ASC, s.sort_order ASC, s.id ASC, f.sort_order ASC, f.id ASC",
				...$listing_ids
			),
			ARRAY_A // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter
		);

		$mapped = array();
		foreach ( (array) $rows as $row ) {
			$listing_id = (int) modal_maps_array_get( $row, 'listing_id', 0 );
			if ( $listing_id <= 0 ) {
				continue;
			}

			$mapped[ $listing_id ][] = array(
				'key'          => sanitize_key( (string) modal_maps_array_get( $row, 'field_key', '' ) ),
				'label'        => sanitize_text_field( (string) modal_maps_array_get( $row, 'label', '' ) ),
				'value'        => (string) modal_maps_array_get( $row, 'value', '' ),
				'section_id'   => absint( (int) modal_maps_array_get( $row, 'section_id', 0 ) ),
				'section_name' => sanitize_text_field( (string) modal_maps_array_get( $row, 'section_name', '' ) ),
			);
		}

		return $mapped;
	}

	/**
	 * Build baseline popup HTML.
	 *
	 * @param string                            $title Listing title.
	 * @param array<int, array<string, mixed>>  $fields Field rows.
	 * @param array<string, mixed>              $context Listing content context.
	 * @return string
	 */
	private function build_popup_html( string $title, array $fields, array $context = array() ): string {
		$excerpt        = sanitize_textarea_field( (string) modal_maps_array_get( $context, 'excerpt', '' ) );
		$description    = sanitize_textarea_field( (string) modal_maps_array_get( $context, 'description', '' ) );
		$featured_image = esc_url_raw( (string) modal_maps_array_get( $context, 'featured_image', '' ) );
		$taxonomies     = (array) modal_maps_array_get( $context, 'taxonomies', array() );

		$grouped_fields = array();
		$group_order    = array();
		$max_fields     = (int) modal_maps_apply_filters_compat( 'modal_maps_popup_max_fields', 'mm_popup_max_fields', 0, $title, $fields );
		$field_count    = 0;

		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) modal_maps_array_get( $field, 'label', '' ) );
			$value = sanitize_text_field( (string) modal_maps_array_get( $field, 'value', '' ) );
			if ( '' === $label || '' === $value ) {
				continue;
			}
			if ( $max_fields > 0 && $field_count >= $max_fields ) {
				break;
			}

			$section_name = sanitize_text_field( (string) modal_maps_array_get( $field, 'section_name', '' ) );
			if ( '' === $section_name ) {
				$section_name = __( 'Details', 'modal-maps' );
			}
			$section_id  = absint( (int) modal_maps_array_get( $field, 'section_id', 0 ) );
			$section_key = $section_id > 0 ? 's_' . (string) $section_id : 'n_' . sanitize_title( $section_name );

			if ( ! isset( $grouped_fields[ $section_key ] ) ) {
				$grouped_fields[ $section_key ] = array(
					'title' => $section_name,
					'rows'  => array(),
				);
				$group_order[] = $section_key;
			}

			$grouped_fields[ $section_key ]['rows'][] = array(
				'label' => $label,
				'value' => $value,
			);
			++$field_count;
		}

		$taxonomy_chips = array();
		foreach ( array( 'category' => 'Categories', 'location' => 'Locations', 'tag' => 'Tags' ) as $taxonomy_key => $taxonomy_label ) {
			$values = (array) modal_maps_array_get( $taxonomies, $taxonomy_key, array() );
			$values = array_values(
				array_filter(
					array_map(
						static function ( $value ): string {
							return sanitize_text_field( (string) $value );
						},
						$values
					),
					static function ( string $value ): bool {
						return '' !== $value;
					}
				)
			);
			if ( empty( $values ) ) {
				continue;
			}
			foreach ( $values as $value ) {
				$taxonomy_chips[] = array(
					'label' => $taxonomy_label,
					'value' => $value,
				);
			}
		}

		$html  = '<div class="mm-popup">';
		$html .= '<div class="mm-popup-column mm-popup-column-primary">';
		$html .= '<div class="mm-popup-head">';
		$html .= '<h3 class="mm-popup-title">' . esc_html( $title ) . '</h3>';
		if ( '' !== $excerpt ) {
			$html .= '<p class="mm-popup-excerpt">' . esc_html( $excerpt ) . '</p>';
		}
		$html .= '</div>';
		if ( '' !== $featured_image ) {
			$html .= '<div class="mm-popup-media">';
			$html .= '<img class="mm-popup-main-image" src="' . esc_url( $featured_image ) . '" alt="' . esc_attr( $title ) . '" loading="lazy" />';
			$html .= '</div>';
		}
		$html .= '</div>';

		$html .= '<div class="mm-popup-column mm-popup-column-secondary">';
		if ( '' !== $description ) {
			$html .= '<div class="mm-popup-description">' . wp_kses_post( nl2br( esc_html( $description ) ) ) . '</div>';
		}

		if ( ! empty( $taxonomy_chips ) ) {
			$html .= '<div class="mm-popup-taxonomies">';
			foreach ( $taxonomy_chips as $chip ) {
				$html .= '<span class="mm-popup-chip"><span class="mm-popup-chip-label">' . esc_html( (string) modal_maps_array_get( $chip, 'label', '' ) ) . ':</span> ' . esc_html( (string) modal_maps_array_get( $chip, 'value', '' ) ) . '</span>';
			}
			$html .= '</div>';
		}

		foreach ( $group_order as $group_index => $group_key ) {
			if ( ! isset( $grouped_fields[ $group_key ] ) || ! is_array( $grouped_fields[ $group_key ] ) ) {
				continue;
			}
			$group = $grouped_fields[ $group_key ];
			$rows  = (array) modal_maps_array_get( $group, 'rows', array() );
			if ( empty( $rows ) ) {
				continue;
			}
			$is_open = 0 === $group_index ? ' open' : '';
			$html .= '<details class="mm-popup-toggle"' . $is_open . '>';
			$html .= '<summary class="mm-popup-toggle-summary"><span>' . esc_html( (string) modal_maps_array_get( $group, 'title', __( 'Details', 'modal-maps' ) ) ) . '</span><span class="mm-popup-toggle-count">' . esc_html( (string) count( $rows ) ) . '</span></summary>';
			$html .= '<ul class="mm-popup-fields">';
			foreach ( $rows as $row ) {
				$html .= '<li><span class="mm-popup-label">' . esc_html( (string) modal_maps_array_get( $row, 'label', '' ) ) . ':</span> <span class="mm-popup-value">' . esc_html( (string) modal_maps_array_get( $row, 'value', '' ) ) . '</span></li>';
			}
			$html .= '</ul>';
			$html .= '</details>';
		}

		$html .= '</div>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Canonicalize filter payload for cache key generation.
	 *
	 * @param array<int|string, mixed> $filters Raw filters.
	 * @return array<int|string, mixed>
	 */
	private function normalize_filters_for_cache( array $filters ): array {
		$normalized = array();
		ksort( $filters );

		foreach ( $filters as $key => $value ) {
			if ( is_array( $value ) ) {
				$cache_items = array_map(
					static function ( $item ) {
						if ( is_numeric( $item ) ) {
							return round( (float) $item, 4 );
						}

						return sanitize_text_field( (string) $item );
					},
					$value
				);
				sort( $cache_items );
				$normalized[ $key ] = $cache_items;
				continue;
			}

			$normalized[ $key ] = is_numeric( $value ) ? round( (float) $value, 4 ) : sanitize_text_field( (string) $value );
		}

		return $normalized;
	}

	/**
	 * Sanitize filtered popup template output before sending to frontend.
	 *
	 * @param string $popup_html Raw/filtered popup HTML.
	 * @return string
	 */
	private function sanitize_popup_html( string $popup_html ): string {
		$allowed_tags = array(
			'div'     => array( 'class' => true ),
			'h1'      => array( 'class' => true ),
			'h2'      => array( 'class' => true ),
			'h3'      => array( 'class' => true ),
			'h4'      => array( 'class' => true ),
			'h5'      => array( 'class' => true ),
			'h6'      => array( 'class' => true ),
			'p'       => array( 'class' => true ),
			'span'    => array( 'class' => true ),
			'strong'  => array( 'class' => true ),
			'em'      => array( 'class' => true ),
			'ul'      => array( 'class' => true ),
			'ol'      => array( 'class' => true ),
			'li'      => array( 'class' => true ),
			'details' => array( 'class' => true, 'open' => true ),
			'summary' => array( 'class' => true ),
			'a'       => array(
				'class'  => true,
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'img'     => array(
				'class'   => true,
				'src'     => true,
				'alt'     => true,
				'loading' => true,
			),
			'br'      => array(),
			'small'   => array( 'class' => true ),
		);

		return wp_kses( $popup_html, $allowed_tags );
	}
}
