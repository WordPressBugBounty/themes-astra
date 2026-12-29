<?php
/**
 * List Menus Ability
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
 * Class Astra_List_Menus
 *
 * @since 4.14.6
 */
class Astra_List_Menus extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/list-menus';
		$this->label       = __( 'List Navigation Menus', 'astra' );
		$this->description = __( 'Lists the navigation menus on the site and the available menu locations, with the menu assigned to each location and whether its header or footer component is placed. Pass menu_id to also get the items of that menu with their IDs, parents and order. Call this first to find the IDs the other menu abilities need.', 'astra' );

		$this->meta = array(
			'tool_type' => 'list',
		);
	}

	/**
	 * Get tool type.
	 *
	 * @since 4.14.6
	 * @return string
	 */
	public function get_tool_type() {
		return 'list';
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
			'properties' => array(
				'menu_id' => array(
					'type'        => 'integer',
					'description' => __( 'Menu ID. Returns only this menu, with its items.', 'astra' ),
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
				'menus'     => array(
					'type'        => 'array',
					'description' => 'Menus with ID, name, slug, item count and assigned locations.',
				),
				'locations' => array(
					'type'        => 'array',
					'description' => 'Registered menu locations with the assigned menu. With Polylang, each other language has its own location, named <location>___<language code> and carrying "language". "placed" is false when the location is not shown: its component is not in the header or footer, or for loggedin_account_menu, Astra Pro is not active or Profile Action is not Menu. It is left out for locations Astra does not own.',
				),
				'items'     => array(
					'type'        => 'array',
					'description' => 'Items of the requested menu, in display order. "position" counts from 1 within the same parent. "status" is "draft" for items visitors cannot see yet. "shown_at_end" is true when the parent of the item is a draft or broken, so visitors see the item at the top level after all other items. "broken" is true when the linked page or term no longer exists.',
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
			'list all menus',
			'show menu locations',
			'which menu is in the header',
			'show the items of the main menu',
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
		$locations = Astra_Menus_Helper::get_locations();
		$menus     = wp_get_nav_menus();
		$data      = array(
			'menus'     => array(),
			'locations' => $locations,
		);

		if ( isset( $args['menu_id'] ) ) {
			$menu = Astra_Menus_Helper::get_menu( $args['menu_id'] );

			if ( is_wp_error( $menu ) ) {
				return Astra_Abilities_Response::from_wp_error( $menu );
			}

			$menus         = array( $menu );
			$data['items'] = Astra_Menus_Helper::get_items( $menu->term_id );
		}

		foreach ( $menus as $menu ) {
			$data['menus'][] = array(
				'id'         => $menu->term_id,
				'name'       => Astra_Menus_Helper::decode( $menu->name ),
				'slug'       => $menu->slug,
				'item_count' => $menu->count,
				'locations'  => array_values( wp_list_pluck( wp_list_filter( $locations, array( 'menu_id' => $menu->term_id ) ), 'location' ) ),
			);
		}

		$menu_count = count( $data['menus'] );

		return Astra_Abilities_Response::success(
			/* translators: %d: number of menus */
			sprintf( _n( 'Found %d menu.', 'Found %d menus.', $menu_count, 'astra' ), $menu_count ),
			$data
		);
	}
}

Astra_List_Menus::register();
