<?php
/**
 * Get Global Buttons Ability
 *
 * @package Astra
 * @subpackage Abilities
 * @since 4.12.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Astra_Get_Global_Buttons
 */
class Astra_Get_Global_Buttons extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/get-global-buttons';
		$this->label       = __( 'Get Astra Global Buttons', 'astra' );
		$this->description = __( 'Retrieves the current Astra theme global button settings for both primary and secondary buttons including text colors, background colors, border colors, padding, border width, border radius, and typography (font family, weight, size, line height, letter spacing, text transform, text decoration).', 'astra' );
		$this->category    = 'astra';
	}

	/**
	 * Get input schema.
	 *
	 * @return array
	 */
	public function get_input_schema() {
		return array();
	}

	/**
	 * Get output schema.
	 *
	 * @return array
	 */
	public function get_output_schema() {
		$button_schema = array(
			'type'        => 'object',
			'description' => __( 'Button settings object.', 'astra' ),
			'properties'  => array(
				'preset'                 => array(
					'type'        => 'string',
					'description' => __( 'Button preset style key.', 'astra' ),
				),
				'preset_label'           => array(
					'type'        => 'string',
					'description' => __( 'Human-readable preset label.', 'astra' ),
				),
				'text_color'             => array(
					'type'        => 'string',
					'description' => __( 'Button text color.', 'astra' ),
				),
				'text_hover_color'       => array(
					'type'        => 'string',
					'description' => __( 'Button text hover color.', 'astra' ),
				),
				'background_color'       => array(
					'type'        => 'string',
					'description' => __( 'Button background color.', 'astra' ),
				),
				'background_hover_color' => array(
					'type'        => 'string',
					'description' => __( 'Button background hover color.', 'astra' ),
				),
				'border_color'           => array(
					'type'        => 'string',
					'description' => __( 'Button border color.', 'astra' ),
				),
				'border_hover_color'     => array(
					'type'        => 'string',
					'description' => __( 'Button border hover color.', 'astra' ),
				),
				'padding'                => array(
					'type'        => 'object',
					'description' => __( 'Button padding values.', 'astra' ),
				),
				'border_width'           => array(
					'type'        => 'object',
					'description' => __( 'Button border width values.', 'astra' ),
				),
				'border_radius'          => array(
					'type'        => 'object',
					'description' => __( 'Button border radius values.', 'astra' ),
				),
				'font_family'            => array(
					'type'        => 'string',
					'description' => __( 'Button font family. "inherit" uses the body font.', 'astra' ),
				),
				'font_weight'            => array(
					'type'        => 'string',
					'description' => __( 'Button font weight.', 'astra' ),
				),
				'font_size'              => array(
					'type'        => 'object',
					'description' => __( 'Responsive button font size. Keys: desktop, tablet, mobile, desktop-unit, tablet-unit, mobile-unit.', 'astra' ),
				),
				'font_extras'            => array(
					'type'        => 'object',
					'description' => __( 'Additional button typography settings. Keys: line-height, line-height-unit, letter-spacing, letter-spacing-unit, text-transform, text-decoration. To change them, send the matching update inputs (line_height, line_height_unit, letter_spacing, letter_spacing_unit, text_transform, text_decoration).', 'astra' ),
				),
			),
		);

		return $this->build_output_schema(
			array(
				'primary_button'    => $button_schema,
				'secondary_button'  => $button_schema,
				'available_presets' => array(
					'type'        => 'object',
					'description' => __( 'Available button preset options.', 'astra' ),
				),
			)
		);
	}

	/**
	 * Get examples.
	 *
	 * @return array
	 */
	public function get_examples() {
		return array(
			'get current button settings',
			'show global button styles',
			'view primary button colors',
			'display secondary button settings',
			'get button text colors',
			'show button background colors',
			'view button border colors',
			'display button padding settings',
			'get button border radius',
			'show button border width',
			'view current button preset',
			'display primary button configuration',
			'get secondary button colors',
			'show all button settings',
			'view button style configuration',
			'display global button options',
			'get primary and secondary buttons',
			'show button color scheme',
			'view button spacing settings',
			'display button border settings',
			'get button font family',
			'show button font size',
			'view button typography',
			'get current button styles',
			'show button design settings',
			'view button appearance',
			'display theme button settings',
			'get button preset style',
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @param array $args Input arguments.
	 * @return array Result array.
	 */
	public function execute( $args ) {
		$preset_labels = array(
			'button_01' => 'Button 01 - Square',
			'button_02' => 'Button 02 - Rounded',
			'button_03' => 'Button 03 - Pill',
			'button_04' => 'Button 04 - Square Outline',
			'button_05' => 'Button 05 - Rounded Outline',
			'button_06' => 'Button 06 - Pill Outline',
		);

		$primary_preset   = astra_get_option( 'button-preset-style', '' );
		$secondary_preset = astra_get_option( 'secondary-button-preset-style', '' );

		return Astra_Abilities_Response::success(
			__( 'Retrieved global button settings successfully.', 'astra' ),
			array(
				'primary_button'    => array(
					'preset'                 => $primary_preset,
					'preset_label'           => isset( $preset_labels[ $primary_preset ] ) ? $preset_labels[ $primary_preset ] : '',
					'text_color'             => astra_get_option( 'button-color', '' ),
					'text_hover_color'       => astra_get_option( 'button-h-color', '' ),
					'background_color'       => astra_get_option( 'button-bg-color', '' ),
					'background_hover_color' => astra_get_option( 'button-bg-h-color', '' ),
					'border_color'           => astra_get_option( 'theme-button-border-group-border-color', '' ),
					'border_hover_color'     => astra_get_option( 'theme-button-border-group-border-h-color', '' ),
					'padding'                => astra_get_option( 'theme-button-padding', array() ),
					'border_width'           => astra_get_option( 'theme-button-border-group-border-size', array() ),
					'border_radius'          => astra_get_option( 'button-radius-fields', array() ),
					'font_family'            => (string) astra_get_option( 'font-family-button', '' ),
					'font_weight'            => (string) astra_get_option( 'font-weight-button', '' ),
					'font_size'              => $this->get_array_option( 'font-size-button' ),
					'font_extras'            => $this->get_array_option( 'font-extras-button' ),
				),
				'secondary_button'  => array(
					'preset'                 => $secondary_preset,
					'preset_label'           => isset( $preset_labels[ $secondary_preset ] ) ? $preset_labels[ $secondary_preset ] : '',
					'text_color'             => astra_get_option( 'secondary-button-color', '' ),
					'text_hover_color'       => astra_get_option( 'secondary-button-h-color', '' ),
					'background_color'       => astra_get_option( 'secondary-button-bg-color', '' ),
					'background_hover_color' => astra_get_option( 'secondary-button-bg-h-color', '' ),
					'border_color'           => astra_get_option( 'secondary-theme-button-border-group-border-color', '' ),
					'border_hover_color'     => astra_get_option( 'secondary-theme-button-border-group-border-h-color', '' ),
					'padding'                => astra_get_option( 'secondary-theme-button-padding', array() ),
					'border_width'           => astra_get_option( 'secondary-theme-button-border-group-border-size', array() ),
					'border_radius'          => astra_get_option( 'secondary-button-radius-fields', array() ),
					'font_family'            => (string) astra_get_option( 'secondary-font-family-button', '' ),
					'font_weight'            => (string) astra_get_option( 'secondary-font-weight-button', '' ),
					'font_size'              => $this->get_array_option( 'secondary-font-size-button' ),
					'font_extras'            => $this->get_array_option( 'secondary-font-extras-button' ),
				),
				'available_presets' => $preset_labels,
			)
		);
	}

	/**
	 * Get an option that holds a map, as an array.
	 *
	 * @since 4.14.7
	 * @param string $option_key Option key.
	 * @return array
	 */
	private function get_array_option( $option_key ) {
		$value = astra_get_option( $option_key, array() );

		return is_array( $value ) ? $value : array();
	}
}

Astra_Get_Global_Buttons::register();
