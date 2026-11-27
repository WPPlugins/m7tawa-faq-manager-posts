<?php
/**
 * FAQ front-end template.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$m7tawafaq_section_id        = 'm7tawafaq-faq-' . absint( $post_id );
$m7tawafaq_title_tag         = in_array( $title_tag, array( 'h2', 'h3', 'div' ), true ) ? $title_tag : 'h2';
$m7tawafaq_used_question_ids = array();
?>
<section
	id="<?php echo esc_attr( $m7tawafaq_section_id ); ?>"
	class="m7tawafaq-faq m7tawafaq-style-<?php echo esc_attr( $style ); ?> m7tawafaq-icon-<?php echo esc_attr( $icon_style ); ?> m7tawafaq-animation-<?php echo esc_attr( $animation ); ?><?php echo $number_questions ? ' m7tawafaq-numbered' : ''; ?>"
	aria-labelledby="<?php echo esc_attr( $m7tawafaq_section_id ); ?>-title"
	data-accordion-mode="<?php echo esc_attr( $accordion_mode ); ?>"
	data-custom-colors="<?php echo ! empty( $settings['use_custom_colors'] ) ? '1' : '0'; ?>"
	data-highlight-anchor="<?php echo $highlight_anchor_target ? '1' : '0'; ?>"
	<?php if ( $custom_style ) : ?>style="<?php echo esc_attr( $custom_style ); ?>"<?php endif; ?>
>
	<?php if ( '' !== trim( $title ) ) : ?>
		<div class="m7tawafaq-title-row">
			<<?php echo tag_escape( $m7tawafaq_title_tag ); ?> id="<?php echo esc_attr( $m7tawafaq_section_id ); ?>-title" class="m7tawafaq-title"><?php echo esc_html( $title ); ?></<?php echo tag_escape( $m7tawafaq_title_tag ); ?>>
			<?php if ( $enable_question_anchors ) : ?>
				<a class="m7tawafaq-section-permalink" href="#<?php echo esc_attr( $m7tawafaq_section_id ); ?>" aria-label="<?php esc_attr_e( 'Link to FAQ section', 'm7tawa-faq-manager-posts' ); ?>" title="<?php esc_attr_e( 'Link to FAQ section', 'm7tawa-faq-manager-posts' ); ?>">#</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<div class="m7tawafaq-list">
		<?php foreach ( $items as $m7tawafaq_index => $m7tawafaq_item ) : ?>
			<?php
			$m7tawafaq_button_id   = $m7tawafaq_section_id . '-button-' . $m7tawafaq_index;
			$m7tawafaq_panel_id    = $m7tawafaq_section_id . '-panel-' . $m7tawafaq_index;
			$m7tawafaq_is_open     = 'first_open' === $initial_state && 0 === $m7tawafaq_index;
			$m7tawafaq_question_id = '';

			if ( $enable_question_anchors ) {
				$m7tawafaq_question_hash = substr( md5( trim( wp_strip_all_tags( $m7tawafaq_item['question'] ) ) ), 0, 12 );
				$m7tawafaq_question_id   = 'm7tawafaq-q-' . absint( $post_id ) . '-' . $m7tawafaq_question_hash;

				if ( isset( $m7tawafaq_used_question_ids[ $m7tawafaq_question_id ] ) ) {
					$m7tawafaq_used_question_ids[ $m7tawafaq_question_id ]++;
					$m7tawafaq_question_id .= '-' . $m7tawafaq_used_question_ids[ $m7tawafaq_question_id ];
				} else {
					$m7tawafaq_used_question_ids[ $m7tawafaq_question_id ] = 1;
				}
			}

			if ( $show_question_links && $m7tawafaq_question_id ) {
				/* translators: %s: FAQ question text. */
				$m7tawafaq_direct_link_label = sprintf( __( 'Direct link to: %s', 'm7tawa-faq-manager-posts' ), $m7tawafaq_item['question'] );
			}
			?>
			<div class="m7tawafaq-item"<?php if ( $m7tawafaq_question_id ) : ?> id="<?php echo esc_attr( $m7tawafaq_question_id ); ?>"<?php endif; ?>>
				<div class="m7tawafaq-question-row">
					<h3 class="m7tawafaq-question-heading">
						<button id="<?php echo esc_attr( $m7tawafaq_button_id ); ?>" class="m7tawafaq-question" type="button" aria-expanded="<?php echo $m7tawafaq_is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $m7tawafaq_panel_id ); ?>">
							<span class="m7tawafaq-question-text">
								<?php if ( $number_questions ) : ?><span class="m7tawafaq-question-number" aria-hidden="true"><?php echo esc_html( (string) ( $m7tawafaq_index + 1 ) ); ?>.</span><?php endif; ?>
								<?php echo esc_html( $m7tawafaq_item['question'] ); ?>
							</span>
							<span class="m7tawafaq-icon" aria-hidden="true"></span>
						</button>
					</h3>
					<?php if ( $show_question_links && $m7tawafaq_question_id ) : ?>
						<div class="m7tawafaq-question-links">
							<a class="m7tawafaq-question-permalink" href="#<?php echo esc_attr( $m7tawafaq_question_id ); ?>" aria-label="<?php echo esc_attr( $m7tawafaq_direct_link_label ); ?>" title="<?php esc_attr_e( 'Open direct link', 'm7tawa-faq-manager-posts' ); ?>"><span aria-hidden="true">#</span><span class="screen-reader-text"><?php echo esc_html( $m7tawafaq_item['question'] ); ?></span></a>
							<button class="m7tawafaq-copy-link" type="button" data-copy-target="<?php echo esc_attr( $m7tawafaq_question_id ); ?>" aria-label="<?php esc_attr_e( 'Copy question link', 'm7tawa-faq-manager-posts' ); ?>" title="<?php esc_attr_e( 'Copy question link', 'm7tawa-faq-manager-posts' ); ?>"><span aria-hidden="true">⧉</span></button>
						</div>
					<?php endif; ?>
				</div>
				<div id="<?php echo esc_attr( $m7tawafaq_panel_id ); ?>" class="m7tawafaq-answer" role="region" aria-labelledby="<?php echo esc_attr( $m7tawafaq_button_id ); ?>" aria-hidden="<?php echo $m7tawafaq_is_open ? 'false' : 'true'; ?>" <?php if ( ! $m7tawafaq_is_open ) { echo 'hidden'; } ?>>
					<div class="m7tawafaq-answer-inner"><?php echo wp_kses_post( wpautop( $m7tawafaq_item['answer'] ) ); ?></div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<span class="screen-reader-text m7tawafaq-copy-status" aria-live="polite"></span>
</section>
