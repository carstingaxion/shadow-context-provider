<?php
/**
 * Plugin Name:       Shadow Context Provider
 * Description:       A context provider block that enables cross-context querying between posts and terms.
 * Version:           0.1.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            carstenbach & WordPress Telex
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shadow-context-provider
 *
 * @package ShadowContextProvider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Shadow_Context_Provider_Block' ) ) {
	/**
	 * Shadow Context Provider Block Class
	 *
	 * Implements the Singleton pattern to handle block registration.
	 *
	 * @since 0.1.0
	 */
	final class Shadow_Context_Provider_Block {
		/**
		 * The single instance of the class.
		 *
		 * @since 0.1.0
		 * @var Shadow_Context_Provider_Block|null
		 */
		private static ?Shadow_Context_Provider_Block $instance = null;

		/**
		 * Get the singleton instance of the class.
		 *
		 * @since 0.1.0
		 * @return Shadow_Context_Provider_Block The singleton instance.
		 */
		public static function get_instance(): Shadow_Context_Provider_Block {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Private constructor to prevent direct instantiation.
		 *
		 * @since 0.1.0
		 */
		private function __construct() {
			add_action( 'init', array( $this, 'register_block' ) );
		}

		/**
		 * Prevent cloning of the instance.
		 *
		 * @since 0.1.0
		 * @return void
		 */
		private function __clone(): void {}

		/**
		 * Prevent unserializing of the instance.
		 *
		 * @since 0.1.0
		 * @return void
		 * @throws Exception When attempting to unserialize.
		 */
		public function __wakeup(): void {
			throw new \Exception( 'Cannot unserialize singleton' );
		}

		/**
		 * Register the Shadow Context Provider block type.
		 *
		 * @since 0.1.0
		 * @return void
		 */
		public function register_block(): void {
			register_block_type( __DIR__ . '/build/' );
		}
	}
}

// Initialize the block singleton.
Shadow_Context_Provider_Block::get_instance();