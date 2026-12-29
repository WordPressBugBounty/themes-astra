<?php
/**
 * Abilities Helper
 *
 * Common utility functions for Astra abilities.
 *
 * @package Astra
 * @subpackage Abilities
 * @since 4.12.6
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Astra_Abilities_Helper
 */
class Astra_Abilities_Helper {
	/**
	 * Sanitize responsive typography array.
	 *
	 * @param array $typo_value Responsive typography array.
	 * @return array Sanitized typography array.
	 */
	public static function sanitize_responsive_typo( $typo_value ) {
		$sanitized_value = array();

		$allowed_keys = array( 'desktop', 'tablet', 'mobile', 'desktop-unit', 'tablet-unit', 'mobile-unit' );

		foreach ( $allowed_keys as $key ) {
			if ( isset( $typo_value[ $key ] ) ) {
				$sanitized_value[ $key ] = sanitize_text_field( $typo_value[ $key ] );
			}
		}

		return $sanitized_value;
	}

	/**
	 * Update font extras (line_height, text_transform, letter_spacing).
	 *
	 * @param array  $args       Input arguments containing font extras.
	 * @param string $option_key The option key to update.
	 * @return void
	 */
	public static function update_font_extras( $args, $option_key ) {
		if ( ! isset( $args['line_height'] ) && ! isset( $args['text_transform'] ) && ! isset( $args['letter_spacing'] ) ) {
			return;
		}

		$font_extras = astra_get_option( $option_key, array() );

		if ( isset( $args['line_height'] ) ) {
			$font_extras['line-height'] = sanitize_text_field( $args['line_height'] );
		}

		if ( isset( $args['text_transform'] ) ) {
			$font_extras['text-transform'] = sanitize_text_field( $args['text_transform'] );
		}

		if ( isset( $args['letter_spacing'] ) ) {
			$font_extras['letter-spacing'] = sanitize_text_field( $args['letter_spacing'] );
		}

		astra_update_option( $option_key, $font_extras );
	}

	/**
	 * Builder components the site can place, keyed by component ID, with their display names.
	 *
	 * Read from Astra_Builder_Helper's item lists, which Astra Pro extends through the
	 * astra_header_desktop_items, astra_header_mobile_items and astra_footer_desktop_items filters with
	 * components such as divider-N, color-switcher and accessibility. Locked Pro previews
	 * ('pro' => true) are left out: they render nothing.
	 *
	 * The numbered components (menus, buttons, HTML, widgets, social icons) are added from the site's
	 * component counts, because the item lists only get them while the Customizer loads.
	 *
	 * @since 4.14.6
	 * @param string $builder  header or footer.
	 * @param array  $fallback Components to return when the item lists are not built yet (before init).
	 * @return array<string, string> Component ID => name.
	 */
	public static function get_builder_components( $builder, $fallback = array() ) {
		if ( ! class_exists( 'Astra_Builder_Helper' ) ) {
			return $fallback;
		}

		$lists      = 'footer' === $builder ? array( Astra_Builder_Helper::$footer_desktop_items ) : array( Astra_Builder_Helper::$header_desktop_items, Astra_Builder_Helper::$header_mobile_items );
		$components = array();

		foreach ( $lists as $items ) {
			if ( ! is_array( $items ) ) {
				continue;
			}

			foreach ( $items as $id => $item ) {
				if ( ! is_string( $id ) || isset( $components[ $id ] ) || ( is_array( $item ) && ! empty( $item['pro'] ) ) ) {
					continue;
				}

				$components[ $id ] = is_array( $item ) && isset( $item['name'] ) && is_string( $item['name'] ) && '' !== $item['name'] ? $item['name'] : $id;
			}
		}

		return empty( $components ) ? $fallback : array_merge( $components, self::get_numbered_components( $builder ) );
	}

	/**
	 * Numbered builder components the site has, from its component counts.
	 *
	 * Mirrors the loops in the Customizer's header-builder.php and footer-builder.php configurations.
	 *
	 * @since 4.14.6
	 * @param string $builder header or footer.
	 * @return array<string, string> Component ID => name.
	 */
	private static function get_numbered_components( $builder ) {
		if ( 'footer' === $builder ) {
			$types = array(
				'button'       => array( 'Button', Astra_Builder_Helper::$num_of_footer_button, 'section-fb-button-' ),
				'html'         => array( 'HTML', Astra_Builder_Helper::$num_of_footer_html, 'section-fb-html-' ),
				'widget'       => array( 'Widget', Astra_Builder_Helper::$num_of_footer_widgets, 'sidebar-widgets-footer-widget-' ),
				'social-icons' => array( 'Social Icons', Astra_Builder_Helper::$num_of_footer_social_icons, 'section-fb-social-icons-' ),
			);
		} else {
			$types = array(
				// The Customizer keeps offering a removed menu, so menus have no section to check.
				'menu'         => array( 'Menu', Astra_Builder_Helper::$num_of_header_menu, '' ),
				'button'       => array( 'Button', Astra_Builder_Helper::$num_of_header_button, 'section-hb-button-' ),
				'html'         => array( 'HTML', Astra_Builder_Helper::$num_of_header_html, 'section-hb-html-' ),
				'widget'       => array( 'Widget', Astra_Builder_Helper::$num_of_header_widgets, 'sidebar-widgets-header-widget-' ),
				'social-icons' => array( 'Social Icons', Astra_Builder_Helper::$num_of_header_social_icons, 'section-hb-social-icons-' ),
			);
		}

		$counts     = Astra_Builder_Helper::$component_count_array;
		$removed    = isset( $counts['removed-items'] ) && is_array( $counts['removed-items'] ) ? $counts['removed-items'] : array();
		$menu_names = array(
			'menu-1' => 'Primary Menu',
			'menu-2' => 'Secondary Menu',
		);
		$components = array();

		foreach ( $types as $type => $data ) {
			list( $name, $count, $section ) = $data;

			for ( $index = 1; $index <= $count; $index++ ) {
				if ( '' !== $section && in_array( $section . $index, $removed, true ) ) {
					continue;
				}

				$id                = $type . '-' . $index;
				$components[ $id ] = isset( $menu_names[ $id ] ) ? $menu_names[ $id ] : $name . ' ' . $index;
			}
		}

		return $components;
	}

	/**
	 * Turn an ID typed with underscores into the component ID it stands for, e.g. divider_1 to divider-1.
	 *
	 * An ID is only changed when the site has the hyphenated component and not the one as typed.
	 *
	 * @since 4.14.6
	 * @param string $builder      header or footer.
	 * @param string $component_id Component ID.
	 * @return string Component ID.
	 */
	public static function hyphenate_component_id( $builder, $component_id ) {
		$hyphenated = str_replace( '_', '-', $component_id );
		if ( $hyphenated === $component_id ) {
			return $component_id;
		}

		$components = self::get_builder_components( $builder );

		return isset( $components[ $hyphenated ] ) && ! isset( $components[ $component_id ] ) ? $hyphenated : $component_id;
	}
}
