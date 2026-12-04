<?php
/**
 * Settings Page
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings admin page (under the question set CPT menu).
 */
class Settings_Page {

	const PAGE_SLUG            = 'plg_mqs_settings';
	const OPTION_GROUP         = 'plg_mqs_settings_group';
	const OPTION_FORCE_ENQUEUE = 'plg_mqs_force_enqueue_assets';

	/**
	 * Initialize hooks.
	 */
	public function init() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Register submenu page.
	 */
	public function register_menu() {
		add_submenu_page(
			'edit.php?post_type=plg_mqs_question_set',
			__( 'Settings', 'plugear-conditional-recommendation-flow' ),
			__( 'Settings', 'plugear-conditional-recommendation-flow' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render' ]
		);
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_FORCE_ENQUEUE,
			[
				'type'              => 'boolean',
				'sanitize_callback' => [ $this, 'sanitize_bool' ],
				'default'           => 0,
			]
		);

		add_settings_section(
			'plg_mqs_assets_section',
			__( 'Asset loading', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_assets_section_intro' ],
			self::PAGE_SLUG
		);

		add_settings_field(
			self::OPTION_FORCE_ENQUEUE,
			__( 'Force loading', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_force_enqueue_field' ],
			self::PAGE_SLUG,
			'plg_mqs_assets_section'
		);
	}

	/**
	 * Sanitize boolean checkbox values.
	 *
	 * @param mixed $value Raw input.
	 * @return int 1 or 0.
	 */
	public function sanitize_bool( $value ) {
		return ! empty( $value ) ? 1 : 0;
	}

	/**
	 * Assets section intro.
	 */
	public function render_assets_section_intro() {
		echo '<p>' . esc_html__( 'Controls the behavior when the shortcode cannot be detected in the page content (for example, when it is embedded directly in a theme template or inserted via a custom field).', 'plugear-conditional-recommendation-flow' ) . '</p>';
	}

	/**
	 * Force enqueue checkbox.
	 */
	public function render_force_enqueue_field() {
		$value = (bool) get_option( self::OPTION_FORCE_ENQUEUE, false );
		?>
		<label>
			<input type="checkbox"
				name="<?php echo esc_attr( self::OPTION_FORCE_ENQUEUE ); ?>"
				value="1"
				<?php checked( $value, true ); ?> />
			<?php esc_html_e( 'Load CSS/JS even on pages where the shortcode is not detected', 'plugear-conditional-recommendation-flow' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Enable this if you embed the shortcode through a theme template or a custom field and the simulator styles are not applied. CSS/JS will be loaded on every front-end page, which slightly affects page load speed.', 'plugear-conditional-recommendation-flow' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the settings page wrapper.
	 */
	public function render() {
		Template::get_template(
			'admin/settings-page.php',
			[
				'page_slug'    => self::PAGE_SLUG,
				'option_group' => self::OPTION_GROUP,
			]
		);
	}

	/**
	 * Render registered settings sections using the plugin's modern field
	 * layout (.mqs-settings-section / .mqs-fields / .mqs-field) instead of
	 * WordPress core's default <table class="form-table"> output.
	 *
	 * Mirrors do_settings_sections() / do_settings_fields() so any section or
	 * field registered via the Settings API renders consistently with the rest
	 * of the admin UI.
	 *
	 * @param string $page Settings page slug.
	 */
	public static function render_modern_settings_sections( $page ) {
		global $wp_settings_sections, $wp_settings_fields;

		if ( empty( $wp_settings_sections[ $page ] ) ) {
			return;
		}

		foreach ( (array) $wp_settings_sections[ $page ] as $section ) {
			echo '<section class="mqs-settings-section">';

			if ( ! empty( $section['title'] ) ) {
				echo '<h2 class="mqs-settings-section-title">' . esc_html( $section['title'] ) . '</h2>';
			}

			if ( ! empty( $section['callback'] ) ) {
				echo '<div class="mqs-settings-section-intro">';
				call_user_func( $section['callback'], $section );
				echo '</div>';
			}

			if ( ! empty( $wp_settings_fields[ $page ][ $section['id'] ] ) ) {
				echo '<div class="mqs-fields">';
				foreach ( (array) $wp_settings_fields[ $page ][ $section['id'] ] as $field ) {
					$label_for = ! empty( $field['args']['label_for'] ) ? (string) $field['args']['label_for'] : '';
					echo '<div class="mqs-field">';
					if ( '' !== $label_for ) {
						echo '<label class="mqs-field-label" for="' . esc_attr( $label_for ) . '">' . esc_html( $field['title'] ) . '</label>';
					} else {
						echo '<label class="mqs-field-label">' . esc_html( $field['title'] ) . '</label>';
					}
					echo '<div class="mqs-field-control">';
					call_user_func( $field['callback'], $field['args'] );
					echo '</div>';
					echo '</div>';
				}
				echo '</div>';
			}

			echo '</section>';
		}
	}
}
