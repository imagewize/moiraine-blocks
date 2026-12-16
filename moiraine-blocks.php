<?php
/**
 * Plugin Name: Moiraine Blocks
 * Plugin URI: https://imagewize.com/moiraine-blocks
 * Description: Custom blocks for the Moiraine WordPress theme including Mega Menu, Carousel, and Slide blocks
 * Version: 1.2.1
 * Requires at least: 6.7
 * Requires PHP: 7.3
 * Author: Jasper Frumau
 * Author URI: https://github.com/imagewize
 * License: GPL v3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: moiraine-blocks
 * Domain Path: /languages
 */

namespace MoiraineBlocks;

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'MOIRAINE_BLOCKS_VERSION', '1.2.0' );
define( 'MOIRAINE_BLOCKS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MOIRAINE_BLOCKS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register custom blocks
 */
add_action(
	'init',
	function () {
		$blocks_dir = MOIRAINE_BLOCKS_PLUGIN_DIR . 'blocks';

		if ( ! is_dir( $blocks_dir ) ) {
			return;
		}

		$block_folders = scandir( $blocks_dir );

		foreach ( $block_folders as $folder ) {
			if ( '.' === $folder || '..' === $folder ) {
				continue;
			}

			$block_json_path = $blocks_dir . '/' . $folder . '/build/block.json';

			if ( file_exists( $block_json_path ) ) {
				register_block_type( $block_json_path );
			}
		}
	},
	10
);

/**
 * Enqueue carousel assets conditionally
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		// Only load carousel assets if carousel block is being used.
		if ( has_block( 'imagewize/carousel' ) ) {
			// Enqueue Slick Carousel CSS.
			wp_enqueue_style(
				'slick-carousel',
				MOIRAINE_BLOCKS_PLUGIN_URL . 'blocks/carousel/slick/slick.css',
				array(),
				'1.8.1'
			);

			wp_enqueue_style(
				'slick-carousel-theme',
				MOIRAINE_BLOCKS_PLUGIN_URL . 'blocks/carousel/slick/slick-theme.css',
				array( 'slick-carousel' ),
				'1.8.1'
			);

			// Enqueue Slick Carousel JS.
			wp_enqueue_script(
				'slick-carousel',
				MOIRAINE_BLOCKS_PLUGIN_URL . 'blocks/carousel/slick/slick.min.js',
				array( 'jquery' ),
				'1.8.1',
				true
			);
		}
	}
);

/**
 * Load plugin textdomain for translations
 */
add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain(
			'moiraine-blocks',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages'
		);
	}
);

/**
 * Allow WebP uploads, and SVG uploads for users who may publish unfiltered HTML.
 *
 * An SVG can carry script that runs in the site origin when its file URL is
 * opened, so only users with `unfiltered_html` (who can add script anyway)
 * get it. Authors and Contributors keep core's allowed types.
 *
 * @param array                $mimes Allowed MIME types.
 * @param int|\WP_User|null    $user  User to check, or null for the current user.
 * @return array Modified MIME types array.
 */
function allow_additional_mime_types( $mimes, $user = null ) {
	$mimes['webp'] = 'image/webp';

	$allowed = $user
		? user_can( $user, 'unfiltered_html' )
		: current_user_can( 'unfiltered_html' );

	if ( $allowed ) {
		$mimes['svg'] = 'image/svg+xml';
	}

	return $mimes;
}
add_filter( 'upload_mimes', __NAMESPACE__ . '\\allow_additional_mime_types', 10, 2 );

/**
 * Fix SVG and WebP display in media library.
 */
function fix_media_display() {
	echo '<style>
		.media-icon img[src$=".svg"], img[src$=".svg"].attachment-post-thumbnail {
			width: 100% !important;
			height: auto !important;
		}
		.media-icon img[src$=".webp"], img[src$=".webp"].attachment-post-thumbnail {
			width: 100% !important;
			height: auto !important;
		}
	</style>';
}
add_action( 'admin_head', __NAMESPACE__ . '\\fix_media_display' );
