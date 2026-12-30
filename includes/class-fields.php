<?php
/**
 * Form fields shared by the banner editor and the settings page.
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Fields
 *
 * Every field takes the name of the array it belongs to
 * (bloom_desktop_announcement_bar for a banner, bloom_desktop_announcement_bar_settings
 * for the settings) and carries data-option="key", which the admin script
 * reads to build the live preview.
 */
class Bloom_Desktop_Announcement_Bar_Fields {

	/**
	 * Name attribute of an option.
	 *
	 * @param string $name Array name.
	 * @param string $key  Option key.
	 * @return string Name.
	 */
	public static function name( $name, $key ) {
		return $name . '[' . $key . ']';
	}

	/**
	 * ID attribute of an option.
	 *
	 * @param string $name Array name.
	 * @param string $key  Option key.
	 * @return string ID.
	 */
	public static function id( $name, $key ) {
		return $name . '_' . $key;
	}

	/**
	 * Attribute that shows a field only when another one has one of some values.
	 *
	 * @param string $condition Option key and values, as "style:gradient" or "position:top,sticky".
	 * @return string Attribute, with a leading space, or nothing.
	 */
	public static function show_if( $condition ) {
		if ( $condition ) {
			echo ' data-show-if="' . esc_attr( $condition ) . '"';
		}
	}

	/**
	 * Open a boxed group of fields.
	 *
	 * @param string $id        Group key, for the heading's ID.
	 * @param string $title     Heading.
	 * @param string $condition Optional show_if() condition.
	 */
	public static function section_start( $id, $title, $condition = '' ) {
		$heading_id = 'bloom-desktop-announcement-bar-section-' . $id;
		?>
		<div class="bloom-desktop-announcement-bar-section" role="group" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>"<?php self::show_if( $condition ); ?>>
			<h4 class="bloom-desktop-announcement-bar-section-title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $title ); ?></h4>
		<?php
	}

	/**
	 * Close a group opened with section_start().
	 */
	public static function section_end() {
		echo '</div>';
	}

	/**
	 * Render a select.
	 *
	 * @param string $name        Array name.
	 * @param string $key         Option key.
	 * @param string $label       Field label.
	 * @param array  $choices     Labels keyed by value.
	 * @param string $current     Current value.
	 * @param string $description Optional help text.
	 * @param string $condition   Optional show_if() condition.
	 */
	public static function select( $name, $key, $label, $choices, $current, $description = '', $condition = '' ) {
		$id = self::id( $name, $key );
		?>
		<div class="bloom-desktop-announcement-bar-field"<?php self::show_if( $condition ); ?>>
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $name, $key ) ); ?>" data-option="<?php echo esc_attr( $key ); ?>"<?php echo $description ? ' aria-describedby="' . esc_attr( $id ) . '-description"' : ''; ?>>
				<?php foreach ( $choices as $value => $choice ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $current, (string) $value ); ?>><?php echo esc_html( $choice ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $description ) : ?>
			<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a text, number, URL or date field.
	 *
	 * @param string $name        Array name.
	 * @param string $key         Option key.
	 * @param string $label       Field label.
	 * @param string $value       Current value.
	 * @param array  $args        Optional: 'type', 'description', 'placeholder', 'maxlength', 'min', 'max', 'class', 'condition'.
	 */
	public static function input( $name, $key, $label, $value, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'        => 'text',
				'description' => '',
				'placeholder' => '',
				'maxlength'   => 0,
				'min'         => null,
				'max'         => null,
				'class'       => '',
				'condition'   => '',
			)
		);
		$id = self::id( $name, $key );
		?>
		<div class="bloom-desktop-announcement-bar-field <?php echo esc_attr( $args['class'] ); ?>"<?php self::show_if( $args['condition'] ); ?>>
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $args['type'] ); ?>"
				   id="<?php echo esc_attr( $id ); ?>"
				   name="<?php echo esc_attr( self::name( $name, $key ) ); ?>"
				   value="<?php echo esc_attr( $value ); ?>"
				   data-option="<?php echo esc_attr( $key ); ?>"
				<?php if ( $args['placeholder'] ) : ?>placeholder="<?php echo esc_attr( $args['placeholder'] ); ?>"<?php endif; ?>
				<?php if ( $args['maxlength'] ) : ?>maxlength="<?php echo (int) $args['maxlength']; ?>"<?php endif; ?>
				<?php if ( null !== $args['min'] ) : ?>min="<?php echo esc_attr( $args['min'] ); ?>"<?php endif; ?>
				<?php if ( null !== $args['max'] ) : ?>max="<?php echo esc_attr( $args['max'] ); ?>"<?php endif; ?>
				<?php if ( $args['description'] ) : ?>aria-describedby="<?php echo esc_attr( $id ); ?>-description"<?php endif; ?> />
			<?php if ( $args['description'] ) : ?>
			<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( $args['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a checkbox.
	 *
	 * @param string $name        Array name.
	 * @param string $key         Option key.
	 * @param string $label       Label.
	 * @param bool   $checked     Current value.
	 * @param string $description Optional help text.
	 * @param string $condition   Optional show_if() condition.
	 */
	public static function checkbox( $name, $key, $label, $checked, $description = '', $condition = '' ) {
		$id = self::id( $name, $key );
		?>
		<div class="bloom-desktop-announcement-bar-field"<?php self::show_if( $condition ); ?>>
			<label class="bloom-desktop-announcement-bar-check" for="<?php echo esc_attr( $id ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $name, $key ) ); ?>" value="1" data-option="<?php echo esc_attr( $key ); ?>" <?php checked( $checked ); ?><?php echo $description ? ' aria-describedby="' . esc_attr( $id ) . '-description"' : ''; ?> />
				<?php echo esc_html( $label ); ?>
			</label>
			<?php if ( $description ) : ?>
			<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render radio buttons drawn as tiles.
	 *
	 * @param string   $name    Array name.
	 * @param string   $key     Option key.
	 * @param string   $legend  Group label.
	 * @param array    $choices Labels keyed by value, or arrays with 'label' and 'description'.
	 * @param string   $current Current value.
	 * @param callable $art     Optional: prints the drawing of a tile for a value.
	 * @param string   $class   Extra class of the group.
	 */
	public static function tiles( $name, $key, $legend, $choices, $current, $art = null, $class = '' ) {
		?>
		<fieldset class="bloom-desktop-announcement-bar-tiles <?php echo esc_attr( $class ); ?>">
			<legend><?php echo esc_html( $legend ); ?></legend>
			<div class="bloom-desktop-announcement-bar-tiles-grid">
				<?php
				foreach ( $choices as $value => $choice ) :
					$label       = is_array( $choice ) ? $choice['label'] : $choice;
					$description = is_array( $choice ) && ! empty( $choice['description'] ) ? $choice['description'] : '';
					$id          = self::id( $name, $key ) . '_' . $value;
					?>
				<label class="bloom-desktop-announcement-bar-tile" for="<?php echo esc_attr( $id ); ?>">
					<input type="radio" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::name( $name, $key ) ); ?>" value="<?php echo esc_attr( $value ); ?>" data-option="<?php echo esc_attr( $key ); ?>" <?php checked( (string) $current, (string) $value ); ?><?php echo $description ? ' aria-describedby="' . esc_attr( $id ) . '-description"' : ''; ?> />
					<?php if ( $art ) : ?>
					<span class="bloom-desktop-announcement-bar-tile-art" aria-hidden="true"><?php call_user_func( $art, $value ); ?></span>
					<?php endif; ?>
					<span class="bloom-desktop-announcement-bar-tile-label"><?php echo esc_html( $label ); ?></span>
					<?php if ( $description ) : ?>
					<span class="bloom-desktop-announcement-bar-tile-description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( $description ); ?></span>
					<?php endif; ?>
				</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Render the color fields.
	 *
	 * The visible name of each field sits outside its <label>: the WordPress
	 * color picker hides the text of a label that wraps its input.
	 *
	 * @param string $name   Array name.
	 * @param array  $values Current options.
	 */
	public static function colors( $name, $values ) {
		foreach ( Bloom_Desktop_Announcement_Bar_Banner::color_options() as $key => $color ) :
			$id = self::id( $name, $key );
			?>
		<div class="bloom-desktop-announcement-bar-field bloom-desktop-announcement-bar-color-field"<?php self::show_if( 'gradient_end' === $key ? 'style:gradient' : '' ); ?>>
			<span class="bloom-desktop-announcement-bar-field-label" id="<?php echo esc_attr( $id ); ?>-label"><?php echo esc_html( $color['label'] ); ?></span>
			<input type="text"
				   id="<?php echo esc_attr( $id ); ?>"
				   class="bloom-desktop-announcement-bar-color"
				   name="<?php echo esc_attr( self::name( $name, $key ) ); ?>"
				   value="<?php echo esc_attr( $values[ $key ] ); ?>"
				   data-option="<?php echo esc_attr( $key ); ?>"
				   data-variable="<?php echo esc_attr( $color['variable'] ); ?>"
				   aria-labelledby="<?php echo esc_attr( $id ); ?>-label"
				   maxlength="7" />
		</div>
			<?php
		endforeach;
	}

	/**
	 * Render every look field: style, colors, text, shape and motion.
	 *
	 * @param string $name   Array name.
	 * @param array  $values Current options.
	 */
	public static function look( $name, $values ) {
		$swatches = Bloom_Desktop_Announcement_Bar_Banner::style_colors();

		self::section_start( 'style', __( 'Style', 'bloom-desktop-announcement-bar' ) );
		self::tiles(
			$name,
			'style',
			__( 'Style', 'bloom-desktop-announcement-bar' ),
			Bloom_Desktop_Announcement_Bar_Banner::styles(),
			$values['style'],
			function ( $style ) use ( $swatches ) {
				$c          = $swatches[ $style ];
				$background = 'gradient' === $style ? 'linear-gradient(90deg,' . $c['bg_color'] . ',' . $c['gradient_end'] . ')' : $c['bg_color'];
				echo '<span class="bloom-desktop-announcement-bar-swatch" style="' . esc_attr( 'background:' . $background . ';color:' . $c['text_color'] . ';' . ( 'light' === $style ? 'box-shadow:inset 0 0 0 1px #dcdcde;' : '' ) ) . '">'
					. '<span class="bloom-desktop-announcement-bar-swatch-line"></span>'
					. '<span class="bloom-desktop-announcement-bar-swatch-button" style="' . esc_attr( 'background:' . $c['button_bg'] ) . '"></span>'
					. '</span>';
			},
			'bloom-desktop-announcement-bar-tiles--styles'
		);
		self::section_end();

		self::section_start( 'colors', __( 'Colors', 'bloom-desktop-announcement-bar' ) );
		echo '<p class="description">' . esc_html__( 'Empty fields use the colors of the style.', 'bloom-desktop-announcement-bar' ) . '</p>';
		echo '<div class="bloom-desktop-announcement-bar-color-grid">';
		self::colors( $name, $values );
		echo '</div>';
		// In the editor the preview is far above: its contrast warnings show here too.
		if ( Bloom_Desktop_Announcement_Bar_Editor::FIELD === $name ) {
			echo '<div class="bloom-desktop-announcement-bar-contrast-list"></div>';
		}
		self::section_end();

		self::section_start( 'text', __( 'Text and spacing', 'bloom-desktop-announcement-bar' ) );
		echo '<div class="bloom-desktop-announcement-bar-field-grid">';
		self::select( $name, 'size', __( 'Text size', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::sizes(), $values['size'] );
		self::select( $name, 'density', __( 'Height', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::densities(), $values['density'] );
		self::select( $name, 'align', __( 'Alignment', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::alignments(), $values['align'], __( 'On phones the content is always centered.', 'bloom-desktop-announcement-bar' ) );
		self::select( $name, 'width', __( 'Content width', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::widths(), $values['width'] );
		echo '</div>';
		self::section_end();

		self::section_start( 'shape', __( 'Shape and motion', 'bloom-desktop-announcement-bar' ) );
		echo '<div class="bloom-desktop-announcement-bar-field-grid">';
		self::select( $name, 'layout', __( 'Layout at the top or bottom', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::layouts(), $values['layout'] );
		self::input(
			$name,
			'radius',
			__( 'Corner radius (px)', 'bloom-desktop-announcement-bar' ),
			(string) $values['radius'],
			array(
				'type'        => 'number',
				'min'         => 0,
				'max'         => 40,
				'placeholder' => __( 'Automatic', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'Of floating cards, banners placed in a page, and buttons.', 'bloom-desktop-announcement-bar' ),
			)
		);
		self::select( $name, 'animation', __( 'When it appears', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::animations(), $values['animation'], __( 'Visitors who ask their device for less motion never see it.', 'bloom-desktop-announcement-bar' ) );
		echo '</div>';
		self::checkbox( $name, 'shadow', __( 'Shadow', 'bloom-desktop-announcement-bar' ), $values['shadow'] );
		self::section_end();
	}

	/**
	 * Render the live preview box.
	 *
	 * @param array  $banner      Banner to show.
	 * @param string $description Help text.
	 */
	public static function preview_box( $banner, $description ) {
		?>
		<div class="bloom-desktop-announcement-bar-preview">
			<div class="bloom-desktop-announcement-bar-preview-head">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
				<div>
					<h3 class="bloom-desktop-announcement-bar-preview-title">
						<?php esc_html_e( 'Live preview', 'bloom-desktop-announcement-bar' ); ?>
						<span class="bloom-desktop-announcement-bar-live-dot" aria-hidden="true"></span>
					</h3>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				</div>
				<div class="bloom-desktop-announcement-bar-devices" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'bloom-desktop-announcement-bar' ); ?>">
					<button type="button" class="button" data-device="desktop" aria-pressed="true">
						<span class="dashicons dashicons-desktop" aria-hidden="true"></span>
						<?php esc_html_e( 'Computer', 'bloom-desktop-announcement-bar' ); ?>
					</button>
					<button type="button" class="button" data-device="mobile" aria-pressed="false">
						<span class="dashicons dashicons-smartphone" aria-hidden="true"></span>
						<?php esc_html_e( 'Phone', 'bloom-desktop-announcement-bar' ); ?>
					</button>
				</div>
			</div>
			<div class="bloom-desktop-announcement-bar-preview-stage">
				<div class="bloom-desktop-announcement-bar-preview-page" id="bloom-desktop-announcement-bar-preview" aria-live="off">
					<?php Bloom_Desktop_Announcement_Bar_Shortcode::get_instance()->print_banner( $banner, 'preview' ); ?>
				</div>
			</div>
			<div class="bloom-desktop-announcement-bar-contrast-list" aria-live="polite"></div>
		</div>
		<?php
	}
}
