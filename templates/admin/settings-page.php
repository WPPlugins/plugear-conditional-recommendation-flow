<?php
/**
 * Settings page template
 *
 * Expects $page_slug and $option_group (string): the settings sections and their option group.
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $page_slug, $option_group ) {
	?>
	<div class="wrap mqs-settings-page">
		<h1 class="mqs-settings-heading"><?php esc_html_e( 'Recommendation Flow Settings', 'plugear-conditional-recommendation-flow' ); ?></h1>

		<form action="options.php" method="post" class="mqs-settings-form">
			<?php settings_fields( $option_group ); ?>

			<?php Settings_Page::render_modern_settings_sections( $page_slug ); ?>

			<div class="mqs-settings-actions">
				<?php submit_button( __( 'Save Changes', 'plugear-conditional-recommendation-flow' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<?php
} )( isset( $page_slug ) ? $page_slug : Settings_Page::PAGE_SLUG, isset( $option_group ) ? $option_group : Settings_Page::OPTION_GROUP );
