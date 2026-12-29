<?php
/**
 * Get Builder Content Ability Base Class
 *
 * Shared base for the get header and footer builder content abilities.
 * The concrete classes only set the ability ID, labels and the builder.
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
 * Class Astra_Get_Builder_Content_Ability
 *
 * Reads the content of header or footer builder components.
 *
 * @since 4.14.6
 */
abstract class Astra_Get_Builder_Content_Ability extends Astra_Abstract_Ability {
	/**
	 * Builder this ability reads: 'header' or 'footer'.
	 *
	 * @since 4.14.6
	 * @var string
	 */
	protected $builder = '';

	/**
	 * Get input schema.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'default'    => new stdClass(),
			'properties' => array(
				'component' => array(
					'type'        => 'string',
					'description' => sprintf(
						/* translators: %s: builder name */
						__( 'Optional %s component ID (e.g. "html-1", "button-1", "social-icons-1"). Leave empty to get every component.', 'astra' ),
						$this->builder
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
				'components' => array(
					'type'        => 'object',
					'description' => 'Component ID => { label, fields, content }.',
				),
			)
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @since 4.14.6
	 * @param array|object $args Input arguments.
	 * @return array
	 */
	public function execute( $args ) {
		// The schema default is an empty object, so a call with no input arrives as stdClass.
		$args = is_object( $args ) ? get_object_vars( $args ) : $args;

		$active = Astra_Builder_Content_Helper::check_builder_active();

		if ( is_wp_error( $active ) ) {
			return Astra_Abilities_Response::from_wp_error( $active );
		}

		$available = Astra_Builder_Content_Helper::get_components( $this->builder );
		$requested = isset( $args['component'] ) && is_string( $args['component'] ) && '' !== trim( $args['component'] )
			? array( strtolower( trim( $args['component'] ) ) )
			: array_keys( $available );

		$components = array();

		foreach ( $requested as $component ) {
			$content = Astra_Builder_Content_Helper::get_content( $this->builder, $component );

			if ( is_wp_error( $content ) ) {
				return Astra_Abilities_Response::from_wp_error( $content );
			}

			$parsed = Astra_Builder_Content_Helper::parse_component( $this->builder, $component );

			$components[ $component ] = array(
				'label'   => $available[ $component ],
				'fields'  => is_array( $parsed ) ? Astra_Builder_Content_Helper::get_fields_for_type( $parsed[0] ) : array(),
				'content' => $content,
			);
		}

		return Astra_Abilities_Response::success(
			/* translators: %s: builder name */
			sprintf( __( 'Retrieved %s builder component content successfully.', 'astra' ), $this->builder ),
			array( 'components' => $components )
		);
	}
}
