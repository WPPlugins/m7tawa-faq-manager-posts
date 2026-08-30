<?php
/** FAQ front-end template. @package M7tawa_FAQ_Manager_Posts */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$m7tawafaq_section_id = 'm7tawafaq-faq-' . absint( $post_id );
$m7tawafaq_title_tag  = in_array( $title_tag, array( 'h2', 'h3', 'div' ), true ) ? $title_tag : 'h2';
?>
<section id="<?php echo esc_attr( $m7tawafaq_section_id ); ?>" class="m7tawafaq-faq m7tawafaq-style-<?php echo esc_attr( $style ); ?> m7tawafaq-icon-<?php echo esc_attr( $icon_style ); ?> m7tawafaq-animation-<?php echo esc_attr( $animation ); ?><?php echo $number_questions ? ' m7tawafaq-numbered' : ''; ?>" aria-labelledby="<?php echo esc_attr( $m7tawafaq_section_id ); ?>-title" data-accordion-mode="<?php echo esc_attr( $accordion_mode ); ?>" data-custom-colors="<?php echo ! empty( $settings['use_custom_colors'] ) ? '1' : '0'; ?>"<?php if ( $custom_style ) : ?> style="<?php echo esc_attr( $custom_style ); ?>"<?php endif; ?>>
	<?php if ( '' !== trim( $title ) ) : ?><<?php echo tag_escape( $m7tawafaq_title_tag ); ?> id="<?php echo esc_attr( $m7tawafaq_section_id ); ?>-title" class="m7tawafaq-title"><?php echo esc_html( $title ); ?></<?php echo tag_escape( $m7tawafaq_title_tag ); ?>><?php endif; ?>
	<div class="m7tawafaq-list">
		<?php foreach ( $items as $m7tawafaq_index => $m7tawafaq_item ) : $m7tawafaq_button_id = $m7tawafaq_section_id . '-button-' . $m7tawafaq_index; $m7tawafaq_panel_id = $m7tawafaq_section_id . '-panel-' . $m7tawafaq_index; $m7tawafaq_is_open = 'first_open' === $initial_state && 0 === $m7tawafaq_index; ?>
			<div class="m7tawafaq-item"><h3 class="m7tawafaq-question-heading"><button id="<?php echo esc_attr( $m7tawafaq_button_id ); ?>" class="m7tawafaq-question" type="button" aria-expanded="<?php echo $m7tawafaq_is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $m7tawafaq_panel_id ); ?>"><span class="m7tawafaq-question-text"><?php if ( $number_questions ) : ?><span class="m7tawafaq-question-number" aria-hidden="true"><?php echo esc_html( (string) ( $m7tawafaq_index + 1 ) ); ?>.</span><?php endif; ?><?php echo esc_html( $m7tawafaq_item['question'] ); ?></span><span class="m7tawafaq-icon" aria-hidden="true"></span></button></h3><div id="<?php echo esc_attr( $m7tawafaq_panel_id ); ?>" class="m7tawafaq-answer" role="region" aria-labelledby="<?php echo esc_attr( $m7tawafaq_button_id ); ?>" aria-hidden="<?php echo $m7tawafaq_is_open ? 'false' : 'true'; ?>" <?php if ( ! $m7tawafaq_is_open ) { echo 'hidden'; } ?>><div class="m7tawafaq-answer-inner"><?php echo wp_kses_post( wpautop( $m7tawafaq_item['answer'] ) ); ?></div></div></div>
		<?php endforeach; ?>
	</div>
</section>
