<?php
/**
 * Shared helper functions for Modal Maps.
 *
 * @package ModalMaps
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound

if ( ! function_exists( 'modal_maps_array_get' ) ) {
	/**
	 * Read value from array safely.
	 *
	 * @param array  $array   Source array.
	 * @param string $key     Key to read.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	function modal_maps_array_get( array $array, string $key, $default = null ) {
		return array_key_exists( $key, $array ) ? $array[ $key ] : $default;
	}
}

if ( ! function_exists( 'modal_maps_decode_json' ) ) {
	/**
	 * Decode JSON into array with fallback.
	 *
	 * @param string|null $json JSON value.
	 * @param array       $fallback Fallback value.
	 * @return array
	 */
	function modal_maps_decode_json( ?string $json, array $fallback = array() ): array {
		if ( empty( $json ) ) {
			return $fallback;
		}

		$decoded = json_decode( $json, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			return $fallback;
		}

		return $decoded;
	}
}

if ( ! function_exists( 'modal_maps_sanitize_float' ) ) {
	/**
	 * Sanitize float-ish values.
	 *
	 * @param mixed $value Candidate value.
	 * @return float
	 */
	function modal_maps_sanitize_float( $value ): float {
		return (float) preg_replace( '/[^0-9\.\-]/', '', (string) $value );
	}
}

if ( ! function_exists( 'modal_maps_bool_to_int' ) ) {
	/**
	 * Convert bool-like values to DB tinyint.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	function modal_maps_bool_to_int( $value ): int {
		return empty( $value ) ? 0 : 1;
	}
}

if ( ! function_exists( 'modal_maps_apply_filters_compat' ) ) {
	/**
	 * Apply prefixed hook and optionally legacy hook for backward compatibility.
	 *
	 * @param string $prefixed_hook Prefixed hook name.
	 * @param string $legacy_hook Legacy hook name.
	 * @param mixed  ...$args Hook arguments.
	 * @return mixed
	 */
	function modal_maps_apply_filters_compat( string $prefixed_hook, string $legacy_hook, ...$args ) {
		if ( empty( $args ) ) {
			return null;
		}

		$filtered_value = apply_filters( $prefixed_hook, ...$args );

		if ( has_filter( $legacy_hook ) ) {
			$legacy_args    = $args;
			$legacy_args[0] = $filtered_value;
			$filtered_value = apply_filters( $legacy_hook, ...$legacy_args );
		}

		return $filtered_value;
	}
}

if ( ! function_exists( 'modal_maps_do_action_compat' ) ) {
	/**
	 * Trigger prefixed hook and legacy hook for backward compatibility.
	 *
	 * @param string $prefixed_hook Prefixed hook name.
	 * @param string $legacy_hook Legacy hook name.
	 * @param mixed  ...$args Hook arguments.
	 */
	function modal_maps_do_action_compat( string $prefixed_hook, string $legacy_hook, ...$args ): void {
		do_action( $prefixed_hook, ...$args );
		if ( has_action( $legacy_hook ) ) {
			do_action( $legacy_hook, ...$args );
		}
	}
}
