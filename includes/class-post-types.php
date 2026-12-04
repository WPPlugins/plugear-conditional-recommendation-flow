<?php
/**
 * Post Types Registration
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post Types class
 */
class Post_Types {

	/**
	 * Initialize post types
	 */
	public function init() {
		add_action( 'init', [ $this, 'register_post_types' ] );
		add_filter( 'manage_plg_mqs_question_set_posts_columns', [ $this, 'add_shortcode_column' ] );
		add_action( 'manage_plg_mqs_question_set_posts_custom_column', [ $this, 'render_shortcode_column' ], 10, 2 );
		add_filter( 'manage_plg_mqs_question_posts_columns', [ $this, 'add_question_set_column' ] );
		add_action( 'manage_plg_mqs_question_posts_custom_column', [ $this, 'render_question_set_column' ], 10, 2 );
		add_filter( 'manage_plg_mqs_content_posts_columns', [ $this, 'add_content_question_set_column' ] );
		add_action( 'manage_plg_mqs_content_posts_custom_column', [ $this, 'render_content_question_set_column' ], 10, 2 );
		add_action( 'restrict_manage_posts', [ $this, 'add_content_question_set_filter' ] );
		add_filter( 'parse_query', [ $this, 'filter_content_by_question_set' ] );
		add_filter( 'manage_edit-plg_mqs_content_sortable_columns', [ $this, 'add_content_sortable_columns' ] );
		add_action( 'pre_get_posts', [ $this, 'sort_content_by_display_order' ] );
	}

	/**
	 * Register custom post types
	 */
	public function register_post_types() {
		// 設問セット
		register_post_type(
			'plg_mqs_question_set',
			[
				'labels'              => [
					'name'               => __( 'Question sets', 'plugear-conditional-recommendation-flow' ),
					'singular_name'      => __( 'Question set', 'plugear-conditional-recommendation-flow' ),
					'add_new'            => __( 'Add new', 'plugear-conditional-recommendation-flow' ),
					'add_new_item'       => __( 'Add new question set', 'plugear-conditional-recommendation-flow' ),
					'edit_item'          => __( 'Edit question set', 'plugear-conditional-recommendation-flow' ),
					'new_item'           => __( 'New question set', 'plugear-conditional-recommendation-flow' ),
					'view_item'          => __( 'View question set', 'plugear-conditional-recommendation-flow' ),
					'search_items'       => __( 'Search question sets', 'plugear-conditional-recommendation-flow' ),
					'not_found'          => __( 'No question sets found', 'plugear-conditional-recommendation-flow' ),
					'not_found_in_trash' => __( 'No question sets in Trash', 'plugear-conditional-recommendation-flow' ),
					'menu_name'          => __( 'Recommendation Flow', 'plugear-conditional-recommendation-flow' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'menu_position'       => 110,
				'menu_icon'           => 'dashicons-forms',
				'supports'            => [ 'title' ],
				'has_archive'         => false,
				'rewrite'             => false,
				'show_in_rest'        => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			]
		);

		// 設問
		register_post_type(
			'plg_mqs_question',
			[
				'labels'              => [
					'name'               => __( 'Questions', 'plugear-conditional-recommendation-flow' ),
					'singular_name'      => __( 'Question', 'plugear-conditional-recommendation-flow' ),
					'add_new'            => __( 'Add new', 'plugear-conditional-recommendation-flow' ),
					'add_new_item'       => __( 'Add new question', 'plugear-conditional-recommendation-flow' ),
					'edit_item'          => __( 'Edit question', 'plugear-conditional-recommendation-flow' ),
					'new_item'           => __( 'New question', 'plugear-conditional-recommendation-flow' ),
					'view_item'          => __( 'View question', 'plugear-conditional-recommendation-flow' ),
					'search_items'       => __( 'Search questions', 'plugear-conditional-recommendation-flow' ),
					'not_found'          => __( 'No questions found', 'plugear-conditional-recommendation-flow' ),
					'not_found_in_trash' => __( 'No questions in Trash', 'plugear-conditional-recommendation-flow' ),
					'menu_name'          => __( 'Questions', 'plugear-conditional-recommendation-flow' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=plg_mqs_question_set',
				'supports'            => [ 'title' ],
				'has_archive'         => false,
				'rewrite'             => false,
				'show_in_rest'        => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			]
		);

		// コンテンツ（結果表示用）
		register_post_type(
			'plg_mqs_content',
			[
				'labels'              => [
					'name'               => __( 'Content', 'plugear-conditional-recommendation-flow' ),
					'singular_name'      => __( 'Content', 'plugear-conditional-recommendation-flow' ),
					'add_new'            => __( 'Add new', 'plugear-conditional-recommendation-flow' ),
					'add_new_item'       => __( 'Add new content', 'plugear-conditional-recommendation-flow' ),
					'edit_item'          => __( 'Edit content', 'plugear-conditional-recommendation-flow' ),
					'new_item'           => __( 'New content', 'plugear-conditional-recommendation-flow' ),
					'view_item'          => __( 'View content', 'plugear-conditional-recommendation-flow' ),
					'search_items'       => __( 'Search content', 'plugear-conditional-recommendation-flow' ),
					'not_found'          => __( 'No content found', 'plugear-conditional-recommendation-flow' ),
					'not_found_in_trash' => __( 'No content in Trash', 'plugear-conditional-recommendation-flow' ),
					'menu_name'          => __( 'Content', 'plugear-conditional-recommendation-flow' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=plg_mqs_question_set',
				'supports'            => [ 'title', 'editor' ],
				'has_archive'         => false,
				'rewrite'             => false,
				'show_in_rest'        => true, // ブロックエディター対応
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			]
		);
	}

	public static function current_user_can_read( \WP_Post|int $post ): bool {
		if ( ! $post instanceof \WP_Post ) {
			$post = $post > 0 ? get_post( $post ) : null;
		}
		if ( ! $post instanceof \WP_Post || ! post_type_exists( $post->post_type ) ) {
			return false;
		}
		// read_post は登録されていない投稿ステータスで _doing_it_wrong を出すので、先に外す.
		if ( ! get_post_status_object( get_post_status( $post ) ) ) {
			return false;
		}
		return current_user_can( 'read_post', $post->ID );
	}

	public static function current_user_can_read_all( string $post_type ): bool {
		$type = get_post_type_object( $post_type );
		return $type instanceof \WP_Post_Type
			&& current_user_can( $type->cap->edit_others_posts )
			&& current_user_can( $type->cap->read_private_posts );
	}

	/**
	 * Get questions by question set ID
	 *
	 * @param int    $question_set_id Question set post ID.
	 * @param string $post_status     Post status to query. Default 'publish'.
	 * @return array Array of question posts.
	 */
	public static function get_questions_by_set( $question_set_id, $post_status = 'publish' ) {
		$question_set = get_post( $question_set_id );
		if ( ! $question_set || 'plg_mqs_question_set' !== $question_set->post_type ) {
			return [];
		}

		// 設問セットに保存された並び順を取得
		$question_order = get_post_meta( $question_set_id, '_plg_mqs_question_order', true );

		if ( empty( $question_order ) || ! is_array( $question_order ) ) {
			return [];
		}

		// question_order のIDで設問を取得
		$questions = get_posts( [
			'post_type'      => 'plg_mqs_question',
			'posts_per_page' => -1,
			'post_status'    => $post_status,
			'post__in'       => $question_order,
			'orderby'        => 'post__in',
		] );

		return $questions;
	}

	/**
	 * Get contents by question set ID
	 *
	 * A content belongs to one question set. The meta query matches any row of
	 * _plg_mqs_question_set_id, so a content that somehow carries extra rows (added
	 * through core's custom-field inputs before those keys were protected)
	 * would also show up under the other sets. Only the first row, which is
	 * what get_post_meta( ..., true ) and the edit screen use, counts.
	 *
	 * @param int $question_set_id Question set post ID.
	 * @return array Array of content posts.
	 */
	public static function get_contents_by_set( $question_set_id ) {
		$question_set_id = (int) $question_set_id;

		$args = [
			'post_type'      => 'plg_mqs_content',
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A content item belongs to its set only through this meta; one exact-key match on this post type.
			'meta_query'     => [
				[
					'key'     => '_plg_mqs_question_set_id',
					'value'   => $question_set_id,
					'compare' => '=',
				],
			],
		];

		return array_values(
			array_filter(
				get_posts( $args ),
				function ( $content ) use ( $question_set_id ) {
					return (int) get_post_meta( $content->ID, '_plg_mqs_question_set_id', true ) === $question_set_id;
				}
			)
		);
	}

	/**
	 * Add shortcode column to question set list
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_shortcode_column( $columns ) {
		$new_columns = [];
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'title' === $key ) {
				$new_columns['shortcode'] = __( 'Shortcode', 'plugear-conditional-recommendation-flow' );
			}
		}
		return $new_columns;
	}

	/**
	 * Render shortcode column content
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_shortcode_column( $column, $post_id ) {
		if ( 'shortcode' !== $column ) {
			return;
		}

		if ( ! self::current_user_can_read( (int) $post_id ) ) {
			echo '—';
			return;
		}

		$shortcode = '[plg_mqs_simulator id="' . esc_attr( $post_id ) . '"]';
		echo '<code class="mqs-shortcode-text">' . esc_html( $shortcode ) . '</code>';
		echo '<button type="button" class="button button-small mqs-copy-shortcode" data-shortcode="' . esc_attr( $shortcode ) . '">' . esc_html__( 'Copy', 'plugear-conditional-recommendation-flow' ) . '</button>';
	}

	/**
	 * Add question set column to question list
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_question_set_column( $columns ) {
		$new_columns = [];
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'title' === $key ) {
				$new_columns['question_set'] = __( 'Question set', 'plugear-conditional-recommendation-flow' );
			}
		}
		return $new_columns;
	}

	/**
	 * Render question set column content
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_question_set_column( $column, $post_id ) {
		if ( 'question_set' !== $column ) {
			return;
		}

		$post_id = (int) $post_id;
		if ( ! self::current_user_can_read( $post_id ) ) {
			echo '—';
			return;
		}

		$question_sets = get_posts( [
			'post_type'      => 'plg_mqs_question_set',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'orderby'        => [
				'date' => 'DESC',
				'ID'   => 'DESC',
			],
		] );

		$linked_titles = [];
		foreach ( $question_sets as $question_set ) {
			if ( ! self::current_user_can_read( $question_set ) ) {
				continue;
			}
			$question_order = get_post_meta( $question_set->ID, '_plg_mqs_question_order', true );
			if ( is_array( $question_order ) && in_array( $post_id, $question_order, true ) ) {
				$linked_titles[] = $question_set->post_title;
			}
		}

		if ( ! empty( $linked_titles ) ) {
			// Escape each title, so one title with invalid UTF-8 does not blank the whole cell.
			echo implode( ', ', array_map( 'esc_html', $linked_titles ) );
		} else {
			echo '—';
		}
	}

	/**
	 * Add question set column to content list
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_content_question_set_column( $columns ) {
		$new_columns = [];
		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;
			if ( 'title' === $key ) {
				$new_columns['content_question_set'] = __( 'Question set', 'plugear-conditional-recommendation-flow' );
				$new_columns['display_order']        = __( 'Display order', 'plugear-conditional-recommendation-flow' );
			}
		}
		return $new_columns;
	}

	/**
	 * Render question set column content for content list
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_content_question_set_column( $column, $post_id ) {
		if ( 'content_question_set' !== $column && 'display_order' !== $column ) {
			return;
		}

		$post_id = (int) $post_id;
		if ( ! self::current_user_can_read( $post_id ) ) {
			echo '—';
			return;
		}

		if ( 'display_order' === $column ) {
			$order = get_post_meta( $post_id, '_plg_mqs_display_order', true );
			echo esc_html( '' !== $order ? $order : '0' );
			return;
		}

		$question_set_id = absint( get_post_meta( $post_id, '_plg_mqs_question_set_id', true ) );
		if ( ! $question_set_id ) {
			echo '—';
			return;
		}

		$question_set = get_post( $question_set_id );
		if ( ! $question_set || 'plg_mqs_question_set' !== $question_set->post_type || ! self::current_user_can_read( $question_set ) ) {
			/* translators: Shown in place of the title of the linked question set when the current user cannot view it or it no longer exists. */
			esc_html_e( 'Question set you cannot view', 'plugear-conditional-recommendation-flow' );
			return;
		}

		$edit_link = current_user_can( 'edit_post', $question_set_id ) ? (string) get_edit_post_link( $question_set_id ) : '';
		if ( '' !== $edit_link ) {
			printf(
				'<a href="%s">%s</a>',
				esc_url( $edit_link ),
				esc_html( $question_set->post_title )
			);
		} else {
			echo esc_html( $question_set->post_title );
		}
	}


	/**
	 * Add sortable columns for content
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function add_content_sortable_columns( $columns ) {
		$columns['display_order'] = 'display_order';
		return $columns;
	}

	/**
	 * Sort content by display order
	 *
	 * @param \WP_Query $query Query object.
	 */
	public function sort_content_by_display_order( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'plg_mqs_content' === $query->get( 'post_type' ) && 'display_order' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_plg_mqs_display_order' );
			$query->set( 'orderby', 'meta_value_num' );
			self::limit_to_readable( $query, 'plg_mqs_content' );
		}
	}

	/**
	 * Add question set filter dropdown to content list
	 *
	 * @param string $post_type Current post type.
	 */
	public function add_content_question_set_filter( $post_type ) {
		if ( 'plg_mqs_content' !== $post_type ) {
			return;
		}

		$question_sets = array_filter(
			get_posts( [
				'post_type'      => 'plg_mqs_question_set',
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'orderby'        => [
					'title' => 'ASC',
					'ID'    => 'ASC',
				],
			] ),
			[ self::class, 'current_user_can_read' ]
		);

		if ( empty( $question_sets ) ) {
			return;
		}

		$selected = self::get_question_set_filter_id();

		?>
		<select name="plg_mqs_question_set_filter">
			<option value=""><?php esc_html_e( 'All question sets', 'plugear-conditional-recommendation-flow' ); ?></option>
			<?php foreach ( $question_sets as $question_set ) : ?>
				<option value="<?php echo esc_attr( $question_set->ID ); ?>" <?php selected( $selected, $question_set->ID ); ?>>
					<?php echo esc_html( $question_set->post_title ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Filter content list by question set
	 *
	 * @param WP_Query $query The query object.
	 */
	public function filter_content_by_question_set( $query ) {
		global $pagenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) {
			return;
		}

		if ( ! isset( $query->query_vars['post_type'] ) || 'plg_mqs_content' !== $query->query_vars['post_type'] ) {
			return;
		}

		$question_set_id = self::get_question_set_filter_id();
		if ( ! $question_set_id ) {
			return;
		}

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- List-screen filter the user chose; content items link to their set only through this meta.
		$query->query_vars['meta_query'] = [
			[
				'key'     => '_plg_mqs_question_set_id',
				'value'   => $question_set_id,
				'compare' => '=',
			],
		];
		self::limit_to_readable( $query, 'plg_mqs_content' );
	}

	public static function limit_to_readable( \WP_Query $query, string $post_type ): void {
		if ( self::current_user_can_read_all( $post_type ) ) {
			return;
		}

		$post_status = $query->get( 'post_status' );
		$args        = [
			'post_type'              => $post_type,
			'post_status'            => empty( $post_status ) ? 'any' : $post_status,
			'posts_per_page'         => -1,
			'orderby'                => 'none',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		];
		$meta_query  = $query->get( 'meta_query' );
		if ( ! empty( $meta_query ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The same condition as the list-screen filter, to find the rows it can show.
			$args['meta_query'] = $meta_query;
		}

		$readable = [];
		foreach ( get_posts( $args ) as $candidate ) {
			if ( self::current_user_can_read( $candidate ) ) {
				$readable[] = (int) $candidate->ID;
			}
		}

		$requested_ids = $query->get( 'post__in' );
		if ( ! empty( $requested_ids ) ) {
			$readable = array_values( array_intersect( $readable, array_map( 'intval', (array) $requested_ids ) ) );
		}
		$query->set( 'post__in', empty( $readable ) ? [ 0 ] : $readable );
	}

	/**
	 * Question set ID chosen in the content list filter (0 when none)
	 *
	 * @return int
	 */
	private static function get_question_set_filter_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter: core drops _wpnonce from this GET form and its paging and sorting links carry no nonce; the value is cast with absint().
		$question_set_id = isset( $_GET['plg_mqs_question_set_filter'] ) ? absint( $_GET['plg_mqs_question_set_filter'] ) : 0;
		if ( ! $question_set_id || 'plg_mqs_question_set' !== get_post_type( $question_set_id ) || ! self::current_user_can_read( $question_set_id ) ) {
			return 0;
		}
		return $question_set_id;
	}
}
