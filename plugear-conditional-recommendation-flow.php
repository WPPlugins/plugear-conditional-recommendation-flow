<?php
/**
 * Plugin Name: Plugear Conditional Recommendation Flow
 * Plugin URI: https://plugear.net/docs/plugear-conditional-recommendation-flow/en/
 * Description: Create question sets and embed them via shortcode.
 * Author: Plugear
 * Author URI: https://plugear.net/
 * Version: 1.1.2
 * Requires at least: 7.0
 * Requires PHP: 8.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: plugear-conditional-recommendation-flow
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Pro版や、旧い名前の 1.0（Multi Questions Simulator）と同時に有効だと、同じクラスを二重に宣言して fatal error になる。
 * 読み込みは plugins_loaded より前なので、require より前に判定し、後から読まれた側が
 * 読み込みを打ち切る。どちらが先に読まれるかは active_plugins の並び次第なので、
 * Pro版の入口にも同じガードがある。ほかのプラグインを停止することはしない。
 */
if (
	class_exists( __NAMESPACE__ . '\\Plugin_Base', false )
	// ネットワークで有効にしたこの版は、サイトで有効な 1.0 より先に読まれるので、クラスではまだ見分けられない.
	|| ( is_multisite()
		&& in_array( 'multi-questions-simulator/plugin-base.php', (array) get_option( 'active_plugins', [] ), true )
		&& file_exists( WP_PLUGIN_DIR . '/multi-questions-simulator/plugin-base.php' ) )
) {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			// 先に読まれた側の見分けは、ファイルを読まずに行う。vendored の plugin-client を持つのは Pro版だけ.
			$other_root = class_exists( __NAMESPACE__ . '\\Plugin_Base', false )
				? dirname( ( new \ReflectionClass( __NAMESPACE__ . '\\Plugin_Base' ) )->getFileName(), 2 )
				: '';
			if ( '' !== $other_root && is_dir( $other_root . '/includes/plugin-client' ) ) {
				$message = __( 'The free and Pro editions of Plugear Conditional Recommendation Flow are both active, so the free edition stopped loading to avoid a fatal error. Please deactivate the free edition (the Pro edition includes all features of the free edition, and your question sets and settings stay available).', 'plugear-conditional-recommendation-flow' );
			} else {
				$message = __( 'Multi Questions Simulator 1.0, the former version of this plugin, is still active, so Plugear Conditional Recommendation Flow stopped loading to avoid a fatal error. Deactivate Multi Questions Simulator 1.0 and then delete it. Your question sets and settings stay available, and they are converted when this plugin starts.', 'plugear-conditional-recommendation-flow' );
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html( $message )
			);
		}
	);

	return;
}

const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/class-plugin-base.php';
require_once __DIR__ . '/includes/class-plugin.php';

/*
 * 訳は配布物に同梱しない。日本語などの訳は wordpress.org の言語パックとして届き、WordPress が
 * テキストドメインから自動で読み込むので、load_plugin_textdomain() も Domain Path ヘッダも要らない。
 */

( new Plugin() )->init();
