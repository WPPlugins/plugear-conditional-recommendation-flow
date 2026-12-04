<?php
/**
 * Results Template
 *
 * Expects $contents (WP_Post[]): the matching result content items, and $design (array):
 * the text settings of the question set.
 *
 * The body is wrapped in a function so the template's variables stay local.
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( $contents, $design ) {
	if ( empty( $contents ) ) {
		return;
	}

	// テキスト設定（渡されなかったものは既定の文言）.
	$plg_mqs_default_texts = Meta_Boxes::get_default_texts();
	$results_count_text    = isset( $design['results_count_text'] ) ? $design['results_count_text'] : $plg_mqs_default_texts['results_count_text'];
	$results_title         = isset( $design['results_title'] ) ? $design['results_title'] : $plg_mqs_default_texts['results_title'];
	$restart_button_text   = isset( $design['restart_button_text'] ) ? $design['restart_button_text'] : $plg_mqs_default_texts['restart_button_text'];

	// {count} プレースホルダーを実際の件数に置換
	$count_text = str_replace( '{count}', count( $contents ), $results_count_text );
	?>
	<div class="mqs-results-list">
		<span class="mqs-results-title"><?php echo esc_html( $results_title ); ?></span>
		<p class="mqs-results-count"><?php echo esc_html( $count_text ); ?></p>

		<ul class="mqs-result-items">
		<?php foreach ( $contents as $content ) : ?>
			<?php
			$content_classes = apply_filters(
				'plg_mqs_result_item_content_classes',
				[ 'mqs-result-item-content' ],
				$content
			);
			$content_class_attr = implode( ' ', array_map( 'sanitize_html_class', (array) $content_classes ) );
			?>
			<li class="mqs-result-item" data-content-id="<?php echo esc_attr( $content->ID ); ?>">
				<?php // 結果コンテンツのタイトルは管理用の名前なので出さない（HTML コメントにも残さない）. ?>
				<div class="<?php echo esc_attr( $content_class_attr ); ?>">
					<?php echo apply_filters( 'the_content', $content->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter; same output as the_content(). The content was filtered by kses on save according to the author's capabilities. ?>
				</div>
				<?php // 結果コンテンツのカスタムスクリプトは Pro だけの機能なので、この版では出さない（保存済みのメタも読まない）. ?>
			</li>
		<?php endforeach; ?>
		</ul>

		<div class="mqs-results-actions">
			<button type="button" class="mqs-restart-button"><?php echo esc_html( $restart_button_text ); ?></button>
		</div>
	</div>
	<?php
} )( isset( $contents ) ? $contents : [], isset( $design ) && is_array( $design ) ? $design : [] );
