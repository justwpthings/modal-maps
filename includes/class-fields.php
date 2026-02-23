<?php
/**
 * Listing type, section, field and field option services.
 *
 * @package ModalMaps
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Fields {
	/**
	 * @var Modal_Maps_Fields|null
	 */
	private static $instance = null;

	public static function instance(): Modal_Maps_Fields {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Fetch listing type by id.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return array<string, mixed>|null
	 */
	public function get_listing_type( int $listing_type_id ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['listing_types']} WHERE id = %d LIMIT 1",
				$listing_type_id
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Create listing type.
	 *
	 * @param array<string, mixed> $data Listing type payload.
	 * @return int
	 */
	public function create_listing_type( array $data ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$wpdb->insert(
			$tables['listing_types'],
			array(
				'name'     => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'slug'     => sanitize_title( (string) modal_maps_array_get( $data, 'slug', '' ) ),
				'icon'     => sanitize_text_field( (string) modal_maps_array_get( $data, 'icon', '' ) ),
				'settings' => wp_json_encode( (array) modal_maps_array_get( $data, 'settings', array() ) ),
			),
			array( '%s', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update listing type.
	 *
	 * @param int                  $listing_type_id Listing type id.
	 * @param array<string, mixed> $data Payload.
	 * @return bool
	 */
	public function update_listing_type( int $listing_type_id, array $data ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$result = $wpdb->update(
			$tables['listing_types'],
			array(
				'name'     => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'slug'     => sanitize_title( (string) modal_maps_array_get( $data, 'slug', '' ) ),
				'icon'     => sanitize_text_field( (string) modal_maps_array_get( $data, 'icon', '' ) ),
				'settings' => wp_json_encode( (array) modal_maps_array_get( $data, 'settings', array() ) ),
			),
			array( 'id' => $listing_type_id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete listing type.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return bool
	 */
	public function delete_listing_type( int $listing_type_id ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$result = $wpdb->delete( $tables['listing_types'], array( 'id' => $listing_type_id ), array( '%d' ) );

		return false !== $result;
	}

	/**
	 * Fetch all listing types.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_listing_types(): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$rows = $wpdb->get_results( "SELECT * FROM {$tables['listing_types']} ORDER BY name ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Create section under listing type.
	 *
	 * @param int                  $listing_type_id Listing type id.
	 * @param array<string, mixed> $data Section payload.
	 * @return int
	 */
	public function create_section( int $listing_type_id, array $data ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$wpdb->insert(
			$tables['sections'],
			array(
				'listing_type_id' => $listing_type_id,
				'name'            => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'sort_order'      => (int) modal_maps_array_get( $data, 'sort_order', 0 ),
			),
			array( '%d', '%s', '%d' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get sections by listing type.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_sections( int $listing_type_id = 0 ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		if ( $listing_type_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$tables['sections']} WHERE listing_type_id = %d ORDER BY sort_order ASC, id ASC",
					$listing_type_id
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results( "SELECT * FROM {$tables['sections']} ORDER BY listing_type_id ASC, sort_order ASC, id ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get one section by id.
	 *
	 * @param int $section_id Section id.
	 * @return array<string, mixed>|null
	 */
	public function get_section( int $section_id ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$row    = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['sections']} WHERE id = %d LIMIT 1",
				$section_id
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Update section.
	 *
	 * @param int                  $section_id Section id.
	 * @param array<string, mixed> $data Section payload.
	 * @return bool
	 */
	public function update_section( int $section_id, array $data ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$result = $wpdb->update(
			$tables['sections'],
			array(
				'name'       => sanitize_text_field( (string) modal_maps_array_get( $data, 'name', '' ) ),
				'sort_order' => (int) modal_maps_array_get( $data, 'sort_order', 0 ),
			),
			array( 'id' => $section_id ),
			array( '%s', '%d' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete section.
	 *
	 * @param int $section_id Section id.
	 * @return bool
	 */
	public function delete_section( int $section_id ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$result = $wpdb->delete( $tables['sections'], array( 'id' => $section_id ), array( '%d' ) );

		return false !== $result;
	}

	/**
	 * Create a field.
	 *
	 * @param array<string, mixed> $data Field payload.
	 * @return int
	 */
	public function create_field( array $data ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$listing_type_id = (int) modal_maps_array_get( $data, 'listing_type_id', 0 );
		$field_key_raw   = (string) modal_maps_array_get( $data, 'field_key', '' );
		if ( '' === $field_key_raw ) {
			$field_key_raw = (string) modal_maps_array_get( $data, 'label', '' );
		}
		$field_key = $this->ensure_unique_field_key( $listing_type_id, sanitize_key( $field_key_raw ) );

		$wpdb->insert(
			$tables['fields'],
			array(
				'listing_type_id' => $listing_type_id,
				'section_id'      => (int) modal_maps_array_get( $data, 'section_id', 0 ),
				'field_key'       => $field_key,
				'label'           => sanitize_text_field( (string) modal_maps_array_get( $data, 'label', '' ) ),
				'type'            => sanitize_key( (string) modal_maps_array_get( $data, 'type', 'text' ) ),
				'is_filterable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_filterable', 0 ) ),
				'is_searchable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_searchable', 0 ) ),
				'sort_order'      => (int) modal_maps_array_get( $data, 'sort_order', 0 ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%d' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Get field by id.
	 *
	 * @param int $field_id Field id.
	 * @return array<string, mixed>|null
	 */
	public function get_field( int $field_id ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$field  = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tables['fields']} WHERE id = %d LIMIT 1",
				$field_id
			),
			ARRAY_A
		);

		if ( ! is_array( $field ) ) {
			return null;
		}

		$field['options'] = $this->get_field_options( $field_id );
		return $field;
	}

	/**
	 * Update field.
	 *
	 * @param int                  $field_id Field id.
	 * @param array<string, mixed> $data Field payload.
	 * @return bool
	 */
	public function update_field( int $field_id, array $data ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$existing = $this->get_field( $field_id );
		if ( ! is_array( $existing ) ) {
			return false;
		}

		$listing_type_id = (int) modal_maps_array_get( $data, 'listing_type_id', (int) $existing['listing_type_id'] );
		$field_key_raw   = (string) modal_maps_array_get( $data, 'field_key', (string) $existing['field_key'] );
		if ( '' === $field_key_raw ) {
			$field_key_raw = (string) modal_maps_array_get( $data, 'label', (string) $existing['label'] );
		}
		$field_key = $this->ensure_unique_field_key( $listing_type_id, sanitize_key( $field_key_raw ), $field_id );

		$result = $wpdb->update(
			$tables['fields'],
			array(
				'listing_type_id' => $listing_type_id,
				'section_id'      => (int) modal_maps_array_get( $data, 'section_id', (int) $existing['section_id'] ),
				'field_key'       => $field_key,
				'label'           => sanitize_text_field( (string) modal_maps_array_get( $data, 'label', (string) $existing['label'] ) ),
				'type'            => sanitize_key( (string) modal_maps_array_get( $data, 'type', (string) $existing['type'] ) ),
				'is_filterable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_filterable', (int) $existing['is_filterable'] ) ),
				'is_searchable'   => modal_maps_bool_to_int( modal_maps_array_get( $data, 'is_searchable', (int) $existing['is_searchable'] ) ),
				'sort_order'      => (int) modal_maps_array_get( $data, 'sort_order', (int) $existing['sort_order'] ),
			),
			array( 'id' => $field_id ),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%d' ),
			array( '%d' )
		);

		if ( array_key_exists( 'options', $data ) && is_array( $data['options'] ) ) {
			$this->replace_field_options( $field_id, $data['options'] );
		}

		return false !== $result;
	}

	/**
	 * Delete field.
	 *
	 * @param int $field_id Field id.
	 * @return bool
	 */
	public function delete_field( int $field_id ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$result = $wpdb->delete( $tables['fields'], array( 'id' => $field_id ), array( '%d' ) );

		return false !== $result;
	}

	/**
	 * Save options for select/radio fields.
	 *
	 * @param int                                  $field_id Field id.
	 * @param array<int, array<string, string>>    $options Field options.
	 */
	public function replace_field_options( int $field_id, array $options ): void {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$wpdb->delete( $tables['field_options'], array( 'field_id' => $field_id ), array( '%d' ) );

		foreach ( $options as $index => $option ) {
			$wpdb->insert(
				$tables['field_options'],
				array(
					'field_id'    => $field_id,
					'label'       => sanitize_text_field( (string) modal_maps_array_get( $option, 'label', '' ) ),
					'value'       => sanitize_text_field( (string) modal_maps_array_get( $option, 'value', '' ) ),
					'sort_order'  => (int) modal_maps_array_get( $option, 'sort_order', $index ),
				),
				array( '%d', '%s', '%s', '%d' )
			);
		}
	}

	/**
	 * Get options for one field.
	 *
	 * @param int $field_id Field id.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_field_options( int $field_id ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['field_options']} WHERE field_id = %d ORDER BY sort_order ASC, id ASC",
				$field_id
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get fields for a listing type.
	 *
	 * @param int  $listing_type_id Listing type id.
	 * @param bool $only_filterable Whether to limit to filterable fields.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_fields_for_listing_type( int $listing_type_id, bool $only_filterable = false ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		if ( $only_filterable ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.*, s.name AS section_name
					FROM {$tables['fields']} f
					LEFT JOIN {$tables['sections']} s ON s.id = f.section_id
					WHERE f.listing_type_id = %d AND f.is_filterable = 1
					ORDER BY f.sort_order ASC, f.id ASC",
					$listing_type_id
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.*, s.name AS section_name
					FROM {$tables['fields']} f
					LEFT JOIN {$tables['sections']} s ON s.id = f.section_id
					WHERE f.listing_type_id = %d
					ORDER BY f.sort_order ASC, f.id ASC",
					$listing_type_id
				),
				ARRAY_A
			);
		}
		if ( ! is_array( $rows ) ) {
			return array();
		}

		foreach ( $rows as &$row ) {
			$row['options'] = $this->get_field_options( (int) $row['id'] );
		}
		unset( $row );

		return $rows;
	}

	/**
	 * Get filterable fields and options for multiple listing types.
	 *
	 * @param int[] $listing_type_ids Listing types to inspect.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_filter_schema_for_listing_types( array $listing_type_ids ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$listing_type_ids = array_values(
			array_filter(
				array_map( 'absint', $listing_type_ids ),
				static function ( int $id ): bool {
					return $id > 0;
				}
			)
		);

		if ( empty( $listing_type_ids ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $listing_type_ids ), '%d' ) );
		$fields       = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['fields']}
				WHERE listing_type_id IN ({$placeholders}) AND is_filterable = 1
				ORDER BY sort_order ASC, id ASC",
				...$listing_type_ids
			),
			ARRAY_A
		);
		if ( ! is_array( $fields ) || empty( $fields ) ) {
			return array();
		}

		$field_ids = array_map(
			static function ( array $field ): int {
				return (int) $field['id'];
			},
			$fields
		);

		$opt_placeholders = implode( ',', array_fill( 0, count( $field_ids ), '%d' ) );
		$options          = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tables['field_options']}
				WHERE field_id IN ({$opt_placeholders})
				ORDER BY sort_order ASC, id ASC",
				...$field_ids
			),
			ARRAY_A
		);

		$by_field = array();
		foreach ( (array) $options as $option ) {
			$by_field[ (int) $option['field_id'] ][] = array(
				'label' => (string) $option['label'],
				'value' => (string) $option['value'],
			);
		}

		foreach ( $fields as &$field ) {
			$field['options'] = modal_maps_array_get( $by_field, (int) $field['id'], array() );
		}
		unset( $field );

		return $fields;
	}

	/**
	 * Get full listing type schema for admin form builders.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return array<string, mixed>
	 */
	public function get_listing_type_schema( int $listing_type_id ): array {
		return array(
			'listing_type' => $this->get_listing_type( $listing_type_id ),
			'sections'     => $this->get_sections( $listing_type_id ),
			'fields'       => $this->get_fields_for_listing_type( $listing_type_id ),
		);
	}

	/**
	 * Ensure field key uniqueness inside a listing type.
	 *
	 * @param int    $listing_type_id Listing type id.
	 * @param string $candidate Requested key.
	 * @param int    $exclude_field_id Ignore this field id for update.
	 * @return string
	 */
	private function ensure_unique_field_key( int $listing_type_id, string $candidate, int $exclude_field_id = 0 ): string {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$base_key = '' === $candidate ? 'field' : $candidate;
		$key      = $base_key;
		$i   = 1;

		while ( true ) {
			if ( $exclude_field_id > 0 ) {
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$tables['fields']} WHERE listing_type_id = %d AND field_key = %s AND id != %d LIMIT 1",
						$listing_type_id,
						$key,
						$exclude_field_id
					)
				);
			} else {
				$exists = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$tables['fields']} WHERE listing_type_id = %d AND field_key = %s LIMIT 1",
						$listing_type_id,
						$key
					)
				);
			}

			if ( ! $exists ) {
				return $key;
			}

			$key = $base_key . '_' . $i;
			++$i;
		}
	}
}
