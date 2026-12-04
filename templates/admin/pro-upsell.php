<?php
/**
 * "Upgrade to Pro" page
 *
 * Expects $upgrade_url (string): the Pro edition's page.
 *
 * The analytics preview is a mock of the Pro edition's analytics box with the figures
 * hidden. It holds no data of this site.
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $upgrade_url ) {
	$features = [
		__( 'Analytics for each question set: sessions started and completed, completion rate, average time, drop-off by step, and how often each choice and each result was shown', 'plugear-conditional-recommendation-flow' ),
		__( 'Analytics by period and by the page that shows the diagnosis', 'plugear-conditional-recommendation-flow' ),
		__( 'Duplicate entire set: copy a question set together with its questions and result content', 'plugear-conditional-recommendation-flow' ),
		__( 'Templates: register a question set as a template and create new diagnoses from it', 'plugear-conditional-recommendation-flow' ),
		__( 'Import and export question sets with their questions and result content (JSON)', 'plugear-conditional-recommendation-flow' ),
		__( 'Custom scripts that run when a result content item is shown', 'plugear-conditional-recommendation-flow' ),
		__( 'Contact Form 7 forms in results: submissions are not blocked by content-based spam checks that misjudge diagnosis answers', 'plugear-conditional-recommendation-flow' ),
		__( 'Bug reports from the dashboard', 'plugear-conditional-recommendation-flow' ),
	];

	$cards = [
		[ __( 'Sessions started', 'plugear-conditional-recommendation-flow' ), '1,284', false ],
		[ __( 'Completed sessions', 'plugear-conditional-recommendation-flow' ), '463', false ],
		[ __( 'Completion rate', 'plugear-conditional-recommendation-flow' ), '36.1%', true ],
		[ __( 'Average duration', 'plugear-conditional-recommendation-flow' ), '3:26', false ],
	];

	// Bar lengths of the mock funnel (percent of the first bar).
	$bars = [ 100, 97, 81, 76, 49, 43, 38, 35 ];
	?>
	<div class="wrap mqs-upsell">
		<h1><?php esc_html_e( 'Upgrade to Pro', 'plugear-conditional-recommendation-flow' ); ?></h1>

		<div class="mqs-upsell__intro">
			<h2 class="mqs-upsell__title"><?php esc_html_e( 'See where visitors drop off', 'plugear-conditional-recommendation-flow' ); ?></h2>
			<p class="mqs-upsell__lead"><?php esc_html_e( 'The Pro edition records each step of your diagnoses and shows how many visitors start, finish and leave at each question. The question sets, questions, result content and settings you create here carry over as they are when you switch to the Pro edition.', 'plugear-conditional-recommendation-flow' ); ?></p>
		</div>

		<figure class="mqs-upsell-preview">
			<div class="mqs-upsell-preview__frame" aria-hidden="true">
				<div class="mqs-upsell-preview__box-title"><?php esc_html_e( 'Analytics', 'plugear-conditional-recommendation-flow' ); ?></div>
				<div class="mqs-upsell-preview__body">
					<div class="mqs-upsell-preview__cards">
						<?php foreach ( $cards as $card ) : ?>
							<div class="mqs-upsell-preview__card<?php echo $card[2] ? ' mqs-upsell-preview__card--accent' : ''; ?>">
								<span class="mqs-upsell-preview__label"><?php echo esc_html( $card[0] ); ?></span>
								<span class="mqs-upsell-preview__value mqs-upsell-mask"><?php echo esc_html( $card[1] ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="mqs-upsell-preview__charts">
						<div class="mqs-upsell-preview__chart mqs-upsell-preview__chart--wide">
							<span class="mqs-upsell-preview__chart-title"><?php esc_html_e( 'Sessions reached per step', 'plugear-conditional-recommendation-flow' ); ?></span>
							<div class="mqs-upsell-preview__bars">
								<?php foreach ( $bars as $index => $width ) : ?>
									<div class="mqs-upsell-preview__bar-row">
										<span class="mqs-upsell-preview__bar-label mqs-upsell-mask">
											<?php
											printf(
												/* translators: %d: step number */
												esc_html__( 'Step %d', 'plugear-conditional-recommendation-flow' ),
												(int) $index + 1
											);
											?>
										</span>
										<span class="mqs-upsell-preview__bar" style="<?php echo esc_attr( 'width: ' . (int) $width . '%;' ); ?>"></span>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="mqs-upsell-preview__chart">
							<span class="mqs-upsell-preview__chart-title"><?php esc_html_e( 'Drop-off rate by step', 'plugear-conditional-recommendation-flow' ); ?></span>
							<svg class="mqs-upsell-preview__line mqs-upsell-mask" viewBox="0 0 200 120" preserveAspectRatio="none" focusable="false">
								<polyline points="0,118 40,80 80,108 120,22 160,92 200,84" fill="none" stroke="currentColor" stroke-width="3" />
							</svg>
						</div>
					</div>
				</div>
			</div>
			<figcaption class="mqs-upsell-preview__caption"><?php esc_html_e( 'Preview of the analytics in the Pro edition (figures hidden).', 'plugear-conditional-recommendation-flow' ); ?></figcaption>
		</figure>

		<div class="mqs-upsell__features">
			<h2><?php esc_html_e( 'What the Pro edition adds', 'plugear-conditional-recommendation-flow' ); ?></h2>
			<ul>
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>

		<p class="mqs-upsell__actions">
			<a class="button button-primary button-hero mqs-upsell__button" href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'See what Pro offers', 'plugear-conditional-recommendation-flow' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'plugear-conditional-recommendation-flow' ); ?></span>
			</a>
		</p>
	</div>
	<?php
} )( isset( $upgrade_url ) ? (string) $upgrade_url : Pro_Upsell::UPGRADE_URL );
