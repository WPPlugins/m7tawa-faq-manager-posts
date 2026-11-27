<?php
/** Front-end rendering and schema. @package M7tawa_FAQ_Manager_Posts */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class M7tawaFAQ_Renderer {
	private $assets_enqueued = false;
	private $rendered_posts  = array();
	private $schema_output   = false;

	public function __construct() {
		add_filter( 'the_content', array( $this, 'inject_faq' ), 20 );
		add_action( 'wp_head', array( $this, 'output_schema' ), 99 );
		add_shortcode( 'm7tawa_faq', array( $this, 'shortcode' ) );
	}

	public function inject_faq( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) { return $content; }
		$settings = M7tawaFAQ_Settings::get(); $post_id = get_the_ID();
		if ( empty( $settings['enabled'] ) || ! in_array( get_post_type( $post_id ), $settings['post_types'], true ) ) { return $content; }
		$options = M7tawaFAQ_Meta_Box::get_post_options( $post_id ); $position = 'inherit' === $options['position'] ? $settings['position'] : $options['position'];
		if ( $options['hide_section'] || 'manual' === $position || isset( $this->rendered_posts[ $post_id ] ) ) { return $content; }
		$faq = $this->render( $post_id ); if ( '' === $faq ) { return $content; }
		return 'before_content' === $position ? $faq . $content : $content . $faq;
	}

	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts, 'm7tawa_faq' ); $post_id = absint( $atts['id'] ); $post = get_post( $post_id );
		if ( ! $post || post_password_required( $post ) ) { return ''; }
		if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post_id ) ) { return ''; }
		$settings = M7tawaFAQ_Settings::get(); if ( ! in_array( $post->post_type, $settings['post_types'], true ) ) { return ''; }
		return $this->render( $post_id );
	}

	public function render( $post_id ) {
		$post_id = absint( $post_id ); if ( isset( $this->rendered_posts[ $post_id ] ) ) { return ''; }
		$settings = M7tawaFAQ_Settings::get(); $options = M7tawaFAQ_Meta_Box::get_post_options( $post_id );
		if ( empty( $settings['enabled'] ) || $options['hide_section'] ) { return ''; }
		$items = array_values( array_filter( M7tawaFAQ_Meta_Box::get_items( $post_id ), function ( $item ) { return empty( $item['hidden'] ); } ) );
		if ( empty( $items ) ) { return ''; }
		$this->rendered_posts[ $post_id ] = true; $this->enqueue_assets();
		$title = '' !== $options['custom_title'] ? $options['custom_title'] : $settings['section_title'];
		$style = $settings['style']; $initial_state = $settings['initial_state']; $accordion_mode = $settings['accordion_mode']; $icon_style = $settings['icon_style'];
		$animation = $settings['animation']; $number_questions = ! empty( $settings['number_questions'] ); $title_tag = $settings['title_tag'];
		$enable_question_anchors = ! empty( $settings['enable_question_anchors'] );
		$show_question_links = $enable_question_anchors && ! empty( $settings['show_question_links'] );
		$highlight_anchor_target = ! empty( $settings['highlight_anchor_target'] );
		$custom_style = '';
		if ( ! empty( $settings['use_custom_colors'] ) ) {
			$custom_style = sprintf( '--m7tawafaq-text:%1$s;--m7tawafaq-bg:%2$s;--m7tawafaq-border:%3$s;--m7tawafaq-accent:%4$s;', esc_attr( $settings['question_color'] ), esc_attr( $settings['background_color'] ), esc_attr( $settings['border_color'] ), esc_attr( $settings['icon_color'] ) );
		}

		$size_map = array( 'default' => '', 'small' => '.92rem', 'medium' => '1.05rem', 'large' => '1.18rem' );
		$title_map = array( 'default' => '', 'small' => '1.25rem', 'medium' => '1.55rem', 'large' => '1.9rem' );
		$spacing_map = array( 'default' => '', 'tight' => '.4rem', 'normal' => '.75rem', 'wide' => '1.15rem' );
		$border_map = array( 'default' => '', 'none' => '0', 'thin' => '1px', 'medium' => '2px', 'thick' => '3px' );
		if ( '' !== $title_map[ $settings['title_size'] ] ) { $custom_style .= '--m7tawafaq-title-size:' . $title_map[ $settings['title_size'] ] . ';'; }
		if ( '' !== $size_map[ $settings['question_size'] ] ) { $custom_style .= '--m7tawafaq-question-size:' . $size_map[ $settings['question_size'] ] . ';'; }
		if ( '' !== $size_map[ $settings['answer_size'] ] ) { $custom_style .= '--m7tawafaq-answer-size:' . $size_map[ $settings['answer_size'] ] . ';'; }
		if ( '' !== $spacing_map[ $settings['item_spacing'] ] ) { $custom_style .= '--m7tawafaq-gap:' . $spacing_map[ $settings['item_spacing'] ] . ';'; }
		if ( '' !== $border_map[ $settings['border_width'] ] ) { $custom_style .= '--m7tawafaq-border-width:' . $border_map[ $settings['border_width'] ] . ';'; }
		ob_start(); include M7TAWAFAQ_DIR . 'templates/faq.php'; return (string) ob_get_clean();
	}

	public function output_schema() {
		if ( $this->schema_output || ! is_singular() ) { return; }
		$settings = M7tawaFAQ_Settings::get(); $post_id = get_queried_object_id(); $options = M7tawaFAQ_Meta_Box::get_post_options( $post_id );
		if ( empty( $settings['enabled'] ) || empty( $settings['enable_schema'] ) || $options['disable_schema'] || $options['hide_section'] || ! in_array( get_post_type( $post_id ), $settings['post_types'], true ) ) { return; }
		$position = 'inherit' === $options['position'] ? $settings['position'] : $options['position'];
		if ( 'manual' === $position ) {
			$post = get_post( $post_id );
			$content = $post ? (string) $post->post_content : '';
			$has_manual_output = has_shortcode( $content, 'm7tawa_faq' ) || has_block( 'm7tawa-faq-manager-posts/faq', $content );
			if ( ! $has_manual_output ) { return; }
		}
		if ( ! empty( $settings['skip_external_faq_schema'] ) && $this->has_known_external_faq( $post_id ) ) { return; }
		$items = array_values( array_filter( M7tawaFAQ_Meta_Box::get_items( $post_id ), function ( $item ) { return empty( $item['hidden'] ); } ) );
		if ( empty( $items ) ) { return; }
		$entities = array(); foreach ( $items as $item ) { $entities[] = array( '@type' => 'Question', 'name' => wp_strip_all_tags( $item['question'] ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses_post( $item['answer'] ) ) ); }
		$schema = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities ); $this->schema_output = true;
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private function has_known_external_faq( $post_id ) {
		$post = get_post( $post_id ); if ( ! $post ) { return false; } $content = (string) $post->post_content;
		$known = false !== strpos( $content, 'wp:yoast/faq-block' ) || false !== strpos( $content, 'wp:rank-math/faq-block' ) || false !== strpos( $content, 'rank-math/faq-block' );
		return (bool) apply_filters( 'm7tawafaq_has_external_faq_schema', $known, $post_id, $content );
	}

	private function enqueue_assets() {
		if ( $this->assets_enqueued ) { return; }
		wp_enqueue_style( 'm7tawafaq-frontend', M7TAWAFAQ_URL . 'assets/css/frontend.css', array(), M7TAWAFAQ_VERSION );
		wp_enqueue_script( 'm7tawafaq-frontend', M7TAWAFAQ_URL . 'assets/js/frontend.js', array(), M7TAWAFAQ_VERSION . '-anchor-open', true );
		wp_localize_script(
			'm7tawafaq-frontend',
			'm7tawafaqFrontend',
			array(
				'copied'     => __( 'Question link copied.', 'm7tawa-faq-manager-posts' ),
				'copyFailed' => __( 'Could not copy the link. Open the question link and copy the address bar URL.', 'm7tawa-faq-manager-posts' ),
			)
		);
		$this->assets_enqueued = true;
	}
}
