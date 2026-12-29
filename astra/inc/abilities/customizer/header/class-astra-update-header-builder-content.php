<?php
/**
 * Update Header Builder Content Ability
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
 * Class Astra_Update_Header_Builder_Content
 *
 * @since 4.14.6
 */
class Astra_Update_Header_Builder_Content extends Astra_Update_Builder_Content_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/update-header-builder-content';
		$this->builder     = 'header';
		$this->label       = __( 'Update Astra Header Builder Content', 'astra' );
		$this->description = __( 'Updates the content of one Astra header builder component: HTML block content, button text and link, social icon links, the menu shown in a menu or off-canvas menu, account texts and links, or the toggle button label and icon. Use astra/update-header-builder to place components and astra/update-header-builder-design to style rows.', 'astra' );

		$this->meta = array(
			'tool_type' => 'write',
		);
	}

	/**
	 * Get input schema.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_input_schema() {
		$properties = array_merge(
			$this->get_common_properties(),
			array(
				'icon'            => array(
					'type'        => 'string',
					'enum'        => Astra_Builder_Content_Helper::$trigger_icons,
					'description' => __( 'Toggle button icon (mobile-trigger component).', 'astra' ),
				),
				'logged_in_text'  => array(
					'type'        => 'string',
					'description' => __( 'Account text shown to logged-in users when the login style is "text".', 'astra' ),
				),
				'logged_out_text' => array(
					'type'        => 'string',
					'description' => __( 'Account text shown to logged-out users when the logout style is "text".', 'astra' ),
				),
				'login_style'     => array(
					'type'        => 'string',
					'enum'        => Astra_Builder_Content_Helper::$login_styles,
					'description' => __( 'What logged-in users see: icon, avatar or text.', 'astra' ),
				),
				'logout_style'    => array(
					'type'        => 'string',
					'enum'        => Astra_Builder_Content_Helper::$logout_styles,
					'description' => __( 'What logged-out users see: nothing, icon or text.', 'astra' ),
				),
				'login_link'      => $this->get_link_schema( __( 'Account link for logged-in users. Only the given keys change.', 'astra' ) ),
				'logout_link'     => $this->get_link_schema( __( 'Account link for logged-out users. Only the given keys change.', 'astra' ) ),
			)
		);

		return array(
			'type'       => 'object',
			'properties' => $properties,
			'required'   => array( 'component' ),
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
			'change header button text to "Get Started"',
			'set header button link to /contact',
			'update header HTML 1 content',
			'set header instagram link',
			'assign main menu to primary header menu',
			'change account logged out text to "Sign in"',
			'set mobile menu toggle label to "Menu"',
		);
	}
}

Astra_Update_Header_Builder_Content::register();
