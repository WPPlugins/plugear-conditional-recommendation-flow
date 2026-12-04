<?php
/**
 * Simulator Shortcode Template
 *
 * Expects $question_set_id (int), $questions (WP_Post[]) and $design (array); optional
 * $custom_class (string) and $host_post_id (int, the post that shows the simulator).
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $question_set_id, $questions, $design, $custom_class, $host_post_id ) {
	$classes = [ 'mqs-simulator' ];
	if ( ! empty( $custom_class ) ) {
		$classes[] = $custom_class;
	}

	// CSS変数を生成
	$shadow_value = ( '1' === $design['enable_shadow'] ) ? '0 2px 8px rgba(0, 0, 0, 0.1)' : 'none';
	$border_width_value = ( '1' === $design['enable_border'] ) ? absint( $design['border_width'] ) . 'px' : '0';
	$css_vars = sprintf(
		'--mqs-bg-color: %s; --mqs-text-color: %s; --mqs-button-color: %s; --mqs-button-text-color: %s; --mqs-back-button-color: %s; --mqs-progress-color: %s; --mqs-border-color: %s; --mqs-border-width: %s; --mqs-shadow: %s;',
		esc_attr( $design['background_color'] ),
		esc_attr( $design['text_color'] ),
		esc_attr( $design['button_color'] ),
		esc_attr( $design['button_text_color'] ),
		esc_attr( $design['back_button_color'] ),
		esc_attr( $design['progress_color'] ),
		esc_attr( $design['border_color'] ),
		esc_attr( $border_width_value ),
		esc_attr( $shadow_value )
	);

	$total_questions = count( $questions );

	// アイコン（同梱の SVG を一覧で確かめてから文字列として読む。PHP として実行しない）.
	$icon_svg = Meta_Boxes::get_icon_svg( isset( $design['icon_type'] ) ? $design['icon_type'] : 'none' );
	?>
	<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
		 data-question-set-id="<?php echo esc_attr( $question_set_id ); ?>"
		 data-total-questions="<?php echo esc_attr( $total_questions ); ?>"
		 data-post-id="<?php echo esc_attr( isset( $host_post_id ) ? (int) $host_post_id : 0 ); ?>"
		 style="<?php echo esc_attr( $css_vars ); ?>">

		<?php if ( ! empty( $design['title'] ) ) : ?>
				<div class="mqs-set-header">
				<?php if ( '' !== $icon_svg ) : ?>
					<span class="mqs-set-icon">
						<?php echo wp_kses( $icon_svg, Meta_Boxes::get_icon_svg_allowed_html() ); ?>
					</span>
				<?php endif; ?>
				<span class="mqs-set-title"><?php echo esc_html( $design['title'] ); ?></span>
			</div>
		<?php endif; ?>

		<div class="mqs-progress">
			<div class="mqs-progress-labels">
				<span class="mqs-progress-count">
					<span class="mqs-current-step">1</span> / <span class="mqs-total-steps"><?php echo esc_html( $total_questions ); ?></span>
				</span>
				<span class="mqs-progress-percent">0%</span>
			</div>
			<div class="mqs-progress-bar">
				<div class="mqs-progress-fill" style="width: 0%;"></div>
			</div>
		</div>

		<div class="mqs-questions-container">
			<?php foreach ( $questions as $index => $question ) : ?>
				<?php
				$choices = get_post_meta( $question->ID, '_plg_mqs_choices', true );
				$is_active = ( 0 === $index ) ? 'is-active' : '';
				?>
				<div class="mqs-question-step <?php echo esc_attr( $is_active ); ?>"
					 data-step="<?php echo esc_attr( $index + 1 ); ?>"
					 data-question-id="<?php echo esc_attr( $question->ID ); ?>">

					<span class="mqs-question-title">
					<?php echo esc_html( $question->post_title ); ?>
				</span>

					<?php if ( ! empty( $choices ) && is_array( $choices ) ) : ?>
						<div class="mqs-choices">
							<?php foreach ( $choices as $choice_index => $choice ) : ?>
								<?php if ( ! empty( $choice['text'] ) ) : ?>
									<button type="button"
											class="mqs-choice"
											data-choice-index="<?php echo esc_attr( isset( $choice['id'] ) ? $choice['id'] : $choice_index ); ?>">
										<span class="mqs-choice-text"><?php echo esc_html( $choice['text'] ); ?></span>
									</button>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="mqs-navigation">
			<button type="button" class="mqs-nav-button mqs-prev-button" disabled>
				<?php echo esc_html( $design['back_button_text'] ); ?>
			</button>
		</div>

		<div class="mqs-results" style="display: none;">
			<div class="mqs-results-loading">
				<span class="mqs-spinner"></span>
				<?php echo esc_html( $design['loading_text'] ); ?>
			</div>
			<div class="mqs-results-content"></div>
		</div>
	</div>
	<?php
} )( $question_set_id, $questions, $design, isset( $custom_class ) ? $custom_class : '', isset( $host_post_id ) ? (int) $host_post_id : 0 );
