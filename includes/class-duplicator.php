<?php
/**
 * Duplicator
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Duplicator class - handles single-post duplication for question sets, questions and contents.
 *
 * Duplicating a whole set together with its questions and contents, and the custom scripts
 * of result contents, are Pro edition features: copies made here never carry the scripts
 * (the source keeps them).
 */
class Duplicator {

	/**
	 * Meta keys to copy for question sets: suffix => meta key
	 *
	 * This is the canonical list: export / import (Pro) uses the same keys (the suffixes are the
	 * keys of the export file, the meta keys are what is stored).
	 *
	 * @return array<string, string>
	 */
	public static function get_question_set_meta_keys() {
		return [
			// Design.
			'title'               => '_plg_mqs_title',
			'color_preset'        => '_plg_mqs_color_preset',
			'background_color'    => '_plg_mqs_background_color',
			'text_color'          => '_plg_mqs_text_color',
			'button_color'        => '_plg_mqs_button_color',
			'button_text_color'   => '_plg_mqs_button_text_color',
			'back_button_color'   => '_plg_mqs_back_button_color',
			'progress_color'      => '_plg_mqs_progress_color',
			'enable_border'       => '_plg_mqs_enable_border',
			'border_color'        => '_plg_mqs_border_color',
			'border_width'        => '_plg_mqs_border_width',
			'enable_shadow'       => '_plg_mqs_enable_shadow',
			'icon_type'           => '_plg_mqs_icon_type',
			'grid_columns_pc'     => '_plg_mqs_grid_columns_pc',
			'grid_columns_tablet' => '_plg_mqs_grid_columns_tablet',
			'grid_columns_mobile' => '_plg_mqs_grid_columns_mobile',
			// Text.
			'results_title'       => '_plg_mqs_results_title',
			'results_count_text'  => '_plg_mqs_results_count_text',
			'loading_text'        => '_plg_mqs_loading_text',
			'no_results_text'     => '_plg_mqs_no_results_text',
			'restart_button_text' => '_plg_mqs_restart_button_text',
			'back_button_text'    => '_plg_mqs_back_button_text',
			// Structure.
			'question_order'      => '_plg_mqs_question_order',
		];
	}

	/**
	 * Generate a unique choice ID
	 *
	 * @return string
	 */
	private static function generate_choice_id() {
		$chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		$id    = 'choice_';
		for ( $i = 0; $i < 5; $i++ ) {
			$id .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
		}
		return $id;
	}

	/**
	 * Generate new choice IDs for all choices
	 *
	 * @param array $choices Array of choice data.
	 * @return array [ 'choices' => array, 'map' => array (old_id => new_id) ]
	 */
	private static function generate_new_choice_ids( $choices ) {
		if ( ! is_array( $choices ) ) {
			return [
				'choices' => [],
				'map'     => [],
			];
		}

		$map         = [];
		$new_ids     = [];
		$new_choices = [];

		foreach ( $choices as $choice ) {
			$old_id = isset( $choice['id'] ) ? $choice['id'] : '';

			// Generate unique new ID.
			do {
				$new_id = self::generate_choice_id();
			} while ( in_array( $new_id, $new_ids, true ) );

			$new_ids[] = $new_id;

			if ( $old_id ) {
				$map[ $old_id ] = $new_id;
			}

			$new_choices[] = [
				'id'   => $new_id,
				'text' => isset( $choice['text'] ) ? $choice['text'] : '',
			];
		}

		return [
			'choices' => $new_choices,
			'map'     => $map,
		];
	}

	/**
	 * Duplicate a single post (simple duplication)
	 *
	 * @param int   $post_id Post ID to duplicate.
	 * @param array $options Options: title_suffix, post_status.
	 * @return int|\WP_Error New post ID or WP_Error.
	 */
	public static function duplicate_post( $post_id, $options = [] ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'not_found', __( 'Source post not found.', 'plugear-conditional-recommendation-flow' ) );
		}

		$suffix = isset( $options['title_suffix'] ) ? $options['title_suffix'] : __( '(Copy)', 'plugear-conditional-recommendation-flow' );
		$status = isset( $options['post_status'] ) ? $options['post_status'] : 'draft';

		$new_post_data = [
			'post_title'   => $post->post_title . $suffix,
			'post_content' => $post->post_content,
			'post_status'  => $status,
			'post_type'    => $post->post_type,
			'post_author'  => get_current_user_id(),
		];

		// wp_insert_post() and update_post_meta() unslash their input. Slash first so
		// backslashes survive (e.g. the \u003c escapes in block attributes).
		$new_post_id = wp_insert_post( wp_slash( $new_post_data ), true );
		if ( is_wp_error( $new_post_id ) ) {
			return $new_post_id;
		}

		switch ( $post->post_type ) {
			case 'plg_mqs_question_set':
				// Copy all question set meta.
				foreach ( self::get_question_set_meta_keys() as $meta_key ) {
					$value = get_post_meta( $post_id, $meta_key, true );
					if ( '_plg_mqs_question_order' === $meta_key && is_array( $value ) ) {
						$value = self::readable_questions( self::stored_question_ids( $value ) );
					}
					if ( '' !== $value ) {
						update_post_meta( $new_post_id, $meta_key, wp_slash( $value ) );
					}
				}
				break;

			case 'plg_mqs_question':
				// Copy choices with new IDs.
				$choices = get_post_meta( $post_id, '_plg_mqs_choices', true );
				if ( is_array( $choices ) && ! empty( $choices ) ) {
					$result = self::generate_new_choice_ids( $choices );
					update_post_meta( $new_post_id, '_plg_mqs_choices', wp_slash( $result['choices'] ) );
				}
				break;

			case 'plg_mqs_content':
				// The answer conditions go with the link: without it they would match any answer once the copy is linked to another set.
				if ( self::can_copy_question_set_link( $post_id ) ) {
					// Copy answer matrix as-is.
					$matrix = get_post_meta( $post_id, '_plg_mqs_answer_matrix', true );
					if ( is_array( $matrix ) ) {
						update_post_meta( $new_post_id, '_plg_mqs_answer_matrix', wp_slash( $matrix ) );
					}

					// Copy question set ID.
					$set_id = get_post_meta( $post_id, '_plg_mqs_question_set_id', true );
					if ( $set_id ) {
						update_post_meta( $new_post_id, '_plg_mqs_question_set_id', $set_id );
					}
				}

				// Copy display order.
				$order = get_post_meta( $post_id, '_plg_mqs_display_order', true );
				if ( '' !== $order ) {
					update_post_meta( $new_post_id, '_plg_mqs_display_order', $order );
				}

				break;
		}

		return $new_post_id;
	}

	public static function count_unreadable_questions( int $set_id ): int {
		$order = get_post_meta( $set_id, '_plg_mqs_question_order', true );
		if ( ! is_array( $order ) ) {
			return 0;
		}
		$question_ids = self::stored_question_ids( $order );
		return count( $question_ids ) - count( self::readable_questions( $question_ids ) );
	}

	public static function can_copy_question_set_link( int $content_id ): bool {
		$set_id = absint( get_post_meta( $content_id, '_plg_mqs_question_set_id', true ) );
		return 0 === $set_id || ( 'plg_mqs_question_set' === get_post_type( $set_id ) && current_user_can( 'edit_post', $set_id ) );
	}

	private static function stored_question_ids( array $order ): array {
		$question_ids = [];
		// Must match the rows of the "Manage questions" tab, which the left-out count is compared with.
		foreach ( $order as $raw_id ) {
			$question_id = is_scalar( $raw_id ) ? (int) $raw_id : 0;
			if ( $question_id > 0 && ! in_array( $question_id, $question_ids, true ) ) {
				$question_ids[] = $question_id;
			}
		}
		return $question_ids;
	}

	private static function readable_questions( array $question_ids ): array {
		return array_values(
			array_filter(
				array_map( 'intval', $question_ids ),
				static function ( $question_id ) {
					return $question_id > 0 && 'plg_mqs_question' === get_post_type( $question_id ) && Post_Types::current_user_can_read( $question_id );
				}
			)
		);
	}
}
