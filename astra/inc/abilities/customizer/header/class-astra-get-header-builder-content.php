<?php
/**
 * Get Header Builder Content Ability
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
 * Class Astra_Get_Header_Builder_Content
 *
 * @since 4.14.6
 */
class Astra_Get_Header_Builder_Content extends Astra_Get_Builder_Content_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/get-header-builder-content';
		$this->builder     = 'header';
		$this->label       = __( 'Get Astra Header Builder Content', 'astra' );
		$this->description = __( 'Retrieves the content of Astra header builder components available on this site: HTML blocks, buttons, social icons, menus, account and toggle button. Returns the fields and current values of each component.', 'astra' );
	}

	/**
	 * Get examples.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_examples() {
		return array(
			'get header content',
			'show header button text and link',
			'what does the header HTML block say',
			'get header social icon links',
			'which menu is in the header',
		);
	}
}

Astra_Get_Header_Builder_Content::register();
