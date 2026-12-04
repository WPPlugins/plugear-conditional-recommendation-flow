<?php
/**
 * Admin Actions
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Actions class - handles the duplication row actions and notices.
 */
class Admin_Actions {

	/**
	 * Post types the "複製" row action handles.
	 *
	 * The handler receives a post ID from the URL, so it refuses any other post type
	 * itself (otherwise any post the user can edit could be copied through it).
	 * A question set copy carries the set's settings and question order; copying a set
	 * together with its questions and result contents is a Pro edition feature.
	 */
	const DUPLICABLE_POST_TYPES = [ 'plg_mqs_question_set', 'plg_mqs_question', 'plg_mqs_content' ];

	/**
	 * Initialize admin actions
	 */
	public function init() {
		// Row actions.
		add_filter( 'post_row_actions', [ $this, 'add_row_actions' ], 10, 2 );

		// Admin post handlers.
		add_action( 'admin_post_plg_mqs_duplicate_post', [ $this, 'handle_duplicate_post' ] );

		// Admin notices.
		add_action( 'admin_notices', [ $this, 'display_admin_notices' ] );
	}

	/**
	 * Add row actions to post list screens
	 *
	 * @param array    $actions Existing actions.
	 * @param \WP_Post $post    Post object.
	 * @return array Modified actions.
	 */
	public function add_row_actions( $actions, $post ) {
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		switch ( $post->post_type ) {
			case 'plg_mqs_question_set':
			case 'plg_mqs_question':
			case 'plg_mqs_content':
				$actions['plg_mqs_duplicate'] = sprintf(
					'<a href="%s">%s</a>',
					esc_url( $this->get_action_url( 'plg_mqs_duplicate_post', $post->ID ) ),
					esc_html__( 'Duplicate', 'plugear-conditional-recommendation-flow' )
				);
				break;
		}

		return $actions;
	}

	/**
	 * Generate action URL with nonce
	 *
	 * @param string $action  Action name.
	 * @param int    $post_id Post ID.
	 * @return string URL.
	 */
	private function get_action_url( $action, $post_id ) {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . $action . '&post_id=' . $post_id ),
			$action . '_' . $post_id,
			'plg_mqs_nonce'
		);
	}

	/**
	 * Handle simple post duplication
	 */
	public function handle_duplicate_post() {
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

		if ( ! $post_id || ! check_admin_referer( 'plg_mqs_duplicate_post_' . $post_id, 'plg_mqs_nonce' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'plugear-conditional-recommendation-flow' ) );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'plugear-conditional-recommendation-flow' ) );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_die( esc_html__( 'Post not found.', 'plugear-conditional-recommendation-flow' ) );
		}

		if ( ! in_array( $post->post_type, self::DUPLICABLE_POST_TYPES, true ) ) {
			wp_die( esc_html__( 'This type of post cannot be duplicated.', 'plugear-conditional-recommendation-flow' ) );
		}

		$result = Duplicator::duplicate_post( $post_id );

		if ( is_wp_error( $result ) ) {
			$this->set_admin_notice( 'error', $result->get_error_message() );
		} else {
			$messages = [
				sprintf(
					/* translators: %s: post title */
					__( 'Duplicated "%s".', 'plugear-conditional-recommendation-flow' ),
					$post->post_title
				),
			];
			$messages = array_merge( $messages, $this->get_left_out_messages( $post ) );

			$this->set_admin_notice( count( $messages ) > 1 ? 'warning' : 'success', $messages );
		}

		wp_safe_redirect( admin_url( 'edit.php?post_type=' . $post->post_type ) );
		exit;
	}

	private function get_left_out_messages( \WP_Post $post ): array {
		$messages = [];
		if ( 'plg_mqs_question_set' === $post->post_type ) {
			$unreadable = Duplicator::count_unreadable_questions( $post->ID );
			if ( $unreadable > 0 ) {
				$messages[] = sprintf(
					/* translators: %d: number of questions the current user cannot view. */
					_n(
						'%d question you cannot view was not copied to the question order of the copy.',
						'%d questions you cannot view were not copied to the question order of the copy.',
						$unreadable,
						'plugear-conditional-recommendation-flow'
					),
					$unreadable
				);
			}
		}
		if ( 'plg_mqs_content' === $post->post_type && ! Duplicator::can_copy_question_set_link( $post->ID ) ) {
			$messages[] = __( 'The copy is not linked to a question set, because the question set of the original is not one you can edit. Its answer conditions were not copied either.', 'plugear-conditional-recommendation-flow' );
		}
		return $messages;
	}

	/**
	 * Set admin notice via transient
	 *
	 * @param string          $type    Notice type: success, error, warning, info.
	 * @param string|string[] $message Notice message, or one message per paragraph.
	 */
	private function set_admin_notice( $type, $message ) {
		set_transient(
			'plg_mqs_admin_notice_' . get_current_user_id(),
			[
				'type'    => $type,
				'message' => $message,
			],
			60
		);
	}

	/**
	 * Display admin notices from transients
	 */
	public function display_admin_notices() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		$plugin_post_types = [ 'plg_mqs_question_set', 'plg_mqs_question', 'plg_mqs_content' ];
		if ( ! in_array( $screen->post_type, $plugin_post_types, true ) ) {
			return;
		}

		$transient_key = 'plg_mqs_admin_notice_' . get_current_user_id();
		$notice        = get_transient( $transient_key );
		if ( ! $notice ) {
			return;
		}

		delete_transient( $transient_key );

		if ( ! is_array( $notice ) || ! isset( $notice['type'], $notice['message'] ) ) {
			return;
		}

		echo '<div class="notice notice-' . esc_attr( $notice['type'] ) . ' is-dismissible">';
		foreach ( (array) $notice['message'] as $message ) {
			echo '<p>' . esc_html( $message ) . '</p>';
		}
		echo '</div>';
	}
}
