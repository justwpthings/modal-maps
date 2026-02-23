<?php
/**
 * Internal listing taxonomy terms + relationships.
 *
 * @package ModalMaps
 */
// phpcs:set WordPress.WP.I18n text_domain modal-maps
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_Taxonomies {
	/**
	 * @var Modal_Maps_Taxonomies|null
	 */
	private static $instance = null;

	/**
	 * Allowed internal taxonomy keys.
	 *
	 * @var array<int, string>
	 */
	private static $allowed_taxonomies = array( 'category', 'location', 'tag' );

	public static function instance(): Modal_Maps_Taxonomies {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Get taxonomy config used by admin UI.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function get_taxonomy_config(): array {
		return array(
			array(
				'key'   => 'category',
				'label' => __( 'Categories', 'modal-maps' ),
			),
			array(
				'key'   => 'location',
				'label' => __( 'Locations', 'modal-maps' ),
			),
			array(
				'key'   => 'tag',
				'label' => __( 'Tags', 'modal-maps' ),
			),
		);
	}

	/**
	 * Build empty taxonomy bucket structure.
	 *
	 * @return array<string, array<int, string>>
	 */
	public function empty_buckets(): array {
		$buckets = array();
		foreach ( self::$allowed_taxonomies as $taxonomy ) {
			$buckets[ $taxonomy ] = array();
		}

		return $buckets;
	}

	/**
	 * Normalize a taxonomy key.
	 *
	 * @param string $taxonomy Raw key.
	 * @return string
	 */
	public function normalize_taxonomy_key( string $taxonomy ): string {
		$normalized = sanitize_key( $taxonomy );
		return in_array( $normalized, self::$allowed_taxonomies, true ) ? $normalized : '';
	}

	/**
	 * Get taxonomy terms for a listing type.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public function get_terms_grouped( int $listing_type_id ): array {
		$grouped = array(
			'category' => array(),
			'location' => array(),
			'tag'      => array(),
		);

		foreach ( array_keys( $grouped ) as $taxonomy_key ) {
			$grouped[ $taxonomy_key ] = $this->get_terms_by_taxonomy( $listing_type_id, $taxonomy_key );
		}

		return $grouped;
	}

	/**
	 * Get term rows for one listing type.
	 *
	 * @param int $listing_type_id Listing type id.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_terms( int $listing_type_id ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, listing_type_id, taxonomy, name, slug
				FROM {$tables['taxonomy_terms']}
				WHERE listing_type_id = %d
				ORDER BY taxonomy ASC, name ASC",
				$listing_type_id
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Get terms for one listing type + taxonomy with listing usage counts.
	 *
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_terms_by_taxonomy( int $listing_type_id, string $taxonomy ): array {
		global $wpdb;
		$tables   = Modal_Maps_DB::table_names();
		$taxonomy = $this->normalize_taxonomy_key( $taxonomy );
		if ( $listing_type_id <= 0 || '' === $taxonomy ) {
			return array();
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.id, t.listing_type_id, t.taxonomy, t.name, t.slug, COUNT(rel.listing_id) AS listing_count
				FROM {$tables['taxonomy_terms']} t
				LEFT JOIN {$tables['listing_term_relationships']} rel ON rel.term_id = t.id
				WHERE t.listing_type_id = %d AND t.taxonomy = %s
				GROUP BY t.id, t.listing_type_id, t.taxonomy, t.name, t.slug
				ORDER BY t.name ASC, t.id ASC",
				$listing_type_id,
				$taxonomy
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Fetch one term row (including listing usage count).
	 *
	 * @param int    $term_id Term id.
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @return array<string, mixed>|null
	 */
	public function get_term( int $term_id, int $listing_type_id = 0, string $taxonomy = '' ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		if ( $term_id <= 0 ) {
			return null;
		}

		$normalized_taxonomy = $this->normalize_taxonomy_key( $taxonomy );

		if ( $listing_type_id > 0 && '' !== $normalized_taxonomy ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT t.id, t.listing_type_id, t.taxonomy, t.name, t.slug, COUNT(rel.listing_id) AS listing_count
					FROM {$tables['taxonomy_terms']} t
					LEFT JOIN {$tables['listing_term_relationships']} rel ON rel.term_id = t.id
					WHERE t.id = %d AND t.listing_type_id = %d AND t.taxonomy = %s
					GROUP BY t.id, t.listing_type_id, t.taxonomy, t.name, t.slug
					LIMIT 1",
					$term_id,
					$listing_type_id,
					$normalized_taxonomy
				),
				ARRAY_A
			);
		} elseif ( $listing_type_id > 0 ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT t.id, t.listing_type_id, t.taxonomy, t.name, t.slug, COUNT(rel.listing_id) AS listing_count
					FROM {$tables['taxonomy_terms']} t
					LEFT JOIN {$tables['listing_term_relationships']} rel ON rel.term_id = t.id
					WHERE t.id = %d AND t.listing_type_id = %d
					GROUP BY t.id, t.listing_type_id, t.taxonomy, t.name, t.slug
					LIMIT 1",
					$term_id,
					$listing_type_id
				),
				ARRAY_A
			);
		} elseif ( '' !== $normalized_taxonomy ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT t.id, t.listing_type_id, t.taxonomy, t.name, t.slug, COUNT(rel.listing_id) AS listing_count
					FROM {$tables['taxonomy_terms']} t
					LEFT JOIN {$tables['listing_term_relationships']} rel ON rel.term_id = t.id
					WHERE t.id = %d AND t.taxonomy = %s
					GROUP BY t.id, t.listing_type_id, t.taxonomy, t.name, t.slug
					LIMIT 1",
					$term_id,
					$normalized_taxonomy
				),
				ARRAY_A
			);
		} else {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT t.id, t.listing_type_id, t.taxonomy, t.name, t.slug, COUNT(rel.listing_id) AS listing_count
					FROM {$tables['taxonomy_terms']} t
					LEFT JOIN {$tables['listing_term_relationships']} rel ON rel.term_id = t.id
					WHERE t.id = %d
					GROUP BY t.id, t.listing_type_id, t.taxonomy, t.name, t.slug
					LIMIT 1",
					$term_id
				),
				ARRAY_A
			);
		}

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Create/update a term inside one listing type taxonomy.
	 *
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @param string $name Term name.
	 * @param int    $term_id Existing term id for update.
	 * @return array<string, mixed>|null
	 */
	public function save_term( int $listing_type_id, string $taxonomy, string $name, int $term_id = 0 ): ?array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$taxonomy = $this->normalize_taxonomy_key( $taxonomy );
		$name     = sanitize_text_field( trim( $name ) );
		if ( $listing_type_id <= 0 || '' === $taxonomy || '' === $name ) {
			return null;
		}

		$slug = sanitize_title( $name );
		if ( '' === $slug ) {
			$slug = 'term-' . substr( md5( $name ), 0, 8 );
		}
		$slug = $this->ensure_unique_slug( $listing_type_id, $taxonomy, $slug, $term_id );

		if ( $term_id > 0 ) {
			$existing = $this->get_term( $term_id, $listing_type_id, $taxonomy );
			if ( ! is_array( $existing ) ) {
				return null;
			}

			$wpdb->update(
				$tables['taxonomy_terms'],
				array(
					'name' => $name,
					'slug' => $slug,
				),
				array(
					'id'              => $term_id,
					'listing_type_id' => $listing_type_id,
					'taxonomy'        => $taxonomy,
				),
				array( '%s', '%s' ),
				array( '%d', '%d', '%s' )
			);

			return $this->get_term( $term_id, $listing_type_id, $taxonomy );
		}

		$inserted = $wpdb->insert(
			$tables['taxonomy_terms'],
			array(
				'listing_type_id' => $listing_type_id,
				'taxonomy'        => $taxonomy,
				'name'            => $name,
				'slug'            => $slug,
			),
			array( '%d', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			return null;
		}

		return $this->get_term( (int) $wpdb->insert_id, $listing_type_id, $taxonomy );
	}

	/**
	 * Delete a term scoped to listing type + taxonomy.
	 *
	 * @param int    $term_id Term id.
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @return bool
	 */
	public function delete_term( int $term_id, int $listing_type_id = 0, string $taxonomy = '' ): bool {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		if ( $term_id <= 0 ) {
			return false;
		}

		$where   = array( 'id' => $term_id );
		$formats = array( '%d' );
		if ( $listing_type_id > 0 ) {
			$where['listing_type_id'] = $listing_type_id;
			$formats[]                = '%d';
		}

		$normalized_taxonomy = $this->normalize_taxonomy_key( $taxonomy );
		if ( '' !== $normalized_taxonomy ) {
			$where['taxonomy'] = $normalized_taxonomy;
			$formats[]         = '%s';
		}

		$deleted = $wpdb->delete( $tables['taxonomy_terms'], $where, $formats );
		return false !== $deleted && $deleted > 0;
	}

	/**
	 * Bulk delete terms scoped to listing type + taxonomy.
	 *
	 * @param array<int, int> $term_ids Term ids.
	 * @param int             $listing_type_id Listing type id.
	 * @param string          $taxonomy Taxonomy key.
	 * @return array<string, int>
	 */
	public function delete_terms( array $term_ids, int $listing_type_id = 0, string $taxonomy = '' ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$term_ids = array_values(
			array_filter(
				array_unique( array_map( 'absint', $term_ids ) ),
				static function ( int $term_id ): bool {
					return $term_id > 0;
				}
			)
		);

		$result = array(
			'requested' => count( $term_ids ),
			'matched'   => 0,
			'deleted'   => 0,
			'failed'    => 0,
			'skipped'   => 0,
		);

		if ( empty( $term_ids ) ) {
			return $result;
		}

		$placeholders = implode( ',', array_fill( 0, count( $term_ids ), '%d' ) );
		$normalized_taxonomy = $this->normalize_taxonomy_key( $taxonomy );

		if ( $listing_type_id > 0 && '' !== $normalized_taxonomy ) {
			$query_args = array_merge( $term_ids, array( $listing_type_id, $normalized_taxonomy ) );
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE id IN ({$placeholders}) AND listing_type_id = %d AND taxonomy = %s",
						...$query_args
					)
				)
			);
		} elseif ( $listing_type_id > 0 ) {
			$query_args = array_merge( $term_ids, array( $listing_type_id ) );
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE id IN ({$placeholders}) AND listing_type_id = %d",
						...$query_args
					)
				)
			);
		} elseif ( '' !== $normalized_taxonomy ) {
			$query_args = array_merge( $term_ids, array( $normalized_taxonomy ) );
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE id IN ({$placeholders}) AND taxonomy = %s",
						...$query_args
					)
				)
			);
		} else {
			$matched_ids = array_map(
				'absint',
				(array) $wpdb->get_col(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE id IN ({$placeholders})",
						...$term_ids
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

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$tables['listing_term_relationships']} WHERE term_id IN ({$matched_placeholders})",
				...$matched_ids
			)
		);

		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$tables['taxonomy_terms']} WHERE id IN ({$matched_placeholders})",
				...$matched_ids
			)
		);
		$deleted    = false === $deleted ? 0 : (int) $deleted;

		$result['deleted'] = max( 0, $deleted );
		$result['failed']  = max( 0, $result['matched'] - $result['deleted'] );

		return $result;
	}

	/**
	 * Replace listing term relationships using taxonomy name arrays.
	 *
	 * @param int                  $listing_id Listing id.
	 * @param int                  $listing_type_id Listing type id.
	 * @param array<string, mixed> $taxonomies Taxonomies payload.
	 */
	public function set_listing_terms( int $listing_id, int $listing_type_id, array $taxonomies ): void {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();
		if ( $listing_id <= 0 || $listing_type_id <= 0 ) {
			return;
		}

		$wpdb->delete( $tables['listing_term_relationships'], array( 'listing_id' => $listing_id ), array( '%d' ) );

		foreach ( self::$allowed_taxonomies as $taxonomy ) {
			$term_names = $this->sanitize_term_names( (array) modal_maps_array_get( $taxonomies, $taxonomy, array() ) );
			foreach ( $term_names as $term_name ) {
				$term_id = $this->find_or_create_term( $listing_type_id, $taxonomy, $term_name );
				if ( $term_id <= 0 ) {
					continue;
				}

				$wpdb->insert(
					$tables['listing_term_relationships'],
					array(
						'listing_id' => $listing_id,
						'term_id'    => $term_id,
					),
					array( '%d', '%d' )
				);
			}
		}
	}

	/**
	 * Get taxonomy names for one listing.
	 *
	 * @param int $listing_id Listing id.
	 * @return array<string, array<int, string>>
	 */
	public function get_terms_for_listing( int $listing_id ): array {
		$mapped = $this->get_terms_for_listings( array( $listing_id ) );
		return isset( $mapped[ $listing_id ] ) && is_array( $mapped[ $listing_id ] )
			? $mapped[ $listing_id ]
			: $this->empty_buckets();
	}

	/**
	 * Get taxonomy names for many listings.
	 *
	 * @param array<int, int> $listing_ids Listing ids.
	 * @return array<int, array<string, array<int, string>>>
	 */
	public function get_terms_for_listings( array $listing_ids ): array {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$listing_ids = array_values(
			array_filter(
				array_map( 'absint', $listing_ids ),
				static function ( int $listing_id ): bool {
					return $listing_id > 0;
				}
			)
		);

		if ( empty( $listing_ids ) ) {
			return array();
		}

		$mapped = array();
		foreach ( $listing_ids as $listing_id ) {
			$mapped[ $listing_id ] = $this->empty_buckets();
		}

		$placeholders = implode( ',', array_fill( 0, count( $listing_ids ), '%d' ) );
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT rel.listing_id, t.taxonomy, t.name
				FROM {$tables['listing_term_relationships']} rel
				INNER JOIN {$tables['taxonomy_terms']} t ON t.id = rel.term_id
				WHERE rel.listing_id IN ({$placeholders})
				ORDER BY rel.listing_id ASC, t.taxonomy ASC, t.name ASC",
				...$listing_ids
			),
			ARRAY_A
		);

		foreach ( (array) $rows as $row ) {
			$listing_id = (int) modal_maps_array_get( $row, 'listing_id', 0 );
			$taxonomy   = (string) modal_maps_array_get( $row, 'taxonomy', '' );
			$name       = sanitize_text_field( (string) modal_maps_array_get( $row, 'name', '' ) );

			if ( $listing_id <= 0 || '' === $name || ! isset( $mapped[ $listing_id ][ $taxonomy ] ) ) {
				continue;
			}

			$mapped[ $listing_id ][ $taxonomy ][] = $name;
		}

		return $mapped;
	}

	/**
	 * Ensure term exists and return id.
	 *
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @param string $name Term name.
	 * @return int
	 */
	private function find_or_create_term( int $listing_type_id, string $taxonomy, string $name ): int {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$slug = sanitize_title( $name );
		if ( '' === $slug ) {
			$slug = 'term-' . substr( md5( $name ), 0, 8 );
		}

		$existing_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['taxonomy_terms']}
				WHERE listing_type_id = %d AND taxonomy = %s AND slug = %s
				LIMIT 1",
				$listing_type_id,
				$taxonomy,
				$slug
			)
		);
		if ( $existing_id > 0 ) {
			return $existing_id;
		}

		$inserted = $wpdb->insert(
			$tables['taxonomy_terms'],
			array(
				'listing_type_id' => $listing_type_id,
				'taxonomy'        => $taxonomy,
				'name'            => $name,
				'slug'            => $slug,
			),
			array( '%d', '%s', '%s', '%s' )
		);
		if ( false !== $inserted ) {
			return (int) $wpdb->insert_id;
		}

		// Handle race condition where another request inserted the term first.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tables['taxonomy_terms']}
				WHERE listing_type_id = %d AND taxonomy = %s AND slug = %s
				LIMIT 1",
				$listing_type_id,
				$taxonomy,
				$slug
			)
		);
	}

	/**
	 * Sanitize and deduplicate term names.
	 *
	 * @param array<int, mixed> $term_names Raw term names.
	 * @return array<int, string>
	 */
	private function sanitize_term_names( array $term_names ): array {
		$sanitized = array();

		foreach ( $term_names as $term_name ) {
			$name = sanitize_text_field( trim( (string) $term_name ) );
			if ( '' === $name ) {
				continue;
			}
			$sanitized[] = preg_replace( '/\s+/', ' ', $name );
		}

		$sanitized = array_values( array_filter( $sanitized ) );
		return array_values( array_unique( $sanitized ) );
	}

	/**
	 * Build unique term slug within listing type + taxonomy scope.
	 *
	 * @param int    $listing_type_id Listing type id.
	 * @param string $taxonomy Taxonomy key.
	 * @param string $base_slug Base slug.
	 * @param int    $exclude_term_id Excluded term id.
	 * @return string
	 */
	private function ensure_unique_slug( int $listing_type_id, string $taxonomy, string $base_slug, int $exclude_term_id = 0 ): string {
		global $wpdb;
		$tables = Modal_Maps_DB::table_names();

		$candidate = $base_slug;
		$attempt   = 2;
		while ( $attempt < 1000 ) {
			if ( $exclude_term_id > 0 ) {
				$conflict = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE listing_type_id = %d AND taxonomy = %s AND slug = %s AND id <> %d LIMIT 1",
						$listing_type_id,
						$taxonomy,
						$candidate,
						$exclude_term_id
					)
				);
			} else {
				$conflict = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT id FROM {$tables['taxonomy_terms']} WHERE listing_type_id = %d AND taxonomy = %s AND slug = %s LIMIT 1",
						$listing_type_id,
						$taxonomy,
						$candidate
					)
				);
			}

			if ( $conflict <= 0 ) {
				return $candidate;
			}

			$candidate = $base_slug . '-' . $attempt;
			++$attempt;
		}

		return $base_slug . '-' . substr( wp_generate_password( 8, false, false ), 0, 4 );
	}
}
