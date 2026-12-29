<?php
/**
 * Update Builder Content Ability Base Class
 *
 * Shared base for the update header and footer builder content abilities.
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
 * Class Astra_Update_Builder_Content_Ability
 *
 * Updates the content of one header or footer builder component.
 *
 * @since 4.14.6
 */
abstract class Astra_Update_Builder_Content_Ability extends Astra_Abstract_Ability {
	/**
	 * Builder this ability writes: 'header' or 'footer'.
	 *
	 * @since 4.14.6
	 * @var string
	 */
	protected $builder = '';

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
	 * Link object schema shared by buttons and account links.
	 *
	 * @since 4.14.6
	 * @param string $description Field description.
	 * @return array
	 */
	protected function get_link_schema( $description ) {
		return array(
			'type'        => 'object',
			'description' => $description,
			'properties'  => array(
				'url'      => array(
					'type'        => 'string',
					'description' => __( 'Link URL.', 'astra' ),
				),
				'new_tab'  => array(
					'type'        => 'boolean',
					'description' => __( 'Open the link in a new tab.', 'astra' ),
				),
				'link_rel' => array(
					'type'        => 'string',
					'description' => __( 'Link rel attribute, e.g. "nofollow".', 'astra' ),
				),
			),
		);
	}

	/**
	 * Fields every builder supports.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	protected function get_common_properties() {
		return array(
			'component'    => array(
				'type'        => 'string',
				'description' => sprintf(
					/* translators: %s: get ability ID */
					__( 'Component ID to update. Call %s first to see the components available on this site and the fields each accepts.', 'astra' ),
					'astra/get-' . $this->builder . '-builder-content'
				),
			),
			'html'         => array(
				'type'        => 'string',
				'description' => __( 'HTML content for HTML and copyright components. Supports the [copyright], [current_year], [site_title] and [theme_author] shortcodes.', 'astra' ),
			),
			'text'         => array(
				'type'        => 'string',
				'description' => __( 'Button text, or the toggle button label.', 'astra' ),
			),
			'link'         => $this->get_link_schema( __( 'Button link. Only the given keys change.', 'astra' ) ),
			'social_items' => array(
				'type'        => 'array',
				'description' => __( 'Social icon items to change, matched by ID. Items not listed keep their values. New networks cannot be added here.', 'astra' ),
				'items'       => array(
					'type'       => 'object',
					'required'   => array( 'id' ),
					'properties' => array(
						'id'      => array(
							'type'        => 'string',
							'description' => __( 'Existing item ID, e.g. "facebook".', 'astra' ),
						),
						'url'     => array(
							'type'        => 'string',
							'description' => __( 'Profile URL.', 'astra' ),
						),
						'label'   => array(
							'type'        => 'string',
							'description' => __( 'Label text.', 'astra' ),
						),
						'enabled' => array(
							'type'        => 'boolean',
							'description' => __( 'Show or hide this network.', 'astra' ),
						),
					),
				),
			),
			'menu_id'      => array(
				'type'        => 'integer',
				'description' => __( 'WordPress menu ID to show in a menu component. Use 0 to clear it. Call astra/list-menus to see the menus.', 'astra' ),
			),
		);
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
			'properties' => $this->get_common_properties(),
			'required'   => array( 'component' ),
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
				'component' => array(
					'type'        => 'string',
					'description' => 'Updated component ID.',
				),
				'updated'   => array(
					'type'        => 'array',
					'description' => 'Fields that were saved.',
				),
				'content'   => array(
					'type'        => 'object',
					'description' => 'Component content after the update.',
				),
			)
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @since 4.14.6
	 * @param array $args Input arguments.
	 * @return array
	 */
	public function execute( $args ) {
		$component = isset( $args['component'] ) && is_string( $args['component'] ) ? strtolower( trim( $args['component'] ) ) : '';
		$result    = Astra_Builder_Content_Helper::update_content( $this->builder, $component, $args );

		if ( is_wp_error( $result ) ) {
			return Astra_Abilities_Response::from_wp_error( $result );
		}

		$content = Astra_Builder_Content_Helper::get_content( $this->builder, $component );

		return Astra_Abilities_Response::success(
			/* translators: 1: component ID, 2: comma-separated list of updated fields */
			sprintf( __( 'Updated %1$s: %2$s.', 'astra' ), $component, implode( ', ', $result['updated'] ) ),
			array(
				'component' => $component,
				'updated'   => $result['updated'],
				'content'   => is_wp_error( $content ) ? array() : $content,
			)
		);
	}
}
