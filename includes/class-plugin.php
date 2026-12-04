<?php
/**
 * Plugin
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin class
 */
class Plugin extends Plugin_Base {

	/**
	 * Post types instance.
	 *
	 * @var Post_Types
	 */
	private $post_types;

	/**
	 * Meta boxes instance.
	 *
	 * @var Meta_Boxes
	 */
	private $meta_boxes;

	/**
	 * Shortcode instance.
	 *
	 * @var Shortcode
	 */
	private $shortcode;

	/**
	 * Block instance.
	 *
	 * @var Block
	 */
	private $block;

	/**
	 * Usage locator instance.
	 *
	 * @var Usage_Locator
	 */
	private $usage_locator;

	/**
	 * Admin actions instance.
	 *
	 * @var Admin_Actions
	 */
	private $admin_actions;

	/**
	 * Settings page instance.
	 *
	 * @var Settings_Page
	 */
	private $settings_page;

	/**
	 * Result views instance (free edition: counts how many times results were shown).
	 *
	 * @var Result_Views
	 */
	private $result_views;

	/**
	 * Pro upsell instance (free edition: the "Upgrade to Pro" page and plugin row link).
	 *
	 * @var Pro_Upsell
	 */
	private $pro_upsell;

	/**
	 * Initialize plugin
	 */
	public function init() {
		// Data saved under the 1.0.x names: converted once (Migrator), and the shortcodes and blocks
		// placed with them keep rendering (Legacy_Compat).
		( new Migrator() )->init();
		( new Legacy_Compat() )->init();

		// Post types and taxonomies.
		$this->post_types = new Post_Types();
		$this->post_types->init();

		// Meta boxes.
		$this->meta_boxes = new Meta_Boxes();
		$this->meta_boxes->init();

		// Shortcode.
		$this->shortcode = new Shortcode();
		$this->shortcode->init();

		// Gutenberg block (delegates rendering to the shortcode).
		$this->block = new Block( $this->shortcode );
		$this->block->init();

		// Usage locator: lists posts/pages that embed each question set.
		$this->usage_locator = new Usage_Locator();
		$this->usage_locator->init();

		// Admin actions (simple duplication).
		$this->admin_actions = new Admin_Actions();
		$this->admin_actions->init();

		// Settings page.
		$this->settings_page = new Settings_Page();
		$this->settings_page->init();

		// Free edition: result views count (listens to the results-shown action).
		$this->result_views = new Result_Views();
		$this->result_views->init();

		// Free edition: the only places that tell about the Pro edition.
		$this->pro_upsell = new Pro_Upsell();
		$this->pro_upsell->init();

		// Assets.
		add_action( 'wp_enqueue_scripts', [ $this, 'styles' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'scripts' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_styles' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'admin_scripts' ] );
	}

	/**
	 * Whether the current screen is the question set add/edit screen
	 * (post.php / post-new.php), as opposed to the list or submenu pages
	 * that share the same post_type.
	 *
	 * @return bool
	 */
	private function is_question_set_edit_screen() {
		$screen = get_current_screen();
		return $screen && 'post' === $screen->base && 'plg_mqs_question_set' === $screen->post_type;
	}

	/**
	 * Check if current page is plugin admin page
	 *
	 * @return bool
	 */
	public function is_plugin_admin_page() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		$plugin_post_types = [ 'plg_mqs_question_set', 'plg_mqs_question', 'plg_mqs_content' ];

		// Include settings page.
		if ( 'plg_mqs_question_set_page_plg_mqs_settings' === $screen->id ) {
			return true;
		}

		return in_array( $screen->post_type, $plugin_post_types, true );
	}

	/**
	 * Whether to skip the has_shortcode() gate when enqueuing assets.
	 *
	 * Used when the shortcode is rendered outside of post_content (template
	 * do_shortcode(), ACF fields, etc.) where has_shortcode() can't see it.
	 *
	 * @return bool
	 */
	private function should_force_enqueue() {
		$option = (bool) get_option( Settings_Page::OPTION_FORCE_ENQUEUE, false );
		return (bool) apply_filters( 'plg_mqs_force_enqueue_assets', $option );
	}

	/**
	 * Whether the current post embeds the simulator via shortcode or block.
	 *
	 * @return bool
	 */
	private function post_has_simulator() {
		global $post;

		if ( ! is_a( $post, 'WP_Post' ) ) {
			return false;
		}

		// Also the shortcode and block of 1.0.x (rendered through Legacy_Compat).
		return Legacy_Compat::has_simulator( $post->post_content );
	}

	/**
	 * Enqueue frontend style
	 *
	 * @return void
	 */
	public function styles() {
		if ( ! $this->should_force_enqueue() && ! $this->post_has_simulator() ) {
			return;
		}

		wp_enqueue_style(
			'plg_mqs_style',
			plugins_url( '../assets/css/style.css', __FILE__ ),
			[],
			filemtime( $this->dir_path . '/assets/css/style.css' ),
			'all'
		);
	}

	/**
	 * Enqueue frontend scripts
	 *
	 * @return void
	 */
	public function scripts() {
		if ( ! $this->should_force_enqueue() && ! $this->post_has_simulator() ) {
			return;
		}

		wp_enqueue_script(
			'plg_mqs_script',
			plugins_url( '../assets/js/script.js', __FILE__ ),
			[],
			filemtime( $this->dir_path . '/assets/js/script.js' ),
			true
		);

		wp_localize_script(
			'plg_mqs_script',
			'plgMqsConfig',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => [
					'error'           => __( 'An error occurred.', 'plugear-conditional-recommendation-flow' ),
					'connectionError' => __( 'A network error occurred.', 'plugear-conditional-recommendation-flow' ),
				],
			]
		);
	}

	/**
	 * Enqueue admin style
	 *
	 * @param string $hook admin page name.
	 *
	 * @return void
	 */
	public function admin_styles( $hook ) {
		if ( ! $this->is_plugin_admin_page() ) {
			return;
		}

		wp_enqueue_style(
			'plg_mqs_admin-style',
			plugins_url( '../assets/css/admin.css', __FILE__ ),
			[ 'wp-color-picker' ],
			filemtime( $this->dir_path . '/assets/css/admin.css' ),
			'all'
		);
	}

	/**
	 * Enqueue admin scripts
	 *
	 * @param string $hook admin page name.
	 *
	 * @return void
	 */
	public function admin_scripts( $hook ) {
		if ( ! $this->is_plugin_admin_page() ) {
			return;
		}

		wp_enqueue_script(
			'plg_mqs_admin-script',
			plugins_url( '../assets/js/admin.js', __FILE__ ),
			[ 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ],
			filemtime( $this->dir_path . '/assets/js/admin.js' ),
			true
		);

		// Usage locator: only on the question set edit screen
		// (not on the list or settings pages of the same post type).
		if ( $this->is_question_set_edit_screen() ) {
			wp_enqueue_script(
				'plg_mqs_admin-usage',
				plugins_url( '../assets/js/admin-usage.js', __FILE__ ),
				[ 'plg_mqs_admin-script' ],
				filemtime( $this->dir_path . '/assets/js/admin-usage.js' ),
				true
			);
		}

		wp_localize_script(
			'plg_mqs_admin-script',
			'plgMqsAdmin',
			[
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'plg_mqs_admin_nonce' ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'      => [
					'choiceMinAlert'       => __( 'At least 2 choices are required.', 'plugear-conditional-recommendation-flow' ),
					/* translators: %d: choice number. */
					'choiceLabel'          => __( 'Choice %d', 'plugear-conditional-recommendation-flow' ),
					'copied'               => __( 'Copied!', 'plugear-conditional-recommendation-flow' ),
					'copy'                 => __( 'Copy', 'plugear-conditional-recommendation-flow' ),
					'selectQuestionSet'    => __( 'Please select a question set.', 'plugear-conditional-recommendation-flow' ),
					'loading'              => __( 'Loading...', 'plugear-conditional-recommendation-flow' ),
					'error'                => __( 'An error occurred.', 'plugear-conditional-recommendation-flow' ),
					'connectionError'      => __( 'A network error occurred.', 'plugear-conditional-recommendation-flow' ),
					'edit'                 => __( 'Edit', 'plugear-conditional-recommendation-flow' ),
					'delete'               => __( 'Delete', 'plugear-conditional-recommendation-flow' ),
					/* translators: %d: number of questions added. */
					'questionsAdded'       => __( 'Questions added: %d.', 'plugear-conditional-recommendation-flow' ),
					'addSelectedQuestions' => __( 'Add selected questions', 'plugear-conditional-recommendation-flow' ),
					'alreadyAdded'         => __( 'Already added', 'plugear-conditional-recommendation-flow' ),
					'allQuestionsAdded'    => __( 'All questions have already been added.', 'plugear-conditional-recommendation-flow' ),
					'noQuestionsAvailable' => __( 'No questions available to add. Please create a new question.', 'plugear-conditional-recommendation-flow' ),
					'loadQuestionsFailed'  => __( 'Failed to load questions.', 'plugear-conditional-recommendation-flow' ),
					'usageLoadFailed'      => __( 'Failed to load the pages using this question set.', 'plugear-conditional-recommendation-flow' ),
				],
			]
		);
	}
}
