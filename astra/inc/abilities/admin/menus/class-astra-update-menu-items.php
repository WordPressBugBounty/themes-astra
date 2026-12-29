<?php
/**
 * Update Menu Items Ability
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
 * Class Astra_Update_Menu_Items
 *
 * @since 4.14.6
 */
class Astra_Update_Menu_Items extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @since 4.14.6
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/update-menu-items';
		$this->label       = __( 'Update Navigation Menu Items', 'astra' );
		$this->description = __( 'Adds, edits, nests and reorders the items of one navigation menu in a single call. Leave out id to add an item, or pass id to edit or move an existing one. Items not listed keep their settings and are never removed. If any item is invalid, nothing is saved. Call astra/list-menus with menu_id first to see the current items.', 'astra' );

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
			'required'   => array( 'menu_id', 'items' ),
			'properties' => array(
				'menu_id' => array(
					'type'        => 'integer',
					'description' => __( 'ID of the menu to change.', 'astra' ),
				),
				'items'   => array(
					'type'        => 'array',
					'minItems'    => 1,
					'maxItems'    => 200,
					'description' => __( 'Items to add or edit, applied in the given order. Up to 200 per call.', 'astra' ),
					'items'       => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'id'         => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'description' => __( 'Existing menu item ID to edit. Leave out to add a new item.', 'astra' ),
							),
							'type'       => array(
								'type'        => 'string',
								'enum'        => array( 'post_type', 'taxonomy', 'custom' ),
								'description' => __( 'New items only. "post_type" for a page, post or other content, "taxonomy" for a category, tag or other term, "custom" for a link.', 'astra' ),
							),
							'object_id'  => array(
								'type'        => 'integer',
								'description' => __( 'New items only. ID of the published page, post or term to link to.', 'astra' ),
							),
							'title'      => array(
								'type'        => 'string',
								'description' => __( 'Menu label. Required for custom links. Leave out on other new items to use the page, post or term title.', 'astra' ),
							),
							'url'        => array(
								'type'        => 'string',
								'description' => __( 'Link URL. Custom links only.', 'astra' ),
							),
							'new_tab'    => array(
								'type'        => 'boolean',
								'description' => __( 'Open the link in a new tab.', 'astra' ),
							),
							'parent_id'  => array(
								'type'        => 'integer',
								'minimum'     => 0,
								'description' => __( 'Existing menu item ID to nest this item under. Use 0 for the top level.', 'astra' ),
							),
							'ref'        => array(
								'type'        => 'string',
								'description' => __( 'Temporary name for this item, so later items in the same call can nest under it with parent_ref.', 'astra' ),
							),
							'parent_ref' => array(
								'type'        => 'string',
								'description' => __( 'The ref of an earlier item in this call to nest this item under.', 'astra' ),
							),
							'position'   => array(
								'type'        => 'integer',
								'minimum'     => 1,
								'description' => __( 'Position among the items with the same parent, starting at 1. New items go last when left out.', 'astra' ),
							),
						),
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
				'menu_id' => array(
					'type'        => 'integer',
					'description' => 'Updated menu ID.',
				),
				'added'   => array(
					'type'        => 'array',
					'description' => 'IDs of the new items.',
				),
				'updated' => array(
					'type'        => 'array',
					'description' => 'IDs of the existing items that were edited or changed place in the menu order.',
				),
				'items'   => array(
					'type'        => 'array',
					'description' => 'All items of the menu after the update, in display order.',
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
			'add the About page to the main menu',
			'add a Contact link to the menu',
			'move Services to the second position',
			'nest Team under About',
			'rename the Blog menu item to News',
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
		$menu = Astra_Menus_Helper::get_menu( isset( $args['menu_id'] ) ? $args['menu_id'] : 0 );

		if ( is_wp_error( $menu ) ) {
			return Astra_Abilities_Response::from_wp_error( $menu );
		}

		if ( empty( $args['items'] ) || ! is_array( $args['items'] ) ) {
			return Astra_Abilities_Response::error( __( 'Give at least one item to add or edit.', 'astra' ) );
		}

		$result = Astra_Menus_Helper::update_items( $menu->term_id, $args['items'] );

		if ( is_wp_error( $result ) ) {
			return Astra_Abilities_Response::from_wp_error( $result );
		}

		return Astra_Abilities_Response::success(
			/* translators: 1: menu name, 2: number of added items, 3: number of updated items */
			sprintf( __( 'Updated menu "%1$s": %2$d added, %3$d updated.', 'astra' ), Astra_Menus_Helper::decode( $menu->name ), count( $result['added'] ), count( $result['updated'] ) ),
			array(
				'menu_id' => $menu->term_id,
				'added'   => $result['added'],
				'updated' => $result['updated'],
				'items'   => Astra_Menus_Helper::get_items( $menu->term_id ),
			)
		);
	}
}

Astra_Update_Menu_Items::register();
