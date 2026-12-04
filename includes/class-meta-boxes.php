<?php
/**
 * Meta Boxes
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta Boxes class
 */
class Meta_Boxes {

	/**
	 * Initialize meta boxes
	 */
	public function init() {
		add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post', [ $this, 'save_meta_boxes' ], 10, 2 );

		// Handle question set linking from URL parameter.
		add_action( 'save_post_plg_mqs_question', [ $this, 'link_question_to_set_from_url' ], 5, 2 );

		// AJAX handlers.
		add_action( 'wp_ajax_plg_mqs_get_answer_matrix', [ $this, 'ajax_get_answer_matrix' ] );
		add_action( 'wp_ajax_plg_mqs_get_available_questions', [ $this, 'ajax_get_available_questions' ] );

		// Admin notices for choice deletion impact.
		add_action( 'admin_notices', [ $this, 'display_choice_delete_notice' ] );
	}

	/**
	 * Get color presets
	 *
	 * @return array
	 */
	public static function get_color_presets() {
		return [
			'default'  => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Default', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#fafafa',
				'text_color'        => '#1e293b',
				'button_color'      => '#0d9488',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#0d9488',
				'progress_color'    => '#0d9488',
				'border_color'      => '#e2e8f0',
			],
			'ocean'    => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Ocean', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#f0f9ff',
				'text_color'        => '#0c4a6e',
				'button_color'      => '#0284c7',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#0ea5e9',
				'progress_color'    => '#0284c7',
				'border_color'      => '#bae6fd',
			],
			'forest'   => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Forest', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#f0fdf4',
				'text_color'        => '#14532d',
				'button_color'      => '#16a34a',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#22c55e',
				'progress_color'    => '#16a34a',
				'border_color'      => '#bbf7d0',
			],
			'sunset'   => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Sunset', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#fff7ed',
				'text_color'        => '#7c2d12',
				'button_color'      => '#ea580c',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#f97316',
				'progress_color'    => '#ea580c',
				'border_color'      => '#fed7aa',
			],
			'lavender' => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Lavender', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#faf5ff',
				'text_color'        => '#581c87',
				'button_color'      => '#9333ea',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#a855f7',
				'progress_color'    => '#9333ea',
				'border_color'      => '#e9d5ff',
			],
			'rose'     => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Rose', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#fff1f2',
				'text_color'        => '#881337',
				'button_color'      => '#e11d48',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#f43f5e',
				'progress_color'    => '#e11d48',
				'border_color'      => '#fecdd3',
			],
			'slate'    => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Slate', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#f8fafc',
				'text_color'        => '#1e293b',
				'button_color'      => '#475569',
				'button_text_color' => '#ffffff',
				'back_button_color' => '#64748b',
				'progress_color'    => '#475569',
				'border_color'      => '#cbd5e1',
			],
			'dark'     => [
				/* translators: Name of a color preset for the simulator design. */
				'label'             => __( 'Dark', 'plugear-conditional-recommendation-flow' ),
				'background_color'  => '#1e293b',
				'text_color'        => '#f1f5f9',
				'button_color'      => '#38bdf8',
				'button_text_color' => '#0f172a',
				'back_button_color' => '#38bdf8',
				'progress_color'    => '#38bdf8',
				'border_color'      => '#334155',
			],
		];
	}

	/**
	 * Default design colors (the "default" preset), keyed by meta key without prefix
	 *
	 * @return array
	 */
	public static function get_default_colors() {
		$presets = self::get_color_presets();
		return array_diff_key( $presets['default'], [ 'label' => '' ] );
	}

	/**
	 * Default text settings in the current language, keyed by setting name
	 *
	 * They are not saved: an empty field uses them when the simulator is shown.
	 *
	 * @return array
	 */
	public static function get_default_texts() {
		return [
			/* translators: Default heading of the results. */
			'results_title'       => __( 'Diagnosis result', 'plugear-conditional-recommendation-flow' ),
			/* translators: Keep "{count}" as is; it is replaced with the number of matched results. */
			'results_count_text'  => __( 'Results found: {count}', 'plugear-conditional-recommendation-flow' ),
			/* translators: Default text shown while the results are loading. */
			'loading_text'        => __( 'Loading results...', 'plugear-conditional-recommendation-flow' ),
			/* translators: Default text shown when no result content matches the answers. */
			'no_results_text'     => __( 'No content matched the conditions.', 'plugear-conditional-recommendation-flow' ),
			/* translators: Default label of the button that restarts the diagnosis. */
			'restart_button_text' => __( 'Restart diagnosis', 'plugear-conditional-recommendation-flow' ),
			/* translators: Default label of the button that goes back to the previous question. */
			'back_button_text'    => __( 'Back', 'plugear-conditional-recommendation-flow' ),
		];
	}

	/**
	 * Sanitize a design color
	 *
	 * The value is printed into a style attribute as a CSS custom property, so anything
	 * other than a hex color is replaced by the default instead of being kept.
	 *
	 * @param mixed  $value         Raw value (unslashed).
	 * @param string $default_color Color to use when the value is empty or invalid.
	 * @return string
	 */
	public static function sanitize_color( $value, $default_color ) {
		$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : null;
		return $color ? $color : $default_color;
	}

	/**
	 * Sanitize the color preset selection: a preset name, otherwise 'custom'
	 *
	 * @param mixed $value Raw value (unslashed).
	 * @return string
	 */
	public static function sanitize_color_preset( $value ) {
		$preset = is_string( $value ) ? sanitize_key( $value ) : '';
		return array_key_exists( $preset, self::get_color_presets() ) ? $preset : 'custom';
	}

	/**
	 * Selectable title icons (slug => label)
	 *
	 * This list is the only source of allowed icons. Every slug except 'none' is the
	 * name of a bundled file assets/icons/<slug>.svg.
	 *
	 * @return array
	 */
	public static function get_icon_types() {
		return [
			/* translators: Icon type for no icon next to the simulator title. */
			'none'        => __( 'None', 'plugear-conditional-recommendation-flow' ),
			/* translators: Name of an icon type shown next to the simulator title. */
			'check'       => __( 'Check', 'plugear-conditional-recommendation-flow' ),
			/* translators: Name of an icon type shown next to the simulator title. */
			'arrow'       => __( 'Arrow', 'plugear-conditional-recommendation-flow' ),
			/* translators: Name of an icon type shown next to the simulator title. */
			'circle'      => __( 'Circle', 'plugear-conditional-recommendation-flow' ),
			/* translators: Name of an icon type shown next to the simulator title. */
			'question'    => __( 'Question mark', 'plugear-conditional-recommendation-flow' ),
			/* translators: Name of an icon type shown next to the simulator title. */
			'info'        => __( 'Info', 'plugear-conditional-recommendation-flow' ),
			'ai'          => 'AI',
			/* translators: Name of an icon type shown next to the simulator title. */
			'stethoscope' => __( 'Stethoscope', 'plugear-conditional-recommendation-flow' ),
		];
	}

	/**
	 * Sanitize an icon slug: one of get_icon_types(), otherwise 'none'
	 *
	 * The slug becomes part of a file path, so stored values are always checked
	 * against the list (old data may hold anything).
	 *
	 * @param mixed $value Raw or stored value.
	 * @return string
	 */
	public static function sanitize_icon_type( $value ) {
		$icon = is_string( $value ) ? sanitize_key( $value ) : '';
		return array_key_exists( $icon, self::get_icon_types() ) ? $icon : 'none';
	}

	/**
	 * Elements and attributes allowed in the bundled icons (for wp_kses())
	 *
	 * Covers every element and attribute of assets/icons/*.svg; extend it when adding an icon.
	 *
	 * @return array
	 */
	public static function get_icon_svg_allowed_html() {
		return [
			'svg'      => [
				'xmlns'           => true,
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'class'           => true,
				'aria-hidden'     => true,
				'focusable'       => true,
				'role'            => true,
			],
			'path'     => [ 'd' => true ],
			'line'     => [
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			],
			'polyline' => [ 'points' => true ],
			'circle'   => [
				'cx' => true,
				'cy' => true,
				'r'  => true,
			],
			'rect'     => [
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
			],
		];
	}

	/**
	 * Read the markup of a bundled icon
	 *
	 * Read as text, never run as PHP; the slug is checked against get_icon_types() first.
	 * Print it through wp_kses() with get_icon_svg_allowed_html(): wp_kses() lowercases
	 * viewBox, and the HTML parser restores the SVG casing, so the icon renders the same.
	 *
	 * @param mixed $icon_type Icon slug.
	 * @return string SVG markup, or '' for 'none', unknown slugs and unreadable files.
	 */
	public static function get_icon_svg( $icon_type ) {
		$icon_type = self::sanitize_icon_type( $icon_type );
		if ( 'none' === $icon_type ) {
			return '';
		}

		$path = dirname( __DIR__ ) . '/assets/icons/' . $icon_type . '.svg';
		if ( ! is_readable( $path ) ) {
			return '';
		}

		$svg = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a bundled local file (the slug is checked against the list), not a remote URL.
		if ( ! is_string( $svg ) || 0 !== strpos( ltrim( $svg ), '<svg' ) ) {
			return '';
		}
		return trim( $svg );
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
	 * Ensure all choices in an array have unique IDs
	 *
	 * @param array $choices Array of choice data.
	 * @return array
	 */
	public static function ensure_choice_ids( $choices ) {
		if ( ! is_array( $choices ) ) {
			return $choices;
		}
		$existing_ids = [];
		foreach ( $choices as &$choice ) {
			if ( ! empty( $choice['id'] ) && preg_match( '/^choice_[a-z0-9]{5}$/', $choice['id'] ) ) {
				$existing_ids[] = $choice['id'];
			}
		}
		unset( $choice );
		foreach ( $choices as &$choice ) {
			if ( empty( $choice['id'] ) || ! preg_match( '/^choice_[a-z0-9]{5}$/', $choice['id'] ) ) {
				do {
					$id = self::generate_choice_id();
				} while ( in_array( $id, $existing_ids, true ) );
				$choice['id'] = $id;
				$existing_ids[] = $id;
			}
		}
		unset( $choice );
		return $choices;
	}

	/**
	 * Link question to question set from URL parameter (when creating new question)
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function link_question_to_set_from_url( $post_id, $post ) {
		// Only on first save (transition from auto-draft).
		if ( 'publish' !== $post->post_status ) {
			return;
		}

		// The hidden field is rendered inside the choices meta box, so verify its nonce.
		if ( ! isset( $_POST['plg_mqs_question_choices_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plg_mqs_question_choices_nonce'] ) ), 'plg_mqs_question_choices' ) ) {
			return;
		}

		// Check for question_set_id in POST.
		$question_set_id = 0;

		if ( isset( $_POST['plg_mqs_question_set_id_from_url'] ) ) {
			$question_set_id = absint( $_POST['plg_mqs_question_set_id_from_url'] );
		}

		if ( ! $question_set_id ) {
			return;
		}

		// Verify question set exists.
		$question_set = get_post( $question_set_id );
		if ( ! $question_set || 'plg_mqs_question_set' !== $question_set->post_type ) {
			return;
		}

		// 対象設問セット側の編集権限がない場合は紐付けない（権限昇格防止）。
		if ( ! current_user_can( 'edit_post', $question_set_id ) ) {
			return;
		}

		// Add to question order if not already there.
		$order = get_post_meta( $question_set_id, '_plg_mqs_question_order', true );
		if ( ! is_array( $order ) ) {
			$order = [];
		}
		if ( ! in_array( $post_id, $order, true ) ) {
			$order[] = $post_id;
			update_post_meta( $question_set_id, '_plg_mqs_question_order', wp_slash( $order ) );
		}
	}

	/**
	 * Add meta boxes
	 */
	public function add_meta_boxes() {
		global $post;
		$is_existing_set = $post
			&& 'plg_mqs_question_set' === $post->post_type
			&& 'auto-draft' !== $post->post_status;

		// 計測（独立メタボックス）— 既存セットでは設定の上、新規作成では設定の下に表示。
		// 同じ priority バケット内では add_meta_box の登録順が表示順になるため、
		// existing なら settings より先に register、new なら priority を下げる。
		if ( $is_existing_set ) {
			add_meta_box(
				'plg_mqs_question_set_analytics',
				__( 'Analytics', 'plugear-conditional-recommendation-flow' ),
				[ $this, 'render_question_set_analytics_meta_box' ],
				'plg_mqs_question_set',
				'normal',
				'high'
			);
		}

		// 設問セット - 設定（タブ: デザイン / テキスト / 設問管理）
		add_meta_box(
			'plg_mqs_question_set_settings',
			__( 'Settings', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_question_set_settings_meta_box' ],
			'plg_mqs_question_set',
			'normal',
			'high'
		);

		if ( ! $is_existing_set ) {
			add_meta_box(
				'plg_mqs_question_set_analytics',
				__( 'Analytics', 'plugear-conditional-recommendation-flow' ),
				[ $this, 'render_question_set_analytics_meta_box' ],
				'plg_mqs_question_set',
				'normal',
				'low'
			);
		}

		// 設問セット - ショートコード
		add_meta_box(
			'plg_mqs_question_set_shortcode',
			__( 'Shortcode', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_question_set_shortcode_meta_box' ],
			'plg_mqs_question_set',
			'side',
			'high'
		);

		// 設問 - 設問セット情報（読み取り専用）
		add_meta_box(
			'plg_mqs_question_set_info',
			__( 'Question set', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_question_set_info_meta_box' ],
			'plg_mqs_question',
			'side',
			'high'
		);

		// 設問 - 選択肢設定
		add_meta_box(
			'plg_mqs_question_choices',
			__( 'Choice settings', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_question_choices_meta_box' ],
			'plg_mqs_question',
			'normal',
			'high'
		);

		// 設問 - コンテンツ参照状況
		add_meta_box(
			'plg_mqs_question_content_refs',
			__( 'Content reference status', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_question_content_refs_meta_box' ],
			'plg_mqs_question',
			'normal',
			'default'
		);

		// コンテンツ - 回答マトリクス
		add_meta_box(
			'plg_mqs_content_answer_matrix',
			__( 'Answer condition settings', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_content_answer_matrix_meta_box' ],
			'plg_mqs_content',
			'normal',
			'high'
		);

		// コンテンツ - 表示設定
		add_meta_box(
			'plg_mqs_content_display_order',
			__( 'Display settings', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_content_display_order_meta_box' ],
			'plg_mqs_content',
			'side',
			'default'
		);
	}

	/**
	 * Render question set settings meta box (with tabs)
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_set_settings_meta_box( $post ) {
		wp_nonce_field( 'plg_mqs_question_set_design', 'plg_mqs_question_set_design_nonce' );
		Template::get_template( 'admin/question-set-settings-meta-box.php', [ 'post' => $post ] );
	}

	/**
	 * Render question set info meta box (read-only, on question edit screen)
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_set_info_meta_box( $post ) {
		// 設問セットを逆引きで検索
		$question_sets = get_posts( [
			'post_type'      => 'plg_mqs_question_set',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'orderby'        => [
				'date' => 'DESC',
				'ID'   => 'DESC',
			],
		] );

		$linked_question_sets = [];

		foreach ( $question_sets as $question_set ) {
			if ( ! Post_Types::current_user_can_read( $question_set ) ) {
				continue;
			}
			$question_order = get_post_meta( $question_set->ID, '_plg_mqs_question_order', true );
			if ( is_array( $question_order ) && in_array( $post->ID, $question_order, true ) ) {
				$linked_question_sets[] = $question_set;
			}
		}

		if ( ! empty( $linked_question_sets ) ) {
			echo '<ul class="mqs-linked-sets-list">';
			foreach ( $linked_question_sets as $linked_set ) {
				$edit_url = current_user_can( 'edit_post', $linked_set->ID ) ? (string) get_edit_post_link( $linked_set->ID ) : '';
				?>
				<li>
					<?php if ( '' !== $edit_url ) : ?>
						<a href="<?php echo esc_url( $edit_url ); ?>">
							<?php echo esc_html( $linked_set->post_title ); ?>
						</a>
					<?php else : ?>
						<?php echo esc_html( $linked_set->post_title ); ?>
					<?php endif; ?>
				</li>
				<?php
			}
			echo '</ul>';
		} else {
			?>
			<p class="description"><?php esc_html_e( 'This question is not linked to any question set.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<p class="description"><?php esc_html_e( 'Add questions from the "Manage questions" tab of the question set.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php
		}

		if ( ! Post_Types::current_user_can_read_all( 'plg_mqs_question_set' ) ) {
			?>
			<p class="description"><?php esc_html_e( 'Question sets you cannot view are not listed.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php
		}
	}

	/**
	 * Render question set shortcode meta box
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_set_shortcode_meta_box( $post ) {
		$shortcode = '[plg_mqs_simulator id="' . $post->ID . '"]';
		?>
		<div class="mqs-shortcode-box">
			<div class="mqs-shortcode-group">
				<input type="text" readonly value="<?php echo esc_attr( $shortcode ); ?>" class="widefat mqs-shortcode-input" aria-label="<?php esc_attr_e( 'Shortcode', 'plugear-conditional-recommendation-flow' ); ?>" />
				<button type="button" class="mqs-copy-shortcode" aria-label="<?php esc_attr_e( 'Copy', 'plugear-conditional-recommendation-flow' ); ?>">
					<span class="mqs-copy-shortcode-label"><?php esc_html_e( 'Copy', 'plugear-conditional-recommendation-flow' ); ?></span>
				</button>
			</div>
			<p class="description"><?php esc_html_e( 'Paste this shortcode into a post or page.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php if ( ! Shortcode::is_shown_to_visitors( $post ) ) : ?>
				<div class="notice notice-warning inline plg-mqs-set-not-public-notice">
					<p><?php esc_html_e( 'Visitors will not see this question set until it is published without a password.', 'plugear-conditional-recommendation-flow' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render question set analytics meta box.
	 *
	 * Free edition: the number of times the results were shown (Result_Views).
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_set_analytics_meta_box( $post ) {
		Result_Views::render( $post );
	}

	/**
	 * Render question choices meta box
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_choices_meta_box( $post ) {
		wp_nonce_field( 'plg_mqs_question_choices', 'plg_mqs_question_choices_nonce' );
		Template::get_template( 'admin/question-choices-meta-box.php', [ 'post' => $post ] );
	}

	/**
	 * Render question content refs meta box
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_question_content_refs_meta_box( $post ) {
		Template::get_template( 'admin/question-content-refs-meta-box.php', [ 'post' => $post ] );
	}

	/**
	 * Render content answer matrix meta box
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_content_answer_matrix_meta_box( $post ) {
		wp_nonce_field( 'plg_mqs_content_answer_matrix', 'plg_mqs_content_answer_matrix_nonce' );
		Template::get_template( 'admin/content-answer-matrix-meta-box.php', [ 'post' => $post ] );
	}

	/**
	 * Render content display order meta box
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_content_display_order_meta_box( $post ) {
		$order = get_post_meta( $post->ID, '_plg_mqs_display_order', true );
		if ( '' === $order ) {
			$order = 0;
		}
		?>
		<p>
			<label for="_plg_mqs_display_order"><?php esc_html_e( 'Display order', 'plugear-conditional-recommendation-flow' ); ?></label><br>
			<input type="number" id="_plg_mqs_display_order" name="_plg_mqs_display_order"
				   value="<?php echo esc_attr( $order ); ?>" class="small-text" min="0" step="1">
		</p>
		<p class="description"><?php esc_html_e( 'Smaller numbers are displayed first.', 'plugear-conditional-recommendation-flow' ); ?></p>
		<?php
	}

	/**
	 * Save meta boxes
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function save_meta_boxes( $post_id, $post ) {
		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save based on post type.
		switch ( $post->post_type ) {
			case 'plg_mqs_question_set':
				$this->save_question_set_meta( $post_id );
				break;
			case 'plg_mqs_question':
				$this->save_question_meta( $post_id );
				break;
			case 'plg_mqs_content':
				$this->save_content_meta( $post_id );
				break;
		}
	}

	/**
	 * Save question set meta
	 *
	 * @param int $post_id Post ID.
	 */
	private function save_question_set_meta( $post_id ) {
		if ( ! isset( $_POST['plg_mqs_question_set_design_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plg_mqs_question_set_design_nonce'] ) ), 'plg_mqs_question_set_design' ) ) {
			return;
		}

		// update_post_meta() は受け取った値をもう一度 unslash するので、保存する値はすべて
		// wp_slash() してから渡す（しないと入力の \ が保存のたびに消える）.

		// チェックボックス（シャドウ）の保存
		$shadow_key = '_plg_mqs_enable_shadow';
		$shadow_value = isset( $_POST[ $shadow_key ] ) ? '1' : '0';
		update_post_meta( $post_id, $shadow_key, wp_slash( $shadow_value ) );

		// チェックボックス（ボーダー）の保存
		$border_key = '_plg_mqs_enable_border';
		$border_value = isset( $_POST[ $border_key ] ) ? '1' : '0';
		update_post_meta( $post_id, $border_key, wp_slash( $border_value ) );

		// ボーダー太さの保存（1-5pxの範囲）
		$border_width_key = '_plg_mqs_border_width';
		if ( isset( $_POST[ $border_width_key ] ) ) {
			$border_width = absint( wp_unslash( $_POST[ $border_width_key ] ) );
			$border_width = max( 1, min( 5, $border_width ) );
			update_post_meta( $post_id, $border_width_key, wp_slash( $border_width ) );
		}

		// カラープリセット（プリセット名か custom だけ）.
		$preset_key = '_plg_mqs_color_preset';
		if ( isset( $_POST[ $preset_key ] ) ) {
			$preset = self::sanitize_color_preset( sanitize_text_field( wp_unslash( $_POST[ $preset_key ] ) ) );
			update_post_meta( $post_id, $preset_key, wp_slash( $preset ) );
		}

		$meta_keys = Duplicator::get_question_set_meta_keys();

		// 色（style 属性に出るので 16 進のカラーコードだけ。空・不正なら既定の色）.
		foreach ( self::get_default_colors() as $field => $default_color ) {
			$key = $meta_keys[ $field ];
			if ( isset( $_POST[ $key ] ) ) {
				$color = self::sanitize_color( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ), $default_color );
				update_post_meta( $post_id, $key, wp_slash( $color ) );
			}
		}

		// アイコン（ファイル名に使うので一覧にあるものだけ。それ以外は none）.
		$icon_key = '_plg_mqs_icon_type';
		if ( isset( $_POST[ $icon_key ] ) ) {
			$icon = self::sanitize_icon_type( sanitize_text_field( wp_unslash( $_POST[ $icon_key ] ) ) );
			update_post_meta( $post_id, $icon_key, wp_slash( $icon ) );
		}

		// テキスト設定を保存（シミュレーターのタイトルを含む）。空の欄は保存しない（既定の文言は表示のときにサイトの言語で作る）.
		$text_fields = [
			'title',
			'results_title',
			'results_count_text',
			'loading_text',
			'no_results_text',
			'restart_button_text',
			'back_button_text',
		];

		foreach ( $text_fields as $field ) {
			$key = $meta_keys[ $field ];
			if ( isset( $_POST[ $key ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				if ( '' === $value ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, wp_slash( $value ) );
				}
			}
		}

		// 設問の並び順を保存。新しく足せるのは、いまのユーザーが読める設問だけ（他人の下書き・非公開の
		// 設問を自分の設問セットに入れて、その選択肢を回答条件の表や計測の画面から読めないように）。
		// すでに並びにある設問は、権限によらず残す（他のユーザーが足した設問を保存で落とさない）.
		if ( isset( $_POST['_plg_mqs_question_order'] ) ) {
			$order_string = sanitize_text_field( wp_unslash( $_POST['_plg_mqs_question_order'] ) );
			$saved_order  = get_post_meta( $post_id, '_plg_mqs_question_order', true );
			$saved_order  = is_array( $saved_order ) ? array_map( 'intval', $saved_order ) : [];
			$order        = [];
			foreach ( explode( ',', $order_string ) as $raw_id ) {
				$question_id = absint( $raw_id );
				if ( $question_id && ( in_array( $question_id, $saved_order, true ) || self::can_add_question( $question_id ) ) ) {
					$order[] = $question_id;
				}
			}
			update_post_meta( $post_id, '_plg_mqs_question_order', wp_slash( $order ) );
		}
	}

	/**
	 * Whether the current user may add a question to a question set's order
	 *
	 * @param int $question_id Post ID sent in the question order.
	 * @return bool True for a question the current user can read.
	 */
	private static function can_add_question( $question_id ) {
		$question = get_post( $question_id );
		if ( ! $question instanceof \WP_Post || 'plg_mqs_question' !== $question->post_type ) {
			return false;
		}
		return Post_Types::current_user_can_read( $question );
	}

	private static function can_read_question_set_link( int $content_id ): bool {
		$set_id = absint( get_post_meta( $content_id, '_plg_mqs_question_set_id', true ) );
		return 0 === $set_id || ( 'plg_mqs_question_set' === get_post_type( $set_id ) && Post_Types::current_user_can_read( $set_id ) );
	}

	/**
	 * Save question meta
	 *
	 * @param int $post_id Post ID.
	 */
	private function save_question_meta( $post_id ) {
		if ( ! isset( $_POST['plg_mqs_question_choices_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plg_mqs_question_choices_nonce'] ) ), 'plg_mqs_question_choices' ) ) {
			return;
		}

		if ( isset( $_POST['_plg_mqs_choices'] ) ) {
			// 保存前の選択肢を取得（削除検出用）
			$old_choices = get_post_meta( $post_id, '_plg_mqs_choices', true );
			$old_ids     = [];
			if ( is_array( $old_choices ) ) {
				$old_ids = array_filter( array_column( $old_choices, 'id' ) );
			}

			// 空の選択肢（サニタイズで空になるものも）は保存しない.
			$choices     = [];
			$raw_choices = is_array( $_POST['_plg_mqs_choices'] )
				? map_deep( wp_unslash( $_POST['_plg_mqs_choices'] ), 'sanitize_text_field' )
				: [];

			foreach ( $raw_choices as $choice ) {
				if ( ! is_array( $choice ) || empty( $choice['text'] ) || ! is_string( $choice['text'] ) ) {
					continue;
				}
				$id = '';
				if ( ! empty( $choice['id'] ) && is_string( $choice['id'] ) && preg_match( '/^choice_[a-z0-9]{5}$/', $choice['id'] ) ) {
					$id = $choice['id'];
				}
				$choices[] = [
					'id'   => $id,
					'text' => $choice['text'],
				];
			}

			// 新規選択肢にIDを付与
			$choices = self::ensure_choice_ids( $choices );

			update_post_meta( $post_id, '_plg_mqs_choices', wp_slash( $choices ) );

			// 削除されたIDを検出し、影響があるコンテンツを記録
			if ( ! empty( $old_ids ) ) {
				$new_ids     = array_column( $choices, 'id' );
				$deleted_ids = array_diff( $old_ids, $new_ids );

				if ( ! empty( $deleted_ids ) ) {
					$affected = $this->count_affected_contents( $post_id, $deleted_ids );
					if ( $affected > 0 ) {
						set_transient(
							'plg_mqs_choice_delete_notice_' . get_current_user_id() . '_' . $post_id,
							[
								'deleted_count'     => count( $deleted_ids ),
								'affected_contents' => $affected,
							],
							60
						);
					}
				}
			}
		}
	}

	/**
	 * Count contents affected by deleted choice IDs
	 *
	 * @param int   $question_id  Question post ID.
	 * @param array $deleted_ids  Array of deleted choice IDs.
	 * @return int
	 */
	private function count_affected_contents( $question_id, $deleted_ids ) {
		$contents = get_posts( [
			'post_type'      => 'plg_mqs_content',
			'posts_per_page' => -1,
			'post_status'    => 'any',
		] );

		$affected = 0;
		foreach ( $contents as $content ) {
			if ( ! Post_Types::current_user_can_read( $content ) ) {
				continue;
			}
			$matrix = get_post_meta( $content->ID, '_plg_mqs_answer_matrix', true );
			if ( is_array( $matrix ) && isset( $matrix[ $question_id ] ) ) {
				$refs = $matrix[ $question_id ];
				if ( is_array( $refs ) ) {
					foreach ( $refs as $ref ) {
						if ( in_array( $ref, $deleted_ids, true ) ) {
							$affected++;
							break;
						}
					}
				}
			}
		}
		return $affected;
	}

	/**
	 * Migrate answer matrix from numeric indices to choice IDs
	 *
	 * @param array $matrix Answer matrix data.
	 * @return array Migrated matrix.
	 */
	private function migrate_answer_matrix( $matrix ) {
		$migrated = [];
		foreach ( $matrix as $question_id => $choice_values ) {
			$has_numeric = false;
			foreach ( $choice_values as $val ) {
				if ( is_int( $val ) || ( is_string( $val ) && ctype_digit( $val ) ) ) {
					$has_numeric = true;
					break;
				}
			}

			if ( $has_numeric ) {
				$stored  = get_post_meta( $question_id, '_plg_mqs_choices', true );
				$choices = self::ensure_choice_ids( is_array( $stored ) ? $stored : [] );
				if ( $choices !== $stored ) {
					// 設問側に ID を振るのは、その設問を編集できるユーザーだけ。
					// できないときは数値のまま残す（フロントは数値インデックスでも判定できる）.
					if ( ! current_user_can( 'edit_post', $question_id ) ) {
						$migrated[ $question_id ] = $choice_values;
						continue;
					}
					update_post_meta( $question_id, '_plg_mqs_choices', wp_slash( $choices ) );
				}

				$converted = [];
				foreach ( $choice_values as $val ) {
					if ( is_int( $val ) || ( is_string( $val ) && ctype_digit( $val ) ) ) {
						$idx = (int) $val;
						if ( isset( $choices[ $idx ]['id'] ) ) {
							$converted[] = $choices[ $idx ]['id'];
						}
					} else {
						$converted[] = $val;
					}
				}
				$migrated[ $question_id ] = $converted;
			} else {
				$migrated[ $question_id ] = $choice_values;
			}
		}
		return $migrated;
	}

	/**
	 * Display admin notice after choice deletion with impact
	 */
	public function display_choice_delete_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'plg_mqs_question' !== $screen->post_type ) {
			return;
		}

		// 編集画面の URL の投稿 ID で、自分宛ての通知（ユーザー ID 付きの transient）を表示して消すだけ.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows and clears the current user's own one-time notice; nothing else is changed.
		if ( ! $post_id ) {
			return;
		}

		$transient_key = 'plg_mqs_choice_delete_notice_' . get_current_user_id() . '_' . $post_id;
		$notice        = get_transient( $transient_key );
		if ( ! $notice ) {
			return;
		}

		delete_transient( $transient_key );
		echo '<div class="notice notice-warning is-dismissible"><p>';
		printf(
			/* translators: 1: number of deleted choices, 2: number of content items with affected answer conditions */
			esc_html__( 'Choices removed: %1$d. Content items with affected answer conditions: %2$d. Please review their answer conditions.', 'plugear-conditional-recommendation-flow' ),
			(int) $notice['deleted_count'],
			(int) $notice['affected_contents']
		);
		echo '</p>';
		if ( ! Post_Types::current_user_can_read_all( 'plg_mqs_content' ) ) {
			echo '<p>' . esc_html__( 'Content items you cannot view are not counted.', 'plugear-conditional-recommendation-flow' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Save content meta
	 *
	 * @param int $post_id Post ID.
	 */
	private function save_content_meta( $post_id ) {
		if ( ! isset( $_POST['plg_mqs_content_answer_matrix_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plg_mqs_content_answer_matrix_nonce'] ) ), 'plg_mqs_content_answer_matrix' ) ) {
			return;
		}

		// update_post_meta() は受け取った値をもう一度 unslash するので、保存する値はすべて
		// wp_slash() してから渡す（しないとスクリプトの \n や \d などが保存のたびに消える）.

		// 設問セットIDを保存
		if ( isset( $_POST['_plg_mqs_question_set_id'] ) ) {
			$question_set_id = absint( $_POST['_plg_mqs_question_set_id'] );
			// 紐付け先は、編集できる設問セットに限る（他人の設問セットの診断結果に
			// 自分のコンテンツを差し込めないように）。0 は紐付けの解除.
			if ( 0 === $question_set_id || ( 'plg_mqs_question_set' === get_post_type( $question_set_id ) && current_user_can( 'edit_post', $question_set_id ) ) ) {
				update_post_meta( $post_id, '_plg_mqs_question_set_id', wp_slash( $question_set_id ) );
			}
		}

		// 回答マトリクスを保存（選択肢ID対応）
		if ( isset( $_POST['_plg_mqs_answer_matrix'] ) && self::can_read_question_set_link( $post_id ) ) {
			$matrix     = [];
			$raw_matrix = is_array( $_POST['_plg_mqs_answer_matrix'] )
				? map_deep( wp_unslash( $_POST['_plg_mqs_answer_matrix'] ), 'sanitize_text_field' )
				: [];

			// 条件にできるのは、紐付け先（この保存の後の紐付け。所属を決める最初の行）の設問セットの
			// 公開済みの設問だけ。画面に出すのも結果の判定に使うのもこの設問だけなので、通常の操作は変わらない。
			// 紐付けを変えられないユーザーが、条件をセット外の設問だけにして、紐付け先のどの回答でも
			// 出る結果にすることを防ぐ。設問でない ID も入らない（マイグレーションが他の投稿のメタを書かないように）.
			$linked_set_id     = absint( get_post_meta( $post_id, '_plg_mqs_question_set_id', true ) );
			$allowed_questions = $linked_set_id > 0
				? array_map( 'intval', wp_list_pluck( Post_Types::get_questions_by_set( $linked_set_id ), 'ID' ) )
				: [];

			foreach ( $raw_matrix as $question_id => $choices ) {
				$question_id = absint( $question_id );
				if ( ! $question_id || ! is_array( $choices ) || ! in_array( $question_id, $allowed_questions, true ) ) {
					continue;
				}
				$sanitized = [];
				foreach ( $choices as $val ) {
					if ( ! is_scalar( $val ) ) {
						continue;
					}
					$val         = (string) $val;
					$sanitized[] = preg_match( '/^choice_[a-z0-9]{5}$/', $val ) ? $val : absint( $val );
				}
				$matrix[ $question_id ] = $sanitized;
			}

			// 数値インデックスが残っている場合はIDに変換（マイグレーション）
			$matrix = $this->migrate_answer_matrix( $matrix );

			update_post_meta( $post_id, '_plg_mqs_answer_matrix', wp_slash( $matrix ) );
		}

		// 表示順序を保存
		if ( isset( $_POST['_plg_mqs_display_order'] ) ) {
			update_post_meta( $post_id, '_plg_mqs_display_order', wp_slash( absint( $_POST['_plg_mqs_display_order'] ) ) );
		}

		// カスタムスクリプト（結果コンテンツの前後のスクリプト）は Pro だけの機能なので、この版では保存しない.
		// 保存済みのメタは消さない（Pro に替えると、そのまま使える）.
	}

	/**
	 * AJAX handler to get answer matrix HTML
	 */
	public function ajax_get_answer_matrix() {
		check_ajax_referer( 'plg_mqs_admin_nonce', 'nonce' );

		$question_set_id = isset( $_POST['question_set_id'] ) ? absint( $_POST['question_set_id'] ) : 0;
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $question_set_id ) {
			wp_send_json_error( [ 'message' => __( 'No question set selected.', 'plugear-conditional-recommendation-flow' ) ] );
		}

		if ( 'plg_mqs_question_set' !== get_post_type( $question_set_id ) || ! current_user_can( 'edit_post', $question_set_id ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission.', 'plugear-conditional-recommendation-flow' ) ] );
		}

		// どの判定を外しても、他人のコンテンツか読めない設問セットに紐付いたコンテンツの保存済みの条件が応答に入る.
		if ( $post_id && ( 'plg_mqs_content' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) || ! self::can_read_question_set_link( $post_id ) ) ) {
			$post_id = 0;
		}

		// 現在保存されているマトリクスを取得
		$answer_matrix = [];
		if ( $post_id ) {
			$answer_matrix = get_post_meta( $post_id, '_plg_mqs_answer_matrix', true );
			if ( ! is_array( $answer_matrix ) ) {
				$answer_matrix = [];
			}
		}

		// 設問を取得
		$questions = Post_Types::get_questions_by_set( $question_set_id );

		ob_start();

		if ( ! empty( $questions ) ) {
			?>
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
			<?php
		} else {
			?>
			<p class="mqs-no-questions"><?php esc_html_e( 'This question set has no questions.', 'plugear-conditional-recommendation-flow' ); ?></p>
			<?php
		}

		$html = ob_get_clean();

		wp_send_json_success( [ 'html' => $html ] );
	}

	/**
	 * AJAX handler to get available questions for adding to a question set
	 */
	public function ajax_get_available_questions() {
		check_ajax_referer( 'plg_mqs_admin_nonce', 'nonce' );

		$question_set_id = isset( $_POST['question_set_id'] ) ? absint( $_POST['question_set_id'] ) : 0;

		if ( ! $question_set_id ) {
			wp_send_json_error( [ 'message' => __( 'Question set ID is not specified.', 'plugear-conditional-recommendation-flow' ) ] );
		}

		if ( 'plg_mqs_question_set' !== get_post_type( $question_set_id ) || ! current_user_can( 'edit_post', $question_set_id ) ) {
			wp_send_json_error( [ 'message' => __( 'You do not have permission.', 'plugear-conditional-recommendation-flow' ) ] );
		}

		// 現在の画面上の設問リストを取得（クライアント側での変更を反映）
		$current_questions = isset( $_POST['current_questions'] ) ? sanitize_text_field( wp_unslash( $_POST['current_questions'] ) ) : '';
		if ( ! empty( $current_questions ) ) {
			$linked_questions = array_map( 'intval', explode( ',', $current_questions ) );
		} else {
			// フォールバック: データベースから取得（初回読み込み時など）
			$question_order   = get_post_meta( $question_set_id, '_plg_mqs_question_order', true );
			$linked_questions = is_array( $question_order ) ? $question_order : [];
		}

		// すべての公開済み設問を取得
		$all_questions = get_posts( [
			'post_type'      => 'plg_mqs_question',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );

		$questions_data = [];
		foreach ( $all_questions as $question ) {
			$questions_data[] = [
				'id'       => $question->ID,
				'title'    => $question->post_title,
				'edit_url' => get_edit_post_link( $question->ID, 'raw' ),
				'is_added' => in_array( $question->ID, $linked_questions, true ),
			];
		}

		wp_send_json_success( [ 'questions' => $questions_data ] );
	}
}
