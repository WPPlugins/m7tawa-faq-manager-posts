<?php
/**
 * Gutenberg block.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class M7tawaFAQ_Block {
	/** Constructor. */
	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/** Register dynamic block. */
	public function register() {
		wp_register_style(
			'm7tawafaq-block-editor-style',
			M7TAWAFAQ_URL . 'assets/css/block-editor.css',
			array(),
			M7TAWAFAQ_VERSION
		);

		wp_register_script(
			'm7tawafaq-block-editor',
			M7TAWAFAQ_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-data' ),
			M7TAWAFAQ_VERSION,
			true
		);

		/* translators: %d: Number of FAQ items saved for the current post. */
		$many_items = __( '%d FAQ items will be displayed here.', 'm7tawa-faq-manager-posts' );

		wp_localize_script(
			'm7tawafaq-block-editor',
			'm7tawafaqBlock',
			array(
				'title'        => __( 'M7tawa FAQ', 'm7tawa-faq-manager-posts' ),
				'description'  => __( 'Displays the FAQ items saved for this post.', 'm7tawa-faq-manager-posts' ),
				'emptyMessage' => __( 'Add FAQ items in the M7tawa FAQ meta box, then update the post.', 'm7tawa-faq-manager-posts' ),
				'oneItem'      => __( 'One FAQ item will be displayed here.', 'm7tawa-faq-manager-posts' ),
				'manyItems'    => $many_items,
			)
		);

		register_block_type(
			'm7tawa-faq-manager-posts/faq',
			array(
				'api_version'     => 3,
				'editor_script'   => 'm7tawafaq-block-editor',
				'editor_style'    => 'm7tawafaq-block-editor-style',
				'render_callback' => array( $this, 'render' ),
				'supports'        => array(
					'html'     => false,
					'multiple' => false,
				),
			)
		);
	}

	/** Render block using the same post meta as the meta box. */
	public function render( $attributes, $content, $block ) {
		$post_id = ! empty( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
		return m7tawafaq()->renderer->render( $post_id );
	}
}
