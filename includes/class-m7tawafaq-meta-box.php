<?php
/** FAQ meta box. @package M7tawa_FAQ_Manager_Posts */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class M7tawaFAQ_Meta_Box {
	const MAX_ITEMS           = 10;
	const ITEMS_META          = '_m7tawafaq_faq_items';
	const OPTIONS_META        = '_m7tawafaq_faq_options';
	const LEGACY_ITEMS_META   = '_sffp_faq_items'; // Legacy data key from versions before 2.0.4.
	const LEGACY_OPTIONS_META = '_sffp_faq_options'; // Legacy data key from versions before 2.0.4.

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_meta_boxes() {
		$settings = M7tawaFAQ_Settings::get();
		foreach ( $settings['post_types'] as $post_type ) { add_meta_box( 'm7tawafaq-faq-meta-box', __( 'Frequently Asked Questions', 'm7tawa-faq-manager-posts' ), array( $this, 'render' ), $post_type, 'normal', 'default' ); }
	}

	public function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
		$screen = get_current_screen(); if ( ! $screen ) { return; }
		$settings = M7tawaFAQ_Settings::get(); if ( ! in_array( $screen->post_type, $settings['post_types'], true ) ) { return; }
		wp_enqueue_style( 'm7tawafaq-admin', M7TAWAFAQ_URL . 'assets/css/admin.css', array(), M7TAWAFAQ_VERSION );
		wp_enqueue_script( 'm7tawafaq-admin', M7TAWAFAQ_URL . 'assets/js/admin.js', array(), M7TAWAFAQ_VERSION, true );

		/* translators: %d: Maximum number of FAQ questions allowed per post. */
		$max_message = sprintf( __( 'The maximum allowed is %d questions per post.', 'm7tawa-faq-manager-posts' ), self::MAX_ITEMS );
		/* translators: 1: Current number of FAQ questions, 2: Maximum number of FAQ questions. */
		$counter_text = __( '%1$d of %2$d questions', 'm7tawa-faq-manager-posts' );
		/* translators: %d: Number of FAQ items created from bulk entry. */
		$bulk_created_text = __( '%d FAQ items created.', 'm7tawa-faq-manager-posts' );
		/* translators: 1: Number of FAQ items created, 2: Number not added, 3: Maximum FAQ items allowed per post. */
		$bulk_partial_text = __( '%1$d FAQ items were created. %2$d could not be added because the post limit is %3$d.', 'm7tawa-faq-manager-posts' );

		wp_localize_script( 'm7tawafaq-admin', 'm7tawafaqAdmin', array(
			'itemLabel'          => __( 'FAQ item', 'm7tawa-faq-manager-posts' ),
			'maxItems'           => self::MAX_ITEMS,
			'maxMessage'         => $max_message,
			'copiedLabel'        => __( 'Copied', 'm7tawa-faq-manager-posts' ),
			'collapseLabel'      => __( 'Collapse', 'm7tawa-faq-manager-posts' ),
			'expandLabel'        => __( 'Expand', 'm7tawa-faq-manager-posts' ),
			'deleteConfirm'      => __( 'Delete this question and answer?', 'm7tawa-faq-manager-posts' ),
			'incompleteText'     => __( 'Complete both the question and answer before saving. Incomplete rows will not be saved.', 'm7tawa-faq-manager-posts' ),
			'counterText'        => $counter_text,
			'duplicateText'      => __( 'This question is duplicated in the current list.', 'm7tawa-faq-manager-posts' ),
			'unsavedText'        => __( 'You have unsaved FAQ changes. Update the post to save them.', 'm7tawa-faq-manager-posts' ),
			'leaveConfirm'       => __( 'You have unsaved FAQ changes. Are you sure you want to leave?', 'm7tawa-faq-manager-posts' ),
			'bulkOddText'        => __( 'There is a question without an answer at the end. Add its answer, then try again.', 'm7tawa-faq-manager-posts' ),
			'bulkEmptyText'      => __( 'Enter at least one question and one answer.', 'm7tawa-faq-manager-posts' ),
			'bulkCreatedText'    => $bulk_created_text,
			'bulkPartialText'    => $bulk_partial_text,
			'previewUnavailable' => __( 'Save the post first to enable preview.', 'm7tawa-faq-manager-posts' ),
			'aiEnabled'          => ! empty( $settings['ai_enabled'] ),
			'aiDefaultCount'     => absint( $settings['ai_default_count'] ),
			'aiProtectBulk'      => ! empty( $settings['ai_protect_bulk'] ),
			'aiNonce'            => wp_create_nonce( 'm7tawafaq_ai_generate' ),
			'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
			'aiGenerating'       => __( 'Generating FAQ suggestions…', 'm7tawa-faq-manager-posts' ),
			'aiGenerated'        => __( 'AI suggestions were added to Bulk Entry. Review them before creating FAQ items.', 'm7tawa-faq-manager-posts' ),
			'aiError'            => __( 'Could not generate FAQ suggestions.', 'm7tawa-faq-manager-posts' ),
			'aiNoSlots'          => __( 'This post already has the maximum number of FAQ items.', 'm7tawa-faq-manager-posts' ),
			/* translators: 1: Number of questions generated, 2: Number of questions requested. */
			'aiGeneratedCount'   => __( 'Generated %1$d of %2$d requested questions. Review the result before creating FAQ items.', 'm7tawa-faq-manager-posts' ),
			/* translators: %d: Number of questions generated. */
			'aiGeneratedExact'   => __( 'Generated %d questions. Review them in Bulk Entry before creating FAQ items.', 'm7tawa-faq-manager-posts' ),
			'replaceConfirm'     => __( 'This will replace the current FAQ items with the reviewed items in Bulk Entry. Continue?', 'm7tawa-faq-manager-posts' ),
			'aiBadge'            => __( 'AI generated', 'm7tawa-faq-manager-posts' ),
			'aiItemWorking'      => __( 'Working…', 'm7tawa-faq-manager-posts' ),
			'aiCompleteItem'     => __( 'Complete the question and answer first.', 'm7tawa-faq-manager-posts' ),
			'aiItemError'        => __( 'Could not update this FAQ item. Your existing text was kept.', 'm7tawa-faq-manager-posts' ),
			'aiItemImproved'     => __( 'Answer improved. Review it before updating the post.', 'm7tawa-faq-manager-posts' ),
			'aiItemRegenerated'  => __( 'Question and answer regenerated. Review them before updating the post.', 'm7tawa-faq-manager-posts' ),
		) );
	}

	public function render( $post ) {
		$settings = M7tawaFAQ_Settings::get();
		$items = self::get_items( $post->ID ); $options = self::get_post_options( $post->ID ); $preview_url = get_preview_post_link( $post );
		/* translators: %d: Maximum number of FAQ questions allowed per post. */
		$bulk_limit_description = sprintf( __( 'Up to %d questions per post.', 'm7tawa-faq-manager-posts' ), self::MAX_ITEMS );
		/* translators: %d: Maximum number of FAQ questions allowed per post. */
		$limit_message = sprintf( __( 'The maximum allowed is %d questions per post.', 'm7tawa-faq-manager-posts' ), self::MAX_ITEMS );
		wp_nonce_field( 'm7tawafaq_save_faq', 'm7tawafaq_faq_nonce' );
		?>
		<div class="m7tawafaq-meta-box" data-next-index="<?php echo esc_attr( count( $items ) ); ?>">
			<div class="m7tawafaq-post-overrides"><h3><?php esc_html_e( 'Settings for this post', 'm7tawa-faq-manager-posts' ); ?></h3><div class="m7tawafaq-override-grid">
				<label class="m7tawafaq-check"><input type="checkbox" name="m7tawafaq_faq_options[hide_section]" value="1" <?php checked( $options['hide_section'], 1 ); ?>><span><?php esc_html_e( 'Hide the FAQ section for this post', 'm7tawa-faq-manager-posts' ); ?></span></label>
				<label class="m7tawafaq-check"><input type="checkbox" name="m7tawafaq_faq_options[disable_schema]" value="1" <?php checked( $options['disable_schema'], 1 ); ?>><span><?php esc_html_e( 'Disable FAQ schema for this post', 'm7tawa-faq-manager-posts' ); ?></span></label>
				<label><span><?php esc_html_e( 'Custom section title', 'm7tawa-faq-manager-posts' ); ?></span><input type="text" class="widefat" name="m7tawafaq_faq_options[custom_title]" value="<?php echo esc_attr( $options['custom_title'] ); ?>" placeholder="<?php esc_attr_e( 'Use the global title', 'm7tawa-faq-manager-posts' ); ?>"></label>
				<label><span><?php esc_html_e( 'Display position for this post', 'm7tawa-faq-manager-posts' ); ?></span><select class="widefat" name="m7tawafaq_faq_options[position]"><option value="inherit" <?php selected( $options['position'], 'inherit' ); ?>><?php esc_html_e( 'Use global setting', 'm7tawa-faq-manager-posts' ); ?></option><option value="before_content" <?php selected( $options['position'], 'before_content' ); ?>><?php esc_html_e( 'Before content', 'm7tawa-faq-manager-posts' ); ?></option><option value="after_content" <?php selected( $options['position'], 'after_content' ); ?>><?php esc_html_e( 'After content', 'm7tawa-faq-manager-posts' ); ?></option><option value="manual" <?php selected( $options['position'], 'manual' ); ?>><?php esc_html_e( 'Manual only', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
			</div></div>
			<div class="m7tawafaq-editor-toolbar"><div><p class="description"><?php esc_html_e( 'Add, copy, remove, and reorder questions. Empty rows are ignored.', 'm7tawa-faq-manager-posts' ); ?></p><p class="m7tawafaq-question-counter" aria-live="polite"></p></div><div class="m7tawafaq-toolbar-actions"><button type="button" class="button m7tawafaq-expand-all"><?php esc_html_e( 'Expand all', 'm7tawa-faq-manager-posts' ); ?></button><button type="button" class="button m7tawafaq-collapse-all"><?php esc_html_e( 'Collapse all', 'm7tawa-faq-manager-posts' ); ?></button><?php if ( $preview_url ) : ?><a class="button" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview post', 'm7tawa-faq-manager-posts' ); ?></a><?php else : ?><button type="button" class="button" disabled title="<?php esc_attr_e( 'Save the post first to enable preview.', 'm7tawa-faq-manager-posts' ); ?>"><?php esc_html_e( 'Preview post', 'm7tawa-faq-manager-posts' ); ?></button><?php endif; ?></div></div>
			<div class="m7tawafaq-entry-modes" role="tablist" aria-label="<?php esc_attr_e( 'FAQ entry method', 'm7tawa-faq-manager-posts' ); ?>"><button type="button" class="button button-primary m7tawafaq-mode-button is-active" data-m7tawafaq-mode="manual" role="tab" aria-selected="true" aria-controls="m7tawafaq-manual-entry"><?php esc_html_e( 'Manual entry', 'm7tawa-faq-manager-posts' ); ?></button><button type="button" class="button m7tawafaq-mode-button" data-m7tawafaq-mode="bulk" role="tab" aria-selected="false" aria-controls="m7tawafaq-bulk-entry"><?php esc_html_e( 'Bulk entry', 'm7tawa-faq-manager-posts' ); ?></button></div>
			<?php if ( ! empty( $settings['ai_enabled'] ) ) : ?>
				<div class="m7tawafaq-ai-generator">
					<div><strong><?php esc_html_e( 'Generate with WordPress AI', 'm7tawa-faq-manager-posts' ); ?></strong><p class="description"><?php esc_html_e( 'Creates draft FAQ text from the current article. Existing FAQ items are considered when adding new questions. Nothing is saved automatically.', 'm7tawa-faq-manager-posts' ); ?></p></div>
					<div class="m7tawafaq-ai-controls"><label><span><?php esc_html_e( 'Questions', 'm7tawa-faq-manager-posts' ); ?></span><select class="m7tawafaq-ai-count"><?php for ( $i = 1; $i <= self::MAX_ITEMS; $i++ ) : ?><option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( absint( $settings['ai_default_count'] ), $i ); ?>><?php echo esc_html( (string) $i ); ?></option><?php endfor; ?></select></label><button type="button" class="button button-secondary m7tawafaq-generate-ai"><?php esc_html_e( 'Generate with AI', 'm7tawa-faq-manager-posts' ); ?></button><span class="spinner m7tawafaq-ai-spinner"></span></div>
					<p class="m7tawafaq-ai-result" role="status" aria-live="polite"></p>
				</div>
			<?php else : ?>
				<div class="m7tawafaq-ai-disabled-note"><span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span><span><?php esc_html_e( 'AI FAQ generation is available from the plugin settings when WordPress AI is configured.', 'm7tawa-faq-manager-posts' ); ?> <a href="<?php echo esc_url( admin_url( 'options-general.php?page=m7tawa-faq-manager-posts#ai' ) ); ?>"><?php esc_html_e( 'Open settings', 'm7tawa-faq-manager-posts' ); ?></a></span></div>
			<?php endif; ?>
			<fieldset class="m7tawafaq-create-mode"><legend><?php esc_html_e( 'When creating the reviewed Bulk Entry items', 'm7tawa-faq-manager-posts' ); ?></legend><label><input type="radio" name="m7tawafaq_bulk_create_mode_ui" value="add" checked> <span><?php esc_html_e( 'Add to existing FAQs', 'm7tawa-faq-manager-posts' ); ?></span></label><label><input type="radio" name="m7tawafaq_bulk_create_mode_ui" value="replace"> <span><?php esc_html_e( 'Replace existing FAQs', 'm7tawa-faq-manager-posts' ); ?></span></label><p class="description"><?php esc_html_e( 'This choice also guides AI generation. Replace can generate a complete new set and only replaces the current editor list after confirmation.', 'm7tawa-faq-manager-posts' ); ?></p></fieldset>
			<p class="m7tawafaq-unsaved-message notice notice-info inline" role="status" hidden><?php esc_html_e( 'You have unsaved FAQ changes. Update the post to save them.', 'm7tawa-faq-manager-posts' ); ?></p><p class="m7tawafaq-bulk-result notice notice-success inline" role="status" aria-live="polite" hidden></p>
			<div id="m7tawafaq-manual-entry" class="m7tawafaq-entry-panel" role="tabpanel">
				<div class="m7tawafaq-items" id="m7tawafaq-items"><?php foreach ( $items as $index => $item ) { $this->render_item( $index, $item ); } ?></div>
				<div class="m7tawafaq-add-actions"><button type="button" class="button button-secondary m7tawafaq-add-item"><?php esc_html_e( 'Add question', 'm7tawa-faq-manager-posts' ); ?></button></div>
			</div>
			<div id="m7tawafaq-bulk-entry" class="m7tawafaq-entry-panel m7tawafaq-bulk-panel" role="tabpanel" hidden>
				<h3><?php esc_html_e( 'Bulk FAQ entry', 'm7tawa-faq-manager-posts' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Paste one question on a line and its answer on the next line, then repeat. Blank lines are ignored.', 'm7tawa-faq-manager-posts' ); ?></p>
				<textarea class="widefat m7tawafaq-bulk-input" rows="12" placeholder="<?php esc_attr_e( 'Question 1
Answer 1

Question 2
Answer 2', 'm7tawa-faq-manager-posts' ); ?>"></textarea>
				<div class="m7tawafaq-bulk-actions"><button type="button" class="button button-primary m7tawafaq-create-bulk"><?php esc_html_e( 'Create questions', 'm7tawa-faq-manager-posts' ); ?></button><span class="description"><?php echo esc_html( $bulk_limit_description ); ?></span></div>
			</div>
			<p class="m7tawafaq-duplicate-message notice notice-warning inline" role="alert" hidden></p><p class="m7tawafaq-incomplete-message notice notice-warning inline" role="alert" hidden></p><p class="m7tawafaq-limit-message notice notice-warning inline" role="alert" hidden><?php echo esc_html( $limit_message ); ?></p>
		</div>
		<script type="text/template" id="m7tawafaq-item-template"><?php $this->render_item( '{{INDEX}}', array( 'question' => '', 'answer' => '' ) ); ?></script>
		<?php
	}

	private function render_item( $index, $item ) {
		?>
		<?php $m7tawafaq_ai_enabled = ! empty( M7tawaFAQ_Settings::get()['ai_enabled'] ); ?>
		<div class="m7tawafaq-item" draggable="true"><div class="m7tawafaq-item-head">
			<button type="button" class="m7tawafaq-drag-handle" aria-label="<?php esc_attr_e( 'Drag to reorder', 'm7tawa-faq-manager-posts' ); ?>" title="<?php esc_attr_e( 'Drag to reorder', 'm7tawa-faq-manager-posts' ); ?>">⋮⋮</button>
			<strong class="m7tawafaq-item-title"><?php esc_html_e( 'FAQ item', 'm7tawa-faq-manager-posts' ); ?></strong>
			<button type="button" class="button-link m7tawafaq-move-up" aria-label="<?php esc_attr_e( 'Move up', 'm7tawa-faq-manager-posts' ); ?>">↑</button><button type="button" class="button-link m7tawafaq-move-down" aria-label="<?php esc_attr_e( 'Move down', 'm7tawa-faq-manager-posts' ); ?>">↓</button>
			<button type="button" class="button-link m7tawafaq-copy-item"><?php esc_html_e( 'Copy', 'm7tawa-faq-manager-posts' ); ?></button><button type="button" class="button-link m7tawafaq-toggle-item" aria-expanded="true"><?php esc_html_e( 'Collapse', 'm7tawa-faq-manager-posts' ); ?></button><button type="button" class="button-link-delete m7tawafaq-remove-item"><?php esc_html_e( 'Remove', 'm7tawa-faq-manager-posts' ); ?></button>
		</div><div class="m7tawafaq-item-body"><label><span><?php esc_html_e( 'Question', 'm7tawa-faq-manager-posts' ); ?></span><input type="text" name="m7tawafaq_faq_items[<?php echo esc_attr( $index ); ?>][question]" value="<?php echo esc_attr( $item['question'] ); ?>" class="widefat"></label><label><span><?php esc_html_e( 'Answer', 'm7tawa-faq-manager-posts' ); ?></span><textarea name="m7tawafaq_faq_items[<?php echo esc_attr( $index ); ?>][answer]" rows="4" class="widefat"><?php echo esc_textarea( $item['answer'] ); ?></textarea></label>
			<label class="m7tawafaq-item-visibility"><input type="checkbox" name="m7tawafaq_faq_items[<?php echo esc_attr( $index ); ?>][hidden]" value="1" <?php checked( ! empty( $item['hidden'] ), true ); ?>><span><?php esc_html_e( 'Hide this question on the site (keep it in the editor)', 'm7tawa-faq-manager-posts' ); ?></span></label>
			<?php if ( $m7tawafaq_ai_enabled ) : ?><div class="m7tawafaq-item-ai-actions"><button type="button" class="button m7tawafaq-ai-item-action" data-m7tawafaq-ai-task="improve_answer"><?php esc_html_e( 'Improve answer with AI', 'm7tawa-faq-manager-posts' ); ?></button><button type="button" class="button m7tawafaq-ai-item-action" data-m7tawafaq-ai-task="regenerate_pair"><?php esc_html_e( 'Regenerate Q&A', 'm7tawa-faq-manager-posts' ); ?></button><span class="spinner m7tawafaq-item-ai-spinner"></span><span class="m7tawafaq-item-ai-status" role="status" aria-live="polite"></span></div><?php endif; ?></div></div>
		<?php
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['m7tawafaq_faq_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['m7tawafaq_faq_nonce'] ) ), 'm7tawafaq_save_faq' ) ) { return; }
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
		$raw = isset( $_POST['m7tawafaq_faq_items'] ) ? wp_unslash( $_POST['m7tawafaq_faq_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested FAQ data is sanitized recursively by self::sanitize_items() immediately below after nonce/capability checks.
		$items = self::sanitize_items( $raw );
		if ( empty( $items ) ) { delete_post_meta( $post_id, self::ITEMS_META ); } else { update_post_meta( $post_id, self::ITEMS_META, $items ); }
		$raw_options = isset( $_POST['m7tawafaq_faq_options'] ) ? wp_unslash( $_POST['m7tawafaq_faq_options'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested per-post options are sanitized by self::sanitize_post_options() immediately below after nonce/capability checks.
		$options = self::sanitize_post_options( $raw_options );
		if ( $options === self::post_option_defaults() ) { delete_post_meta( $post_id, self::OPTIONS_META ); } else { update_post_meta( $post_id, self::OPTIONS_META, $options ); }
	}

	public static function sanitize_items( $items ) {
		if ( ! is_array( $items ) ) { return array(); } $clean = array();
		foreach ( array_slice( $items, 0, self::MAX_ITEMS ) as $item ) {
			if ( ! is_array( $item ) ) { continue; }
			$question = isset( $item['question'] ) ? sanitize_text_field( $item['question'] ) : '';
			$answer   = isset( $item['answer'] ) ? wp_kses_post( $item['answer'] ) : '';
			if ( '' === trim( $question ) || '' === trim( wp_strip_all_tags( $answer ) ) ) { continue; }
			$clean_item = array( 'question' => $question, 'answer' => $answer );
			if ( ! empty( $item['hidden'] ) ) { $clean_item['hidden'] = 1; }
			$clean[] = $clean_item;
		}
		return $clean;
	}
	public static function post_option_defaults() { return array( 'hide_section' => 0, 'disable_schema' => 0, 'custom_title' => '', 'position' => 'inherit' ); }
	public static function sanitize_post_options( $input ) { $input = is_array( $input ) ? $input : array(); return array( 'hide_section' => empty( $input['hide_section'] ) ? 0 : 1, 'disable_schema' => empty( $input['disable_schema'] ) ? 0 : 1, 'custom_title' => isset( $input['custom_title'] ) ? sanitize_text_field( $input['custom_title'] ) : '', 'position' => isset( $input['position'] ) && in_array( $input['position'], array( 'inherit', 'before_content', 'after_content', 'manual' ), true ) ? $input['position'] : 'inherit' ); }
	public static function get_items( $post_id ) {
		$post_id = absint( $post_id );
		if ( metadata_exists( 'post', $post_id, self::ITEMS_META ) ) {
			return self::sanitize_items( get_post_meta( $post_id, self::ITEMS_META, true ) );
		}

		if ( metadata_exists( 'post', $post_id, self::LEGACY_ITEMS_META ) ) {
			$items = self::sanitize_items( get_post_meta( $post_id, self::LEGACY_ITEMS_META, true ) );
			update_post_meta( $post_id, self::ITEMS_META, $items );
			return $items;
		}

		return array();
	}

	public static function get_post_options( $post_id ) {
		$post_id = absint( $post_id );
		if ( metadata_exists( 'post', $post_id, self::OPTIONS_META ) ) {
			return wp_parse_args( self::sanitize_post_options( get_post_meta( $post_id, self::OPTIONS_META, true ) ), self::post_option_defaults() );
		}

		if ( metadata_exists( 'post', $post_id, self::LEGACY_OPTIONS_META ) ) {
			$options = wp_parse_args( self::sanitize_post_options( get_post_meta( $post_id, self::LEGACY_OPTIONS_META, true ) ), self::post_option_defaults() );
			update_post_meta( $post_id, self::OPTIONS_META, $options );
			return $options;
		}

		return self::post_option_defaults();
	}
}
