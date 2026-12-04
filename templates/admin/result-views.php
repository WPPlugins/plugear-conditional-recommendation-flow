<?php
/**
 * Result views card (question set edit screen)
 *
 * Expects $count (int): how many times the results of this question set were shown.
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $views ) {
	?>
	<div class="mqs-result-views">
		<div class="mqs-hero-grid">
			<div class="mqs-hero-card">
				<div class="mqs-hero-label"><?php esc_html_e( 'Result views', 'plugear-conditional-recommendation-flow' ); ?></div>
				<div class="mqs-hero-value mqs-result-views__count"><?php echo esc_html( number_format_i18n( $views ) ); ?></div>
				<div class="mqs-hero-sub"><?php esc_html_e( 'Times the results were shown, counting retakes and answers with no matching result. This is not the number of people.', 'plugear-conditional-recommendation-flow' ); ?></div>
			</div>
		</div>
	</div>
	<?php
} )( isset( $count ) ? absint( $count ) : 0 );
