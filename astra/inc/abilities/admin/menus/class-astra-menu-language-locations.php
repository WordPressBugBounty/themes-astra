<?php
/**
 * Menu Language Locations
 *
 * Polylang keeps one menu per location and language. The menu abilities list and assign
 * those through the location names Polylang uses on the Menus screen: `<location>___<language>`.
 *
 * @package Astra
 * @subpackage Abilities
 * @since 4.14.6
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Astra_Menu_Language_Locations
 *
 * @since 4.14.6
 */
class Astra_Menu_Language_Locations {
	/**
	 * Separator between the location and the language code, as Polylang writes it.
	 *
	 * @since 4.14.6
	 */
	public const SEPARATOR = '___';

	/**
	 * Whether Polylang is active and its options are loaded.
	 *
	 * @since 4.14.6
	 * @return bool
	 */
	public static function is_active() {
		if ( ! function_exists( 'PLL' ) || ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_default_language' ) ) {
			return false;
		}

		$polylang = PLL();

		return is_object( $polylang ) && isset( $polylang->options ) && pll_default_language();
	}

	/**
	 * Languages other than the default one. The default language uses the plain location.
	 *
	 * @since 4.14.6
	 * @return array Language name per language code.
	 */
	public static function get_languages() {
		if ( ! self::is_active() ) {
			return array();
		}

		$slugs = pll_languages_list();
		$names = pll_languages_list( array( 'fields' => 'name' ) );

		if ( ! is_array( $slugs ) || ! is_array( $names ) || count( $slugs ) !== count( $names ) ) {
			return array();
		}

		$languages = array_combine( $slugs, $names );
		unset( $languages[ pll_default_language() ] );

		return $languages;
	}

	/**
	 * Split a language location into its location and language.
	 *
	 * @since 4.14.6
	 * @param mixed $location Location name, e.g. primary___fr.
	 * @return array{location: string, language: string}|null Array with 'location' and 'language', or null when it is not the location of another language.
	 */
	public static function split( $location ) {
		if ( ! is_string( $location ) || false === strpos( $location, self::SEPARATOR ) ) {
			return null;
		}

		$parts     = explode( self::SEPARATOR, $location, 2 );
		$languages = self::get_languages();

		if ( '' === $parts[0] || ! isset( $languages[ $parts[1] ] ) ) {
			return null;
		}

		return array(
			'location' => $parts[0],
			'language' => $parts[1],
		);
	}

	/**
	 * The location a language location belongs to. Other locations are returned as given.
	 *
	 * @since 4.14.6
	 * @param string $location Location name.
	 * @return string
	 */
	public static function get_base_location( $location ) {
		$parts = self::split( $location );

		return $parts ? $parts['location'] : $location;
	}

	/**
	 * Menu assigned to a location in a language.
	 *
	 * @since 4.14.6
	 * @param string $location Location name, without the language.
	 * @param string $language Language code.
	 * @return int Menu ID, or 0.
	 */
	public static function get_menu_id( $location, $language ) {
		$menus = self::get_stored_menus();
		$theme = (string) get_option( 'stylesheet' );

		return isset( $menus[ $theme ][ $location ][ $language ] ) ? absint( $menus[ $theme ][ $location ][ $language ] ) : 0;
	}

	/**
	 * Save menus for locations in a language. A menu ID of 0 clears the location.
	 *
	 * @since 4.14.6
	 * @param array $assignments List of arrays with 'location', 'language' and 'menu_id'.
	 * @return true|WP_Error
	 */
	public static function assign( $assignments ) {
		if ( ! $assignments || ! self::is_active() ) {
			return true;
		}

		$menus = self::get_stored_menus();
		$theme = (string) get_option( 'stylesheet' );

		foreach ( $assignments as $assignment ) {
			$menus[ $theme ][ $assignment['location'] ][ $assignment['language'] ] = absint( $assignment['menu_id'] );
		}

		$polylang = PLL();

		// Polylang 3.7 and later keep the options in an object and save it when the request ends.
		if ( is_object( $polylang->options ) && method_exists( $polylang->options, 'set' ) ) {
			$errors = $polylang->options->set( 'nav_menus', $menus );

			if ( is_wp_error( $errors ) && $errors->has_errors() ) {
				return $errors;
			}

			// Save now, so a long-running session does not hold the change until it ends.
			if ( method_exists( $polylang->options, 'save_all' ) ) {
				$polylang->options->save_all();
			}

			return true;
		}

		if ( is_array( $polylang->options ) ) {
			$polylang->options['nav_menus'] = $menus;
			update_option( 'polylang', $polylang->options );
		}

		return true;
	}

	/**
	 * Default language code, for keeping Polylang's copy of the default language menus in step.
	 *
	 * @since 4.14.6
	 * @return string Empty when Polylang is not active.
	 */
	public static function get_default_language() {
		return self::is_active() ? (string) pll_default_language() : '';
	}

	/**
	 * Menus Polylang has stored, per theme, location and language.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	private static function get_stored_menus() {
		if ( ! self::is_active() ) {
			return array();
		}

		$options = PLL()->options;

		if ( ! is_array( $options ) && ! $options instanceof ArrayAccess ) {
			return array();
		}

		$menus = isset( $options['nav_menus'] ) ? $options['nav_menus'] : array();

		return is_array( $menus ) ? $menus : array();
	}
}
