<?php
/**
 * Menus Helper
 *
 * Shared read/write logic for the navigation menu abilities.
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
 * Class Astra_Menus_Helper
 *
 * @since 4.14.6
 */
class Astra_Menus_Helper {
	/**
	 * List the registered menu locations and the menu assigned to each.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public static function get_locations() {
		$assigned  = get_nav_menu_locations();
		$locations = array();

		foreach ( get_registered_nav_menus() as $location => $label ) {
			$menu = ! empty( $assigned[ $location ] ) ? wp_get_nav_menu_object( $assigned[ $location ] ) : false;
			$row  = array(
				'location'  => (string) $location,
				'label'     => $label,
				'menu_id'   => $menu ? $menu->term_id : 0,
				'menu_name' => $menu ? self::decode( $menu->name ) : '',
			);

			$placed = self::is_location_placed( $location );

			if ( null !== $placed ) {
				$row['placed'] = $placed;
			}

			$locations[] = $row;

			// With Polylang, every other language has its own menu for this location.
			foreach ( Astra_Menu_Language_Locations::get_languages() as $language => $language_name ) {
				$menu_id = Astra_Menu_Language_Locations::get_menu_id( $location, $language );
				$menu    = $menu_id ? wp_get_nav_menu_object( $menu_id ) : false;

				$language_row = array(
					'location'  => $location . Astra_Menu_Language_Locations::SEPARATOR . $language,
					/* translators: 1: menu location label, 2: language name */
					'label'     => sprintf( __( '%1$s (%2$s)', 'astra' ), $label, $language_name ),
					'menu_id'   => $menu ? $menu->term_id : 0,
					'menu_name' => $menu ? self::decode( $menu->name ) : '',
					'language'  => (string) $language,
				);

				if ( null !== $placed ) {
					$language_row['placed'] = $placed;
				}

				$locations[] = $language_row;
			}
		}

		return $locations;
	}

	/**
	 * Explain which assigned locations are not visible because their component is not placed.
	 *
	 * @since 4.14.6
	 * @param array $locations Location slugs.
	 * @return string Empty when there is nothing to report.
	 */
	public static function get_unplaced_note( $locations ) {
		$unplaced = array();
		$notes    = array();

		foreach ( $locations as $location ) {
			if ( false !== self::is_location_placed( $location ) ) {
				continue;
			}

			if ( 'loggedin_account_menu' === $location && self::is_component_placed( 'account', 'header' ) ) {
				$notes[] = defined( 'ASTRA_EXT_VER' )
					? __( 'loggedin_account_menu is not visible yet: set Profile Action to Menu in the Customizer, under Header Builder > Account.', 'astra' )
					: __( 'loggedin_account_menu is not visible, because the account menu needs Astra Pro.', 'astra' );
				continue;
			}

			$unplaced[] = $location;
		}

		if ( $unplaced ) {
			array_unshift(
				$notes,
				sprintf(
					/* translators: %s: comma-separated list of menu locations */
					__( 'Not visible yet, because the component is not placed in the header or footer: %s. Use astra/update-header-builder or astra/update-footer-builder to place it.', 'astra' ),
					implode( ', ', $unplaced )
				)
			);
		}

		return implode( ' ', $notes );
	}

	/**
	 * Whether a location is shown: its builder component is placed, and for the account menu, Astra Pro shows it.
	 *
	 * @since 4.14.6
	 * @param string $location Menu location.
	 * @return bool|null Null when the location does not belong to an Astra builder component.
	 */
	private static function is_location_placed( $location ) {
		if ( true !== Astra_Builder_Helper::$is_header_footer_builder_active ) {
			return null;
		}

		// The location of another language is shown by the same component.
		$location = Astra_Menu_Language_Locations::get_base_location( $location );

		if ( 'footer_menu' === $location ) {
			return self::is_component_placed( 'menu', 'footer' );
		}

		if ( 'loggedin_account_menu' === $location ) {
			// The theme prints the account menu only with Astra Pro, when the profile action is set to Menu.
			return self::is_component_placed( 'account', 'header' ) && defined( 'ASTRA_EXT_VER' ) && 'menu' === self::get_setting( 'header-account-action-type' );
		}

		$components = array(
			'primary'        => 'menu-1',
			'secondary_menu' => 'menu-2',
			'mobile_menu'    => 'mobile-menu',
		);

		if ( isset( $components[ $location ] ) ) {
			return self::is_component_placed( $components[ $location ], 'header' );
		}

		if ( preg_match( '/^menu_(\d+)$/', $location, $matches ) ) {
			return self::is_component_placed( 'menu-' . $matches[1], 'header' );
		}

		return null;
	}

	/**
	 * Whether a component is placed in the header or footer builder.
	 *
	 * Reads the saved layout instead of Astra_Builder_Helper::is_component_loaded(), which caches it for the whole
	 * request, so a component placed earlier in a long-running MCP session is found.
	 *
	 * @since 4.14.6
	 * @param string $component Component ID.
	 * @param string $builder   header or footer.
	 * @return bool
	 */
	private static function is_component_placed( $component, $builder ) {
		$settings = 'footer' === $builder ? array( 'footer-desktop-items' ) : array( 'header-desktop-items', 'header-mobile-items' );

		foreach ( $settings as $setting ) {
			$layout = self::get_setting( $setting );

			foreach ( is_array( $layout ) ? $layout : array() as $row => $zones ) {
				if ( ! in_array( $row, array( 'above', 'primary', 'below', 'popup' ), true ) || ! is_array( $zones ) ) {
					continue;
				}

				foreach ( $zones as $zone ) {
					if ( is_array( $zone ) && in_array( $component, $zone, true ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Read a theme setting as saved now. astra_get_option() keeps the values it read at the start of the request.
	 *
	 * @since 4.14.6
	 * @param string $key Setting key.
	 * @return mixed
	 */
	private static function get_setting( $key ) {
		$options = astra_get_raw_options();

		return is_array( $options ) && isset( $options[ $key ] ) && '' !== $options[ $key ] ? $options[ $key ] : astra_get_option( $key );
	}

	/**
	 * Turn stored text into plain text. WordPress stores and filters names and titles with HTML entities.
	 *
	 * @since 4.14.6
	 * @param string $text Text.
	 * @return string
	 */
	public static function decode( $text ) {
		return html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Get a menu by ID.
	 *
	 * @since 4.14.6
	 * @param mixed $menu_id Menu ID.
	 * @return WP_Term|WP_Error
	 */
	public static function get_menu( $menu_id ) {
		$menu = is_numeric( $menu_id ) && (int) $menu_id > 0 ? wp_get_nav_menu_object( (int) $menu_id ) : false;

		if ( ! $menu ) {
			return new WP_Error( 'astra_menu_missing', __( 'Menu not found. Use astra/list-menus to see the menus on this site.', 'astra' ) );
		}

		return $menu;
	}

	/**
	 * Get the items of a menu, in menu order, for an ability response.
	 *
	 * @since 4.14.6
	 * @param int $menu_id Menu ID.
	 * @return array
	 */
	public static function get_items( $menu_id ) {
		$tree      = self::get_tree( $menu_id );
		$positions = array();
		$items     = array();
		$hidden    = array();

		foreach ( self::flatten( $tree ) as $key ) {
			$node   = $tree[ $key ];
			$item   = wp_setup_nav_menu_item( $node['post'] );
			$parent = $node['parent'];

			// Visitors only get published, working items.
			$hidden[ $key ] = 'publish' !== $node['post']->post_status || ! empty( $item->_invalid );

			$positions[ $parent ] = isset( $positions[ $parent ] ) ? $positions[ $parent ] + 1 : 1;

			$items[] = array(
				'id'           => $node['id'],
				'title'        => self::decode( $item->title ),
				'type'         => $item->type,
				'object'       => $item->object,
				'object_id'    => (int) $item->object_id,
				'url'          => is_string( $item->url ) ? $item->url : '',
				'new_tab'      => '_blank' === $item->target,
				'parent_id'    => '' === $parent ? 0 : $tree[ $parent ]['id'],
				'position'     => $positions[ $parent ],
				'status'       => $node['post']->post_status,
				'broken'       => ! empty( $item->_invalid ),
				// wp_nav_menu() shows an item whose parent is hidden at the top level, after all other items.
				'shown_at_end' => ! $hidden[ $key ] && '' !== $parent && $hidden[ $parent ],
			);
		}

		return $items;
	}

	/**
	 * Add, edit, nest and reorder the items of a menu.
	 *
	 * Every change is checked before anything is saved, so an invalid item leaves the menu as it was.
	 *
	 * @since 4.14.6
	 * @param int   $menu_id Menu ID.
	 * @param array $changes Items to add or edit.
	 * @return array{added: array<int, int>, updated: array<int, int>}|WP_Error Item IDs, or an error.
	 */
	public static function update_items( $menu_id, $changes ) {
		$tree = self::get_tree( $menu_id );
		$refs = array();
		$seen = array();

		foreach ( array_values( $changes ) as $index => $change ) {
			$result = self::apply_change( $tree, $refs, $seen, $index, $change );

			if ( is_wp_error( $result ) ) {
				return new WP_Error(
					$result->get_error_code(),
					sprintf(
						/* translators: 1: item number in the request, 2: error message */
						__( 'Item %1$d: %2$s No changes were saved.', 'astra' ),
						$index + 1,
						$result->get_error_message()
					)
				);
			}
		}

		return self::save_tree( $menu_id, $tree );
	}

	/**
	 * Load the items of a menu, keyed for editing.
	 *
	 * Reads the posts directly: wp_get_nav_menu_items() drops items with a deleted target
	 * outside wp-admin and lets plugins add items that are not saved.
	 *
	 * @since 4.14.6
	 * @param int $menu_id Menu ID.
	 * @return array
	 */
	private static function get_tree( $menu_id ) {
		$posts   = get_posts(
			array(
				'post_type'              => 'nav_menu_item',
				'post_status'            => array( 'publish', 'draft' ),
				'numberposts'            => -1,
				'update_menu_item_cache' => true,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Same lookup core uses for menu items.
					array(
						'taxonomy' => 'nav_menu',
						'field'    => 'term_id',
						'terms'    => $menu_id,
					),
				),
			)
		);
		$tree    = array();
		$orphans = array();

		foreach ( $posts as $post ) {
			$tree[ 'item-' . $post->ID ] = array(
				'id'     => $post->ID,
				'post'   => $post,
				'parent' => 'item-' . (int) get_post_meta( $post->ID, '_menu_item_menu_item_parent', true ),
				'fields' => array(),
			);
		}

		foreach ( $tree as $key => $node ) {
			if ( $key === $node['parent'] ) {
				// Core shows an item stored as its own parent at the top level, in place. Saving clears the stored parent.
				$tree[ $key ]['parent'] = '';
				$tree[ $key ]['fields'] = array( 'parent' => true );
				continue;
			}

			if ( isset( $tree[ $node['parent'] ] ) ) {
				continue;
			}

			$tree[ $key ]['parent'] = '';

			if ( 'item-0' !== $node['parent'] ) {
				// The parent was deleted. Marking the parent as changed clears it on the next save.
				$tree[ $key ]['fields'] = array( 'parent' => true );
				$orphans[ $key ]        = $tree[ $key ];
			}
		}

		// wp_nav_menu() shows items with a deleted parent after all other items.
		return array_diff_key( $tree, $orphans ) + $orphans;
	}

	/**
	 * List the item keys in display order: each parent is followed by its children.
	 *
	 * @since 4.14.6
	 * @param array $tree Menu items.
	 * @return array
	 */
	private static function flatten( $tree ) {
		$children = array();

		foreach ( $tree as $key => $node ) {
			$children[ $node['parent'] ][] = $key;
		}

		$ordered = array();
		$queue   = isset( $children[''] ) ? $children[''] : array();

		while ( $queue ) {
			$key       = array_shift( $queue );
			$ordered[] = $key;

			if ( isset( $children[ $key ] ) ) {
				$queue = array_merge( $children[ $key ], $queue );
			}
		}

		// Items that point at each other as parents are never reached above.
		return array_merge( $ordered, array_diff( array_keys( $tree ), $ordered ) );
	}

	/**
	 * Check one requested change and apply it to the loaded items.
	 *
	 * @since 4.14.6
	 * @param array $tree   Menu items.
	 * @param array $refs   Item keys by the ref given in the request.
	 * @param array $seen   Keys already changed by this request.
	 * @param int   $index  Position of the change in the request.
	 * @param mixed $change Requested change.
	 * @return true|WP_Error
	 */
	private static function apply_change( &$tree, &$refs, &$seen, $index, $change ) {
		if ( ! is_array( $change ) ) {
			return new WP_Error( 'astra_invalid_menu_item', __( 'Each item must be an object.', 'astra' ) );
		}

		$id     = isset( $change['id'] ) ? absint( $change['id'] ) : 0;
		$is_new = 0 === $id;
		$key    = $is_new ? 'new-' . $index : 'item-' . $id;

		if ( ! $is_new && ! isset( $tree[ $key ] ) ) {
			return new WP_Error( 'astra_menu_item_missing', __( 'This item ID is not in the menu.', 'astra' ) );
		}

		if ( isset( $seen[ $key ] ) ) {
			return new WP_Error( 'astra_menu_item_repeated', __( 'This item ID is listed more than once.', 'astra' ) );
		}

		$fields = $is_new ? self::get_new_fields( $change ) : self::get_edited_fields( $tree[ $key ]['post'], $change );

		if ( is_wp_error( $fields ) ) {
			return $fields;
		}

		$parent = self::resolve_parent( $tree, $refs, $change );

		if ( is_wp_error( $parent ) ) {
			return $parent;
		}

		if ( $is_new ) {
			$tree[ $key ] = array(
				'id'     => 0,
				'post'   => null,
				'parent' => null === $parent ? '' : $parent,
				'fields' => $fields,
			);
		} else {
			// Walk up from the new parent to make sure the item is not moved inside itself.
			$ancestor = $parent;
			$visited  = array();

			while ( $ancestor && ! isset( $visited[ $ancestor ] ) ) {
				if ( $ancestor === $key ) {
					return new WP_Error( 'astra_menu_item_loop', __( 'An item cannot be moved inside itself or one of its own sub-items.', 'astra' ) );
				}

				$visited[ $ancestor ] = true;
				$ancestor             = $tree[ $ancestor ]['parent'];
			}

			$moved = null !== $parent && $parent !== $tree[ $key ]['parent'];

			if ( null !== $parent ) {
				$tree[ $key ]['parent'] = $parent;
				$fields['parent']       = true;
			}

			$tree[ $key ]['fields'] = array_merge( $tree[ $key ]['fields'], $fields );

			// A move to another parent goes last unless a position is given.
			if ( $moved && ! isset( $change['position'] ) ) {
				$change['position'] = count( $tree );
			}
		}

		if ( isset( $change['position'] ) ) {
			$tree = self::move_to_position( $tree, $key, (int) $change['position'] );
		}

		if ( isset( $change['ref'] ) && '' !== $change['ref'] ) {
			if ( isset( $refs[ $change['ref'] ] ) ) {
				return new WP_Error( 'astra_menu_item_ref', __( 'This ref is already used by another item.', 'astra' ) );
			}

			$refs[ $change['ref'] ] = $key;
		}

		$seen[ $key ] = true;

		return true;
	}

	/**
	 * Find the parent an item asks for.
	 *
	 * @since 4.14.6
	 * @param array $tree   Menu items.
	 * @param array $refs   Item keys by ref.
	 * @param array $change Requested change.
	 * @return string|WP_Error|null Item key, '' for the top level, or null when no parent is given.
	 */
	private static function resolve_parent( $tree, $refs, $change ) {
		if ( isset( $change['parent_ref'] ) && '' !== $change['parent_ref'] ) {
			if ( ! isset( $refs[ $change['parent_ref'] ] ) ) {
				return new WP_Error( 'astra_menu_item_parent', __( 'parent_ref must match the ref of an item listed earlier in this request.', 'astra' ) );
			}

			return $refs[ $change['parent_ref'] ];
		}

		if ( ! isset( $change['parent_id'] ) ) {
			return null;
		}

		if ( 0 === (int) $change['parent_id'] ) {
			return '';
		}

		$parent = 'item-' . (int) $change['parent_id'];

		if ( ! isset( $tree[ $parent ] ) ) {
			return new WP_Error( 'astra_menu_item_parent', __( 'parent_id is not an item in this menu.', 'astra' ) );
		}

		return $parent;
	}

	/**
	 * Move an item to a 1-based position among the items that share its parent.
	 *
	 * @since 4.14.6
	 * @param array  $tree     Menu items.
	 * @param string $key      Item key.
	 * @param int    $position Position, starting at 1. Higher than the item count means last.
	 * @return array
	 */
	private static function move_to_position( $tree, $key, $position ) {
		$node = $tree[ $key ];
		unset( $tree[ $key ] );

		$moved = array();
		$count = 0;

		foreach ( $tree as $other_key => $other ) {
			if ( $other['parent'] === $node['parent'] ) {
				$count++;

				if ( $count === $position ) {
					$moved[ $key ] = $node;
				}
			}

			$moved[ $other_key ] = $other;
		}

		if ( ! isset( $moved[ $key ] ) ) {
			$moved[ $key ] = $node;
		}

		return $moved;
	}

	/**
	 * Build the saved fields of a new item.
	 *
	 * @since 4.14.6
	 * @param array $change Requested item.
	 * @return array|WP_Error
	 */
	private static function get_new_fields( $change ) {
		$type      = isset( $change['type'] ) ? $change['type'] : '';
		$object_id = isset( $change['object_id'] ) ? absint( $change['object_id'] ) : 0;
		$title     = isset( $change['title'] ) ? self::sanitize_title( $change['title'] ) : '';
		$fields    = array(
			'menu-item-type'   => $type,
			'menu-item-title'  => $title,
			'menu-item-target' => isset( $change['new_tab'] ) && rest_sanitize_boolean( $change['new_tab'] ) ? '_blank' : '',
			'menu-item-status' => 'publish',
		);

		if ( 'custom' === $type ) {
			$url = self::sanitize_url( isset( $change['url'] ) ? $change['url'] : '' );

			if ( is_wp_error( $url ) ) {
				return $url;
			}

			if ( '' === $title ) {
				return new WP_Error( 'astra_menu_item_title', __( 'A custom link needs a title.', 'astra' ) );
			}

			$fields['menu-item-url'] = $url;

			return $fields;
		}

		if ( isset( $change['url'] ) ) {
			return self::get_url_error();
		}

		if ( 'post_type' === $type ) {
			$post      = $object_id ? get_post( $object_id ) : null;
			$post_type = $post ? get_post_type_object( $post->post_type ) : null;

			if ( ! $post || ! $post_type || ! $post_type->show_in_nav_menus || 'publish' !== $post->post_status || ! current_user_can( 'read_post', $post->ID ) ) {
				return new WP_Error( 'astra_menu_item_object', __( 'object_id must be a published page, post or other content that can be added to menus.', 'astra' ) );
			}

			$fields['menu-item-object']    = $post->post_type;
			$fields['menu-item-object-id'] = $post->ID;

			return $fields;
		}

		if ( 'taxonomy' === $type ) {
			$term     = $object_id ? get_term( $object_id ) : null;
			$taxonomy = $term instanceof WP_Term ? get_taxonomy( $term->taxonomy ) : false;

			if ( ! $term instanceof WP_Term || ! $taxonomy || ! $taxonomy->show_in_nav_menus ) {
				return new WP_Error( 'astra_menu_item_object', __( 'object_id must be a category, tag or other term that can be added to menus.', 'astra' ) );
			}

			$fields['menu-item-object']    = $term->taxonomy;
			$fields['menu-item-object-id'] = $term->term_id;

			return $fields;
		}

		return new WP_Error( 'astra_menu_item_type', __( 'A new item needs a type: post_type, taxonomy or custom.', 'astra' ) );
	}

	/**
	 * Build the changed fields of an existing item.
	 *
	 * @since 4.14.6
	 * @param WP_Post $post   Menu item post.
	 * @param array   $change Requested change.
	 * @return array|WP_Error
	 */
	private static function get_edited_fields( $post, $change ) {
		if ( isset( $change['type'] ) || isset( $change['object_id'] ) ) {
			return new WP_Error( 'astra_menu_item_type', __( 'type and object_id cannot be changed on an existing item. Add a new item instead.', 'astra' ) );
		}

		$is_custom = 'custom' === get_post_meta( $post->ID, '_menu_item_type', true );
		$fields    = array();

		// The listed title is not always the saved one: it can follow the page title or contain HTML. Sent back unchanged, it is not an edit.
		if ( isset( $change['title'] ) && self::decode( wp_setup_nav_menu_item( clone $post )->title ) !== $change['title'] ) {
			$fields['menu-item-title'] = self::sanitize_title( $change['title'] );

			if ( $is_custom && '' === $fields['menu-item-title'] ) {
				return new WP_Error( 'astra_menu_item_title', __( 'A custom link needs a title.', 'astra' ) );
			}
		}

		if ( isset( $change['url'] ) ) {
			if ( ! $is_custom ) {
				return self::get_url_error();
			}

			$url = self::sanitize_url( $change['url'] );

			if ( is_wp_error( $url ) ) {
				return $url;
			}

			$fields['menu-item-url'] = $url;
		}

		if ( isset( $change['new_tab'] ) ) {
			$fields['menu-item-target'] = rest_sanitize_boolean( $change['new_tab'] ) ? '_blank' : '';
		}

		return $fields;
	}

	/**
	 * Sanitize an item title. Safe HTML, such as an icon, is kept, as on the Menus screen.
	 *
	 * @since 4.14.6
	 * @param mixed $title Title.
	 * @return string
	 */
	private static function sanitize_title( $title ) {
		return is_string( $title ) ? trim( wp_kses_post( $title ) ) : '';
	}

	/**
	 * Sanitize a custom link URL. Unsafe URLs are refused instead of being saved as empty.
	 *
	 * @since 4.14.6
	 * @param mixed $url URL.
	 * @return string|WP_Error
	 */
	private static function sanitize_url( $url ) {
		$url = is_string( $url ) ? trim( $url ) : '';

		// Same check as the Menus screen (wp-admin/js/nav-menu.js): esc_url_raw() turns "contact" into "http://contact".
		$url = preg_match( '/^((\w+:)?\/\/\w.*|\w+:(?!\/\/$)|\/|\?|#)/', $url ) ? esc_url_raw( $url ) : '';

		if ( '' === $url ) {
			return new WP_Error( 'astra_menu_item_url', __( 'A custom link needs a full URL such as https://example.com, a path starting with / such as /contact, or #section.', 'astra' ) );
		}

		return $url;
	}

	/**
	 * Error for a URL on an item that takes it from its page, post or term.
	 *
	 * @since 4.14.6
	 * @return WP_Error
	 */
	private static function get_url_error() {
		return new WP_Error( 'astra_menu_item_url', __( 'url can only be set on custom links.', 'astra' ) );
	}

	/**
	 * Save the changes, and always finish with the cleanup, so an error does not leave stale menu caches.
	 *
	 * @since 4.14.6
	 * @param int   $menu_id Menu ID.
	 * @param array $tree    Menu items with the changes applied.
	 * @return array{added: array<int, int>, updated: array<int, int>}|WP_Error Item IDs, or an error.
	 * @throws Exception|Error When a plugin throws while an item is saved.
	 */
	private static function save_tree( $menu_id, $tree ) {
		wp_defer_term_counting( true );

		try {
			$result = self::save_items( $menu_id, $tree );
		} catch ( Exception $e ) {
			self::finish_saving( $menu_id );
			throw $e;
		} catch ( Error $e ) {
			self::finish_saving( $menu_id );
			throw $e;
		}

		self::finish_saving( $menu_id );

		return $result;
	}

	/**
	 * Turn term counting back on and tell menu caches about the change.
	 *
	 * @since 4.14.6
	 * @param int $menu_id Menu ID.
	 * @return void
	 */
	private static function finish_saving( $menu_id ) {
		wp_defer_term_counting( false );

		// Core fires this after the Menus screen saves items. Menu caches are cleared on it.
		do_action( 'wp_update_nav_menu', $menu_id, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	}

	/**
	 * Save the changed items and the new order.
	 *
	 * @since 4.14.6
	 * @param int   $menu_id Menu ID.
	 * @param array $tree    Menu items with the changes applied.
	 * @return array{added: array<int, int>, updated: array<int, int>}|WP_Error Item IDs, or an error.
	 */
	private static function save_items( $menu_id, $tree ) {
		$added   = array();
		$updated = array();
		$order   = 0;

		foreach ( self::flatten( $tree ) as $key ) {
			$node = $tree[ $key ];
			$order++;

			if ( $node['id'] && empty( $node['fields'] ) ) {
				// Only the order changed. wp_update_post() would re-save the title, which strips HTML for users without unfiltered_html.
				$result = $order === (int) $node['post']->menu_order ? $node['id'] : self::save_order( $node['id'], $order );
			} else {
				$fields = $node['id'] ? array_merge( self::get_saved_fields( $node['post'] ), $node['fields'] ) : $node['fields'];
				unset( $fields['parent'] );

				// Parents come first in the order, so a new parent already has its ID here.
				if ( ! $node['id'] || isset( $node['fields']['parent'] ) ) {
					$fields['menu-item-parent-id'] = '' === $node['parent'] ? 0 : $tree[ $node['parent'] ]['id'];
				}

				$fields['menu-item-position'] = $order;

				$result = wp_update_nav_menu_item( $menu_id, $node['id'], (array) wp_slash( $fields ) );
			}

			if ( is_wp_error( $result ) ) {
				$message = sprintf(
					/* translators: %s: error message */
					__( 'Saving stopped part way, so some items may have changed: %s Use astra/list-menus to check the menu.', 'astra' ),
					$result->get_error_message()
				);

				if ( $added ) {
					$message .= ' ' . sprintf(
						/* translators: %s: comma-separated list of menu item IDs */
						__( 'Items already added, so do not add them again: %s.', 'astra' ),
						implode( ', ', $added )
					);
				}

				return new WP_Error( $result->get_error_code(), $message );
			}

			if ( ! $node['id'] ) {
				$tree[ $key ]['id'] = (int) $result;
				$added[]            = (int) $result;
			} elseif ( ! empty( $node['fields'] ) || $order !== (int) $node['post']->menu_order ) {
				$updated[] = (int) $node['id'];
			}
		}

		return array(
			'added'   => $added,
			'updated' => $updated,
		);
	}

	/**
	 * Save the order of an item without touching its other properties.
	 *
	 * @since 4.14.6
	 * @param int $id    Menu item ID.
	 * @param int $order Menu order.
	 * @return int|WP_Error Item ID, or an error.
	 */
	private static function save_order( $id, $order ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Only menu_order changes; the post cache is cleared below.
		if ( false === $wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $id ) ) ) {
			return new WP_Error( 'astra_menu_item_order', __( 'Could not save the item order.', 'astra' ) );
		}

		clean_post_cache( $id );

		return $id;
	}

	/**
	 * Current properties of an item, in the format wp_update_nav_menu_item() resets when they are left out.
	 *
	 * @since 4.14.6
	 * @param WP_Post $post Menu item post.
	 * @return array
	 */
	private static function get_saved_fields( $post ) {
		return array(
			'menu-item-type'        => get_post_meta( $post->ID, '_menu_item_type', true ),
			'menu-item-object'      => get_post_meta( $post->ID, '_menu_item_object', true ),
			'menu-item-object-id'   => get_post_meta( $post->ID, '_menu_item_object_id', true ),
			'menu-item-parent-id'   => get_post_meta( $post->ID, '_menu_item_menu_item_parent', true ),
			'menu-item-url'         => get_post_meta( $post->ID, '_menu_item_url', true ),
			'menu-item-target'      => get_post_meta( $post->ID, '_menu_item_target', true ),
			'menu-item-classes'     => implode( ' ', (array) get_post_meta( $post->ID, '_menu_item_classes', true ) ),
			'menu-item-xfn'         => get_post_meta( $post->ID, '_menu_item_xfn', true ),
			'menu-item-title'       => $post->post_title,
			'menu-item-description' => $post->post_content,
			'menu-item-attr-title'  => $post->post_excerpt,
			'menu-item-status'      => $post->post_status,
		);
	}
}
