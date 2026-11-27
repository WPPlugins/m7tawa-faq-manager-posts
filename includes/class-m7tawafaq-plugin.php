<?php
/**
 * Main plugin controller.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-settings.php';
require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-meta-box.php';
require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-renderer.php';
require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-block.php';
require_once M7TAWAFAQ_DIR . 'includes/class-m7tawafaq-ai.php';

final class M7tawaFAQ_Plugin {
	/** @var M7tawaFAQ_Plugin|null */
	private static $instance = null;

	/** @var M7tawaFAQ_Settings */
	public $settings;

	/** @var M7tawaFAQ_Meta_Box */
	public $meta_box;

	/** @var M7tawaFAQ_Renderer */
	public $renderer;

	/** @var M7tawaFAQ_Block */
	public $block;

	/** @var M7tawaFAQ_AI */
	public $ai;

	/**
	 * Get singleton instance.
	 *
	 * @return M7tawaFAQ_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/** Constructor. */
	private function __construct() {
		add_action( 'init', array( $this, 'register_post_meta' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( M7TAWAFAQ_FILE ), array( $this, 'plugin_action_links' ) );
		add_filter( 'all_plugins', array( $this, 'localize_plugin_description' ) );

		$this->settings = new M7tawaFAQ_Settings();
		$this->meta_box = new M7tawaFAQ_Meta_Box();
		$this->renderer = new M7tawaFAQ_Renderer();
		$this->block    = new M7tawaFAQ_Block();
		$this->ai       = new M7tawaFAQ_AI();
	}

	/** Add a direct settings link on the Plugins screen. */
	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=m7tawa-faq-manager-posts' ) ) . '">' . esc_html__( 'Settings', 'm7tawa-faq-manager-posts' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/** Localize the plugin description shown on the Plugins screen. */
	public function localize_plugin_description( $plugins ) {
		$key = plugin_basename( M7TAWAFAQ_FILE );
		if ( isset( $plugins[ $key ] ) ) {
			$plugins[ $key ]['Description'] = __(
				'Create accessible FAQ sections with direct question links, optional WordPress AI assistance, and FAQPage structured data.',
				'm7tawa-faq-manager-posts'
			);
		}
		return $plugins;
	}


	/** Register FAQ post meta for Gutenberg and REST. */
	public function register_post_meta() {
		foreach ( get_post_types( array( 'show_ui' => true ), 'names' ) as $post_type ) {
			register_post_meta(
				$post_type,
				'_m7tawafaq_faq_items',
				array(
					'type'              => 'array',
					'single'            => true,
					'default'           => array(),
					'sanitize_callback' => array( 'M7tawaFAQ_Meta_Box', 'sanitize_items' ),
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id, $user_id ) {
						if ( ! $post_id || ! $user_id ) {
							return false;
						}

						return user_can( $user_id, 'edit_post', $post_id );
					},
					'show_in_rest'      => array(
						'schema' => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'question' => array( 'type' => 'string' ),
									'answer'   => array( 'type' => 'string' ),
									'hidden'   => array( 'type' => 'integer', 'enum' => array( 0, 1 ) ),
								),
							),
						),
					),
				)
			);
		}
	}
}
