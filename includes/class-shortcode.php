<?php
/**
 * Shortcode
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode class
 */
class Shortcode {

	/**
	 * Question set statuses that never run on the frontend, not even for users
	 * who can edit the set: trash (deleted from the user's point of view) and
	 * auto-draft (an unsaved editor placeholder that core purges after 7 days).
	 */
	const HIDDEN_SET_STATUSES = [ 'trash', 'auto-draft' ];

	/**
	 * Upper bound on the answers one results request may carry.
	 *
	 * 診断は 1 設問に 1 回答なので、実際のリクエストは設問数と同じ件数になる。
	 * 非ログインで呼べる口なので、桁外れに大きい配列はここで断る。
	 */
	const MAX_ANSWERS = 100;

	/**
	 * Initialize shortcode
	 */
	public function init() {
		add_shortcode( 'plg_mqs_simulator', [ $this, 'render_simulator' ] );
		add_action( 'wp_ajax_plg_mqs_get_results', [ $this, 'ajax_get_results' ] );
		add_action( 'wp_ajax_nopriv_plg_mqs_get_results', [ $this, 'ajax_get_results' ] );
	}

	/**
	 * Whether the post is a question set that may run on the frontend for the
	 * current user (shortcode / block render and the results AJAX).
	 *
	 * A set that is published without a password runs for everyone. Any other
	 * set runs only for users who can edit it, so they can preview it.
	 *
	 * @param \WP_Post|null $post Post object.
	 * @return bool
	 */
	public static function is_renderable_question_set( $post ) {
		if ( ! $post instanceof \WP_Post
			|| 'plg_mqs_question_set' !== $post->post_type
			|| in_array( $post->post_status, self::HIDDEN_SET_STATUSES, true ) ) {
			return false;
		}
		if ( self::is_shown_to_visitors( $post ) ) {
			return true;
		}
		// edit_post は登録されていない投稿ステータスで _doing_it_wrong を出すので、先に外す.
		return null !== get_post_status_object( $post->post_status )
			&& current_user_can( 'edit_post', $post->ID );
	}

	/**
	 * Whether visitors see the question set: published, without a password.
	 *
	 * @param \WP_Post $question_set Question set post.
	 * @return bool
	 */
	public static function is_shown_to_visitors( \WP_Post $question_set ): bool {
		return 'publish' === $question_set->post_status && '' === (string) $question_set->post_password;
	}

	/**
	 * Render simulator shortcode
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_simulator( $atts ) {
		$atts = shortcode_atts(
			[
				'id'    => 0,
				'class' => '',
			],
			$atts,
			'plg_mqs_simulator'
		);

		$question_set_id = absint( $atts['id'] );
		if ( ! $question_set_id ) {
			return '';
		}

		$question_set = get_post( $question_set_id );
		if ( ! self::is_renderable_question_set( $question_set ) ) {
			return '';
		}

		// 設問を取得
		$questions = Post_Types::get_questions_by_set( $question_set_id );
		if ( empty( $questions ) ) {
			return '';
		}

		// デザイン設定を取得
		$design = $this->get_design_settings( $question_set_id );

		// 設置先の投稿 ID（ショートコードが実行されたページ）。
		// the_content 経由なら get_the_ID()、サイドバー等なら queried object に
		// フォールバック。取得できなければ 0（= 「全ページ」として集計）。
		$host_post_id = (int) get_the_ID();
		if ( ! $host_post_id ) {
			$host_post_id = (int) get_queried_object_id();
		}

		ob_start();
		Template::get_template(
			'shortcode/simulator.php',
			[
				'question_set_id' => $question_set_id,
				'question_set'    => $question_set,
				'questions'       => $questions,
				'design'          => $design,
				'custom_class'    => sanitize_html_class( $atts['class'] ),
				'host_post_id'    => $host_post_id,
			]
		);
		// nonce はテーマが上書きできるテンプレートに入れない（上書きの古い写しが結果の取得を止めてしまう）.
		printf(
			'<input type="hidden" class="mqs-nonce" data-set-id="%1$d" value="%2$s" />',
			(int) $question_set_id,
			esc_attr( wp_create_nonce( 'plg_mqs_frontend_nonce_' . $question_set_id ) )
		);
		return ob_get_clean();
	}

	/**
	 * Get design settings for a question set
	 *
	 * @param int $question_set_id Question set ID.
	 * @return array
	 */
	private function get_design_settings( $question_set_id ) {
		$defaults = array_merge(
			[
				'title'             => '',
				'background_color'  => '#fafafa',
				'text_color'        => '#1e293b',
				'button_color'      => '#0d9488',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#0d9488',
				'progress_color'    => '#0d9488',
				'enable_border'     => '1',
				'border_color'      => '#e2e8f0',
				'border_width'      => '2',
				'enable_shadow'     => '1',
				'icon_type'         => 'none',
			],
			Meta_Boxes::get_default_texts()
		);

		$design    = [];
		$meta_keys = Duplicator::get_question_set_meta_keys();
		foreach ( $defaults as $key => $default ) {
			$value = get_post_meta( $question_set_id, $meta_keys[ $key ], true );
			$design[ $key ] = ( '' === $value ) ? $default : $value;
		}

		// 保存済みの値が不正でも使わない（色は style 属性に、アイコンはファイル名に入る）。
		// 古いバージョンで保存された値もここで既定値 / none に落とす.
		foreach ( array_keys( Meta_Boxes::get_default_colors() ) as $color_key ) {
			$design[ $color_key ] = Meta_Boxes::sanitize_color( $design[ $color_key ], $defaults[ $color_key ] );
		}
		$design['icon_type'] = Meta_Boxes::sanitize_icon_type( $design['icon_type'] );

		return $design;
	}

	/**
	 * Validate and sanitize the answers posted to the results AJAX
	 *
	 * The frontend sends one answer per question: answers[<question ID>] = <choice ID>
	 * ("choice_" + 5 characters), or a numeric choice index for choices saved before
	 * choice IDs existed.
	 *
	 * @param mixed $raw $_POST['answers'] after wp_unslash() and sanitize_text_field() on every value.
	 * @return array|null Question ID (int) => choice ID (string) or index (int).
	 *                    null when the shape is not the expected one.
	 */
	public static function parse_answers( $raw ) {
		if ( ! is_array( $raw ) || empty( $raw ) || count( $raw ) > self::MAX_ANSWERS ) {
			return null;
		}

		$answers = [];
		foreach ( $raw as $question_id => $choice ) {
			$question_id = (string) $question_id;
			if ( ! ctype_digit( $question_id ) || strlen( $question_id ) > 20 || 0 === absint( $question_id ) ) {
				return null;
			}
			if ( is_int( $choice ) && $choice >= 0 ) {
				$choice = (string) $choice;
			}
			if ( ! is_string( $choice ) ) {
				return null;
			}

			if ( preg_match( '/^choice_[a-z0-9]{5}$/', $choice ) ) {
				$answers[ absint( $question_id ) ] = $choice;
			} elseif ( ctype_digit( $choice ) && strlen( $choice ) <= 4 ) {
				$answers[ absint( $question_id ) ] = absint( $choice );
			} else {
				return null;
			}
		}

		return $answers;
	}

	/**
	 * AJAX handler to get matching results
	 */
	public function ajax_get_results() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce action contains the question set ID, so the ID is read first and the nonce is checked on the next line.
		$question_set_id = isset( $_POST['question_set_id'] ) ? absint( $_POST['question_set_id'] ) : 0;
		check_ajax_referer( 'plg_mqs_frontend_nonce_' . $question_set_id, 'nonce' );

		// 正規化してから、形（設問 ID => 選択肢 ID）と値を parse_answers() で確かめる。想定外の値はリクエストごと断る.
		$raw_answers  = isset( $_POST['answers'] ) && is_array( $_POST['answers'] )
			? map_deep( wp_unslash( $_POST['answers'] ), 'sanitize_text_field' )
			: null;
		$user_answers = self::parse_answers( $raw_answers );

		if ( ! $question_set_id || null === $user_answers ) {
			wp_send_json_error( [ 'message' => __( 'Invalid request.', 'plugear-conditional-recommendation-flow' ) ], 400 );
		}

		// 描画側と同じ条件で弾く（ゴミ箱に入れる・公開をやめる前に開かれたページからの送信も含む）.
		if ( ! self::is_renderable_question_set( get_post( $question_set_id ) ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid request.', 'plugear-conditional-recommendation-flow' ) ], 400 );
		}

		// マッチするコンテンツを取得
		$matching_contents = $this->get_matching_contents( $question_set_id, $user_answers );

		// 結果はサイトの言語で作る（ページの中の文言と同じ）。admin-ajax.php では、ログイン中の訪問者の
		// プロフィールの言語になってしまうため.
		$switched = switch_to_locale( get_locale() );
		try {
			$html = $this->render_results( $question_set_id, $matching_contents );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}

		self::fire_results_shown( $question_set_id, $user_answers, $matching_contents );

		wp_send_json_success( [
			'html'  => $html,
			'count' => count( $matching_contents ),
		] );
	}

	/**
	 * Build the results markup (also when nothing matched)
	 *
	 * @param int        $question_set_id   Question set ID.
	 * @param \WP_Post[] $matching_contents Matched result contents, in display order.
	 * @return string HTML.
	 */
	private function render_results( $question_set_id, $matching_contents ) {
		// デザイン/テキスト設定を取得
		$design = $this->get_design_settings( $question_set_id );

		if ( empty( $matching_contents ) ) {
			// 0件時: 設定テキスト + リスタートボタンを表示
			$html  = '<div class="mqs-results-list">';
			$html .= '<p class="mqs-no-results">' . esc_html( $design['no_results_text'] ) . '</p>';
			$html .= '<div class="mqs-results-actions">';
			$html .= '<button type="button" class="mqs-restart-button">' . esc_html( $design['restart_button_text'] ) . '</button>';
			$html .= '</div>';
			$html .= '</div>';
		} else {
			ob_start();
			Template::get_template(
				'shortcode/results.php',
				[
					'contents' => $matching_contents,
					'design'   => $design,
				]
			);
			$html = ob_get_clean();
		}

		return $html;
	}

	/**
	 * Fire the action that tells other code the results are about to be returned
	 *
	 * Runs once per answered diagnosis, right before the results response is sent, also
	 * when no content matched. It does not run for refused requests (invalid answers, a
	 * question set that is not rendered, a bad nonce).
	 *
	 * @param int        $question_set_id Question set ID.
	 * @param array      $user_answers    Question ID (int) => choice ID (string), or a numeric
	 *                                    index (int) for choices saved before choice IDs existed.
	 * @param \WP_Post[] $contents        Result contents shown, in display order.
	 */
	private static function fire_results_shown( $question_set_id, $user_answers, $contents ) {
		$content_ids = array_map(
			static function ( $content ) {
				return (int) $content->ID;
			},
			array_values( $contents )
		);

		/**
		 * Fires right before the results of an answered diagnosis are returned to the visitor.
		 *
		 * @param int   $question_set_id Question set ID.
		 * @param array $answers         Question ID (int) => choice ID (string), or a numeric index (int)
		 *                               for choices saved before choice IDs existed. As sent by the
		 *                               visitor after validation; it may include questions outside the set.
		 * @param int[] $content_ids     IDs of the result contents shown, in display order (empty when
		 *                               no content matched).
		 * @param array $context         Details about the situation. Empty for now; later versions may add
		 *                               keys, so read them with isset() / empty().
		 */
		do_action( 'plg_mqs_results_shown', (int) $question_set_id, $user_answers, $content_ids, [] );
	}

	/**
	 * Get contents matching the user's answers
	 *
	 * A content matches when, for every question of its answer matrix that is a
	 * published question of this set (the questions the visitor is shown), the
	 * visitor answered that question with one of the listed choices. Answers to
	 * questions outside the set are ignored, and a missing answer never
	 * satisfies a condition, so a request cannot skip conditions by leaving
	 * questions out or by answering unknown question IDs.
	 * Conditions on questions that are not (or no longer) published in the set
	 * are not evaluated, as before. A content without any condition never matches.
	 *
	 * @param int   $question_set_id Question set ID.
	 * @param array $user_answers    User's answers (question_id => choice ID or index).
	 * @return array
	 */
	private function get_matching_contents( $question_set_id, $user_answers ) {
		$contents = Post_Types::get_contents_by_set( $question_set_id );
		if ( empty( $contents ) ) {
			return [];
		}

		// 判定に使う設問は、このセットの公開済みの設問（フロントに出している設問）だけ.
		$set_question_ids = array_map( 'intval', wp_list_pluck( Post_Types::get_questions_by_set( $question_set_id ), 'ID' ) );
		if ( empty( $set_question_ids ) ) {
			// 設問の無いセットは描画されないので、結果も返さない.
			return [];
		}

		$matching = [];

		foreach ( $contents as $content ) {
			$answer_matrix = get_post_meta( $content->ID, '_plg_mqs_answer_matrix', true );
			if ( empty( $answer_matrix ) || ! is_array( $answer_matrix ) ) {
				continue;
			}

			// 条件にあるセットの設問ごとに、回答があり、かつ一致することを確かめる（選択肢ID対応・後方互換あり）
			$is_match = true;
			foreach ( $answer_matrix as $question_id => $valid_choices ) {
				$question_id = (int) $question_id;
				if ( ! in_array( $question_id, $set_question_ids, true ) ) {
					continue;
				}

				// 回答の無い設問・配列でない条件（壊れたメタ）は一致しない扱い.
				if ( ! isset( $user_answers[ $question_id ] ) || ! is_array( $valid_choices ) ) {
					$is_match = false;
					break;
				}

				if ( ! $this->answer_matches( $question_id, $user_answers[ $question_id ], $valid_choices ) ) {
					$is_match = false;
					break;
				}
			}

			if ( $is_match ) {
				$matching[] = $content;
			}
		}

		// 表示順序でソート
		usort(
			$matching,
			function ( $a, $b ) {
				$order_a = (int) get_post_meta( $a->ID, '_plg_mqs_display_order', true );
				$order_b = (int) get_post_meta( $b->ID, '_plg_mqs_display_order', true );
				return $order_a - $order_b;
			}
		);

		return $matching;
	}

	/**
	 * Whether one answer satisfies one condition of an answer matrix.
	 *
	 * Answers and conditions are choice IDs ("choice_xxxxx"); either side may
	 * still be a numeric index saved before choice IDs existed, which is
	 * converted through the question's choices.
	 *
	 * @param int        $question_id   Question ID.
	 * @param string|int $answer        Choice ID, or numeric index.
	 * @param array      $valid_choices Choice IDs (or indexes) that satisfy the condition.
	 * @return bool
	 */
	private function answer_matches( $question_id, $answer, $valid_choices ) {
		if ( in_array( $answer, $valid_choices, true ) ) {
			return true;
		}

		// 後方互換: 回答が数値でmatrixがID（またはその逆）の場合
		$q_choices = get_post_meta( $question_id, '_plg_mqs_choices', true );
		if ( ! is_array( $q_choices ) ) {
			return false;
		}
		if ( is_int( $answer ) && isset( $q_choices[ $answer ]['id'] ) ) {
			// 数値回答 → ID変換して再チェック
			return in_array( $q_choices[ $answer ]['id'], $valid_choices, true );
		}
		if ( is_string( $answer ) && 0 === strpos( $answer, 'choice_' ) ) {
			// ID回答 → 数値インデックスに変換して再チェック
			foreach ( $q_choices as $idx => $qc ) {
				if ( isset( $qc['id'] ) && $qc['id'] === $answer ) {
					return in_array( $idx, $valid_choices, true );
				}
			}
		}
		return false;
	}
}
