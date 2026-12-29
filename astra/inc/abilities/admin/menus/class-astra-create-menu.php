<?php
/**
 * Create Menu Ability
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
 * Class Astra_Create_Menu
 *
 * @since 4.14.6
 */
class Astra_Create_Menu extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/create-menu';
		$this->label       = __( 'Create Navigation Menu', 'astra' );
		$this->description = __( 'Creates an empty navigation menu and returns its ID. Use astra/update-menu-items to add items. A menu needs a location to show in the Astra header or footer: on a live site add the items first and then assign it with astra/update-menu-locations, so visitors never see an empty menu.', 'astra' );

		$this->meta = array(
			'tool_type' => 'write',
		);
	}

	/**
	 * Get tool type.
	 *
	 * @since 4.14.6
	 * @return string
	 */
	public function get_tool_type() {
		return 'write';
	}

	/**
	 * Get annotations.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_annotations() {
		return array_merge( parent::get_annotations(), array( 'idempotent' => false ) );
	}

	/**
	 * Get input schema.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'required'   => array( 'name' ),
			'properties' => array(
				'name'      => array(
					'type'        => 'string',
					'description' => __( 'Menu name. Must not be used by another menu.', 'astra' ),
				),
				'locations' => array(
					'type'        => 'array',
					'description' => __( 'Menu locations to assign the new menu to, e.g. "primary". Replaces the menu shown there now. Call astra/list-menus to see the locations on this site.', 'astra' ),
					'items'       => array( 'type' => 'string' ),
				),
			),
		);
	}

	/**
	 * Get output schema.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_output_schema() {
		return $this->build_output_schema(
			array(
				'menu_id'   => array(
					'type'        => 'integer',
					'description' => 'ID of the new menu.',
				),
				'name'      => array(
					'type'        => 'string',
					'description' => 'Name of the new menu.',
				),
				'locations' => array(
					'type'        => 'array',
					'description' => 'Registered menu locations with the assigned menu.',
				),
			)
		);
	}

	/**
	 * Get examples.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_examples() {
		return array(
			'create a menu called Main Menu',
			'create a footer menu',
			'create a menu and show it in the primary location',
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @since 4.14.6
	 * @param array $args Input arguments.
	 * @return array Result array.
	 */
	public function execute( $args ) {
		$name      = isset( $args['name'] ) ? sanitize_text_field( $args['name'] ) : '';
		$locations = isset( $args['locations'] ) ? array_unique( (array) $args['locations'] ) : array();

		if ( '' === $name ) {
			return Astra_Abilities_Response::error( __( 'Menu name is required.', 'astra' ) );
		}

		$existing = get_term_by( 'name', $name, 'nav_menu' );

		if ( $existing instanceof WP_Term ) {
			return Astra_Abilities_Response::error(
				/* translators: 1: menu name, 2: menu ID */
				sprintf( __( 'A menu named "%1$s" already exists with ID %2$d.', 'astra' ), $name, $existing->term_id )
			);
		}

		// Check the locations first, so a wrong one does not leave an unused menu behind.
		foreach ( $locations as $location ) {
			$valid = Astra_Builder_Content_Helper::check_menu_location( $location );

			if ( is_wp_error( $valid ) ) {
				return Astra_Abilities_Response::from_wp_error( $valid );
			}
		}

		$menu_id = wp_create_nav_menu( wp_slash( $name ) );

		if ( is_wp_error( $menu_id ) ) {
			return Astra_Abilities_Response::error( wp_strip_all_tags( $menu_id->get_error_message() ) );
		}

		/* translators: 1: menu name, 2: menu ID */
		$message = sprintf( __( 'Created menu "%1$s" with ID %2$d.', 'astra' ), $name, $menu_id );

		if ( $locations ) {
			$assigned = Astra_Builder_Content_Helper::assign_menus( array_fill_keys( $locations, $menu_id ) );

			if ( is_wp_error( $assigned ) ) {
				return Astra_Abilities_Response::error( $message . ' ' . $assigned->get_error_message() );
			}

			$message .= ' ' . Astra_Menus_Helper::get_unplaced_note( $locations );
		} else {
			$message .= ' ' . __( 'It is not assigned to a location yet. Use astra/update-menu-locations to show it in the header or footer.', 'astra' );
		}

		return Astra_Abilities_Response::success(
			trim( $message ),
			array(
				'menu_id'   => $menu_id,
				'name'      => $name,
				'locations' => Astra_Menus_Helper::get_locations(),
			)
		);
	}
}

Astra_Create_Menu::register();
