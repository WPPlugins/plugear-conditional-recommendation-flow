<?php
/**
 * Legacy compatibility
 *
 * @package multi-questions-simulator
 */

namespace MultiQuestionsSimulator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the shortcodes and blocks placed with 1.0.x / Pro 1.1.x working.
 *
 * The old shortcode is rewritten to the new one right before rendering (the stored content is not
 * changed), and the old block is rendered as the new block. Nothing is registered under the old
 * names, and nothing is done for an old name that another plugin registered.
 *
 * Also finds the simulator in content in all four forms (old/new shortcode, old/new block) for the
 * asset loading and the "used in" list. has_shortcode() cannot be used for that: it is false for a
 * tag that is not registered.
 */
class Legacy_Compat {

	/**
	 * New shortcode tag.
	 */
	const SHORTCODE = 'plg_mqs_simulator';

	/**
	 * New block name.
	 */
	const BLOCK = 'plg-mqs/simulator';

	/**
	 * Filters that run do_shortcode() at priority 11; the old tag is rewritten before (priority 7).
	 */
	const CONTENT_FILTERS = [ 'the_content', 'widget_text', 'widget_text_content', 'widget_block_content' ];

	/**
	 * Register the hooks.
	 */
	public function init() {
		foreach ( self::CONTENT_FILTERS as $hook ) {
			add_filter( $hook, [ __CLASS__, 'rewrite_old_shortcodes' ], 7 );
		}
		add_filter( 'render_block', [ __CLASS__, 'filter_render_block' ], 10, 2 );
		add_filter( 'pre_render_block', [ __CLASS__, 'filter_pre_render_block' ], 10, 2 );
		add_filter( 'strip_shortcodes_tagnames', [ __CLASS__, 'filter_strip_shortcodes_tagnames' ], 10, 2 );
	}

	/**
	 * Whether the old shortcode tag is free (no other plugin registered it).
	 *
	 * @return bool
	 */
	public static function old_shortcode_is_ours() {
		return ! shortcode_exists( Legacy_Names::SHORTCODE );
	}

	/**
	 * Whether the old block name is free (no other plugin registered it).
	 *
	 * @return bool
	 */
	public static function old_block_is_ours() {
		return ! \WP_Block_Type_Registry::get_instance()->is_registered( Legacy_Names::BLOCK );
	}

	/**
	 * Rewrite the old shortcode tag to the new one. Escaped shortcodes ([[...]]) stay as they are.
	 *
	 * @param mixed $content Content.
	 * @return mixed
	 */
	public static function rewrite_old_shortcodes( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '[' . Legacy_Names::SHORTCODE ) || ! self::old_shortcode_is_ours() ) {
			return $content;
		}

		$old     = Legacy_Names::SHORTCODE;
		$closing = '[/' . $old . ']';
		$result  = preg_replace_callback(
			'/' . get_shortcode_regex( [ $old ] ) . '/',
			static function ( $m ) use ( $old, $closing ) {
				if ( '[' === $m[1] && ']' === $m[6] ) {
					return $m[0];
				}
				$out = '[' . $m[1] . self::SHORTCODE . substr( $m[0], 1 + strlen( $m[1] ) + strlen( $old ) );
				$end = strlen( $closing ) + strlen( $m[6] );
				if ( substr( $out, -$end ) === $closing . $m[6] ) {
					$out = substr( $out, 0, -$end ) . '[/' . self::SHORTCODE . ']' . $m[6];
				}
				return $out;
			},
			$content
		);

		return null === $result ? $content : $result;
	}

	/**
	 * Old shortcodes that show up only when a block renders: synced patterns inside the content
	 * (their inner blocks are rendered after the priority 7 rewrite), and block templates and
	 * template parts (do_shortcode() runs on them before the blocks are rendered).
	 *
	 * Inside the content filters only the tag is rewritten (do_shortcode() follows at priority 11);
	 * elsewhere the new shortcode is also rendered here.
	 *
	 * @param string $block_content Rendered block.
	 * @param array  $block         Parsed block.
	 * @return string
	 */
	public static function filter_render_block( $block_content, $block ) {
		unset( $block );
		if ( ! is_string( $block_content ) || false === strpos( $block_content, '[' . Legacy_Names::SHORTCODE ) ) {
			return $block_content;
		}

		$rewritten = self::rewrite_old_shortcodes( $block_content );
		if ( $rewritten === $block_content ) {
			return $block_content;
		}

		foreach ( self::CONTENT_FILTERS as $hook ) {
			if ( doing_filter( $hook ) ) {
				return $rewritten;
			}
		}

		// Only the new tag: the other shortcodes in this markup already had their turn.
		$result = preg_replace_callback( '/' . get_shortcode_regex( [ self::SHORTCODE ] ) . '/', 'do_shortcode_tag', $rewritten );
		return null === $result ? $rewritten : $result;
	}

	/**
	 * Render the old block (top level or inner) as the new block.
	 *
	 * @param string|null $pre_render   Output that short-circuits rendering, or null.
	 * @param array       $parsed_block Parsed block.
	 * @return string|null
	 */
	public static function filter_pre_render_block( $pre_render, $parsed_block ) {
		if ( null !== $pre_render || ! is_array( $parsed_block ) || ! isset( $parsed_block['blockName'] ) || Legacy_Names::BLOCK !== $parsed_block['blockName'] ) {
			return $pre_render;
		}
		if ( ! self::old_block_is_ours() ) {
			return $pre_render;
		}

		$parsed_block['blockName'] = self::BLOCK;
		return render_block( $parsed_block );
	}

	/**
	 * Strip the old shortcode from excerpts too.
	 *
	 * @param string[] $tags_to_remove Tags to strip.
	 * @param string   $content        Content.
	 * @return string[]
	 */
	public static function filter_strip_shortcodes_tagnames( $tags_to_remove, $content ) {
		if ( is_array( $tags_to_remove ) && is_string( $content ) && false !== strpos( $content, '[' . Legacy_Names::SHORTCODE )
			&& self::old_shortcode_is_ours() && ! in_array( Legacy_Names::SHORTCODE, $tags_to_remove, true ) ) {
			$tags_to_remove[] = Legacy_Names::SHORTCODE;
		}
		return $tags_to_remove;
	}

	/**
	 * Whether the content embeds the simulator (any of the four forms).
	 *
	 * @param string $content Post content.
	 * @return bool
	 */
	public static function has_simulator( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return false;
		}

		foreach ( self::block_names() as $name ) {
			if ( has_block( $name, $content ) ) {
				return true;
			}
		}

		$tags = self::shortcode_tags();
		foreach ( $tags as $tag ) {
			if ( false === strpos( $content, '[' . $tag ) ) {
				continue;
			}
			if ( preg_match_all( '/' . get_shortcode_regex( $tags ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $m ) {
					if ( '[' !== $m[1] || ']' !== $m[6] ) {
						return true;
					}
				}
			}
			break;
		}

		return false;
	}

	/**
	 * Question set IDs embedded in the content, by form.
	 *
	 * @param string $content Post content.
	 * @return array{shortcode: int[], block: int[]}
	 */
	public static function find_embeds( $content ) {
		$found = [
			'shortcode' => [],
			'block'     => [],
		];
		if ( ! is_string( $content ) || '' === $content ) {
			return $found;
		}

		$tags = self::shortcode_tags();
		if ( preg_match_all( '/' . get_shortcode_regex( $tags ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				if ( '[' === $m[1] && ']' === $m[6] ) {
					continue;
				}
				$atts = shortcode_parse_atts( $m[3] );
				if ( is_array( $atts ) && isset( $atts['id'] ) ) {
					$found['shortcode'][] = absint( $atts['id'] );
				}
			}
		}

		$names = self::block_names();
		foreach ( $names as $name ) {
			if ( has_block( $name, $content ) ) {
				self::collect_block_ids( parse_blocks( $content ), $names, $found['block'] );
				break;
			}
		}

		$found['shortcode'] = array_values( array_unique( $found['shortcode'] ) );
		$found['block']     = array_values( array_unique( $found['block'] ) );
		return $found;
	}

	/**
	 * Shortcode tags that are ours (the old one only when no other plugin registered it).
	 *
	 * @return string[]
	 */
	private static function shortcode_tags() {
		return self::old_shortcode_is_ours() ? [ self::SHORTCODE, Legacy_Names::SHORTCODE ] : [ self::SHORTCODE ];
	}

	/**
	 * Block names that are ours (the old one only when no other plugin registered it).
	 *
	 * @return string[]
	 */
	private static function block_names() {
		return self::old_block_is_ours() ? [ self::BLOCK, Legacy_Names::BLOCK ] : [ self::BLOCK ];
	}

	/**
	 * Collect the id attribute of the simulator blocks, including inner blocks.
	 *
	 * @param array    $blocks Parsed blocks.
	 * @param string[] $names  Block names to look for.
	 * @param int[]    $ids    Collected IDs (appended to).
	 * @return void
	 */
	private static function collect_block_ids( $blocks, $names, &$ids ) {
		foreach ( (array) $blocks as $block ) {
			if ( isset( $block['blockName'] ) && in_array( $block['blockName'], $names, true ) ) {
				$ids[] = isset( $block['attrs']['id'] ) ? absint( $block['attrs']['id'] ) : 0;
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::collect_block_ids( $block['innerBlocks'], $names, $ids );
			}
		}
	}
}
