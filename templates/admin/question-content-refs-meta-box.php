<?php
/**
 * Question Content References Meta Box Template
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
	// 選択肢データを取得
	$choices = get_post_meta( $post->ID, '_plg_mqs_choices', true );
	if ( ! is_array( $choices ) ) {
		$choices = [];
	}

	$choice_text_map = [];
	$choice_ids      = [];
	foreach ( $choices as $choice ) {
		if ( isset( $choice['id'] ) ) {
			$choice_ids[]                     = $choice['id'];
			$choice_text_map[ $choice['id'] ] = $choice['text'];
		}
	}

	// この設問を参照しているコンテンツを検索
	$all_contents = get_posts( [
		'post_type'      => 'plg_mqs_content',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'orderby'        => [
			'date' => 'DESC',
			'ID'   => 'DESC',
		],
	] );

	$visible = [];
	foreach ( $all_contents as $content ) {
		if ( ! Post_Types::current_user_can_read( $content ) ) {
			continue;
		}
		$matrix = get_post_meta( $content->ID, '_plg_mqs_answer_matrix', true );
		if ( is_array( $matrix ) && isset( $matrix[ $post->ID ] ) ) {
			$refs   = $matrix[ $post->ID ];
			$broken = [];
			if ( is_array( $refs ) ) {
				$broken = array_filter(
					$refs,
					function ( $ref ) use ( $choice_ids ) {
						return is_string( $ref ) && 0 === strpos( $ref, 'choice_' ) && ! in_array( $ref, $choice_ids, true );
					}
				);
			}
			$visible[] = [
				'content' => $content,
				'refs'    => is_array( $refs ) ? $refs : [],
				'broken'  => $broken,
			];
		}
	}

	// 選択肢ごとの使用数を集計
	$choice_usage = [];
	foreach ( $choice_ids as $cid ) {
		$choice_usage[ $cid ] = 0;
	}
	foreach ( $visible as $ref_data ) {
		foreach ( $ref_data['refs'] as $ref ) {
			if ( isset( $choice_usage[ $ref ] ) ) {
				$choice_usage[ $ref ]++;
			}
		}
	}
	?>

	<?php if ( empty( $visible ) ) : ?>
		<p class="description"><?php esc_html_e( 'No content references this question.', 'plugear-conditional-recommendation-flow' ); ?></p>
	<?php else : ?>
		<p class="description">
			<?php
			printf(
				esc_html(
					/* translators: %d: number of content items */
					_n(
						'%d content item references this question.',
						'%d content items reference this question.',
						count( $visible ),
						'plugear-conditional-recommendation-flow'
					)
				),
				count( $visible )
			);
			?>
		</p>

		<table class="widefat mqs-content-refs-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Content', 'plugear-conditional-recommendation-flow' ); ?></th>
					<th><?php esc_html_e( 'Referenced choices', 'plugear-conditional-recommendation-flow' ); ?></th>
					<th><?php /* translators: Column header: whether the answer conditions of the content item point to existing choices. */ esc_html_e( 'Status', 'plugear-conditional-recommendation-flow' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $visible as $ref_data ) : ?>
					<?php $edit_url = current_user_can( 'edit_post', $ref_data['content']->ID ) ? (string) get_edit_post_link( $ref_data['content']->ID ) : ''; ?>
					<tr>
						<td>
							<?php if ( '' !== $edit_url ) : ?>
								<a href="<?php echo esc_url( $edit_url ); ?>">
									<?php echo esc_html( $ref_data['content']->post_title ); ?>
								</a>
							<?php else : ?>
								<?php echo esc_html( $ref_data['content']->post_title ); ?>
							<?php endif; ?>
						</td>
						<td>
							<?php
							$ref_labels = [];
							foreach ( $ref_data['refs'] as $ref ) {
								if ( isset( $choice_text_map[ $ref ] ) ) {
									$ref_labels[] = esc_html( $choice_text_map[ $ref ] );
								} else {
									$ref_labels[] = '<span class="mqs-broken-ref">' . esc_html(
										sprintf(
											/* translators: %s: ID of a choice that no longer exists. */
											__( '%s (unknown)', 'plugear-conditional-recommendation-flow' ),
											$ref
										)
									) . '</span>';
								}
							}
							echo wp_kses( implode( ', ', $ref_labels ), [ 'span' => [ 'class' => [] ] ] );
							?>
						</td>
						<td>
							<?php if ( ! empty( $ref_data['broken'] ) ) : ?>
								<span class="mqs-status-warning">⚠ <?php esc_html_e( 'Has broken references', 'plugear-conditional-recommendation-flow' ); ?></span>
							<?php else : ?>
								<span class="mqs-status-ok"><?php /* translators: Status of a content item whose answer conditions point only to existing choices. */ esc_html_e( 'Normal', 'plugear-conditional-recommendation-flow' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<?php if ( ! empty( $choice_ids ) ) : ?>
			<h4><?php esc_html_e( 'Usage by choice', 'plugear-conditional-recommendation-flow' ); ?></h4>
			<ul class="mqs-choice-usage-list">
				<?php foreach ( $choices as $choice ) : ?>
					<?php if ( isset( $choice['id'] ) ) : ?>
						<li>
							<strong><?php echo esc_html( $choice['text'] ); ?></strong>:
							<?php
							$count = $choice_usage[ $choice['id'] ];
							if ( $count > 0 ) {
								printf(
									esc_html(
										/* translators: %d: number of content items */
										_n(
											'Used by %d content item (removal will affect it)',
											'Used by %d content items (removal will affect them)',
											(int) $count,
											'plugear-conditional-recommendation-flow'
										)
									),
									(int) $count
								);
							} else {
								/* translators: Usage of a choice: no content item refers to it. */
								esc_html_e( 'Unused', 'plugear-conditional-recommendation-flow' );
							}
							?>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	<?php endif; ?>
	<?php if ( ! Post_Types::current_user_can_read_all( 'plg_mqs_content' ) ) : ?>
		<p class="description"><?php esc_html_e( 'Only content items you can view are listed and counted here. Content items you cannot view may also use these choices, so removing a choice can affect their answer conditions.', 'plugear-conditional-recommendation-flow' ); ?></p>
	<?php endif; ?>
	<?php
} )( $post );
