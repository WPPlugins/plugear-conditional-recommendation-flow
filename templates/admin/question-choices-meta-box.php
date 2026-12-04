<?php
/**
 * Question Choices Meta Box Template
 *
 * Expects $post (WP_Post): the question being edited.
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $post ) {
	// 現在の値を取得
	$choices = get_post_meta( $post->ID, '_plg_mqs_choices', true );
	if ( empty( $choices ) || ! is_array( $choices ) ) {
		$choices = [
			[ 'text' => '' ],
			[ 'text' => '' ],
		];
	}

	// URLパラメータから設問セットIDを取得（新規作成時用）
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: preselects the question set on the new-question screen; nothing is saved here.
	$question_set_id_from_url = isset( $_GET['question_set_id'] ) ? absint( $_GET['question_set_id'] ) : 0;
	?>
	<div id="mqs-choice-delete-warning" class="notice notice-warning inline mqs-notice-inline" style="display: none;">
		<p><strong><?php esc_html_e( 'Notice:', 'plugear-conditional-recommendation-flow' ); ?></strong> <?php esc_html_e( 'A choice was deleted. Saving may affect the answer conditions of content items that reference this choice.', 'plugear-conditional-recommendation-flow' ); ?></p>
		<p><?php esc_html_e( 'Check the impact in "Content reference status" below.', 'plugear-conditional-recommendation-flow' ); ?></p>
	</div>
	<div class="mqs-question-choices">
		<div class="mqs-choices-list" id="mqs-choices-list">
			<?php foreach ( $choices as $index => $choice ) : ?>
				<div class="mqs-choice-item" data-index="<?php echo esc_attr( $index ); ?>">
					<div class="mqs-choice-header">
						<span class="mqs-choice-handle"><svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="5.5" cy="3" r="1.5"/><circle cx="10.5" cy="3" r="1.5"/><circle cx="5.5" cy="8" r="1.5"/><circle cx="10.5" cy="8" r="1.5"/><circle cx="5.5" cy="13" r="1.5"/><circle cx="10.5" cy="13" r="1.5"/></svg></span>
						<?php /* translators: %d: choice number. */ ?>
						<span class="mqs-choice-number"><?php echo esc_html( sprintf( __( 'Choice %d', 'plugear-conditional-recommendation-flow' ), $index + 1 ) ); ?></span>
						<button type="button" class="mqs-remove-choice button-link" title="<?php esc_attr_e( 'Delete', 'plugear-conditional-recommendation-flow' ); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
						</button>
					</div>
					<div class="mqs-choice-fields">
						<input type="hidden"
							   name="_plg_mqs_choices[<?php echo esc_attr( $index ); ?>][id]"
							   value="<?php echo esc_attr( $choice['id'] ?? '' ); ?>"
							   class="mqs-choice-id" />
						<div class="mqs-choice-field">
							<input type="text"
								   name="_plg_mqs_choices[<?php echo esc_attr( $index ); ?>][text]"
								   value="<?php echo esc_attr( $choice['text'] ?? '' ); ?>"
								   placeholder="<?php esc_attr_e( 'Enter choice text', 'plugear-conditional-recommendation-flow' ); ?>"
								   class="widefat mqs-choice-text" />
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="mqs-choices-actions">
			<button type="button" class="button" id="mqs-add-choice">
				<span class="mqs-icon-inline"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></span><?php esc_html_e( 'Add choice', 'plugear-conditional-recommendation-flow' ); ?>
			</button>
			<p class="description"><?php esc_html_e( 'At least 2 choices are required. There is no upper limit.', 'plugear-conditional-recommendation-flow' ); ?></p>
		</div>
	</div>

	<?php if ( $question_set_id_from_url ) : ?>
		<input type="hidden"
			   name="plg_mqs_question_set_id_from_url"
			   value="<?php echo esc_attr( $question_set_id_from_url ); ?>" />
	<?php endif; ?>

	<template id="mqs-choice-template">
		<div class="mqs-choice-item" data-index="{{INDEX}}">
			<div class="mqs-choice-header">
				<span class="mqs-choice-handle"><svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="5.5" cy="3" r="1.5"/><circle cx="10.5" cy="3" r="1.5"/><circle cx="5.5" cy="8" r="1.5"/><circle cx="10.5" cy="8" r="1.5"/><circle cx="5.5" cy="13" r="1.5"/><circle cx="10.5" cy="13" r="1.5"/></svg></span>
				<?php /* translators: %d: choice number. */ ?>
				<span class="mqs-choice-number"><?php echo esc_html( preg_replace( '/%(?:1\$)?d/', '{{NUMBER}}', __( 'Choice %d', 'plugear-conditional-recommendation-flow' ) ) ); ?></span>
				<button type="button" class="mqs-remove-choice button-link" title="<?php esc_attr_e( 'Delete', 'plugear-conditional-recommendation-flow' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
				</button>
			</div>
			<div class="mqs-choice-fields">
				<input type="hidden"
					   name="_plg_mqs_choices[{{INDEX}}][id]"
					   value=""
					   class="mqs-choice-id" />
				<div class="mqs-choice-field">
					<input type="text"
						   name="_plg_mqs_choices[{{INDEX}}][text]"
						   value=""
						   placeholder="<?php esc_attr_e( 'Enter choice text', 'plugear-conditional-recommendation-flow' ); ?>"
						   class="widefat mqs-choice-text" />
				</div>
			</div>
		</div>
	</template>
	<?php
} )( $post );
