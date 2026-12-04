<?php
/**
 * Pro Upsell
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only two places that tell about the Pro edition: an "Upgrade to Pro" page under
 * the plugin's menu, and a link to that page in the plugin's row on the Plugins screen.
 * Nothing else in the admin advertises Pro.
 */
class Pro_Upsell {

	/**
	 * Submenu page slug.
	 */
	const PAGE_SLUG = 'plg_mqs_upgrade';

	/**
	 * Capability needed to see the page and the link.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Hook suffix (= screen ID) of the page: "<post type of the parent menu>_page_<page slug>".
	 */
	const SCREEN_ID = 'plg_mqs_question_set_page_plg_mqs_upgrade';

	/**
	 * Pro edition's page on plugear.net.
	 */
	const UPGRADE_URL = 'https://plugear.net/plugins/multi-questions-simulator-pro/';

	/**
	 * Initialize hooks.
	 */
	public function init() {
		// After the plugin's own submenus, so the page comes last.
		add_action( 'admin_menu', [ $this, 'add_page' ], 20 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_style' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), [ $this, 'add_action_link' ] );
	}

	/**
	 * URL of the page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return add_query_arg(
			[
				'post_type' => 'plg_mqs_question_set',
				'page'      => self::PAGE_SLUG,
			],
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Register the page under the plugin's menu.
	 */
	public function add_page() {
		add_submenu_page(
			'edit.php?post_type=plg_mqs_question_set',
			__( 'Upgrade to Pro', 'plugear-conditional-recommendation-flow' ),
			__( 'Upgrade to Pro', 'plugear-conditional-recommendation-flow' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Load the page's stylesheet on that page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_style( $hook_suffix ) {
		if ( self::SCREEN_ID !== $hook_suffix ) {
			return;
		}

		$path = dirname( __DIR__ ) . '/assets/css/admin-upsell.css';
		wp_enqueue_style(
			'plg_mqs_admin-upsell',
			plugins_url( 'assets/css/admin-upsell.css', PLUGIN_FILE ),
			[],
			file_exists( $path ) ? (string) filemtime( $path ) : null
		);
	}

	/**
	 * Add a link to the page in the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return $links;
		}

		$links['plg_mqs_upgrade'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::page_url() ),
			esc_html__( 'Upgrade to Pro', 'plugear-conditional-recommendation-flow' )
		);

		return $links;
	}

	/**
	 * Render the page.
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		Template::get_template(
			'admin/pro-upsell.php',
			[
				'upgrade_url' => self::UPGRADE_URL,
			]
		);
	}
}
