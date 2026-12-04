<?php
/**
 * Content Answer Matrix Meta Box Template
 *
 * Expects $post (WP_Post): the result content item being edited.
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
	$question_set_id = absint( get_post_meta( $post->ID, '_plg_mqs_question_set_id', true ) );
	$answer_matrix   = get_post_meta( $post->ID, '_plg_mqs_answer_matrix', true );
	if ( ! is_array( $answer_matrix ) ) {
		$answer_matrix = [];
	}

	$linked_set_hidden = $question_set_id > 0
		&& ! ( 'plg_mqs_question_set' === get_post_type( $question_set_id ) && Post_Types::current_user_can_read( $question_set_id ) );

	// 設問セット一覧を取得。フロントで動く状態（ゴミ箱・auto-draft 以外）はすべて出す
	// （下書きのまま設置している設問セットもあり、一覧に無いと保存で紐付けが外れるため）.
	$question_sets = get_posts( [
		'post_type'      => 'plg_mqs_question_set',
		'posts_per_page' => -1,
		'orderby'        => [
			'title' => 'ASC',
			'ID'    => 'ASC',
		],
		'post_status'    => array_values( array_diff( get_post_stati(), Shortcode::HIDDEN_SET_STATUSES ) ),
	] );

	// 選べるのは編集できる設問セットだけ（保存側も同じ条件で弾く）。いま紐付いているものは残す.
	$question_sets = array_filter(
		$question_sets,
		function ( $set ) use ( $question_set_id, $linked_set_hidden ) {
			if ( (int) $set->ID === $question_set_id ) {
				return ! $linked_set_hidden;
			}
			return current_user_can( 'edit_post', $set->ID ) && Post_Types::current_user_can_read( $set );
		}
	);

	// いまの紐付け先が一覧に無い（ゴミ箱に入っている等）ときも、選択肢に足して選んだままにする.
	// 一覧に無いとブラウザは「選択してください」を送り、保存で紐付けが外れる.
	if ( $question_set_id && ! $linked_set_hidden && ! in_array( $question_set_id, array_map( 'intval', wp_list_pluck( $question_sets, 'ID' ) ), true ) ) {
		$question_sets[] = get_post( $question_set_id );
	}

	$set_options = [];
	foreach ( $question_sets as $set ) {
		$set_label = $set->post_title;
		if ( 'publish' !== $set->post_status ) {
			$set_status_object = get_post_status_object( $set->post_status );
			$set_label         = sprintf(
				/* translators: 1: question set title, 2: post status label (e.g. Draft). */
				__( '%1$s (%2$s)', 'plugear-conditional-recommendation-flow' ),
				$set->post_title,
				$set_status_object ? $set_status_object->label : $set->post_status
			);
		}
		$set_options[ (int) $set->ID ] = $set_label;
	}
	if ( $linked_set_hidden ) {
		/* translators: Shown in place of the title of the linked question set when the current user cannot view it or it no longer exists. */
		$set_options[ $question_set_id ] = __( 'Question set you cannot view', 'plugear-conditional-recommendation-flow' );
	}
	?>
	<div class="mqs-answer-matrix">
		<div class="mqs-question-set-selector">
			<label for="_plg_mqs_question_set_id">
				<strong><?php esc_html_e( 'Question set', 'plugear-conditional-recommendation-flow' ); ?></strong>
			</label>
			<select id="_plg_mqs_question_set_id"
					name="_plg_mqs_question_set_id"
					class="widefat">
				<option value=""><?php esc_html_e( 'Please select', 'plugear-conditional-recommendation-flow' ); ?></option>
				<?php foreach ( $set_options as $set_id => $set_label ) : ?>
					<option value="<?php echo esc_attr( $set_id ); ?>" <?php selected( $question_set_id, $set_id ); ?>>
						<?php echo esc_html( $set_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div id="mqs-matrix-container" class="mqs-matrix-container">
			<?php if ( $linked_set_hidden ) : ?>
				<p class="description"><?php esc_html_e( 'This content is linked to a question set you cannot view. Its answer conditions stay as they are.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php elseif ( $question_set_id ) : ?>
				<?php
				// 設問を取得（順序はPost_Typesクラスで管理）
				$questions = Post_Types::get_questions_by_set( $question_set_id );
				?>
				<?php if ( ! empty( $questions ) ) : ?>
					<p class="description"><?php esc_html_e( 'Set the conditions to show this content. It matches when any of the checked choices is selected.', 'plugear-conditional-recommendation-flow' ); ?></p>
					<table class="mqs-matrix-table widefat">
						<thead>
							<tr>
								<th class="mqs-question-col"><?php esc_html_e( 'Question', 'plugear-conditional-recommendation-flow' ); ?></th>
								<th class="mqs-choices-col"><?php esc_html_e( 'Matching choices', 'plugear-conditional-recommendation-flow' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $questions as $question ) : ?>
								<?php
								$choices = get_post_meta( $question->ID, '_plg_mqs_choices', true );
								$selected_choices = isset( $answer_matrix[ $question->ID ] ) && is_array( $answer_matrix[ $question->ID ] ) ? $answer_matrix[ $question->ID ] : [];
								?>
								<tr>
									<td class="mqs-question-col">
										<strong><?php echo esc_html( $question->post_title ); ?></strong>
									</td>
									<td class="mqs-choices-col">
										<?php if ( ! empty( $choices ) && is_array( $choices ) ) : ?>
											<?php
											$current_choice_ids = array_filter( array_column( $choices, 'id' ) );
											$broken_refs        = array_filter(
												$selected_choices,
												function ( $ref ) use ( $current_choice_ids ) {
													return is_string( $ref ) && 0 === strpos( $ref, 'choice_' ) && ! in_array( $ref, $current_choice_ids, true );
												}
											);
											?>
											<?php if ( ! empty( $broken_refs ) ) : ?>
												<?php /* translators: %d: number of broken choice references. */ ?>
												<p class="mqs-broken-ref-warning"><strong>⚠ <?php echo esc_html( sprintf( _n( '%d reference not found. The referenced choice may have been deleted.', '%d references not found. The referenced choices may have been deleted.', count( $broken_refs ), 'plugear-conditional-recommendation-flow' ), count( $broken_refs ) ) ); ?></strong></p>
											<?php endif; ?>
											<div class="mqs-choice-checkboxes">
												<?php foreach ( $choices as $index => $choice ) : ?>
													<?php if ( ! empty( $choice['text'] ) ) : ?>
														<?php $choice_id = isset( $choice['id'] ) ? $choice['id'] : $index; ?>
														<label class="mqs-choice-checkbox">
															<input type="checkbox"
																   name="_plg_mqs_answer_matrix[<?php echo esc_attr( $question->ID ); ?>][]"
																   value="<?php echo esc_attr( $choice_id ); ?>"
																   <?php checked( in_array( $choice_id, $selected_choices, true ) || in_array( $index, $selected_choices, true ) ); ?> />
															<?php echo esc_html( $choice['text'] ); ?>
														</label>
													<?php endif; ?>
												<?php endforeach; ?>
											</div>
										<?php else : ?>
											<em><?php esc_html_e( 'No choices configured', 'plugear-conditional-recommendation-flow' ); ?></em>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="mqs-no-questions"><?php esc_html_e( 'This question set has no questions.', 'plugear-conditional-recommendation-flow' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p class="mqs-select-set-message"><?php esc_html_e( 'Please select a question set.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
} )( $post );
