<?php
/**
 * CSV/JSON import-export service.
 *
 * @package ModalMaps
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Import_Export {
	/**
	 * @var Modal_Maps_Import_Export|null
	 */
	private static $instance = null;

	public static function instance(): Modal_Maps_Import_Export {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Export listings to CSV string.
	 *
	 * @param int $listing_type_id Optional listing type id.
	 * @return string
	 */
	public function export_listings_csv( int $listing_type_id = 0 ): string {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		if ( $listing_type_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT l.id, l.listing_type_id, l.title, l.status, c.latitude, c.longitude, c.address
					FROM {$tables['listings']} l
					LEFT JOIN {$tables['coordinates']} c ON c.listing_id = l.id
					WHERE l.listing_type_id = %d
					ORDER BY l.id ASC",
					$listing_type_id
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				"SELECT l.id, l.listing_type_id, l.title, l.status, c.latitude, c.longitude, c.address
				FROM {$tables['listings']} l
				LEFT JOIN {$tables['coordinates']} c ON c.listing_id = l.id
				ORDER BY l.id ASC",
				ARRAY_A
			); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$rows = is_array( $rows ) ? $rows : array();

		$listing_ids = array_map(
			static function ( array $row ): int {
				return (int) modal_maps_array_get( $row, 'id', 0 );
			},
			$rows
		);
		$taxonomy_map = Modal_Maps_Taxonomies::instance()->get_terms_for_listings( $listing_ids );

		$stream = fopen( 'php://temp', 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $stream ) {
			return '';
		}

		fputcsv( $stream, array( 'id', 'listing_type_id', 'title', 'status', 'latitude', 'longitude', 'address', 'categories', 'locations', 'tags' ) );

		foreach ( $rows as $row ) {
			$listing_id = (int) modal_maps_array_get( $row, 'id', 0 );
			$taxonomies = (array) modal_maps_array_get( $taxonomy_map, $listing_id, Modal_Maps_Taxonomies::instance()->empty_buckets() );
			fputcsv(
				$stream,
				array(
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'id', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'listing_type_id', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'title', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'status', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'latitude', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'longitude', '' ) ),
					$this->sanitize_csv_cell( (string) modal_maps_array_get( $row, 'address', '' ) ),
					$this->sanitize_csv_cell( implode( '|', (array) modal_maps_array_get( $taxonomies, 'category', array() ) ) ),
					$this->sanitize_csv_cell( implode( '|', (array) modal_maps_array_get( $taxonomies, 'location', array() ) ) ),
					$this->sanitize_csv_cell( implode( '|', (array) modal_maps_array_get( $taxonomies, 'tag', array() ) ) ),
				)
			);
		}

		rewind( $stream );
		$csv = stream_get_contents( $stream );
		fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		return is_string( $csv ) ? $csv : '';
	}

	/**
	 * Export structure and maps as JSON.
	 *
	 * @return string
	 */
	public function export_structure_json(): string {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$payload = array(
			'listing_types'               => $wpdb->get_results( "SELECT * FROM {$tables['listing_types']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'sections'                    => $wpdb->get_results( "SELECT * FROM {$tables['sections']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'fields'                      => $wpdb->get_results( "SELECT * FROM {$tables['fields']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'field_options'               => $wpdb->get_results( "SELECT * FROM {$tables['field_options']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'taxonomy_terms'              => $wpdb->get_results( "SELECT * FROM {$tables['taxonomy_terms']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'listing_term_relationships'  => $wpdb->get_results( "SELECT * FROM {$tables['listing_term_relationships']} ORDER BY listing_id ASC, term_id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			'maps'                        => $wpdb->get_results( "SELECT * FROM {$tables['maps']} ORDER BY id ASC", ARRAY_A ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);

		return (string) wp_json_encode( $payload, JSON_PRETTY_PRINT );
	}

	/**
	 * Import listings from CSV file with mapping.
	 *
	 * @param string               $file_path CSV path.
	 * @param array<string, mixed> $mapping   CSV-to-field mapping.
	 * @param int                  $listing_type_id Listing type.
	 * @param array<string, mixed> $options Import options.
	 * @return array<string, int>
	 */
	public function import_csv( string $file_path, array $mapping, int $listing_type_id, array $options = array() ): array {
		$result = array(
			'imported' => 0,
			'skipped'  => 0,
			'failed'   => 0,
		);

		$inspection = $this->inspect_csv_file( $file_path );
		if ( empty( $inspection['headers'] ) ) {
			return $result;
		}

		$header_index = array();
		foreach ( (array) $inspection['headers'] as $i => $column_name ) {
			$header_index[ sanitize_key( strtolower( (string) $column_name ) ) ] = $i;
		}

		$offset = (int) modal_maps_array_get( $inspection, 'data_offset', 0 );
		$done   = false;

		while ( ! $done ) {
			$chunk = $this->process_csv_chunk( $file_path, $header_index, $mapping, $listing_type_id, $options, $offset, 250 );
			$offset = (int) modal_maps_array_get( $chunk, 'next_offset', $offset );
			$done   = (bool) modal_maps_array_get( $chunk, 'done', true );
			$result['imported'] += (int) modal_maps_array_get( $chunk, 'imported', 0 );
			$result['skipped']  += (int) modal_maps_array_get( $chunk, 'skipped', 0 );
			$result['failed']   += (int) modal_maps_array_get( $chunk, 'failed', 0 );
		}

		return $result;
	}

	/**
	 * Inspect CSV file and return metadata.
	 *
	 * @param string $file_path CSV path.
	 * @return array<string, mixed>
	 */
	public function inspect_csv_file( string $file_path ): array {
		$meta = array(
			'headers'     => array(),
			'total_rows'  => 0,
			'data_offset' => 0,
		);

		if ( ! file_exists( $file_path ) ) {
			return $meta;
		}

		$handle = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return $meta;
		}

		$headers = fgetcsv( $handle );
		if ( ! is_array( $headers ) ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return $meta;
		}

		$meta['headers'] = array_map(
			static function ( $header ): string {
				return trim( (string) $header );
			},
			$headers
		);

		$data_offset = ftell( $handle );
		$meta['data_offset'] = false === $data_offset ? 0 : (int) $data_offset;

		$total_rows = 0;
		while ( false !== ( $row = fgetcsv( $handle ) ) ) {
			if ( $this->row_has_any_value( $row ) ) {
				++$total_rows;
			}
		}

		$meta['total_rows'] = $total_rows;
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return $meta;
	}

	/**
	 * Process one CSV chunk from a byte offset.
	 *
	 * @param string               $file_path CSV path.
	 * @param array<string, int>   $header_index Header index mapping.
	 * @param array<string, mixed> $mapping CSV mapping payload.
	 * @param int                  $listing_type_id Listing type id.
	 * @param array<string, mixed> $options Import options.
	 * @param int                  $offset Current file pointer offset.
	 * @param int                  $chunk_size Max rows to process.
	 * @return array<string, mixed>
	 */
	public function process_csv_chunk(
		string $file_path,
		array $header_index,
		array $mapping,
		int $listing_type_id,
		array $options,
		int $offset,
		int $chunk_size = 200
	): array {
		$result = array(
			'processed'   => 0,
			'imported'    => 0,
			'skipped'     => 0,
			'failed'      => 0,
			'next_offset' => $offset,
			'done'        => false,
		);

		if ( ! file_exists( $file_path ) ) {
			return $result;
		}

		$handle = fopen( $file_path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $handle ) {
			return $result;
		}

		if ( 0 !== $offset ) {
			fseek( $handle, $offset );
		}

		$chunk_size = max( 1, min( 5000, $chunk_size ) );
		$dedupe_field_id = absint( (int) modal_maps_array_get( $options, 'dedupe_field_id', 0 ) );

		while ( $result['processed'] < $chunk_size ) {
			$row = fgetcsv( $handle );
			if ( false === $row ) {
				$result['done'] = true;
				break;
			}

			if ( ! $this->row_has_any_value( $row ) ) {
				continue;
			}

			++$result['processed'];

			$record = $this->build_row_record( $row, $header_index, $mapping );
			if ( empty( $record['title'] ) ) {
				++$result['skipped'];
				continue;
			}

			if ( $dedupe_field_id > 0 && $this->is_duplicate_by_field( $dedupe_field_id, (string) modal_maps_array_get( $record['values'], $dedupe_field_id, '' ) ) ) {
				++$result['skipped'];
				continue;
			}

			$coords = (array) modal_maps_array_get( $record, 'coordinates', array() );
			if ( empty( $coords['latitude'] ) || empty( $coords['longitude'] ) ) {
				$geocoded = modal_maps_apply_filters_compat( 'modal_maps_import_geocode_coordinates', 'mm_import_geocode_coordinates', array(), $record );
				if ( is_array( $geocoded ) ) {
					$coords = array_merge( $coords, $geocoded );
				}
			}

			$listing_id = Modal_Maps_Listings::instance()->create_listing(
				array(
					'listing_type_id' => $listing_type_id,
					'title'           => (string) $record['title'],
					'status'          => 'publish',
					'values'          => (array) modal_maps_array_get( $record, 'values', array() ),
					'taxonomies'      => (array) modal_maps_array_get( $record, 'taxonomies', array() ),
					'coordinates'     => array(
						'latitude'  => (float) modal_maps_array_get( $coords, 'latitude', 0 ),
						'longitude' => (float) modal_maps_array_get( $coords, 'longitude', 0 ),
						'address'   => (string) modal_maps_array_get( $coords, 'address', '' ),
					),
				)
			);

			if ( $listing_id > 0 ) {
				++$result['imported'];
			} else {
				++$result['failed'];
			}
		}

		$next_offset = ftell( $handle );
		$result['next_offset'] = false === $next_offset ? $offset : (int) $next_offset;
		if ( ! $result['done'] ) {
			$result['done'] = feof( $handle );
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return $result;
	}

	/**
	 * Build normalized record from CSV row.
	 *
	 * @param array<int, string>   $row Row values.
	 * @param array<string, int>   $header_index Header index.
	 * @param array<string, mixed> $mapping Mapping config.
	 * @return array<string, mixed>
	 */
	private function build_row_record( array $row, array $header_index, array $mapping ): array {
		$title_column = sanitize_key( (string) modal_maps_array_get( $mapping, 'title', 'title' ) );
		$lat_column   = sanitize_key( (string) modal_maps_array_get( $mapping, 'latitude', 'latitude' ) );
		$lng_column   = sanitize_key( (string) modal_maps_array_get( $mapping, 'longitude', 'longitude' ) );
		$address_col  = sanitize_key( (string) modal_maps_array_get( $mapping, 'address', 'address' ) );
		$taxonomies   = Modal_Maps_Taxonomies::instance();

		$record = array(
			'title'       => '',
			'values'      => array(),
			'taxonomies'  => $taxonomies->empty_buckets(),
			'coordinates' => array(
				'latitude'  => 0,
				'longitude' => 0,
				'address'   => '',
			),
		);

		if ( isset( $header_index[ $title_column ] ) ) {
			$record['title'] = sanitize_text_field( (string) $row[ $header_index[ $title_column ] ] );
		}

		if ( isset( $header_index[ $lat_column ] ) ) {
			$record['coordinates']['latitude'] = modal_maps_sanitize_float( $row[ $header_index[ $lat_column ] ] );
		}
		if ( isset( $header_index[ $lng_column ] ) ) {
			$record['coordinates']['longitude'] = modal_maps_sanitize_float( $row[ $header_index[ $lng_column ] ] );
		}
		if ( isset( $header_index[ $address_col ] ) ) {
			$record['coordinates']['address'] = sanitize_text_field( (string) $row[ $header_index[ $address_col ] ] );
		}

		$field_mapping = (array) modal_maps_array_get( $mapping, 'fields', array() );
		foreach ( $field_mapping as $field_id => $column_name ) {
			$field_id    = absint( (int) $field_id );
			$column_name = sanitize_key( (string) $column_name );
			if ( $field_id <= 0 || ! isset( $header_index[ $column_name ] ) ) {
				continue;
			}

			$record['values'][ $field_id ] = sanitize_text_field( (string) $row[ $header_index[ $column_name ] ] );
		}

		$taxonomy_mapping = (array) modal_maps_array_get( $mapping, 'taxonomies', array() );
		foreach ( $taxonomy_mapping as $taxonomy_key => $column_name ) {
			$taxonomy_key = $taxonomies->normalize_taxonomy_key( (string) $taxonomy_key );
			$column_name  = sanitize_key( (string) $column_name );
			if ( '' === $taxonomy_key || '' === $column_name || ! isset( $header_index[ $column_name ] ) ) {
				continue;
			}

			$record['taxonomies'][ $taxonomy_key ] = $this->extract_taxonomy_terms_from_cell( (string) $row[ $header_index[ $column_name ] ] );
		}

		return $record;
	}

	/**
	 * Parse taxonomy names from one CSV cell.
	 *
	 * @param string $raw_value Raw cell value.
	 * @return array<int, string>
	 */
	private function extract_taxonomy_terms_from_cell( string $raw_value ): array {
		$raw_value = trim( $raw_value );
		if ( '' === $raw_value ) {
			return array();
		}

		$parts = preg_split( '/\s*(?:\||;|\r\n|\r|\n)\s*/', $raw_value );
		if ( ! is_array( $parts ) || empty( $parts ) ) {
			$parts = array( $raw_value );
		}

		if ( 1 === count( $parts ) && false !== strpos( $raw_value, ',' ) ) {
			$comma_parts = preg_split( '/\s*,\s*/', $raw_value );
			if ( is_array( $comma_parts ) && ! empty( $comma_parts ) ) {
				$parts = $comma_parts;
			}
		}

		$terms = array();
		foreach ( $parts as $part ) {
			$name = sanitize_text_field( trim( (string) $part ) );
			if ( '' === $name ) {
				continue;
			}

			$collapsed = preg_replace( '/\s+/', ' ', $name );
			if ( is_string( $collapsed ) && '' !== $collapsed ) {
				$terms[] = $collapsed;
			}
		}

		return array_values( array_unique( $terms ) );
	}

	/**
	 * Check duplicate rows by unique field value.
	 *
	 * @param int    $field_id Field id.
	 * @param string $value Field value.
	 * @return bool
	 */
	private function is_duplicate_by_field( int $field_id, string $value ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		if ( '' === trim( $value ) ) {
			return false;
		}

		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['listing_values']} WHERE field_id = %d AND value = %s LIMIT 1",
				$field_id,
				$value
			)
		);
	}

	/**
	 * Check whether a CSV row contains at least one non-empty value.
	 *
	 * @param array<int, string> $row CSV row.
	 * @return bool
	 */
	private function row_has_any_value( array $row ): bool {
		foreach ( $row as $cell ) {
			if ( '' !== trim( (string) $cell ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Prevent CSV spreadsheet formula injection on exported cells.
	 *
	 * @param string $value Raw cell value.
	 * @return string
	 */
	private function sanitize_csv_cell( string $value ): string {
		$value = str_replace( array( "\r", "\n" ), ' ', $value );
		if ( '' === $value ) {
			return '';
		}

		$first_char = substr( $value, 0, 1 );
		if ( in_array( $first_char, array( '=', '+', '-', '@', "\t" ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}
}
