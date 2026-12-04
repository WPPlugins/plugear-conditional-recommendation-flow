<?php
/**
 * Usage Locator
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Usage_Locator class
 *
 * Provides a side meta box on the question set edit screen that lists which
 * posts/pages embed the question set via shortcode or block. Loaded over REST
 * to keep the edit screen render fast.
 */
class Usage_Locator {

	const REST_NAMESPACE = 'plg-mqs/v1';

	const QUERY_LIMIT = 200;

	/**
	 * Initialize hooks
	 */
	public function init() {
		add_action( 'add_meta_boxes', [ $this, 'register_meta_box' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
	}

	/**
	 * Register the "used in" meta box on the question set edit screen.
	 */
	public function register_meta_box() {
		add_meta_box(
			'plg_mqs_question_set_usage',
			__( 'Pages using this set', 'plugear-conditional-recommendation-flow' ),
			[ $this, 'render_meta_box' ],
			'plg_mqs_question_set',
			'side',
			'default'
		);
	}

	/**
	 * Render the meta box placeholder. The actual list is fetched via REST.
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public function render_meta_box( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			?>
			<p class="mqs-usage-empty">
				<?php esc_html_e( 'Pages using this question set will be listed after you save it.', 'plugear-conditional-recommendation-flow' ); ?>
			</p>
			<?php
			return;
		}

		$rest_url = rest_url( self::REST_NAMESPACE . '/usage/' . (int) $post->ID );
		?>
		<div class="mqs-usage-container" data-rest-url="<?php echo esc_url( $rest_url ); ?>">
			<p class="mqs-usage-loading">
				<span class="spinner is-active" style="float:none;margin:0 6px 0 0;"></span>
				<?php esc_html_e( 'Loading...', 'plugear-conditional-recommendation-flow' ); ?>
			</p>
		</div>
		<p class="mqs-usage-note description">
			<?php esc_html_e( 'Placements through theme templates or custom fields are not detected.', 'plugear-conditional-recommendation-flow' ); ?>
		</p>
		<?php
	}

	/**
	 * Register REST routes.
	 */
	public function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/usage/(?P<id>\d+)',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'rest_get_usage' ],
				'permission_callback' => function ( $request ) {
					return current_user_can( 'edit_post', (int) $request['id'] );
				},
				'args'                => [
					'id' => [
						'validate_callback' => function ( $value ) {
							return is_numeric( $value ) && (int) $value > 0;
						},
					],
				],
			]
		);
	}

	/**
	 * REST: return prebuilt HTML listing usages of the given question set.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function rest_get_usage( $request ) {
		$question_set_id = (int) $request['id'];

		$question_set = get_post( $question_set_id );
		if ( ! $question_set || 'plg_mqs_question_set' !== $question_set->post_type ) {
			return new \WP_Error(
				'plg_mqs_invalid_question_set',
				__( 'Question set not found.', 'plugear-conditional-recommendation-flow' ),
				[ 'status' => 404 ]
			);
		}

		$usages = $this->find_usages( $question_set_id );

		ob_start();
		if ( empty( $usages ) ) {
			?>
			<p class="mqs-usage-empty">
				<?php esc_html_e( 'Not used on any page yet.', 'plugear-conditional-recommendation-flow' ); ?>
			</p>
			<?php
		} else {
			?>
			<ul class="mqs-usage-list">
				<?php foreach ( $usages as $u ) : ?>
					<li class="mqs-usage-item">
						<?php if ( current_user_can( 'edit_post', $u['id'] ) && '' !== $u['edit_url'] ) : ?>
							<a class="mqs-usage-title" href="<?php echo esc_url( $u['edit_url'] ); ?>" target="_blank" rel="noopener">
								<?php echo esc_html( $u['title'] ); ?>
							</a>
						<?php else : ?>
							<span class="mqs-usage-title"><?php echo esc_html( $u['title'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $u['slug'] ) ) : ?>
							<div class="mqs-usage-slug">/<?php echo esc_html( urldecode( $u['slug'] ) ); ?></div>
						<?php endif; ?>
						<div class="mqs-usage-meta">
							<span class="mqs-usage-badge mqs-usage-badge--<?php echo esc_attr( $u['type'] ); ?>">
								<?php echo esc_html( $u['type_label'] ); ?>
							</span>
							<span class="mqs-usage-context">
								<?php echo esc_html( $u['post_type_label'] ); ?>
								<?php if ( 'publish' !== $u['status'] ) : ?>
									· <?php echo esc_html( $u['status_label'] ); ?>
								<?php endif; ?>
							</span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php
		}
		if ( ! $this->current_user_can_read_all_scanned() ) {
			?>
			<p class="mqs-usage-note description">
				<?php esc_html_e( 'Posts you cannot view are not listed.', 'plugear-conditional-recommendation-flow' ); ?>
			</p>
			<?php
		}
		$html = ob_get_clean();

		return rest_ensure_response(
			[
				'html'  => $html,
				'count' => count( $usages ),
			]
		);
	}

	/**
	 * Find the posts the current user can read that embed the given question set, newest first and at most QUERY_LIMIT.
	 *
	 * @param int $question_set_id Question set ID.
	 * @return array
	 */
	public function find_usages( $question_set_id ) {
		global $wpdb;

		$question_set_id = (int) $question_set_id;

		// The old shortcode tag and block name are part of the new ones (plg_mqs_simulator,
		// plg-mqs/simulator), so these two patterns find all four forms.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only, on-demand search of post_content in every post type (WP_Query search cannot OR the shortcode and block forms or reach non-searchable types); prepared, and reads only the IDs. Not cached so the list reflects the latest saves.
		$candidate_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID
				 FROM {$wpdb->posts}
				 WHERE post_status IN ('publish','draft','private','future','pending')
				   AND post_type NOT IN ('revision','plg_mqs_question_set','plg_mqs_question','plg_mqs_content')
				   AND ( post_content LIKE %s OR post_content LIKE %s )
				 ORDER BY post_modified DESC, ID DESC",
				'%' . $wpdb->esc_like( Legacy_Names::SHORTCODE ) . '%',
				'%' . $wpdb->esc_like( Legacy_Names::BLOCK ) . '%'
			)
		);
		$candidate_ids = array_map( 'intval', (array) $candidate_ids );

		$results = [];
		foreach ( array_chunk( $candidate_ids, self::QUERY_LIMIT ) as $batch ) {
			$primed = _get_non_cached_ids( $batch, 'posts' );
			_prime_post_caches( $batch, false, false );

			foreach ( $batch as $post_id ) {
				$post = get_post( $post_id );
				if ( ! $post instanceof \WP_Post || ! Post_Types::current_user_can_read( $post ) ) {
					continue;
				}

				$found = $this->detect( $post->post_content, $question_set_id );
				if ( ! $found['shortcode'] && ! $found['block'] ) {
					continue;
				}

				if ( $found['shortcode'] && $found['block'] ) {
					$type = 'both';
				} elseif ( $found['shortcode'] ) {
					$type = 'shortcode';
				} else {
					$type = 'block';
				}

				$pt_obj     = get_post_type_object( $post->post_type );
				$status_obj = get_post_status_object( $post->post_status );

				$results[ $post->ID ] = [
					'id'              => (int) $post->ID,
					'title'           => '' !== $post->post_title
						? $post->post_title
						: sprintf(
							/* translators: %d: post ID */
							__( '(Untitled #%d)', 'plugear-conditional-recommendation-flow' ),
							$post->ID
						),
					'slug'            => $post->post_name,
					'edit_url'        => (string) get_edit_post_link( $post->ID, 'raw' ),
					'type'            => $type,
					'type_label'      => $this->type_label( $type ),
					'post_type_label' => $pt_obj ? $pt_obj->labels->singular_name : $post->post_type,
					'status'          => $post->post_status,
					'status_label'    => $status_obj ? $status_obj->label : $post->post_status,
				];
				if ( count( $results ) >= self::QUERY_LIMIT ) {
					break;
				}
			}

			// 走査のためだけに読んだ行をキャッシュに残さない（残すと候補の数だけメモリが増える）.
			foreach ( array_diff( $primed, array_keys( $results ) ) as $post_id ) {
				wp_cache_delete( $post_id, 'posts' );
			}
			if ( count( $results ) >= self::QUERY_LIMIT ) {
				break;
			}
		}

		return array_values( $results );
	}

	private function current_user_can_read_all_scanned(): bool {
		// The same post types as the NOT IN list of the query in find_usages().
		$skipped = [ 'revision', 'plg_mqs_question_set', 'plg_mqs_question', 'plg_mqs_content' ];
		foreach ( array_diff( get_post_types(), $skipped ) as $post_type ) {
			if ( ! Post_Types::current_user_can_read_all( $post_type ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Detect shortcode/block presence for the given question set id in content.
	 *
	 * Also the shortcode and block of the versions before the rename, which still render (Legacy_Compat).
	 *
	 * @param string $content         Post content.
	 * @param int    $question_set_id Question set ID.
	 * @return array { shortcode: bool, block: bool }
	 */
	private function detect( $content, $question_set_id ) {
		$found = Legacy_Compat::find_embeds( $content );

		return [
			'shortcode' => in_array( $question_set_id, $found['shortcode'], true ),
			'block'     => in_array( $question_set_id, $found['block'], true ),
		];
	}

	/**
	 * Human label for a usage type.
	 *
	 * @param string $type One of "shortcode", "block", "both".
	 * @return string
	 */
	private function type_label( $type ) {
		switch ( $type ) {
			case 'shortcode':
				return __( 'Shortcode', 'plugear-conditional-recommendation-flow' );
			case 'block':
				return __( 'Block', 'plugear-conditional-recommendation-flow' );
			case 'both':
				/* translators: How the simulator is placed on a page: both as a shortcode and as a block. */
				return __( 'Both', 'plugear-conditional-recommendation-flow' );
		}
		return '';
	}
}
