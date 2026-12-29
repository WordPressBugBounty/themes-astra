<?php
/**
 * Builder Content Helper
 *
 * Shared read/write logic for the content of Header and Footer Builder
 * components (HTML, buttons, social icons, menus, copyright, account and
 * mobile trigger). Used by the get/update header and footer builder
 * content abilities.
 *
 * @package Astra
 * @subpackage Abilities
 * @since 4.14.6
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Both menu helpers need it, and tests load them one at a time.
require_once ASTRA_THEME_DIR . 'inc/abilities/admin/menus/class-astra-menu-language-locations.php'; // PHPCS:ignore WPThemeReview.CoreFunctionality.FileInclude.FileIncludeFound

/**
 * Class Astra_Builder_Content_Helper
 *
 * @since 4.14.6
 */
class Astra_Builder_Content_Helper {
	/**
	 * Mobile trigger icons the header accepts.
	 *
	 * @since 4.14.6
	 * @var array
	 */
	public static $trigger_icons = array( 'menu', 'menu2', 'menu3' );

	/**
	 * Account login styles the header accepts.
	 *
	 * @since 4.14.6
	 * @var array
	 */
	public static $login_styles = array( 'icon', 'avatar', 'text' );

	/**
	 * Account logout styles the header accepts.
	 *
	 * @since 4.14.6
	 * @var array
	 */
	public static $logout_styles = array( 'none', 'icon', 'text' );

	/**
	 * List the components whose content can be read or edited.
	 *
	 * Counts come from Astra_Builder_Helper so the list matches the site:
	 * the free theme and Astra Pro register a different number of each item.
	 *
	 * @since 4.14.6
	 * @param string $builder 'header' or 'footer'.
	 * @return array Component ID => label.
	 */
	public static function get_components( $builder ) {
		$components = array();

		if ( 'footer' === $builder ) {
			$components['copyright'] = __( 'Copyright', 'astra' );
			$components['menu']      = __( 'Footer Menu', 'astra' );
		}

		$counts = self::get_counts( $builder );

		foreach ( $counts as $type => $count ) {
			for ( $index = 1; $index <= $count; $index++ ) {
				$components[ $type . '-' . $index ] = self::get_type_label( $type ) . ' ' . $index;
			}
		}

		if ( 'header' === $builder ) {
			$components['mobile-menu']    = __( 'Off-Canvas Menu', 'astra' );
			$components['account']        = __( 'Account', 'astra' );
			$components['mobile-trigger'] = __( 'Toggle Button', 'astra' );
		}

		return $components;
	}

	/**
	 * Check that the Header Footer Builder is in use.
	 *
	 * @since 4.14.6
	 * @return true|WP_Error
	 */
	public static function check_builder_active() {
		if ( ! class_exists( 'Astra_Builder_Helper' ) || ! Astra_Builder_Helper::$is_header_footer_builder_active ) {
			return new WP_Error( 'astra_builder_inactive', __( 'The Header Footer Builder is not active on this site.', 'astra' ) );
		}

		return true;
	}

	/**
	 * Read the content of one component.
	 *
	 * @since 4.14.6
	 * @param string $builder   'header' or 'footer'.
	 * @param string $component Component ID, e.g. 'html-1'.
	 * @return array|WP_Error
	 */
	public static function get_content( $builder, $component ) {
		$parsed = self::parse_component( $builder, $component );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		list( $type, $index ) = $parsed;

		switch ( $type ) {
			case 'copyright':
				return array( 'html' => (string) self::get_saved_option( 'footer-copyright-editor' ) );

			case 'html':
				return array( 'html' => (string) self::get_saved_option( $builder . '-html-' . $index ) );

			case 'button':
				return array(
					'text' => (string) self::get_saved_option( $builder . '-button' . $index . '-text' ),
					'link' => self::normalize_link( self::get_saved_option( $builder . '-button' . $index . '-link-option' ) ),
				);

			case 'social-icons':
				$social = self::get_saved_option( $builder . '-social-icons-' . $index );
				$items  = array();

				if ( is_array( $social ) && isset( $social['items'] ) && is_array( $social['items'] ) ) {
					foreach ( $social['items'] as $item ) {
						if ( ! is_array( $item ) || empty( $item['id'] ) ) {
							continue;
						}
						$items[] = array(
							'id'      => (string) $item['id'],
							'label'   => isset( $item['label'] ) ? (string) $item['label'] : '',
							'url'     => isset( $item['url'] ) ? (string) $item['url'] : '',
							'enabled' => ! empty( $item['enabled'] ),
						);
					}
				}

				return array( 'social_items' => $items );

			case 'menu':
			case 'mobile-menu':
				$location  = self::get_menu_location( $builder, $type, $index );
				$locations = get_nav_menu_locations();
				$menu_id   = isset( $locations[ $location ] ) ? absint( $locations[ $location ] ) : 0;
				$menu      = $menu_id ? wp_get_nav_menu_object( $menu_id ) : false;

				return array(
					'menu_location' => $location,
					'menu_id'       => $menu ? $menu->term_id : 0,
					'menu_name'     => $menu ? $menu->name : '',
				);

			case 'account':
				return array(
					'logged_in_text'  => (string) self::get_saved_option( 'header-account-logged-in-text' ),
					'logged_out_text' => (string) self::get_saved_option( 'header-account-logged-out-text' ),
					'login_style'     => (string) self::get_saved_option( 'header-account-login-style' ),
					'logout_style'    => (string) self::get_saved_option( 'header-account-logout-style' ),
					'login_link'      => self::normalize_link( self::get_saved_option( 'header-account-login-link' ) ),
					'logout_link'     => self::normalize_link( self::get_saved_option( 'header-account-logout-link' ) ),
				);

			case 'mobile-trigger':
				return array(
					'text' => (string) self::get_saved_option( 'mobile-header-menu-label' ),
					'icon' => (string) self::get_saved_option( 'header-trigger-icon' ),
				);
		}

		return new WP_Error( 'astra_unknown_component', __( 'Unknown component.', 'astra' ) );
	}

	/**
	 * Update the content of one component.
	 *
	 * Only the fields that belong to the component are read from $args; the
	 * rest are ignored. If any URL in $args is unsafe, or a style or icon is
	 * not an allowed value, nothing is saved.
	 *
	 * @since 4.14.6
	 * @param string $builder   'header' or 'footer'.
	 * @param string $component Component ID, e.g. 'button-1'.
	 * @param array  $args      Ability input.
	 * @return array{updated: array<string>}|WP_Error Saved field names, or an error.
	 */
	public static function update_content( $builder, $component, $args ) {
		$parsed = self::parse_component( $builder, $component );

		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		list( $type, $index ) = $parsed;

		$invalid_urls = self::find_invalid_urls( $args );

		if ( ! empty( $invalid_urls ) ) {
			return new WP_Error(
				'astra_invalid_url',
				sprintf(
					/* translators: %s: comma-separated list of refused URLs */
					__( 'These URLs are not allowed and nothing was saved: %s. Use an http, https, mailto or tel link, or an empty string to clear the link.', 'astra' ),
					implode( ', ', $invalid_urls )
				)
			);
		}

		$invalid_choice = self::find_invalid_choice( $type, $args );

		if ( is_wp_error( $invalid_choice ) ) {
			return $invalid_choice;
		}

		self::load_sanitizers();

		$updated = array();

		switch ( $type ) {
			case 'copyright':
				if ( isset( $args['html'] ) && is_string( $args['html'] ) ) {
					astra_update_option( 'footer-copyright-editor', Astra_Customizer_Sanitizes::sanitize_html( $args['html'] ) );
					$updated[] = 'html';
				}
				break;

			case 'html':
				if ( isset( $args['html'] ) && is_string( $args['html'] ) ) {
					astra_update_option( $builder . '-html-' . $index, Astra_Customizer_Sanitizes::sanitize_html_widget( $args['html'] ) );
					$updated[] = 'html';
				}
				break;

			case 'button':
				if ( isset( $args['text'] ) && is_string( $args['text'] ) ) {
					astra_update_option( $builder . '-button' . $index . '-text', sanitize_text_field( $args['text'] ) );
					$updated[] = 'text';
				}
				if ( isset( $args['link'] ) && is_array( $args['link'] ) && self::has_link_keys( $args['link'] ) ) {
					$option = $builder . '-button' . $index . '-link-option';
					astra_update_option( $option, self::merge_link( self::get_saved_option( $option ), $args['link'] ) );
					$updated[] = 'link';
				}
				break;

			case 'social-icons':
				if ( ! empty( $args['social_items'] ) && is_array( $args['social_items'] ) ) {
					$result = self::update_social_items( $builder . '-social-icons-' . $index, $args['social_items'] );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					$updated[] = 'social_items';
				}
				break;

			case 'menu':
			case 'mobile-menu':
				if ( isset( $args['menu_id'] ) && is_numeric( $args['menu_id'] ) ) {
					if ( (int) $args['menu_id'] < 0 ) {
						return new WP_Error( 'astra_invalid_menu', __( 'Menu ID must be 0 or higher. Use 0 to clear the menu.', 'astra' ) );
					}
					$result = self::assign_menus( array( self::get_menu_location( $builder, $type, $index ) => absint( $args['menu_id'] ) ) );
					if ( is_wp_error( $result ) ) {
						return $result;
					}
					$updated[] = 'menu_id';
				}
				break;

			case 'account':
				foreach ( array( 'logged_in_text', 'logged_out_text' ) as $field ) {
					if ( isset( $args[ $field ] ) && is_string( $args[ $field ] ) ) {
						astra_update_option( 'header-account-' . str_replace( '_', '-', $field ), sanitize_text_field( $args[ $field ] ) );
						$updated[] = $field;
					}
				}
				if ( isset( $args['login_style'] ) && in_array( $args['login_style'], self::$login_styles, true ) ) {
					astra_update_option( 'header-account-login-style', $args['login_style'] );
					$updated[] = 'login_style';
				}
				if ( isset( $args['logout_style'] ) && in_array( $args['logout_style'], self::$logout_styles, true ) ) {
					astra_update_option( 'header-account-logout-style', $args['logout_style'] );
					$updated[] = 'logout_style';
				}
				foreach ( array( 'login_link', 'logout_link' ) as $field ) {
					if ( isset( $args[ $field ] ) && is_array( $args[ $field ] ) && self::has_link_keys( $args[ $field ] ) ) {
						$option = 'header-account-' . str_replace( '_', '-', $field );
						astra_update_option( $option, self::merge_link( self::get_saved_option( $option ), $args[ $field ] ) );
						$updated[] = $field;
					}
				}
				break;

			case 'mobile-trigger':
				if ( isset( $args['text'] ) && is_string( $args['text'] ) ) {
					astra_update_option( 'mobile-header-menu-label', sanitize_text_field( $args['text'] ) );
					$updated[] = 'text';
				}
				if ( isset( $args['icon'] ) && in_array( $args['icon'], self::$trigger_icons, true ) ) {
					astra_update_option( 'header-trigger-icon', $args['icon'] );
					$updated[] = 'icon';
				}
				break;
		}

		if ( empty( $updated ) ) {
			return new WP_Error(
				'astra_no_content_fields',
				sprintf(
					/* translators: 1: component ID, 2: comma-separated list of accepted fields */
					__( 'No valid content fields were given for %1$s. Accepted fields: %2$s.', 'astra' ),
					$component,
					implode( ', ', self::get_fields_for_type( $type ) )
				)
			);
		}

		return array( 'updated' => $updated );
	}

	/**
	 * Fields each component type accepts.
	 *
	 * @since 4.14.6
	 * @param string $type Component type.
	 * @return array
	 */
	public static function get_fields_for_type( $type ) {
		$fields = array(
			'copyright'      => array( 'html' ),
			'html'           => array( 'html' ),
			'button'         => array( 'text', 'link' ),
			'social-icons'   => array( 'social_items' ),
			'menu'           => array( 'menu_id' ),
			'mobile-menu'    => array( 'menu_id' ),
			'account'        => array( 'logged_in_text', 'logged_out_text', 'login_style', 'logout_style', 'login_link', 'logout_link' ),
			'mobile-trigger' => array( 'text', 'icon' ),
		);

		return isset( $fields[ $type ] ) ? $fields[ $type ] : array();
	}

	/**
	 * Split a component ID into its type and index, and check it exists on this site.
	 *
	 * @since 4.14.6
	 * @param string $builder   'header' or 'footer'.
	 * @param mixed  $component Component ID.
	 * @return array|WP_Error Array( type, index ) or an error.
	 */
	public static function parse_component( $builder, $component ) {
		$active = self::check_builder_active();

		if ( is_wp_error( $active ) ) {
			return $active;
		}

		$component  = is_string( $component ) ? strtolower( trim( $component ) ) : '';
		$components = self::get_components( $builder );

		if ( ! isset( $components[ $component ] ) ) {
			$message = sprintf(
				/* translators: 1: component ID, 2: builder name, 3: comma-separated list of component IDs */
				__( 'Component "%1$s" is not available in the %2$s builder on this site. Available components: %3$s.', 'astra' ),
				$component,
				$builder,
				implode( ', ', array_keys( $components ) )
			);

			if ( 'footer' === $builder && 0 === strpos( $component, 'button-' ) && ! defined( 'ASTRA_EXT_VER' ) ) {
				$message .= ' ' . __( 'Footer buttons need Astra Pro.', 'astra' );
			}

			return new WP_Error( 'astra_unknown_component', $message );
		}

		if ( preg_match( '/^(html|button|social-icons|menu)-(\d+)$/', $component, $matches ) ) {
			return array( $matches[1], (int) $matches[2] );
		}

		return array( $component, 0 );
	}

	/**
	 * Number of each numbered component the builder has on this site.
	 *
	 * @since 4.14.6
	 * @param string $builder 'header' or 'footer'.
	 * @return array Type => count.
	 */
	private static function get_counts( $builder ) {
		if ( 'footer' === $builder ) {
			return array(
				'html'         => Astra_Builder_Helper::$num_of_footer_html,
				'button'       => Astra_Builder_Helper::$num_of_footer_button,
				'social-icons' => Astra_Builder_Helper::$num_of_footer_social_icons,
			);
		}

		return array(
			'html'         => Astra_Builder_Helper::$num_of_header_html,
			'button'       => Astra_Builder_Helper::$num_of_header_button,
			'social-icons' => Astra_Builder_Helper::$num_of_header_social_icons,
			'menu'         => Astra_Builder_Helper::$num_of_header_menu,
		);
	}

	/**
	 * Human label for a numbered component type.
	 *
	 * @since 4.14.6
	 * @param string $type Component type.
	 * @return string
	 */
	private static function get_type_label( $type ) {
		$labels = array(
			'html'         => __( 'HTML', 'astra' ),
			'button'       => __( 'Button', 'astra' ),
			'social-icons' => __( 'Social Icons', 'astra' ),
			'menu'         => __( 'Menu', 'astra' ),
		);

		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * Nav menu location a menu component renders.
	 *
	 * Mirrors Astra_Header_Menu_Component::menu_markup() and the footer menu component.
	 *
	 * @since 4.14.6
	 * @param string $builder 'header' or 'footer'.
	 * @param string $type    'menu' or 'mobile-menu'.
	 * @param int    $index   Menu index.
	 * @return string
	 */
	private static function get_menu_location( $builder, $type, $index ) {
		if ( 'footer' === $builder ) {
			return 'footer_menu';
		}

		if ( 'mobile-menu' === $type ) {
			return 'mobile_menu';
		}

		if ( 1 === $index ) {
			return 'primary';
		}

		if ( 2 === $index ) {
			return 'secondary_menu';
		}

		return 'menu_' . $index;
	}

	/**
	 * Check that a menu location is registered.
	 *
	 * @since 4.14.6
	 * @param string $location Menu location.
	 * @return true|WP_Error
	 */
	public static function check_menu_location( $location ) {
		$registered = get_registered_nav_menus();

		if ( isset( $registered[ $location ] ) ) {
			return true;
		}

		// With Polylang, every other language has its own location, named <location>___<language>.
		$language_location = Astra_Menu_Language_Locations::split( $location );

		if ( $language_location && isset( $registered[ $language_location['location'] ] ) ) {
			return true;
		}

		return new WP_Error(
			'astra_menu_location_missing',
			sprintf(
				/* translators: %s: menu location slug */
				__( 'Menu location "%s" is not registered. Place the menu component in the builder first.', 'astra' ),
				$location
			)
		);
	}

	/**
	 * Assign nav menus to locations. A menu ID of 0 clears the location. Nothing is saved if any entry is invalid.
	 *
	 * @since 4.14.6
	 * @param array $menus Menu location => nav menu term ID, or 0.
	 * @return true|WP_Error
	 */
	public static function assign_menus( $menus ) {
		$locations        = get_nav_menu_locations();
		$default_language = Astra_Menu_Language_Locations::get_default_language();
		$language_menus   = array();

		foreach ( $menus as $location => $menu_id ) {
			$valid = self::check_menu_location( $location );

			if ( is_wp_error( $valid ) ) {
				return $valid;
			}

			$menu_id = absint( $menu_id );

			if ( $menu_id && ! wp_get_nav_menu_object( $menu_id ) ) {
				return new WP_Error(
					'astra_menu_missing',
					sprintf(
						/* translators: %d: menu ID */
						__( 'Menu with ID %d does not exist.', 'astra' ),
						$menu_id
					)
				);
			}

			$language_location = Astra_Menu_Language_Locations::split( $location );

			// Polylang stores the menus of other languages itself. They do not belong in the theme mod.
			if ( $language_location ) {
				$language_location['menu_id'] = $menu_id;
				$language_menus[]             = $language_location;
				continue;
			}

			$locations[ $location ] = $menu_id;

			// Polylang shows its own copy of the default language menu once it has one, so keep that copy in step.
			if ( '' !== $default_language ) {
				$language_menus[] = array(
					'location' => $location,
					'language' => $default_language,
					'menu_id'  => $menu_id,
				);
			}
		}

		$saved = Astra_Menu_Language_Locations::assign( $language_menus );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		// On the Menus screen Polylang adds the other languages to this list. Only real locations are saved.
		foreach ( array_keys( $locations ) as $location ) {
			if ( Astra_Menu_Language_Locations::split( $location ) ) {
				unset( $locations[ $location ] );
			}
		}

		set_theme_mod( 'nav_menu_locations', $locations );

		// The Menus screen fires this after saving locations. Astra Pro clears its mega menu template cache on it.
		foreach ( array_unique( array_filter( array_map( 'absint', $menus ) ) ) as $menu_id ) {
			do_action( 'wp_update_nav_menu', $menu_id, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		}

		return true;
	}

	/**
	 * Update URL, label and enabled state of existing social icon items.
	 *
	 * Items are matched by ID. Items not named in the input keep their values.
	 * New networks are not added here: they need an icon, colors and order that
	 * the Customizer sets.
	 *
	 * @since 4.14.6
	 * @param string $option Social icons option key.
	 * @param array  $input  List of items with 'id' and any of 'url', 'label', 'enabled'.
	 * @return true|WP_Error
	 */
	private static function update_social_items( $option, $input ) {
		$social = self::get_saved_option( $option );

		if ( ! is_array( $social ) || ! isset( $social['items'] ) || ! is_array( $social['items'] ) ) {
			$social = array( 'items' => array() );
		}

		$positions = array();
		foreach ( $social['items'] as $position => $item ) {
			if ( is_array( $item ) && ! empty( $item['id'] ) ) {
				$positions[ (string) $item['id'] ] = $position;
			}
		}

		$unknown = array();
		$matched = false;

		foreach ( $input as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['id'] ) || ! is_string( $item['id'] ) ) {
				continue;
			}

			$id = sanitize_text_field( $item['id'] );

			if ( ! isset( $positions[ $id ] ) ) {
				$unknown[] = $id;
				continue;
			}

			$position = $positions[ $id ];

			// An item that names an ID but no value to change is not an update.
			if ( isset( $item['url'] ) && is_string( $item['url'] ) ) {
				$social['items'][ $position ]['url'] = self::sanitize_social_url( $id, $item['url'] );
				$matched                             = true;
			}
			if ( isset( $item['label'] ) && is_string( $item['label'] ) ) {
				$social['items'][ $position ]['label'] = sanitize_text_field( $item['label'] );
				$matched                               = true;
			}
			if ( isset( $item['enabled'] ) ) {
				$social['items'][ $position ]['enabled'] = rest_sanitize_boolean( $item['enabled'] );
				$matched                                 = true;
			}
		}

		if ( ! empty( $unknown ) ) {
			return new WP_Error(
				'astra_unknown_social_item',
				sprintf(
					/* translators: 1: comma-separated unknown IDs, 2: comma-separated existing IDs */
					__( 'Unknown social icon IDs: %1$s. Existing IDs: %2$s. Add new networks from the Customizer first.', 'astra' ),
					implode( ', ', $unknown ),
					implode( ', ', array_keys( $positions ) )
				)
			);
		}

		if ( ! $matched ) {
			return new WP_Error( 'astra_no_content_fields', __( 'No social icon items with an ID and a url, label or enabled value were given.', 'astra' ) );
		}

		astra_update_option( $option, Astra_Customizer_Sanitizes::sanitize_social_icons( $social ) );

		return true;
	}

	/**
	 * Sanitize a social icon URL the way it renders.
	 *
	 * The Customizer stores phone, email and WhatsApp values as typed (for example
	 * "hello@acme.com" or "+15550100") and the render code adds tel:, mailto: or the
	 * WhatsApp link. esc_url_raw() would add http:// to those and break the link,
	 * so a value without a scheme is kept as plain text for these networks.
	 *
	 * @since 4.14.6
	 * @param string $id  Social item ID.
	 * @param string $url URL or contact value.
	 * @return string
	 */
	private static function sanitize_social_url( $id, $url ) {
		$contact_ids = array( 'phone', 'email', 'email_2', 'whatsapp' );

		if ( in_array( $id, $contact_ids, true ) && false === strpos( $url, ':' ) ) {
			return sanitize_text_field( $url );
		}

		return esc_url_raw( $url );
	}

	/**
	 * Find URLs in the input that sanitizing would turn into an empty string.
	 *
	 * Without this check an unsafe URL (javascript:, data:) would silently
	 * replace a working link with an empty one. An empty string is allowed:
	 * it clears the link on purpose.
	 *
	 * @since 4.14.6
	 * @param array $args Ability input.
	 * @return array<string> Refused URLs.
	 */
	private static function find_invalid_urls( $args ) {
		$urls = array();

		foreach ( array( 'link', 'login_link', 'logout_link' ) as $field ) {
			if ( isset( $args[ $field ]['url'] ) && is_string( $args[ $field ]['url'] ) ) {
				$urls[] = $args[ $field ]['url'];
			}
		}

		if ( isset( $args['social_items'] ) && is_array( $args['social_items'] ) ) {
			foreach ( $args['social_items'] as $item ) {
				if ( is_array( $item ) && isset( $item['url'] ) && is_string( $item['url'] ) ) {
					$urls[] = $item['url'];
				}
			}
		}

		$invalid = array();

		foreach ( $urls as $url ) {
			if ( '' !== trim( $url ) && '' === esc_url_raw( $url ) ) {
				$invalid[] = sanitize_text_field( $url );
			}
		}

		return $invalid;
	}

	/**
	 * Find a style or icon value that is not one of the allowed choices.
	 *
	 * Checked before anything is saved, so one bad value refuses the whole
	 * call instead of being skipped next to the fields that were valid.
	 *
	 * @since 4.14.6
	 * @param string $type Component type.
	 * @param array  $args Ability input.
	 * @return WP_Error|null Error for the first invalid value, or null.
	 */
	private static function find_invalid_choice( $type, $args ) {
		$choices = array();

		if ( 'account' === $type ) {
			$choices = array(
				'login_style'  => self::$login_styles,
				'logout_style' => self::$logout_styles,
			);
		} elseif ( 'mobile-trigger' === $type ) {
			$choices = array( 'icon' => self::$trigger_icons );
		}

		foreach ( $choices as $field => $allowed ) {
			if ( isset( $args[ $field ] ) && ! in_array( $args[ $field ], $allowed, true ) ) {
				return new WP_Error(
					'astra_invalid_value',
					sprintf(
						/* translators: 1: field name, 2: comma-separated list of allowed values */
						__( 'Invalid value for %1$s and nothing was saved. Allowed values: %2$s.', 'astra' ),
						$field,
						implode( ', ', $allowed )
					)
				);
			}
		}

		return null;
	}

	/**
	 * Check that link input names at least one key this helper can save.
	 *
	 * @since 4.14.6
	 * @param array $input Link input.
	 * @return bool
	 */
	private static function has_link_keys( $input ) {
		return ( isset( $input['url'] ) && is_string( $input['url'] ) )
			|| isset( $input['new_tab'] )
			|| ( isset( $input['link_rel'] ) && is_string( $input['link_rel'] ) );
	}

	/**
	 * Merge link input over the saved link and sanitize it.
	 *
	 * @since 4.14.6
	 * @param mixed $current Saved link value.
	 * @param array $input   Link input with any of 'url', 'new_tab', 'link_rel'.
	 * @return array
	 */
	private static function merge_link( $current, $input ) {
		$link = self::normalize_link( $current );

		if ( isset( $input['url'] ) && is_string( $input['url'] ) ) {
			$link['url'] = $input['url'];
		}
		if ( isset( $input['new_tab'] ) ) {
			$link['new_tab'] = rest_sanitize_boolean( $input['new_tab'] );
		}
		if ( isset( $input['link_rel'] ) && is_string( $input['link_rel'] ) ) {
			$link['link_rel'] = $input['link_rel'];
		}

		return array(
			'url'      => esc_url_raw( $link['url'] ),
			'new_tab'  => (bool) $link['new_tab'],
			'link_rel' => self::sanitize_link_rel( $link['link_rel'] ),
		);
	}

	/**
	 * Keep only valid rel tokens, separated by single spaces.
	 *
	 * @since 4.14.6
	 * @param string $rel Link rel value.
	 * @return string
	 */
	private static function sanitize_link_rel( $rel ) {
		$tokens = preg_split( '/\s+/', $rel );
		$tokens = is_array( $tokens ) ? array_filter( array_map( 'sanitize_html_class', $tokens ) ) : array();

		return implode( ' ', $tokens );
	}

	/**
	 * Fill in missing link keys so callers can read them safely.
	 *
	 * @since 4.14.6
	 * @param mixed $link Saved link value.
	 * @return array{url: string, new_tab: bool, link_rel: string}
	 */
	private static function normalize_link( $link ) {
		$link = is_array( $link ) ? $link : array();

		return array(
			'url'      => isset( $link['url'] ) ? (string) $link['url'] : '',
			'new_tab'  => ! empty( $link['new_tab'] ),
			'link_rel' => isset( $link['link_rel'] ) ? (string) $link['link_rel'] : '',
		);
	}

	/**
	 * Read a theme option fresh from the database.
	 *
	 * astra_get_option() caches options for the whole request, so a value
	 * written earlier in the same request would read back stale. Unset keys
	 * fall back to astra_get_option() to keep the theme defaults.
	 *
	 * @since 4.14.6
	 * @param string $key Option key.
	 * @return mixed
	 */
	private static function get_saved_option( $key ) {
		// Same unfiltered read that astra_update_option() writes over.
		$options = astra_get_raw_options();

		if ( is_array( $options ) && array_key_exists( $key, $options ) ) {
			return $options[ $key ];
		}

		return astra_get_option( $key );
	}

	/**
	 * The Customizer sanitizers are only loaded inside customize_register.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	private static function load_sanitizers() {
		if ( ! class_exists( 'Astra_Customizer_Sanitizes' ) ) {
			require_once ASTRA_THEME_DIR . 'inc/customizer/class-astra-customizer-sanitizes.php';
		}
	}
}
