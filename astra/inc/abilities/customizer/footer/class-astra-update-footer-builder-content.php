<?php
/**
 * Update Footer Builder Content Ability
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
 * Class Astra_Update_Footer_Builder_Content
 *
 * @since 4.14.6
 */
class Astra_Update_Footer_Builder_Content extends Astra_Update_Builder_Content_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/update-footer-builder-content';
		$this->builder     = 'footer';
		$this->label       = __( 'Update Astra Footer Builder Content', 'astra' );
		$this->description = __( 'Updates the content of one Astra footer builder component: copyright text, HTML block content, button text and link, social icon links, or the menu shown in the footer menu. Use astra/update-footer-builder to place components and astra/update-footer-builder-design to style rows.', 'astra' );

		$this->meta = array(
			'tool_type' => 'write',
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
			'change footer copyright text',
			'set footer HTML 1 content',
			'update footer button text and link',
			'set footer facebook link',
			'hide twitter icon in footer',
			'assign main menu to footer menu',
		);
	}
}

Astra_Update_Footer_Builder_Content::register();
