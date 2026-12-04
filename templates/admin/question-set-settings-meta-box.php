<?php
/**
 * Question Set Settings Meta Box Template (Tabbed: Design / Text / Question Management)
 *
 * Expects $post (WP_Post): the question set being edited.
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
	// 現在の値を取得（デザイン設定）
	// 色とアイコンはフロントと同じ規則で読む（保存済みの値が不正なら既定の色 / none）.
	$default_colors     = Meta_Boxes::get_default_colors();
	$title              = get_post_meta( $post->ID, '_plg_mqs_title', true ) ?: '';
	$background_color   = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_background_color', true ), $default_colors['background_color'] );
	$text_color         = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_text_color', true ), $default_colors['text_color'] );
	$button_color       = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_button_color', true ), $default_colors['button_color'] );
	$button_text_color  = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_button_text_color', true ), $default_colors['button_text_color'] );
	$back_button_color  = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_back_button_color', true ), $default_colors['back_button_color'] );
	$progress_color     = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_progress_color', true ), $default_colors['progress_color'] );
	$enable_border      = get_post_meta( $post->ID, '_plg_mqs_enable_border', true );
	$enable_border      = ( '' === $enable_border ) ? '1' : $enable_border; // デフォルトON
	$border_color       = Meta_Boxes::sanitize_color( get_post_meta( $post->ID, '_plg_mqs_border_color', true ), $default_colors['border_color'] );
	$border_width       = get_post_meta( $post->ID, '_plg_mqs_border_width', true ) ?: '2';
	$enable_shadow      = get_post_meta( $post->ID, '_plg_mqs_enable_shadow', true );
	$enable_shadow      = ( '' === $enable_shadow ) ? '1' : $enable_shadow; // デフォルトON
	$color_preset       = get_post_meta( $post->ID, '_plg_mqs_color_preset', true ) ?: 'default';
	$icon_type          = Meta_Boxes::sanitize_icon_type( get_post_meta( $post->ID, '_plg_mqs_icon_type', true ) );

	// テキスト設定。欄には保存した値だけを入れ、既定の文言は placeholder に出す（空なら保存しない）.
	$plg_mqs_default_texts = Meta_Boxes::get_default_texts();
	$plg_mqs_saved_text    = static function ( $meta_key ) use ( $post ) {
		$value = get_post_meta( $post->ID, $meta_key, true );
		return is_string( $value ) ? $value : '';
	};
	$results_count_text    = $plg_mqs_saved_text( '_plg_mqs_results_count_text' );
	$results_title         = $plg_mqs_saved_text( '_plg_mqs_results_title' );
	$loading_text          = $plg_mqs_saved_text( '_plg_mqs_loading_text' );
	$no_results_text       = $plg_mqs_saved_text( '_plg_mqs_no_results_text' );
	$restart_button_text   = $plg_mqs_saved_text( '_plg_mqs_restart_button_text' );
	$back_button_text      = $plg_mqs_saved_text( '_plg_mqs_back_button_text' );

	$icon_types = Meta_Boxes::get_icon_types();

	// カラープリセット
	$color_presets = Meta_Boxes::get_color_presets();

	// プリセットと実際のカラー値の整合性チェック
	if ( 'custom' !== $color_preset && isset( $color_presets[ $color_preset ] ) ) {
		$preset = $color_presets[ $color_preset ];
		$color_fields_to_check = [ 'background_color', 'text_color', 'button_color', 'button_text_color', 'back_button_color', 'progress_color', 'border_color' ];
		foreach ( $color_fields_to_check as $field ) {
			if ( $$field !== $preset[ $field ] ) {
				$color_preset = 'custom';
				break;
			}
		}
	} elseif ( 'custom' !== $color_preset && ! isset( $color_presets[ $color_preset ] ) ) {
		$color_preset = 'custom';
	}

	// 設問の管理の行は保存してある並びから作り、状態や権限で絞らない（絞った ID は保存で並びから落ちる）.
	$question_ids = [];
	$stored_order = get_post_meta( $post->ID, '_plg_mqs_question_order', true );
	foreach ( is_array( $stored_order ) ? $stored_order : [] as $raw_id ) {
		$question_id = is_scalar( $raw_id ) ? (int) $raw_id : 0;
		if ( $question_id > 0 && ! in_array( $question_id, $question_ids, true ) ) {
			$question_ids[] = $question_id;
		}
	}
	$add_question_url = admin_url( 'post-new.php?post_type=plg_mqs_question&question_set_id=' . $post->ID );
	?>
	<div class="mqs-settings-tabs">
		<nav class="mqs-tab-nav">
			<button type="button" class="mqs-tab-button is-active" data-tab="design"><?php /* translators: Tab of the question set settings: colors, border and icon. */ esc_html_e( 'Design', 'plugear-conditional-recommendation-flow' ); ?></button>
			<button type="button" class="mqs-tab-button" data-tab="text"><?php /* translators: Tab of the question set settings: the texts shown in the simulator. */ esc_html_e( 'Text', 'plugear-conditional-recommendation-flow' ); ?></button>
			<button type="button" class="mqs-tab-button" data-tab="questions"><?php esc_html_e( 'Manage questions', 'plugear-conditional-recommendation-flow' ); ?></button>
		</nav>

		<!-- Design tab -->
		<div class="mqs-tab-content is-active" data-tab="design">
			<div class="mqs-fields">
				<!-- Color presets -->
				<div class="mqs-field">
					<label class="mqs-field-label"><?php esc_html_e( 'Color preset', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="hidden"
							   id="_plg_mqs_color_preset"
							   name="_plg_mqs_color_preset"
							   value="<?php echo esc_attr( $color_preset ); ?>">
						<div class="mqs-preset-selector">
							<?php foreach ( $color_presets as $key => $preset ) :
								$preset_colors = array_diff_key( $preset, [ 'label' => '' ] );
							?>
								<label class="mqs-preset-option">
									<input type="radio"
										   name="plg_mqs_color_preset_radio"
										   value="<?php echo esc_attr( $key ); ?>"
										   <?php checked( $color_preset, $key ); ?>
										   data-colors="<?php echo esc_attr( wp_json_encode( $preset_colors ) ); ?>">
									<span class="mqs-preset-preview">
										<span class="mqs-preset-card" style="background:<?php echo esc_attr( $preset['background_color'] ); ?>; border-color:<?php echo esc_attr( $preset['border_color'] ); ?>;">
											<span class="mqs-preset-text" style="color:<?php echo esc_attr( $preset['text_color'] ); ?>;">Aa</span>
											<span class="mqs-preset-bar" style="background:<?php echo esc_attr( $preset['progress_color'] ); ?>;"></span>
											<span class="mqs-preset-btn" style="background:<?php echo esc_attr( $preset['button_color'] ); ?>; color:<?php echo esc_attr( $preset['button_text_color'] ); ?>;">OK</span>
										</span>
									</span>
									<span class="mqs-preset-label"><?php echo esc_html( $preset['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
				<!-- Toggle for the detailed color settings -->
				<div class="mqs-field">
					<div class="mqs-field-control">
						<button type="button" class="mqs-advanced-toggle" id="mqs-color-advanced-toggle">
							<?php esc_html_e( 'Color preset advanced settings', 'plugear-conditional-recommendation-flow' ); ?>
							<svg class="mqs-toggle-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</button>
					</div>
				</div>
				<!-- Detailed color settings (collapsible) -->
				<div class="mqs-advanced-colors" id="mqs-advanced-colors" style="display: none;">
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_background_color"><?php esc_html_e( 'Background color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_background_color"
								   name="_plg_mqs_background_color"
								   value="<?php echo esc_attr( $background_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_text_color"><?php esc_html_e( 'Text color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_text_color"
								   name="_plg_mqs_text_color"
								   value="<?php echo esc_attr( $text_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_button_color"><?php esc_html_e( 'Restart button color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_button_color"
								   name="_plg_mqs_button_color"
								   value="<?php echo esc_attr( $button_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_button_text_color"><?php esc_html_e( 'Restart button text color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_button_text_color"
								   name="_plg_mqs_button_text_color"
								   value="<?php echo esc_attr( $button_text_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_back_button_color"><?php esc_html_e( 'Back button color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_back_button_color"
								   name="_plg_mqs_back_button_color"
								   value="<?php echo esc_attr( $back_button_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
					<div class="mqs-field">
						<label class="mqs-field-label" for="_plg_mqs_progress_color"><?php esc_html_e( 'Progress bar color', 'plugear-conditional-recommendation-flow' ); ?></label>
						<div class="mqs-field-control">
							<input type="text"
								   id="_plg_mqs_progress_color"
								   name="_plg_mqs_progress_color"
								   value="<?php echo esc_attr( $progress_color ); ?>"
								   class="mqs-color-picker" />
						</div>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_enable_border"><?php /* translators: Design setting: the border around the simulator. */ esc_html_e( 'Border', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<label>
							<input type="checkbox"
								   id="_plg_mqs_enable_border"
								   name="_plg_mqs_enable_border"
								   value="1"
								   <?php checked( $enable_border, '1' ); ?> />
							<?php esc_html_e( 'Show border', 'plugear-conditional-recommendation-flow' ); ?>
						</label>
						<div class="mqs-border-options<?php echo ( '1' !== $enable_border ) ? ' mqs-is-hidden' : ''; ?>">
							<div class="mqs-border-option-field">
								<label for="_plg_mqs_border_color"><?php esc_html_e( 'Color:', 'plugear-conditional-recommendation-flow' ); ?></label>
								<input type="text"
									   id="_plg_mqs_border_color"
									   name="_plg_mqs_border_color"
									   value="<?php echo esc_attr( $border_color ); ?>"
									   class="mqs-color-picker" />
							</div>
							<div>
								<label for="_plg_mqs_border_width"><?php esc_html_e( 'Thickness:', 'plugear-conditional-recommendation-flow' ); ?></label>
								<input type="number"
									   id="_plg_mqs_border_width"
									   name="_plg_mqs_border_width"
									   value="<?php echo esc_attr( $border_width ); ?>"
									   min="1"
									   max="5"
									   class="mqs-input-small" /> px
							</div>
						</div>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_enable_shadow"><?php /* translators: Design setting: the drop shadow of the simulator. */ esc_html_e( 'Shadow', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<label>
							<input type="checkbox"
								   id="_plg_mqs_enable_shadow"
								   name="_plg_mqs_enable_shadow"
								   value="1"
								   <?php checked( $enable_shadow, '1' ); ?> />
							<?php esc_html_e( 'Show shadow', 'plugear-conditional-recommendation-flow' ); ?>
						</label>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label"><?php /* translators: Design setting: the icon shown next to the simulator title. */ esc_html_e( 'Icon', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<div class="mqs-icon-selector">
							<?php foreach ( $icon_types as $value => $label ) : ?>
								<label class="mqs-icon-option">
									<input type="radio"
										   name="_plg_mqs_icon_type"
										   value="<?php echo esc_attr( $value ); ?>"
										   <?php checked( $icon_type, $value ); ?>>
									<span class="mqs-icon-preview">
										<?php echo wp_kses( Meta_Boxes::get_icon_svg( $value ), Meta_Boxes::get_icon_svg_allowed_html() ); ?>
									</span>
									<span class="mqs-icon-label"><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<p class="description"><?php esc_html_e( 'Choose the icon shown next to the title.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
			</div>
		</div>

		<!-- Text tab -->
		<div class="mqs-tab-content" data-tab="text">
			<p class="description"><?php esc_html_e( 'Fields with a placeholder use their default text when left empty, shown in the site\'s language.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<div class="mqs-fields">
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_title"><?php esc_html_e( 'Simulator title', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_title"
							   name="_plg_mqs_title"
							   value="<?php echo esc_attr( $title ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Enter the title shown at the top of the simulator.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_results_title"><?php esc_html_e( 'Result title', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_results_title"
							   name="_plg_mqs_results_title"
							   value="<?php echo esc_attr( $results_title ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['results_title'] ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Text displayed as the result heading.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_results_count_text"><?php esc_html_e( 'Result count text', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_results_count_text"
							   name="_plg_mqs_results_count_text"
							   value="<?php echo esc_attr( $results_count_text ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['results_count_text'] ); ?>"
							   class="regular-text" />
						<?php /* translators: Keep "{count}" as is; it is replaced with the number of matched results. */ ?>
						<p class="description"><?php echo esc_html( __( '{count} will be replaced with the number of matches. e.g. "Results found: {count}".', 'plugear-conditional-recommendation-flow' ) ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_loading_text"><?php esc_html_e( 'Loading text', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_loading_text"
							   name="_plg_mqs_loading_text"
							   value="<?php echo esc_attr( $loading_text ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['loading_text'] ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Text displayed while loading results.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_no_results_text"><?php esc_html_e( 'No-results text', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_no_results_text"
							   name="_plg_mqs_no_results_text"
							   value="<?php echo esc_attr( $no_results_text ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['no_results_text'] ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Text shown when no content matches.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_restart_button_text"><?php esc_html_e( 'Restart button', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_restart_button_text"
							   name="_plg_mqs_restart_button_text"
							   value="<?php echo esc_attr( $restart_button_text ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['restart_button_text'] ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Text for the button that restarts the diagnosis.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
				<div class="mqs-field">
					<label class="mqs-field-label" for="_plg_mqs_back_button_text"><?php esc_html_e( 'Back button', 'plugear-conditional-recommendation-flow' ); ?></label>
					<div class="mqs-field-control">
						<input type="text"
							   id="_plg_mqs_back_button_text"
							   name="_plg_mqs_back_button_text"
							   value="<?php echo esc_attr( $back_button_text ); ?>"
							   placeholder="<?php echo esc_attr( $plg_mqs_default_texts['back_button_text'] ); ?>"
							   class="regular-text" />
						<p class="description"><?php esc_html_e( 'Text for the button that goes back to the previous question.', 'plugear-conditional-recommendation-flow' ); ?></p>
					</div>
				</div>
			</div>
		</div>

		<!-- Questions tab -->
		<div class="mqs-tab-content" data-tab="questions">
			<input type="hidden" name="_plg_mqs_question_order" id="mqs-question-order-input" value="<?php echo esc_attr( implode( ',', $question_ids ) ); ?>" />

			<div class="mqs-questions-manager">
				<p class="description"><?php esc_html_e( 'Drag & drop to reorder questions.', 'plugear-conditional-recommendation-flow' ); ?></p>

				<?php if ( empty( $question_ids ) ) : ?>
					<p class="mqs-no-questions"><?php esc_html_e( 'No questions yet.', 'plugear-conditional-recommendation-flow' ); ?></p>
				<?php endif; ?>

				<ul id="mqs-questions-sortable" class="mqs-questions-list<?php echo empty( $question_ids ) ? ' is-empty' : ''; ?>" data-question-set-id="<?php echo esc_attr( $post->ID ); ?>">
					<?php foreach ( $question_ids as $index => $question_id ) : ?>
						<?php
						$question = get_post( $question_id );
						$readable = $question instanceof \WP_Post && 'plg_mqs_question' === $question->post_type && Post_Types::current_user_can_read( $question );
						$edit_url = $readable && current_user_can( 'edit_post', $question_id ) ? (string) get_edit_post_link( $question_id ) : '';
						?>
						<li class="mqs-question-item" data-question-id="<?php echo esc_attr( $question_id ); ?>">
							<span class="mqs-question-handle dashicons dashicons-menu"></span>
							<span class="mqs-question-number"><?php echo esc_html( $index + 1 ); ?></span>
							<?php if ( $readable ) : ?>
								<span class="mqs-question-title"><?php echo esc_html( $question->post_title ); ?></span>
							<?php else : ?>
								<span class="mqs-question-title"><?php /* translators: Shown in place of the title of a question the current user cannot view. */ esc_html_e( 'Question you cannot view', 'plugear-conditional-recommendation-flow' ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $edit_url ) : ?>
								<a href="<?php echo esc_url( $edit_url ); ?>" class="mqs-question-edit" target="_blank" rel="noopener">
									<span class="mqs-question-edit-label"><?php esc_html_e( 'Edit', 'plugear-conditional-recommendation-flow' ); ?></span>
									<svg class="mqs-question-edit-icon" width="12" height="12" viewBox="0 0 12 12" aria-hidden="true" focusable="false">
										<path d="M4 3h5v5M9 3 3.5 8.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
									</svg>
								</a>
							<?php endif; ?>
							<button type="button" class="mqs-question-remove" title="<?php esc_attr_e( 'Delete', 'plugear-conditional-recommendation-flow' ); ?>">&times;</button>
						</li>
					<?php endforeach; ?>
				</ul>

				<p class="mqs-add-question-wrap">
					<button type="button" class="button button-primary" id="mqs-open-add-questions-modal">
						<?php esc_html_e( 'Add question', 'plugear-conditional-recommendation-flow' ); ?>
					</button>
					<a href="<?php echo esc_url( $add_question_url ); ?>" class="button">
						<?php esc_html_e( 'Create new question', 'plugear-conditional-recommendation-flow' ); ?>
					</a>
				</p>
			</div>
		</div>

	</div>

	<!-- Add-question modal -->
	<div id="mqs-add-questions-modal" class="mqs-modal mqs-is-hidden">
		<div class="mqs-modal-overlay"></div>
		<div class="mqs-modal-content">
			<div class="mqs-modal-header">
				<h3><?php esc_html_e( 'Add question', 'plugear-conditional-recommendation-flow' ); ?></h3>
				<button type="button" class="mqs-modal-close">&times;</button>
			</div>
			<div class="mqs-modal-body">
				<div class="mqs-modal-loading"><?php esc_html_e( 'Loading...', 'plugear-conditional-recommendation-flow' ); ?></div>
				<div class="mqs-modal-questions-list"></div>
				<p class="mqs-modal-empty mqs-is-hidden"><?php esc_html_e( 'No questions available to add.', 'plugear-conditional-recommendation-flow' ); ?></p>
			</div>
			<div class="mqs-modal-footer">
				<button type="button" class="button" id="mqs-modal-cancel"><?php esc_html_e( 'Cancel', 'plugear-conditional-recommendation-flow' ); ?></button>
				<button type="button" class="button button-primary" id="mqs-add-selected-questions" disabled>
					<?php esc_html_e( 'Add selected questions', 'plugear-conditional-recommendation-flow' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Removal confirmation modal -->
	<div id="mqs-delete-confirm-modal" class="mqs-modal mqs-is-hidden">
		<div class="mqs-modal-overlay"></div>
		<div class="mqs-modal-content mqs-modal-small">
			<div class="mqs-modal-header">
				<h3><?php esc_html_e( 'Confirm', 'plugear-conditional-recommendation-flow' ); ?></h3>
				<button type="button" class="mqs-modal-close">&times;</button>
			</div>
			<div class="mqs-modal-body">
				<p><?php esc_html_e( 'Remove this question from the set?', 'plugear-conditional-recommendation-flow' ); ?></p>
			</div>
			<div class="mqs-modal-footer">
				<button type="button" class="button" id="mqs-delete-cancel"><?php esc_html_e( 'Cancel', 'plugear-conditional-recommendation-flow' ); ?></button>
				<button type="button" class="button button-link-delete" id="mqs-delete-confirm"><?php esc_html_e( 'Delete', 'plugear-conditional-recommendation-flow' ); ?></button>
			</div>
		</div>
	</div>
	<?php
} )( $post );
