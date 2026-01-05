<?php
/**
 * Shadow Context Provider Block Renderer
 *
 * Handles all rendering logic for the shadow context provider block.
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block inner content.
 * @var WP_Block             $block      Block instance.
 *
 * @since 0.1.0
 * @package ShadowContextProvider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Shadow_Context_Provider_Renderer' ) ) {
	/**
	 * Shadow Context Provider Renderer Class
	 *
	 * Implements the Singleton pattern to handle block rendering and context resolution.
	 *
	 * @since 0.1.0
	 */
	final class Shadow_Context_Provider_Renderer {
		/**
		 * The single instance of the class.
		 *
		 * @since 0.1.0
		 * @var Shadow_Context_Provider_Renderer|null
		 */
		private static ?Shadow_Context_Provider_Renderer $instance = null;

		/**
		 * Get the singleton instance of the class.
		 *
		 * @since 0.1.0
		 * @return Shadow_Context_Provider_Renderer The singleton instance.
		 */
		public static function get_instance(): Shadow_Context_Provider_Renderer {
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
		private function __construct() {}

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
		 * Render the shadow context provider block.
		 *
		 * @since 0.1.0
		 * @param array<string, mixed> $attributes Block attributes.
		 * @param string               $content    Block inner content.
		 * @param WP_Block             $block      Block instance.
		 * @return string Rendered block output.
		 */
		public function render( array $attributes, string $content, WP_Block $block ): string {
			$context = $this->resolve_shadow_context( $block );
			
			if ( empty( $context ) ) {
				return $this->render_wrapper( $content );
			}

			// Create a new block instance with shadow context
			$shadow_block = new WP_Block(
				$block->parsed_block,
				array_merge( $block->context, $context )
			);

			return $shadow_block->render();
		}

		/**
		 * Resolve shadow context based on current post or term.
		 * Shadow relationships are one-to-one.
		 *
		 * @since 0.1.0
		 * @param WP_Block $block Block instance.
		 * @return array<string, int|string> Shadow context data.
		 */
		private function resolve_shadow_context( WP_Block $block ): array {
			$context = array();

			// Check if we're in a post context
			if ( isset( $block->context['postId'] ) ) {
				$post_id = is_int( $block->context['postId'] ) ? $block->context['postId'] : (int) $block->context['postId'];
				$post_context = $this->resolve_post_to_term_context( $post_id );
				if ( ! empty( $post_context ) ) {
					$context = $post_context;
				}
			}

			// Check if we're in a term context
			if ( empty( $context ) && isset( $block->context['termId'], $block->context['taxonomy'] ) ) {
				$term_id = is_int( $block->context['termId'] ) ? $block->context['termId'] : (int) $block->context['termId'];
				$taxonomy = is_string( $block->context['taxonomy'] ) ? $block->context['taxonomy'] : '';
				$term_context = $this->resolve_term_to_post_context( $term_id, $taxonomy );
				if ( ! empty( $term_context ) ) {
					$context = $term_context;
				}
			}

			return $context;
		}

		/**
		 * Resolve post-to-term shadow context.
		 * Returns the single shadow term for the given post.
		 *
		 * @since 0.1.0
		 * @param int $post_id Post ID.
		 * @return array<string, int|string> Shadow context data with single term.
		 */
		private function resolve_post_to_term_context( int $post_id ): array {
			$context = array();
			$post = get_post( $post_id );
			
			if ( ! $post instanceof WP_Post || ! post_type_supports( $post->post_type, 'shadow_context' ) ) {
				return $context;
			}

			$shadow_config = $this->get_post_type_shadow_support( $post->post_type );
			
			// Shadow relationships are one-to-one: iterate through taxonomies to find the term
			foreach ( $shadow_config as $key => $callback ) {
				// Skip post type keys (they're for term→post direction)
				if ( post_type_exists( $key ) ) {
					continue;
				}
				
				// This should be a taxonomy key (post→term direction)
				if ( taxonomy_exists( $key ) && is_callable( $callback ) ) {
					$term_id = call_user_func( $callback, $post_id );
					
					if ( $term_id && is_numeric( $term_id ) ) {
						$context['taxonomy'] = (string) $key;
						$context['termId'] = (int) $term_id;
						break; // One-to-one: stop after first valid term
					}
				}
			}

			return $context;
		}

		/**
		 * Resolve term-to-post shadow context.
		 * Returns the single shadow post for the given term.
		 *
		 * @since 0.1.0
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy name.
		 * @return array<string, int|string> Shadow context data with single post.
		 */
		private function resolve_term_to_post_context( int $term_id, string $taxonomy ): array {
			$context = array();
			$term = get_term( $term_id, $taxonomy );
			
			if ( ! $term instanceof WP_Term || is_wp_error( $term ) ) {
				return $context;
			}

			// Check if this taxonomy is configured in any post type's shadow context
			if ( ! $this->is_taxonomy_supported( $taxonomy ) ) {
				return $context;
			}

			// Find the post type that has this taxonomy configured
			$post_type = $this->get_post_type_for_taxonomy( $taxonomy );
			if ( empty( $post_type ) ) {
				return $context;
			}

			$shadow_config = $this->get_post_type_shadow_support( $post_type );
			
			// Look for the post type key (term→post direction)
			if ( isset( $shadow_config[ $post_type ] ) && is_callable( $shadow_config[ $post_type ] ) ) {
				$post_id = call_user_func( $shadow_config[ $post_type ], $term_id );
				
				if ( $post_id && is_numeric( $post_id ) ) {
					$context['postType'] = (string) $post_type;
					$context['postId'] = (int) $post_id;
				}
			}

			return $context;
		}

		/**
		 * Check if a taxonomy is supported in any post type's shadow context.
		 *
		 * @since 0.1.0
		 * @param string $taxonomy Taxonomy name.
		 * @return bool True if taxonomy is supported, false otherwise.
		 */
		private function is_taxonomy_supported( string $taxonomy ): bool {
			$post_types = get_post_types( array(), 'objects' );

			foreach ( $post_types as $post_type ) {
				$shadow_config = $this->get_post_type_shadow_support( $post_type->name );
				
				if ( isset( $shadow_config[ $taxonomy ] ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Get the post type that has shadow context support for a taxonomy.
		 *
		 * @since 0.1.0
		 * @param string $taxonomy Taxonomy name.
		 * @return string Post type name or empty string if not found.
		 */
		private function get_post_type_for_taxonomy( string $taxonomy ): string {
			$post_types = get_post_types( array(), 'objects' );

			foreach ( $post_types as $post_type ) {
				$shadow_config = $this->get_post_type_shadow_support( $post_type->name );
				
				if ( isset( $shadow_config[ $taxonomy ] ) ) {
					return $post_type->name;
				}
			}

			return '';
		}

		/**
		 * Get shadow context support configuration for a post type.
		 *
		 * @since 0.1.0
		 * @param string $post_type Post type name.
		 * @return array<string, callable> Shadow context configuration.
		 */
		private function get_post_type_shadow_support( string $post_type ): array {
			$supports = get_all_post_type_supports( $post_type );
			$shadow_support = $supports['shadow_context'] ?? array();
			
			if ( ! is_array( $shadow_support ) ) {
				return array();
			}
			
			return $shadow_support;
		}

		/**
		 * Render the wrapper with zero visual footprint using BEM conventions.
		 *
		 * @since 0.1.0
		 * @param string $content Inner content.
		 * @return string Rendered wrapper.
		 */
		private function render_wrapper( string $content ): string {
			$wrapper_attributes = get_block_wrapper_attributes(
				array(
					'class' => 'shadow-context-provider',
				)
			);

			return sprintf(
				'<div %1$s><div class="shadow-context-provider__inner">%2$s</div></div>',
				$wrapper_attributes,
				$content
			);
		}
	}
}

// Get renderer instance and render the block
$renderer = Shadow_Context_Provider_Renderer::get_instance();
echo $renderer->render( $attributes, $content, $block );