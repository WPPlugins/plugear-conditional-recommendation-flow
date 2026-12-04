<?php
/**
 * Result Views
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts how many times the results of each question set were shown, and shows the
 * count on the question set edit screen.
 *
 * Every results response counts, including retakes, answers that matched no content
 * and visitors who are logged in, so the number is a count of views, not of people.
 * The count is a meta of the question set: it goes away with the post, and it is not
 * part of what a copy of the set carries over.
 */
class Result_Views {

	/**
	 * Post meta that holds the count. The leading underscore keeps it out of the custom
	 * fields box and away from the other meta-writing routes of core.
	 */
	const META_KEY = '_plg_mqs_result_views';

	/**
	 * Initialize hooks.
	 */
	public function init() {
		add_action( 'plg_mqs_results_shown', [ $this, 'count_view' ] );
	}

	/**
	 * Add one view to a question set.
	 *
	 * Concurrent requests for the same set may lose an increment (read, then write);
	 * that is acceptable for a running total shown as a rough figure.
	 *
	 * @param int $question_set_id Question set ID.
	 */
	public function count_view( $question_set_id ) {
		$question_set_id = absint( $question_set_id );
		if ( ! $question_set_id || 'plg_mqs_question_set' !== get_post_type( $question_set_id ) ) {
			return;
		}

		update_post_meta( $question_set_id, self::META_KEY, self::get_count( $question_set_id ) + 1 );
	}

	/**
	 * Number of times the results of a question set were shown.
	 *
	 * @param int $question_set_id Question set ID.
	 * @return int
	 */
	public static function get_count( $question_set_id ) {
		return absint( get_post_meta( $question_set_id, self::META_KEY, true ) );
	}

	/**
	 * Render the count for the question set edit screen.
	 *
	 * @param \WP_Post $post Question set.
	 */
	public static function render( $post ) {
		Template::get_template(
			'admin/result-views.php',
			[
				'count' => self::get_count( $post->ID ),
			]
		);
	}
}
