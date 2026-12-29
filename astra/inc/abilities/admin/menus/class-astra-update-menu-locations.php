<?php
/**
 * Update Menu Locations Ability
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
 * Class Astra_Update_Menu_Locations
 *
 * @since 4.14.6
 */
class Astra_Update_Menu_Locations extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/update-menu-locations';
		$this->label       = __( 'Update Navigation Menu Locations', 'astra' );
		$this->description = __( 'Assigns navigation menus to menu locations such as the primary, secondary, off-canvas, footer or logged-in account menu, or clears a location. Locations not listed keep their menu. With Polylang, each other language has its own location, such as primary___fr. Call astra/list-menus first to see the menu IDs and the locations on this site.', 'astra' );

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
	 * Get input schema.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'required'   => array( 'locations' ),
			'properties' => array(
				'locations' => array(
					'type'                 => 'object',
					'minProperties'        => 1,
					'description'          => __( 'Menu ID for each location to change, e.g. {"primary": 12, "footer_menu": 15}. Use 0 to clear a location.', 'astra' ),
					'additionalProperties' => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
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
				'locations' => array(
					'type'        => 'array',
					'description' => 'Registered menu locations with the assigned menu after the update.',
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
			'show Main Menu in the header',
			'assign a menu to the footer',
			'use the same menu for the off-canvas menu',
			'remove the menu from the secondary location',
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
		if ( empty( $args['locations'] ) || ! is_array( $args['locations'] ) ) {
			return Astra_Abilities_Response::error( __( 'Give at least one location to change.', 'astra' ) );
		}

		$result = Astra_Builder_Content_Helper::assign_menus( $args['locations'] );

		if ( is_wp_error( $result ) ) {
			return Astra_Abilities_Response::from_wp_error( $result );
		}

		$message = sprintf(
			/* translators: %s: comma-separated list of menu locations */
			__( 'Updated menu locations: %s.', 'astra' ),
			implode( ', ', array_keys( $args['locations'] ) )
		);

		return Astra_Abilities_Response::success(
			trim( $message . ' ' . Astra_Menus_Helper::get_unplaced_note( array_keys( array_filter( $args['locations'] ) ) ) ),
			array( 'locations' => Astra_Menus_Helper::get_locations() )
		);
	}
}

Astra_Update_Menu_Locations::register();
