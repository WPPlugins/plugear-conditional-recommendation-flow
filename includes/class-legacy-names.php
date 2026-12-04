<?php
/**
 * Legacy names
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names used by version 1.0.x (free) and 1.1.x (Pro) before the identifiers got the
 * longer plg_mqs_ prefix.
 *
 * They are used only to find data and content saved under the old names: the one-time
 * conversion of the stored data (Migrator) and the rewriting of old shortcodes and blocks
 * right before they are rendered (Legacy_Compat). The plugin never registers, defines or
 * fires anything under these names.
 *
 * The rendering compatibility stays for the whole 1.x series, so that content restored from
 * a backup or copied from a site that still runs an old version keeps working.
 */
final class Legacy_Names {

	/**
	 * Old post type => new post type.
	 */
	const POST_TYPES = [
		'mqs_question_set' => 'plg_mqs_question_set',
		'mqs_question'     => 'plg_mqs_question',
		'mqs_content'      => 'plg_mqs_content',
	];

	/**
	 * Prefix of the old post meta keys (matched as a LIKE pattern in the conversion).
	 */
	const META_PREFIX = 'mqs_';

	/**
	 * Old name of the "always load assets" option (moved to plg_mqs_force_enqueue_assets).
	 */
	const OPTION_FORCE_ENQUEUE = 'mqs_force_enqueue_assets';

	/**
	 * Old shortcode tag.
	 */
	const SHORTCODE = 'mqs_simulator';

	/**
	 * Old block name.
	 */
	const BLOCK = 'mqs/simulator';
}
