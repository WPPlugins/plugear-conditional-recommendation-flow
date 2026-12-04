<?php
/**
 * Gutenberg block
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block class
 *
 * Registers the `plg-mqs/simulator` block and provides a small REST endpoint
 * used by the editor to list available question sets.
 */
class Block {

	const REST_NAMESPACE = 'plg-mqs/v1';

	/**
	 * Handle of the editor script that register_block_type() derives from
	 * block.json ("{namespace}-{name}-editor-script" for plg-mqs/simulator).
	 */
	const EDITOR_SCRIPT_HANDLE = 'plg-mqs-simulator-editor-script';

	/**
	 * Shortcode instance used to render the block on the frontend.
	 *
	 * @var Shortcode
	 */
	private $shortcode;

	/**
	 * Constructor
	 *
	 * @param Shortcode $shortcode Shortcode instance to delegate rendering to.
	 */
	public function __construct( Shortcode $shortcode ) {
		$this->shortcode = $shortcode;
	}

	/**
	 * Initialize block + REST route
	 */
	public function init() {
		add_action( 'init', [ $this, 'register' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'localize_editor_data' ] );
	}

	/**
	 * Register the block from the built block.json
	 */
	public function register() {
		register_block_type(
			dirname( __DIR__ ) . '/block/build/simulator',
			[
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	/**
	 * Render callback. Delegates to the existing shortcode renderer so the
	 * block and shortcode produce identical output.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$id = isset( $attributes['id'] ) ? absint( $attributes['id'] ) : 0;
		if ( ! $id ) {
			return '';
		}

		return $this->shortcode->render_simulator( [ 'id' => $id ] );
	}

	/**
	 * Localize the edit-post-link base URL for the editor.
	 */
	public function localize_editor_data() {
		// Only relevant on screens where the block actually loads.
		$handle = self::EDITOR_SCRIPT_HANDLE;
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		wp_localize_script(
			$handle,
			'plgMqsBlock',
			[
				'editUrlBase' => admin_url( 'post.php?action=edit&post=' ),
			]
		);

		// Script translations are registered by core from the "textdomain" in
		// block.json, so they are looked up where WordPress keeps the plugin's
		// language files.
	}

	/**
	 * Register REST routes used by the block editor.
	 */
	public function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/question-sets',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'rest_get_question_sets' ],
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			]
		);
	}

	/**
	 * REST: return id + title for all published question sets.
	 *
	 * @return \WP_REST_Response
	 */
	public function rest_get_question_sets() {
		$posts = get_posts(
			[
				'post_type'      => 'plg_mqs_question_set',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			]
		);

		$data = array_map(
			function ( $post ) {
				return [
					'id'    => (int) $post->ID,
					'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
				];
			},
			$posts
		);

		return rest_ensure_response( $data );
	}
}
