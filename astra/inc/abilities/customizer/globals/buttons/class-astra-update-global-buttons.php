<?php
/**
 * Update Global Buttons Ability
 *
 * @package Astra
 * @subpackage Abilities
 * @since 4.12.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Astra_Update_Global_Buttons
 */
class Astra_Update_Global_Buttons extends Astra_Abstract_Ability {
	/**
	 * Configure the ability.
	 *
	 * @return void
	 */
	public function configure() {
		$this->id          = 'astra/update-global-buttons';
		$this->category    = 'astra';
		$this->label       = __( 'Update Astra Global Buttons', 'astra' );
		$this->description = __( 'Updates the Astra theme global button settings for primary and/or secondary buttons. You can set button presets, text colors, background colors, border colors, padding, border width, border radius, and typography (font family, weight, size, line height, letter spacing, text transform, text decoration).', 'astra' );

		$this->meta = array(
			'tool_type' => 'write',
		);
	}

	/**
	 * Get tool type.
	 *
	 * @return string
	 */
	public function get_tool_type() {
		return 'write';
	}

	/**
	 * Get input schema.
	 *
	 * @return array
	 */
	public function get_input_schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'button_type'            => array(
					'type'        => 'string',
					'description' => __( 'Which button to update: "primary", "secondary", or "both".', 'astra' ),
					'enum'        => array( 'primary', 'secondary', 'both' ),
				),
				'preset'                 => array(
					'type'        => 'string',
					'description' => __( 'Button preset style to apply. Options: "button_01" (Square), "button_02" (Rounded), "button_03" (Pill), "button_04" (Square Outline), "button_05" (Rounded Outline), "button_06" (Pill Outline).', 'astra' ),
					'enum'        => array( 'button_01', 'button_02', 'button_03', 'button_04', 'button_05', 'button_06' ),
				),
				'text_color'             => array(
					'type'        => 'string',
					'description' => __( 'Button text color in hex, rgb, or rgba format (e.g., "#ffffff", "rgb(255,255,255)").', 'astra' ),
				),
				'text_hover_color'       => array(
					'type'        => 'string',
					'description' => __( 'Button text hover color in hex, rgb, or rgba format.', 'astra' ),
				),
				'background_color'       => array(
					'type'        => 'string',
					'description' => __( 'Button background color in hex, rgb, or rgba format.', 'astra' ),
				),
				'background_hover_color' => array(
					'type'        => 'string',
					'description' => __( 'Button background hover color in hex, rgb, or rgba format.', 'astra' ),
				),
				'border_color'           => array(
					'type'        => 'string',
					'description' => __( 'Button border color in hex, rgb, or rgba format.', 'astra' ),
				),
				'border_hover_color'     => array(
					'type'        => 'string',
					'description' => __( 'Button border hover color in hex, rgb, or rgba format.', 'astra' ),
				),
				'padding'                => array(
					'type'        => 'object',
					'description' => __( 'Button padding. Provide an object with desktop/tablet/mobile and top/right/bottom/left values.', 'astra' ),
				),
				'border_width'           => array(
					'type'        => 'object',
					'description' => __( 'Button border width. Provide an object with top/right/bottom/left values.', 'astra' ),
				),
				'border_radius'          => array(
					'type'        => 'object',
					'description' => __( 'Button border radius. Provide an object with desktop/tablet/mobile and top/right/bottom/left values.', 'astra' ),
				),
				'font_family'            => array(
					'type'        => 'string',
					'description' => __( 'Button font family name (e.g., "Inter", "Roboto"), or "inherit" to use the body font.', 'astra' ),
				),
				'font_weight'            => array(
					'type'        => 'string',
					'description' => __( 'Button font weight (e.g., "400", "500", "700"), or "inherit".', 'astra' ),
				),
				'font_size'              => array(
					'type'                 => 'object',
					'description'          => __( 'Button font size with separate numeric values and unit strings. Parse user input: "20px" becomes desktop:"20", desktop-unit:"px". Devices left out keep their current value.', 'astra' ),
					'additionalProperties' => false,
					'properties'           => array(
						'desktop'      => array(
							'type'        => 'string',
							'description' => __( 'Numeric value as string (e.g., "16" not "16px").', 'astra' ),
						),
						'tablet'       => array(
							'type'        => 'string',
							'description' => __( 'Numeric value as string.', 'astra' ),
						),
						'mobile'       => array(
							'type'        => 'string',
							'description' => __( 'Numeric value as string.', 'astra' ),
						),
						'desktop-unit' => array(
							'type'        => 'string',
							'description' => __( 'Unit only: px, em, rem, or vw.', 'astra' ),
							'enum'        => array( 'px', 'em', 'rem', 'vw' ),
						),
						'tablet-unit'  => array(
							'type'        => 'string',
							'description' => __( 'Unit only: px, em, rem, or vw.', 'astra' ),
							'enum'        => array( 'px', 'em', 'rem', 'vw' ),
						),
						'mobile-unit'  => array(
							'type'        => 'string',
							'description' => __( 'Unit only: px, em, rem, or vw.', 'astra' ),
							'enum'        => array( 'px', 'em', 'rem', 'vw' ),
						),
					),
				),
				'line_height'            => array(
					'type'        => 'string',
					'description' => __( 'Button text line height as a number without a unit (e.g., "1.2"). An empty string clears it.', 'astra' ),
				),
				'line_height_unit'       => array(
					'type'        => 'string',
					'description' => __( 'Line height unit: em, px, or rem. An empty string means a unitless multiplier.', 'astra' ),
					'enum'        => array( 'em', 'px', 'rem', '' ),
				),
				'text_transform'         => array(
					'type'        => 'string',
					'description' => __( 'Button text transform (uppercase, lowercase, capitalize, none). An empty string clears it.', 'astra' ),
					'enum'        => array( 'uppercase', 'lowercase', 'capitalize', 'none', '' ),
				),
				'letter_spacing'         => array(
					'type'        => 'string',
					'description' => __( 'Button letter spacing as a number without a unit (e.g., "1"). An empty string clears it.', 'astra' ),
				),
				'letter_spacing_unit'    => array(
					'type'        => 'string',
					'description' => __( 'Letter spacing unit: px, em, or rem.', 'astra' ),
					'enum'        => array( 'px', 'em', 'rem' ),
				),
				'text_decoration'        => array(
					'type'        => 'string',
					'description' => __( 'Button text decoration (underline, line-through, initial). An empty string clears it.', 'astra' ),
					'enum'        => array( 'underline', 'line-through', 'initial', '' ),
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * Get examples.
	 *
	 * @return array
	 */
	public function get_examples() {
		return array(
			'change button background color to red',
			'make button background red',
			'set button background to red',
			'change button color to blue',
			'set primary button background to green',
			'change primary button to red',
			'update button text color to white',
			'change primary button to rounded',
			'make button rounded',
			'set button to pill style',
			'update button border color to blue',
			'set button hover color to red',
			'update secondary button colors',
			'change secondary button background',
			'set both buttons to red',
			'update primary button padding',
			'set button border radius',
			'change button to outline style',
			'update global button styles',
			'change button font to Inter',
			'set button font size to 18px',
			'make button text uppercase',
			'set button font weight to 700',
			'update button letter spacing',
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @param array $args Input arguments.
	 * @return array Result array.
	 */
	public function execute( $args ) {
		$button_type = isset( $args['button_type'] ) ? sanitize_text_field( $args['button_type'] ) : 'primary';
		$valid_types = array( 'primary', 'secondary', 'both' );
		if ( ! in_array( $button_type, $valid_types, true ) ) {
			return Astra_Abilities_Response::error(
				/* translators: %s: button type value */
				sprintf( __( 'Invalid button_type: %s.', 'astra' ), $button_type ),
				__( 'Valid options: primary, secondary, both', 'astra' )
			);
		}

		// Checked before anything is saved, so a bad value does not leave a partial update.
		$typography_error = $this->validate_typography( $args );
		if ( '' !== $typography_error ) {
			return Astra_Abilities_Response::error(
				$typography_error,
				__( 'Send numbers without a unit (e.g., font_size.desktop "20" with desktop-unit "px") and use the listed options for weight, units, text transform and text decoration.', 'astra' )
			);
		}

		$updated         = false;
		$update_messages = array();

		if ( isset( $args['preset'] ) && ! empty( $args['preset'] ) ) {
			$preset        = sanitize_text_field( $args['preset'] );
			$valid_presets = array( 'button_01', 'button_02', 'button_03', 'button_04', 'button_05', 'button_06' );
			if ( ! in_array( $preset, $valid_presets, true ) ) {
				return Astra_Abilities_Response::error(
					/* translators: %s: preset value */
					sprintf( __( 'Invalid preset: %s.', 'astra' ), $preset ),
					__( 'Valid options: button_01, button_02, button_03, button_04, button_05, button_06', 'astra' )
				);
			}

			$preset_labels = array(
				'button_01' => 'Button 01 - Square',
				'button_02' => 'Button 02 - Rounded',
				'button_03' => 'Button 03 - Pill',
				'button_04' => 'Button 04 - Square Outline',
				'button_05' => 'Button 05 - Rounded Outline',
				'button_06' => 'Button 06 - Pill Outline',
			);

			if ( in_array( $button_type, array( 'primary', 'both' ), true ) ) {
				astra_update_option( 'button-preset-style', $preset );
				$updated           = true;
				$update_messages[] = sprintf( 'Primary button preset set to %s', $preset_labels[ $preset ] );
			}

			if ( in_array( $button_type, array( 'secondary', 'both' ), true ) ) {
				astra_update_option( 'secondary-button-preset-style', $preset );
				$updated           = true;
				$update_messages[] = sprintf( 'Secondary button preset set to %s', $preset_labels[ $preset ] );
			}
		}

		$color_fields = array(
			'text_color'             => array(
				'primary'   => 'button-color',
				'secondary' => 'secondary-button-color',
				'label'     => 'Text color',
			),
			'text_hover_color'       => array(
				'primary'   => 'button-h-color',
				'secondary' => 'secondary-button-h-color',
				'label'     => 'Text hover color',
			),
			'background_color'       => array(
				'primary'   => 'button-bg-color',
				'secondary' => 'secondary-button-bg-color',
				'label'     => 'Background color',
			),
			'background_hover_color' => array(
				'primary'   => 'button-bg-h-color',
				'secondary' => 'secondary-button-bg-h-color',
				'label'     => 'Background hover color',
			),
			'border_color'           => array(
				'primary'   => 'theme-button-border-group-border-color',
				'secondary' => 'secondary-theme-button-border-group-border-color',
				'label'     => 'Border color',
			),
			'border_hover_color'     => array(
				'primary'   => 'theme-button-border-group-border-h-color',
				'secondary' => 'secondary-theme-button-border-group-border-h-color',
				'label'     => 'Border hover color',
			),
		);

		foreach ( $color_fields as $field_key => $field_config ) {
			if ( isset( $args[ $field_key ] ) && ! empty( $args[ $field_key ] ) ) {
				$color_value = sanitize_text_field( $args[ $field_key ] );

				if ( in_array( $button_type, array( 'primary', 'both' ), true ) ) {
					astra_update_option( $field_config['primary'], $color_value );
					$updated      = true;
					$button_label = 'both' === $button_type ? 'Primary button' : 'Button';

					$update_messages[] = sprintf( '%s %s set', $button_label, $field_config['label'] );
				}

				if ( in_array( $button_type, array( 'secondary', 'both' ), true ) ) {
					astra_update_option( $field_config['secondary'], $color_value );
					$updated      = true;
					$button_label = 'both' === $button_type ? 'Secondary button' : 'Button';

					$update_messages[] = sprintf( '%s %s set', $button_label, $field_config['label'] );
				}
			}
		}

		$spacing_fields = array(
			'padding'       => array(
				'primary'   => 'theme-button-padding',
				'secondary' => 'secondary-theme-button-padding',
				'label'     => 'Padding',
			),
			'border_width'  => array(
				'primary'   => 'theme-button-border-group-border-size',
				'secondary' => 'secondary-theme-button-border-group-border-size',
				'label'     => 'Border width',
			),
			'border_radius' => array(
				'primary'   => 'button-radius-fields',
				'secondary' => 'secondary-button-radius-fields',
				'label'     => 'Border radius',
			),
		);

		foreach ( $spacing_fields as $field_key => $field_config ) {
			if ( isset( $args[ $field_key ] ) && is_array( $args[ $field_key ] ) ) {
				$spacing_value = $args[ $field_key ];

				if ( in_array( $button_type, array( 'primary', 'both' ), true ) ) {
					astra_update_option( $field_config['primary'], $spacing_value );
					$updated      = true;
					$button_label = 'both' === $button_type ? 'Primary button' : 'Button';

					$update_messages[] = sprintf( '%s %s updated', $button_label, $field_config['label'] );
				}

				if ( in_array( $button_type, array( 'secondary', 'both' ), true ) ) {
					astra_update_option( $field_config['secondary'], $spacing_value );
					$updated      = true;
					$button_label = 'both' === $button_type ? 'Secondary button' : 'Button';

					$update_messages[] = sprintf( '%s %s updated', $button_label, $field_config['label'] );
				}
			}
		}

		$typography_messages = $this->update_typography( $args, $button_type );
		if ( ! empty( $typography_messages ) ) {
			$updated         = true;
			$update_messages = array_merge( $update_messages, $typography_messages );
		}

		if ( ! $updated ) {
			return Astra_Abilities_Response::error(
				__( 'No changes specified.', 'astra' ),
				__( 'Please provide at least one button property to update (preset, colors, padding, border_width, border_radius, or typography).', 'astra' )
			);
		}

		$message = implode( ', ', $update_messages ) . '.';

		return Astra_Abilities_Response::success(
			$message,
			array(
				'button_type' => $button_type,
				'updated'     => true,
			)
		);
	}

	/**
	 * Check the typography fields present in the input.
	 *
	 * @since 4.14.7
	 * @param array $args Input arguments.
	 * @return string Error message, or an empty string when the input is valid.
	 */
	private function validate_typography( $args ) {
		$weights = array( 'inherit', 'normal', 'bold', '100', '200', '300', '400', '500', '600', '700', '800', '900' );
		$weight  = isset( $args['font_weight'] ) && is_scalar( $args['font_weight'] ) ? sanitize_text_field( (string) $args['font_weight'] ) : '';

		if ( '' !== $weight && ! in_array( $weight, $weights, true ) ) {
			/* translators: %s: font weight value */
			return sprintf( __( 'Invalid font_weight: %s. Valid options: inherit, normal, bold, 100 to 900.', 'astra' ), $weight );
		}

		$numbers = array(
			'line_height'    => isset( $args['line_height'] ) ? $args['line_height'] : '',
			'letter_spacing' => isset( $args['letter_spacing'] ) ? $args['letter_spacing'] : '',
		);
		$options = array(
			'line_height_unit'    => array( 'em', 'px', 'rem', '' ),
			'letter_spacing_unit' => array( 'px', 'em', 'rem' ),
			'text_transform'      => array( 'uppercase', 'lowercase', 'capitalize', 'none', '' ),
			'text_decoration'     => array( 'underline', 'line-through', 'initial', '' ),
		);

		if ( isset( $args['font_size'] ) && is_array( $args['font_size'] ) ) {
			foreach ( $args['font_size'] as $key => $value ) {
				if ( in_array( $key, array( 'desktop', 'tablet', 'mobile' ), true ) ) {
					$numbers[ 'font_size.' . $key ] = $value;
				} elseif ( in_array( $key, array( 'desktop-unit', 'tablet-unit', 'mobile-unit' ), true ) && ! in_array( $value, array( 'px', 'em', 'rem', 'vw' ), true ) ) {
					/* translators: %s: field name */
					return sprintf( __( 'Invalid %s. Valid options: px, em, rem, vw.', 'astra' ), 'font_size.' . $key );
				}
			}
		}

		foreach ( $numbers as $field => $value ) {
			if ( '' !== $value && ! is_numeric( $value ) ) {
				/* translators: %s: field name */
				return sprintf( __( 'Invalid %s: send a number without a unit.', 'astra' ), $field );
			}
		}

		foreach ( $options as $field => $valid ) {
			if ( isset( $args[ $field ] ) && ! in_array( $args[ $field ], $valid, true ) ) {
				/* translators: 1: field name, 2: valid options */
				return sprintf( __( 'Invalid %1$s. Valid options: %2$s.', 'astra' ), $field, implode( ', ', array_filter( $valid ) ) );
			}
		}

		return '';
	}

	/**
	 * Save the typography fields present in the input.
	 *
	 * @since 4.14.7
	 * @param array  $args        Input arguments.
	 * @param string $button_type primary, secondary or both.
	 * @return array<int, string> Update messages.
	 */
	private function update_typography( $args, $button_type ) {
		$messages = array();
		$prefixes = array(
			'primary'   => '',
			'secondary' => 'secondary-',
		);
		$extras   = array(
			'line_height'         => 'line-height',
			'line_height_unit'    => 'line-height-unit',
			'letter_spacing'      => 'letter-spacing',
			'letter_spacing_unit' => 'letter-spacing-unit',
			'text_transform'      => 'text-transform',
			'text_decoration'     => 'text-decoration',
		);

		$font_family = isset( $args['font_family'] ) && is_scalar( $args['font_family'] ) ? $this->format_font_family( (string) $args['font_family'] ) : '';
		$font_weight = isset( $args['font_weight'] ) && is_scalar( $args['font_weight'] ) ? sanitize_text_field( (string) $args['font_weight'] ) : '';
		$font_size   = isset( $args['font_size'] ) && is_array( $args['font_size'] ) ? Astra_Abilities_Helper::sanitize_responsive_typo( $args['font_size'] ) : array();

		foreach ( $prefixes as $type => $prefix ) {
			if ( ! in_array( $button_type, array( $type, 'both' ), true ) ) {
				continue;
			}

			$button_label = 'both' === $button_type ? ucfirst( $type ) . ' button' : 'Button';

			if ( '' !== $font_family ) {
				astra_update_option( $prefix . 'font-family-button', $font_family );
				$messages[] = sprintf( '%s font family set', $button_label );
			}

			if ( '' !== $font_weight ) {
				astra_update_option( $prefix . 'font-weight-button', $font_weight );
				$messages[] = sprintf( '%s font weight set', $button_label );
			}

			if ( ! empty( $font_size ) ) {
				astra_update_option( $prefix . 'font-size-button', array_merge( $this->get_saved_array( $prefix . 'font-size-button' ), $font_size ) );
				$messages[] = sprintf( '%s font size updated', $button_label );
			}

			$font_extras = $this->get_saved_array( $prefix . 'font-extras-button' );
			$has_extras  = false;

			foreach ( $extras as $field => $key ) {
				if ( isset( $args[ $field ] ) ) {
					$font_extras[ $key ] = sanitize_text_field( $args[ $field ] );
					$has_extras          = true;
				}
			}

			if ( $has_extras ) {
				astra_update_option( $prefix . 'font-extras-button', $font_extras );
				$messages[] = sprintf( '%s text style updated', $button_label );
			}
		}

		return $messages;
	}

	/**
	 * Format a font family the way the Customizer font control saves it.
	 *
	 * @since 4.14.7
	 * @param string $font_family Font family name or stack.
	 * @return string Stored value, or an empty string when no family was given.
	 */
	private function format_font_family( $font_family ) {
		$font_family = sanitize_text_field( $font_family );

		// A full font stack is stored as given.
		if ( false !== strpos( $font_family, ',' ) ) {
			return $font_family;
		}

		$font_family = trim( $font_family, " '\"" );

		if ( '' === $font_family || 'inherit' === strtolower( $font_family ) ) {
			return '' === $font_family ? '' : 'inherit';
		}

		// System fonts are stored by name; their fallback stack is added when the CSS is built.
		$system_fonts = Astra_Font_Families::get_system_fonts();
		if ( isset( $system_fonts[ $font_family ] ) ) {
			return $font_family;
		}

		$google_fonts = Astra_Font_Families::get_google_fonts();
		$category     = isset( $google_fonts[ $font_family ][1] ) && is_string( $google_fonts[ $font_family ][1] ) ? $google_fonts[ $font_family ][1] : 'sans-serif';

		return "'" . $font_family . "', " . $category;
	}

	/**
	 * Get an array option as saved, or its default when it was never saved.
	 *
	 * @since 4.14.7
	 * @param string $option_key Option key.
	 * @return array
	 */
	private function get_saved_array( $option_key ) {
		// astra_get_option() keeps the values read at the start of the request, so read what is saved.
		$saved = astra_get_raw_options();
		$value = is_array( $saved ) && isset( $saved[ $option_key ] ) && is_array( $saved[ $option_key ] ) ? $saved[ $option_key ] : astra_get_option( $option_key, array() );

		return is_array( $value ) ? $value : array();
	}
}

Astra_Update_Global_Buttons::register();
