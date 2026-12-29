<?php
/**
 * Get Footer Builder Content Ability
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
 * Class Astra_Get_Footer_Builder_Content
 *
 * @since 4.14.6
 */
class Astra_Get_Footer_Builder_Content extends Astra_Get_Builder_Content_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/get-footer-builder-content';
		$this->builder     = 'footer';
		$this->label       = __( 'Get Astra Footer Builder Content', 'astra' );
		$this->description = __( 'Retrieves the content of Astra footer builder components available on this site: copyright, HTML blocks, buttons, social icons and footer menu. Returns the fields and current values of each component.', 'astra' );
	}

	/**
	 * Get examples.
	 *
	 * @since 4.14.6
	 * @return array
	 */
	public function get_examples() {
		return array(
			'get footer content',
			'show footer button text and link',
			'what does the footer HTML block say',
			'get footer social icon links',
			'which menu is in the footer',
		);
	}
}

Astra_Get_Footer_Builder_Content::register();
