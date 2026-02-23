<?php
/**
 * Database install and schema management.
 *
 * @package ModalMaps
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

defined( 'ABSPATH' ) || exit;

class Modal_Maps_DB {
	const DB_VERSION     = '1.2.1';
	const VERSION_OPTION = 'modal_maps_db_version';

	/**
	 * Run plugin activation tasks.
	 */
	public static function activate(): void {
		self::install_tables();
		update_option( self::VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Upgrade DB schema when plugin files are updated without reactivation.
	 */
	public static function maybe_upgrade(): void {
		$current_version = (string) get_option( self::VERSION_OPTION, '0.0.0' );
		if ( version_compare( $current_version, self::DB_VERSION, '>=' ) ) {
			return;
		}

		self::install_tables();
		update_option( self::VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Run deactivation tasks.
	 */
	public static function deactivate(): void {
		// Reserved for future cleanup actions.
	}

	/**
	 * Get table names keyed by logical model name.
	 *
	 * @return array<string, string>
	 */
	public static function table_names(): array {
		global $wpdb;
		$prefix = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $wpdb->prefix );
		if ( ! is_string( $prefix ) || '' === $prefix ) {
			$prefix = 'wp_';
		}

		return array(
			'listing_types'               => $prefix . 'mm_listing_types',
			'sections'                    => $prefix . 'mm_sections',
			'fields'                      => $prefix . 'mm_fields',
			'field_options'               => $prefix . 'mm_field_options',
			'listings'                    => $prefix . 'mm_listings',
			'listing_values'              => $prefix . 'mm_listing_values',
			'taxonomy_terms'              => $prefix . 'mm_taxonomy_terms',
			'listing_term_relationships'  => $prefix . 'mm_listing_term_relationships',
			'coordinates'                 => $prefix . 'mm_coordinates',
			'maps'                        => $prefix . 'mm_maps',
		);
	}

	/**
	 * Install all plugin tables.
	 */
	private static function install_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$tables          = self::table_names();

		$queries = array(
			"CREATE TABLE {$tables['listing_types']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(191) NOT NULL,
				slug VARCHAR(191) NOT NULL,
				icon VARCHAR(191) NULL,
				settings LONGTEXT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY slug (slug)
			) {$charset_collate};",
			"CREATE TABLE {$tables['sections']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				listing_type_id BIGINT UNSIGNED NOT NULL,
				name VARCHAR(191) NOT NULL,
				sort_order INT NOT NULL DEFAULT 0,
				PRIMARY KEY (id),
				KEY listing_type_id (listing_type_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['fields']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				listing_type_id BIGINT UNSIGNED NOT NULL,
				section_id BIGINT UNSIGNED NOT NULL,
				field_key VARCHAR(191) NOT NULL,
				label VARCHAR(191) NOT NULL,
				type VARCHAR(50) NOT NULL,
				is_filterable TINYINT(1) NOT NULL DEFAULT 0,
				is_searchable TINYINT(1) NOT NULL DEFAULT 0,
				sort_order INT NOT NULL DEFAULT 0,
				PRIMARY KEY (id),
				KEY listing_type_id (listing_type_id),
				KEY section_id (section_id),
				KEY field_key (field_key)
			) {$charset_collate};",
			"CREATE TABLE {$tables['field_options']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				field_id BIGINT UNSIGNED NOT NULL,
				label VARCHAR(191) NOT NULL,
				value VARCHAR(191) NOT NULL,
				sort_order INT NOT NULL DEFAULT 0,
				PRIMARY KEY (id),
				KEY field_id (field_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['listings']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				listing_type_id BIGINT UNSIGNED NOT NULL,
				title VARCHAR(191) NOT NULL,
				status VARCHAR(50) NOT NULL DEFAULT 'publish',
				excerpt TEXT NULL,
				description LONGTEXT NULL,
				featured_image VARCHAR(255) NULL,
				gallery LONGTEXT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY listing_type_id (listing_type_id),
				KEY status (status)
			) {$charset_collate};",
			"CREATE TABLE {$tables['listing_values']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				listing_id BIGINT UNSIGNED NOT NULL,
				field_id BIGINT UNSIGNED NOT NULL,
				value LONGTEXT NULL,
				PRIMARY KEY (id),
				KEY listing_id (listing_id),
				KEY field_id (field_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['taxonomy_terms']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				listing_type_id BIGINT UNSIGNED NOT NULL,
				taxonomy VARCHAR(32) NOT NULL,
				name VARCHAR(191) NOT NULL,
				slug VARCHAR(191) NOT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY listing_type_taxonomy_slug (listing_type_id, taxonomy, slug),
				KEY listing_type_id (listing_type_id),
				KEY taxonomy (taxonomy)
			) {$charset_collate};",
			"CREATE TABLE {$tables['listing_term_relationships']} (
				listing_id BIGINT UNSIGNED NOT NULL,
				term_id BIGINT UNSIGNED NOT NULL,
				PRIMARY KEY (listing_id, term_id),
				KEY term_id (term_id)
			) {$charset_collate};",
			"CREATE TABLE {$tables['coordinates']} (
				listing_id BIGINT UNSIGNED NOT NULL,
				latitude FLOAT(10,6) NOT NULL,
				longitude FLOAT(10,6) NOT NULL,
				address VARCHAR(255) NULL,
				PRIMARY KEY (listing_id),
				KEY lat_lng_idx (latitude, longitude)
			) {$charset_collate};",
			"CREATE TABLE {$tables['maps']} (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				name VARCHAR(191) NOT NULL,
				listing_types LONGTEXT NOT NULL,
				zoom INT NOT NULL DEFAULT 10,
				center_lat FLOAT(10,6) NULL,
				center_lng FLOAT(10,6) NULL,
				clustering TINYINT(1) NOT NULL DEFAULT 1,
				layout VARCHAR(50) NOT NULL DEFAULT 'full',
				settings LONGTEXT NULL,
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY (id)
			) {$charset_collate};",
		);

		foreach ( $queries as $query ) {
			dbDelta( $query );
		}

		self::ensure_foreign_keys( $tables );
	}

	/**
	 * Try adding foreign keys without failing activation if DB setup rejects them.
	 *
	 * @param array<string, string> $tables Table mapping.
	 */
	private static function ensure_foreign_keys( array $tables ): void {
		global $wpdb;

		$foreign_keys = array(
			array(
				'table'      => $tables['sections'],
				'constraint' => 'mm_fk_sections_listing_type',
				'definition' => "FOREIGN KEY (listing_type_id) REFERENCES {$tables['listing_types']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['fields'],
				'constraint' => 'mm_fk_fields_listing_type',
				'definition' => "FOREIGN KEY (listing_type_id) REFERENCES {$tables['listing_types']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['fields'],
				'constraint' => 'mm_fk_fields_section',
				'definition' => "FOREIGN KEY (section_id) REFERENCES {$tables['sections']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['field_options'],
				'constraint' => 'mm_fk_field_options_field',
				'definition' => "FOREIGN KEY (field_id) REFERENCES {$tables['fields']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['listings'],
				'constraint' => 'mm_fk_listings_listing_type',
				'definition' => "FOREIGN KEY (listing_type_id) REFERENCES {$tables['listing_types']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['listing_values'],
				'constraint' => 'mm_fk_listing_values_listing',
				'definition' => "FOREIGN KEY (listing_id) REFERENCES {$tables['listings']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['listing_values'],
				'constraint' => 'mm_fk_listing_values_field',
				'definition' => "FOREIGN KEY (field_id) REFERENCES {$tables['fields']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['taxonomy_terms'],
				'constraint' => 'mm_fk_taxonomy_terms_listing_type',
				'definition' => "FOREIGN KEY (listing_type_id) REFERENCES {$tables['listing_types']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['listing_term_relationships'],
				'constraint' => 'mm_fk_listing_term_relationships_listing',
				'definition' => "FOREIGN KEY (listing_id) REFERENCES {$tables['listings']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['listing_term_relationships'],
				'constraint' => 'mm_fk_listing_term_relationships_term',
				'definition' => "FOREIGN KEY (term_id) REFERENCES {$tables['taxonomy_terms']}(id) ON DELETE CASCADE",
			),
			array(
				'table'      => $tables['coordinates'],
				'constraint' => 'mm_fk_coordinates_listing',
				'definition' => "FOREIGN KEY (listing_id) REFERENCES {$tables['listings']}(id) ON DELETE CASCADE",
			),
		);

		foreach ( $foreign_keys as $foreign_key ) {
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT CONSTRAINT_NAME
					FROM information_schema.TABLE_CONSTRAINTS
					WHERE TABLE_SCHEMA = DATABASE()
					AND TABLE_NAME = %s
					AND CONSTRAINT_NAME = %s",
					$foreign_key['table'],
					$foreign_key['constraint']
				)
			);

			if ( $exists ) {
				continue;
			}

			$sql = "ALTER TABLE {$foreign_key['table']} ADD CONSTRAINT {$foreign_key['constraint']} {$foreign_key['definition']}";
			$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
	}
}
