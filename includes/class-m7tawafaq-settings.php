<?php
/**
 * Settings page.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class M7tawaFAQ_Settings {
	const OPTION           = 'm7tawafaq_settings';
	const LEGACY_OPTION    = 'sffp_settings'; // Legacy data key from versions before 2.0.4; retained for backward compatibility only.
	const MIGRATION_OPTION = 'm7tawafaq_settings_migration_version';

	/** Constructor. */
	public function __construct() {
		$this->maybe_migrate_legacy_settings();
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'admin_post_m7tawafaq_export_settings', array( $this, 'export_settings' ) );
		add_action( 'admin_post_m7tawafaq_import_settings', array( $this, 'import_settings' ) );
		add_action( 'admin_post_m7tawafaq_reset_settings', array( $this, 'reset_settings' ) );
	}

	/** Copy legacy settings into the uniquely prefixed option once. */
	private function maybe_migrate_legacy_settings() {
		$current = get_option( self::OPTION, null );
		if ( null === $current ) {
			$legacy = get_option( self::LEGACY_OPTION, null );
			if ( is_array( $legacy ) ) {
				update_option( self::OPTION, $legacy ); // Legacy values were already sanitized by the previous plugin version.
			}
		}

		if ( '2.0.4' !== get_option( self::MIGRATION_OPTION, '' ) ) {
			update_option( self::MIGRATION_OPTION, '2.0.4' );
		}
	}

	/** Default options. Existing keys and defaults remain unchanged. */
	public static function defaults() {
		return array(
			'enabled'                  => 1,
			'section_title'            => __( 'Frequently Asked Questions', 'm7tawa-faq-manager-posts' ),
			'position'                 => 'after_content',
			'style'                    => 'clean',
			'enable_schema'            => 1,
			'initial_state'            => 'closed',
			'accordion_mode'           => 'multiple',
			'icon_style'               => 'plus',
			'animation'                => 'smooth',
			'number_questions'         => 0,
			'title_tag'                => 'h2',
			'title_size'               => 'default',
			'question_size'            => 'default',
			'answer_size'              => 'default',
			'item_spacing'             => 'default',
			'border_width'             => 'default',
			'skip_external_faq_schema' => 0,
			'use_custom_colors'        => 0,
			'question_color'           => '#1d2327',
			'background_color'         => '#ffffff',
			'border_color'             => '#dcdcde',
			'icon_color'               => '#2271b1',
			'post_types'               => array( 'post' ),
			'ai_enabled'               => 0,
			'ai_default_count'         => 5,
			'ai_use_existing'          => 1,
			'ai_avoid_duplicates'      => 1,
			'ai_protect_bulk'          => 1,
			'enable_question_anchors' => 1,
			'show_question_links'     => 1,
			'highlight_anchor_target' => 1,
		);
	}

	/** Get merged settings. */
	public static function get() {
		$settings = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
		if ( 0 === strpos( determine_locale(), 'ar' ) && 'Frequently Asked Questions' === $settings['section_title'] ) {
			$settings['section_title'] = __( 'Frequently Asked Questions', 'm7tawa-faq-manager-posts' );
		}
		return $settings;
	}

	/** Add settings menu. */
	public function add_menu() {
		add_options_page(
			__( 'M7tawa FAQ Manager for Posts', 'm7tawa-faq-manager-posts' ),
			__( 'M7tawa FAQ', 'm7tawa-faq-manager-posts' ),
			'manage_options',
			'm7tawa-faq-manager-posts',
			array( $this, 'render_page' )
		);
	}

	/** Register settings. */
	public function register_settings() {
		register_setting(
			'm7tawafaq_settings_group',
			self::OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	/** Sanitize settings. */
	public function sanitize_settings( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$output   = array();

		$output['enabled']       = empty( $input['enabled'] ) ? 0 : 1;
		$output['section_title'] = isset( $input['section_title'] ) ? sanitize_text_field( $input['section_title'] ) : $defaults['section_title'];
		$output['position']      = isset( $input['position'] ) && in_array( $input['position'], array( 'after_content', 'before_content', 'manual' ), true ) ? $input['position'] : $defaults['position'];
		$output['style']         = isset( $input['style'] ) && in_array( $input['style'], array( 'clean', 'cards', 'bordered', 'minimal', 'compact' ), true ) ? $input['style'] : $defaults['style'];
		$output['enable_schema'] = empty( $input['enable_schema'] ) ? 0 : 1;
		$output['initial_state'] = isset( $input['initial_state'] ) && in_array( $input['initial_state'], array( 'closed', 'first_open' ), true ) ? $input['initial_state'] : $defaults['initial_state'];
		$output['accordion_mode'] = isset( $input['accordion_mode'] ) && in_array( $input['accordion_mode'], array( 'multiple', 'single' ), true ) ? $input['accordion_mode'] : $defaults['accordion_mode'];
		$output['icon_style'] = isset( $input['icon_style'] ) && in_array( $input['icon_style'], array( 'plus', 'arrow' ), true ) ? $input['icon_style'] : $defaults['icon_style'];
		$output['animation'] = isset( $input['animation'] ) && in_array( $input['animation'], array( 'none', 'fast', 'smooth' ), true ) ? $input['animation'] : $defaults['animation'];
		$output['number_questions'] = empty( $input['number_questions'] ) ? 0 : 1;
		$output['title_tag'] = isset( $input['title_tag'] ) && in_array( $input['title_tag'], array( 'h2', 'h3', 'div' ), true ) ? $input['title_tag'] : $defaults['title_tag'];

		foreach ( array( 'title_size', 'question_size', 'answer_size' ) as $key ) {
			$output[ $key ] = isset( $input[ $key ] ) && in_array( $input[ $key ], array( 'default', 'small', 'medium', 'large' ), true ) ? $input[ $key ] : $defaults[ $key ];
		}
		$output['item_spacing'] = isset( $input['item_spacing'] ) && in_array( $input['item_spacing'], array( 'default', 'tight', 'normal', 'wide' ), true ) ? $input['item_spacing'] : $defaults['item_spacing'];
		$output['border_width'] = isset( $input['border_width'] ) && in_array( $input['border_width'], array( 'default', 'none', 'thin', 'medium', 'thick' ), true ) ? $input['border_width'] : $defaults['border_width'];
		$output['skip_external_faq_schema'] = empty( $input['skip_external_faq_schema'] ) ? 0 : 1;
		$output['use_custom_colors'] = empty( $input['use_custom_colors'] ) ? 0 : 1;

		foreach ( array( 'question_color', 'background_color', 'border_color', 'icon_color' ) as $key ) {
			$color = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
			$output[ $key ] = $color ? $color : $defaults[ $key ];
		}

		$allowed_post_types = get_post_types( array( 'show_ui' => true ), 'names' );
		$selected = isset( $input['post_types'] ) && is_array( $input['post_types'] ) ? $input['post_types'] : array();
		$output['post_types'] = array_values( array_intersect( array_map( 'sanitize_key', $selected ), $allowed_post_types ) );
		if ( empty( $output['post_types'] ) ) {
			$output['post_types'] = array( 'post' );
		}

		$output['ai_enabled']          = array_key_exists( 'ai_enabled', $input ) ? ( empty( $input['ai_enabled'] ) ? 0 : 1 ) : $defaults['ai_enabled'];
		$output['ai_default_count']    = isset( $input['ai_default_count'] ) ? max( 1, min( M7tawaFAQ_Meta_Box::MAX_ITEMS, absint( $input['ai_default_count'] ) ) ) : $defaults['ai_default_count'];
		$output['ai_use_existing']     = array_key_exists( 'ai_use_existing', $input ) ? ( empty( $input['ai_use_existing'] ) ? 0 : 1 ) : $defaults['ai_use_existing'];
		$output['ai_avoid_duplicates'] = array_key_exists( 'ai_avoid_duplicates', $input ) ? ( empty( $input['ai_avoid_duplicates'] ) ? 0 : 1 ) : $defaults['ai_avoid_duplicates'];
		$output['ai_protect_bulk']     = array_key_exists( 'ai_protect_bulk', $input ) ? ( empty( $input['ai_protect_bulk'] ) ? 0 : 1 ) : $defaults['ai_protect_bulk'];
		$output['enable_question_anchors'] = array_key_exists( 'enable_question_anchors', $input ) ? ( empty( $input['enable_question_anchors'] ) ? 0 : 1 ) : $defaults['enable_question_anchors'];
		$output['show_question_links']     = array_key_exists( 'show_question_links', $input ) ? ( empty( $input['show_question_links'] ) ? 0 : 1 ) : $defaults['show_question_links'];
		$output['highlight_anchor_target'] = array_key_exists( 'highlight_anchor_target', $input ) ? ( empty( $input['highlight_anchor_target'] ) ? 0 : 1 ) : $defaults['highlight_anchor_target'];

		return $output;
	}

	/** Enqueue page assets. */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_m7tawa-faq-manager-posts' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'm7tawafaq-admin', M7TAWAFAQ_URL . 'assets/css/admin.css', array(), M7TAWAFAQ_VERSION );
		wp_enqueue_script( 'm7tawafaq-admin', M7TAWAFAQ_URL . 'assets/js/admin.js', array(), M7TAWAFAQ_VERSION, true );
		wp_localize_script(
			'm7tawafaq-admin',
			'm7tawafaqSettings',
			array(
				'copied'        => __( 'Shortcode copied.', 'm7tawa-faq-manager-posts' ),
				'copyFailed'    => __( 'Could not copy the shortcode. Please copy it manually.', 'm7tawa-faq-manager-posts' ),
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'aiNonce'       => wp_create_nonce( 'm7tawafaq_ai_settings' ),
				'testing'       => __( 'Testing connection…', 'm7tawa-faq-manager-posts' ),
				'testFailed'    => __( 'AI connection test failed.', 'm7tawa-faq-manager-posts' ),
				'activeTabKey'  => 'm7tawafaqSettingsTab',
			)
		);
	}

	/** Display tool action notices. */
	public function admin_notices() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'settings_page_m7tawa-faq-manager-posts' !== $screen->id ) {
			return;
		}

		$transient_key = 'm7tawafaq_notice_' . get_current_user_id();
		$code          = sanitize_key( (string) get_transient( $transient_key ) );
		if ( '' === $code ) {
			return;
		}
		delete_transient( $transient_key );

		$messages = array(
			'import_success' => array( 'success', __( 'Settings imported successfully.', 'm7tawa-faq-manager-posts' ) ),
			'reset_success'  => array( 'success', __( 'Settings reset to defaults.', 'm7tawa-faq-manager-posts' ) ),
			'import_missing' => array( 'error', __( 'Choose a JSON settings file to import.', 'm7tawa-faq-manager-posts' ) ),
			'import_invalid' => array( 'error', __( 'The imported settings file is invalid.', 'm7tawa-faq-manager-posts' ) ),
		);
		if ( isset( $messages[ $code ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) );
		}
	}

	/** Render settings page. */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings        = self::get();
		$post_types      = get_post_types( array( 'show_ui' => true ), 'objects' );
		$ai_available    = M7tawaFAQ_AI::is_available();
		$connector_count = M7tawaFAQ_AI::connector_count();
		/* translators: %s: Current plugin version number. */
		$version_label = sprintf( __( 'Version %s', 'm7tawa-faq-manager-posts' ), M7TAWAFAQ_VERSION );
		/* translators: %s: Current plugin version number. */
		$footer_version = sprintf( __( 'M7tawa FAQ Manager for Posts v%s', 'm7tawa-faq-manager-posts' ), M7TAWAFAQ_VERSION );
		?>
		<div class="wrap m7tawafaq-settings-wrap">
			<header class="m7tawafaq-modern-header">
				<div class="m7tawafaq-brand-block">
					<div class="m7tawafaq-logo" aria-hidden="true"><svg viewBox="0 0 64 64" role="img"><rect x="4" y="4" width="56" height="56" rx="14" fill="currentColor"/><path d="M20 20h24v6H20zm0 12h18v6H20zm0 12h12v6H20z" fill="#fff"/><circle cx="46" cy="45" r="7" fill="#fff"/><path d="M43 45h6M46 42v6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></div>
					<div>
						<div class="m7tawafaq-heading-row"><h1><?php esc_html_e( 'M7tawa FAQ Manager for Posts', 'm7tawa-faq-manager-posts' ); ?></h1><span class="m7tawafaq-status-badge"><?php esc_html_e( 'Active', 'm7tawa-faq-manager-posts' ); ?></span></div>
						<p><?php esc_html_e( 'Accessible FAQ management with optional FAQPage structured data and WordPress AI-assisted bulk entry.', 'm7tawa-faq-manager-posts' ); ?></p>
						<span class="m7tawafaq-version-badge"><?php echo esc_html( $version_label ); ?></span>
					</div>
				</div>
				<div class="m7tawafaq-header-actions"><button type="submit" form="m7tawafaq-settings-form" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'm7tawa-faq-manager-posts' ); ?></button></div>
			</header>

			<nav class="m7tawafaq-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Plugin settings sections', 'm7tawa-faq-manager-posts' ); ?>">
				<?php
				$tabs = array(
					'general' => __( 'General', 'm7tawa-faq-manager-posts' ),
					'design'  => __( 'Design', 'm7tawa-faq-manager-posts' ),
					'ai'      => __( 'AI FAQ', 'm7tawa-faq-manager-posts' ),
					'anchors' => __( 'SEO & Anchors', 'm7tawa-faq-manager-posts' ),
					'schema'  => __( 'Schema', 'm7tawa-faq-manager-posts' ),
					'tools'   => __( 'Tools', 'm7tawa-faq-manager-posts' ),
					'about'   => __( 'About / Status', 'm7tawa-faq-manager-posts' ),
				);
				foreach ( $tabs as $tab_id => $tab_label ) :
					?>
					<button type="button" class="m7tawafaq-tab<?php echo 'general' === $tab_id ? ' is-active' : ''; ?>" data-m7tawafaq-tab="<?php echo esc_attr( $tab_id ); ?>" role="tab" aria-selected="<?php echo 'general' === $tab_id ? 'true' : 'false'; ?>" aria-controls="m7tawafaq-panel-<?php echo esc_attr( $tab_id ); ?>"><?php echo esc_html( $tab_label ); ?></button>
				<?php endforeach; ?>
			</nav>

			<form id="m7tawafaq-settings-form" method="post" action="options.php" class="m7tawafaq-settings-form">
				<?php settings_fields( 'm7tawafaq_settings_group' ); ?>

				<section id="m7tawafaq-panel-general" class="m7tawafaq-tab-panel is-active" data-m7tawafaq-panel="general" role="tabpanel">
					<div class="m7tawafaq-dashboard-grid">
						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'FAQ configuration', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span></div>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Enable plugin output', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Disable front-end FAQ output without deleting saved questions or settings.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $settings['enabled'], 1 ); ?>></label>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Section title', 'm7tawa-faq-manager-posts' ); ?></span><input type="text" class="regular-text" data-preview-title name="<?php echo esc_attr( self::OPTION ); ?>[section_title]" value="<?php echo esc_attr( $settings['section_title'] ); ?>"></label>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Display controls', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-visibility" aria-hidden="true"></span></div>
							<div class="m7tawafaq-two-column-fields">
								<label class="m7tawafaq-field"><span><?php esc_html_e( 'Display position', 'm7tawa-faq-manager-posts' ); ?></span><select name="<?php echo esc_attr( self::OPTION ); ?>[position]"><option value="after_content" <?php selected( $settings['position'], 'after_content' ); ?>><?php esc_html_e( 'After content', 'm7tawa-faq-manager-posts' ); ?></option><option value="before_content" <?php selected( $settings['position'], 'before_content' ); ?>><?php esc_html_e( 'Before content', 'm7tawa-faq-manager-posts' ); ?></option><option value="manual" <?php selected( $settings['position'], 'manual' ); ?>><?php esc_html_e( 'Manual only (block or shortcode)', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
								<label class="m7tawafaq-field"><span><?php esc_html_e( 'Section title HTML tag', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-title-tag name="<?php echo esc_attr( self::OPTION ); ?>[title_tag]"><option value="h2" <?php selected( $settings['title_tag'], 'h2' ); ?>>H2</option><option value="h3" <?php selected( $settings['title_tag'], 'h3' ); ?>>H3</option><option value="div" <?php selected( $settings['title_tag'], 'div' ); ?>>DIV</option></select></label>
							</div>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Content types', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-post" aria-hidden="true"></span></div>
							<p class="description"><?php esc_html_e( 'Choose where the FAQ editor should be available.', 'm7tawa-faq-manager-posts' ); ?></p>
							<div class="m7tawafaq-post-types modern"><?php foreach ( $post_types as $post_type ) : if ( 'attachment' === $post_type->name ) { continue; } ?><label class="m7tawafaq-check"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[post_types][]" value="<?php echo esc_attr( $post_type->name ); ?>" <?php checked( in_array( $post_type->name, $settings['post_types'], true ) ); ?>><span><?php echo esc_html( $post_type->labels->singular_name ); ?></span></label><?php endforeach; ?></div>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Manual shortcode', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-editor-code" aria-hidden="true"></span></div>
							<p><?php esc_html_e( 'Use this shortcode when automatic insertion is disabled.', 'm7tawa-faq-manager-posts' ); ?></p>
							<div class="m7tawafaq-shortcode-row"><code id="m7tawafaq-shortcode-value">[m7tawa_faq]</code><button type="button" class="button m7tawafaq-copy-shortcode" data-copy-target="m7tawafaq-shortcode-value"><?php esc_html_e( 'Copy shortcode', 'm7tawa-faq-manager-posts' ); ?></button></div><p class="description m7tawafaq-copy-status" aria-live="polite"></p>
						</div>
					</div>
				</section>

				<section id="m7tawafaq-panel-design" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="design" role="tabpanel" hidden>
					<div class="m7tawafaq-dashboard-grid">
						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Appearance', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-art" aria-hidden="true"></span></div>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Display style', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-style name="<?php echo esc_attr( self::OPTION ); ?>[style]"><option value="clean" <?php selected( $settings['style'], 'clean' ); ?>><?php esc_html_e( 'Current style', 'm7tawa-faq-manager-posts' ); ?></option><option value="cards" <?php selected( $settings['style'], 'cards' ); ?>><?php esc_html_e( 'Cards', 'm7tawa-faq-manager-posts' ); ?></option><option value="bordered" <?php selected( $settings['style'], 'bordered' ); ?>><?php esc_html_e( 'Borders only', 'm7tawa-faq-manager-posts' ); ?></option><option value="minimal" <?php selected( $settings['style'], 'minimal' ); ?>><?php esc_html_e( 'Simple', 'm7tawa-faq-manager-posts' ); ?></option><option value="compact" <?php selected( $settings['style'], 'compact' ); ?>><?php esc_html_e( 'Compact', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Initial state', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-state name="<?php echo esc_attr( self::OPTION ); ?>[initial_state]"><option value="closed" <?php selected( $settings['initial_state'], 'closed' ); ?>><?php esc_html_e( 'All answers closed', 'm7tawa-faq-manager-posts' ); ?></option><option value="first_open" <?php selected( $settings['initial_state'], 'first_open' ); ?>><?php esc_html_e( 'Open the first answer', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Open answers', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-mode name="<?php echo esc_attr( self::OPTION ); ?>[accordion_mode]"><option value="multiple" <?php selected( $settings['accordion_mode'], 'multiple' ); ?>><?php esc_html_e( 'Allow multiple answers open', 'm7tawa-faq-manager-posts' ); ?></option><option value="single" <?php selected( $settings['accordion_mode'], 'single' ); ?>><?php esc_html_e( 'Only one answer at a time', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Toggle icon', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-icon name="<?php echo esc_attr( self::OPTION ); ?>[icon_style]"><option value="plus" <?php selected( $settings['icon_style'], 'plus' ); ?>><?php esc_html_e( 'Plus and minus', 'm7tawa-faq-manager-posts' ); ?></option><option value="arrow" <?php selected( $settings['icon_style'], 'arrow' ); ?>><?php esc_html_e( 'Arrow', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Opening animation', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-animation name="<?php echo esc_attr( self::OPTION ); ?>[animation]"><option value="none" <?php selected( $settings['animation'], 'none' ); ?>><?php esc_html_e( 'No animation', 'm7tawa-faq-manager-posts' ); ?></option><option value="fast" <?php selected( $settings['animation'], 'fast' ); ?>><?php esc_html_e( 'Fast', 'm7tawa-faq-manager-posts' ); ?></option><option value="smooth" <?php selected( $settings['animation'], 'smooth' ); ?>><?php esc_html_e( 'Smooth', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
							<label class="m7tawafaq-check"><input type="checkbox" data-preview-numbering name="<?php echo esc_attr( self::OPTION ); ?>[number_questions]" value="1" <?php checked( $settings['number_questions'], 1 ); ?>><span><?php esc_html_e( 'Number questions automatically', 'm7tawa-faq-manager-posts' ); ?></span></label>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Typography and spacing', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-editor-textcolor" aria-hidden="true"></span></div>
							<?php $this->render_size_fields( $settings ); ?>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Colors', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-customizer" aria-hidden="true"></span></div>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Use custom colors', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Theme colors are recommended for the best light/dark compatibility.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="checkbox" data-preview-custom-colors name="<?php echo esc_attr( self::OPTION ); ?>[use_custom_colors]" value="1" <?php checked( $settings['use_custom_colors'], 1 ); ?>></label>
							<div class="m7tawafaq-color-grid">
								<label><span><?php esc_html_e( 'Question color', 'm7tawa-faq-manager-posts' ); ?></span><input type="color" data-preview-color="question" name="<?php echo esc_attr( self::OPTION ); ?>[question_color]" value="<?php echo esc_attr( $settings['question_color'] ); ?>"></label>
								<label><span><?php esc_html_e( 'Background color', 'm7tawa-faq-manager-posts' ); ?></span><input type="color" data-preview-color="background" name="<?php echo esc_attr( self::OPTION ); ?>[background_color]" value="<?php echo esc_attr( $settings['background_color'] ); ?>"></label>
								<label><span><?php esc_html_e( 'Border color', 'm7tawa-faq-manager-posts' ); ?></span><input type="color" data-preview-color="border" name="<?php echo esc_attr( self::OPTION ); ?>[border_color]" value="<?php echo esc_attr( $settings['border_color'] ); ?>"></label>
								<label><span><?php esc_html_e( 'Icon color', 'm7tawa-faq-manager-posts' ); ?></span><input type="color" data-preview-color="icon" name="<?php echo esc_attr( self::OPTION ); ?>[icon_color]" value="<?php echo esc_attr( $settings['icon_color'] ); ?>"></label>
							</div>
						</div>

						<div class="m7tawafaq-card m7tawafaq-preview-card modern-preview">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Live preview', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-welcome-view-site" aria-hidden="true"></span></div>
							<p class="description"><?php esc_html_e( 'Preview changes in the browser before saving.', 'm7tawa-faq-manager-posts' ); ?></p>
							<div class="m7tawafaq-preview m7tawafaq-style-<?php echo esc_attr( $settings['style'] ); ?> m7tawafaq-icon-<?php echo esc_attr( $settings['icon_style'] ); ?> m7tawafaq-numbered-<?php echo esc_attr( $settings['number_questions'] ? 'yes' : 'no' ); ?>" data-preview-root><h3 data-preview-heading><?php echo esc_html( $settings['section_title'] ); ?></h3><div class="m7tawafaq-preview-item"><button type="button" data-preview-question aria-expanded="<?php echo 'first_open' === $settings['initial_state'] ? 'true' : 'false'; ?>"><span><?php esc_html_e( 'What does this FAQ section look like?', 'm7tawa-faq-manager-posts' ); ?></span><i aria-hidden="true"></i></button><div data-preview-answer <?php if ( 'first_open' !== $settings['initial_state'] ) { echo 'hidden'; } ?>><?php esc_html_e( 'This preview uses the same design controls as the front-end FAQ.', 'm7tawa-faq-manager-posts' ); ?></div></div></div>
						</div>
					</div>
				</section>

				<section id="m7tawafaq-panel-ai" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="ai" role="tabpanel" hidden>
					<div class="m7tawafaq-dashboard-grid">
						<div class="m7tawafaq-card m7tawafaq-ai-hero-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'AI FAQ generation', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span></div>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Enable AI FAQ Generation', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Adds an AI generator to Bulk Entry. Nothing is saved until you review the generated text and update the post.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[ai_enabled]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[ai_enabled]" value="1" <?php checked( $settings['ai_enabled'], 1 ); ?>></label>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'WordPress AI status', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-links" aria-hidden="true"></span></div>
							<div class="m7tawafaq-status-list">
								<div><span><?php esc_html_e( 'WordPress AI Client', 'm7tawa-faq-manager-posts' ); ?></span><strong class="m7tawafaq-pill <?php echo $ai_available ? 'is-good' : 'is-warning'; ?>"><?php echo esc_html( $ai_available ? __( 'Available', 'm7tawa-faq-manager-posts' ) : __( 'Not available', 'm7tawa-faq-manager-posts' ) ); ?></strong></div>
								<div><span><?php esc_html_e( 'Registered AI connectors', 'm7tawa-faq-manager-posts' ); ?></span><strong class="m7tawafaq-pill <?php echo $connector_count ? 'is-good' : 'is-warning'; ?>"><?php echo esc_html( (string) $connector_count ); ?></strong></div>
							</div>
							<p class="description"><?php esc_html_e( 'Provider credentials are managed by WordPress under Settings > Connectors. This plugin does not store API keys.', 'm7tawa-faq-manager-posts' ); ?></p>
							<div class="m7tawafaq-inline-actions"><a class="button" href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>"><?php esc_html_e( 'Open Connectors', 'm7tawa-faq-manager-posts' ); ?></a><button type="button" class="button button-primary m7tawafaq-test-ai" <?php disabled( ! $ai_available ); ?>><?php esc_html_e( 'Test AI Setup', 'm7tawa-faq-manager-posts' ); ?></button><span class="spinner m7tawafaq-ai-test-spinner"></span></div>
							<p class="m7tawafaq-ai-test-result" role="status" aria-live="polite"></p>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Generation defaults', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span></div>
							<label class="m7tawafaq-field"><span><?php esc_html_e( 'Default number of questions', 'm7tawa-faq-manager-posts' ); ?></span><select name="<?php echo esc_attr( self::OPTION ); ?>[ai_default_count]"><?php for ( $i = 1; $i <= M7tawaFAQ_Meta_Box::MAX_ITEMS; $i++ ) : ?><option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( absint( $settings['ai_default_count'] ), $i ); ?>><?php echo esc_html( (string) $i ); ?></option><?php endfor; ?></select></label>
							<label class="m7tawafaq-check"><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[ai_use_existing]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[ai_use_existing]" value="1" <?php checked( $settings['ai_use_existing'], 1 ); ?>><span><?php esc_html_e( 'Use existing FAQs as context', 'm7tawa-faq-manager-posts' ); ?></span></label>
							<label class="m7tawafaq-check"><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[ai_avoid_duplicates]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[ai_avoid_duplicates]" value="1" <?php checked( $settings['ai_avoid_duplicates'], 1 ); ?>><span><?php esc_html_e( 'Ask AI for complementary, non-duplicate questions', 'm7tawa-faq-manager-posts' ); ?></span></label>
							<label class="m7tawafaq-check"><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[ai_protect_bulk]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[ai_protect_bulk]" value="1" <?php checked( $settings['ai_protect_bulk'], 1 ); ?>><span><?php esc_html_e( 'Keep existing Bulk Entry text and append AI suggestions', 'm7tawa-faq-manager-posts' ); ?></span></label>
						</div>

						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'How it works', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></div>
							<p><?php esc_html_e( 'The generator reads the current article and the FAQ questions already visible in the editor, asks the WordPress AI Client for structured question/answer pairs, validates the response, and places plain text into Bulk Entry for review.', 'm7tawa-faq-manager-posts' ); ?></p>
							<p class="description"><?php esc_html_e( 'No FAQ is saved automatically. Existing FAQ items are never overwritten by the AI generator.', 'm7tawa-faq-manager-posts' ); ?></p>
						</div>
					</div>
				</section>


				<section id="m7tawafaq-panel-anchors" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="anchors" role="tabpanel" hidden>
					<div class="m7tawafaq-dashboard-grid single-column">
						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'FAQ question links', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-admin-links" aria-hidden="true"></span></div>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Enable direct links to individual questions', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Adds a stable question anchor to each visible FAQ item so a specific question can be opened with a direct URL.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[enable_question_anchors]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_question_anchors]" value="1" <?php checked( $settings['enable_question_anchors'], 1 ); ?>></label>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Show question link and copy controls', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Displays a small direct-link control and a copy-link button beside each question.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[show_question_links]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[show_question_links]" value="1" <?php checked( $settings['show_question_links'], 1 ); ?>></label>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Highlight a question opened by its direct link', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Briefly highlights the target question after the page opens its anchor.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[highlight_anchor_target]" value="0"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[highlight_anchor_target]" value="1" <?php checked( $settings['highlight_anchor_target'], 1 ); ?>></label>
							<p class="description"><?php esc_html_e( 'Question links improve on-page navigation. Search engines decide independently whether to show jump links in search results; this setting does not guarantee a search display or ranking change.', 'm7tawa-faq-manager-posts' ); ?></p>
						</div>
					</div>
				</section>

				<section id="m7tawafaq-panel-schema" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="schema" role="tabpanel" hidden>
					<div class="m7tawafaq-dashboard-grid single-column">
						<div class="m7tawafaq-card">
							<div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'FAQPage structured data', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-media-code" aria-hidden="true"></span></div>
							<label class="m7tawafaq-switch-row"><span><strong><?php esc_html_e( 'Enable FAQPage schema', 'm7tawa-faq-manager-posts' ); ?></strong><small><?php esc_html_e( 'Outputs optional Schema.org FAQPage JSON-LD that matches the visible FAQ content.', 'm7tawa-faq-manager-posts' ); ?></small></span><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enable_schema]" value="1" <?php checked( $settings['enable_schema'], 1 ); ?>></label>
							<label class="m7tawafaq-check"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[skip_external_faq_schema]" value="1" <?php checked( $settings['skip_external_faq_schema'], 1 ); ?>><span><?php esc_html_e( 'Skip plugin schema when a known FAQ block is detected', 'm7tawa-faq-manager-posts' ); ?></span></label>
							<p class="description"><?php esc_html_e( 'Google no longer displays FAQ rich results. This setting is provided for standards-based structured data and does not promise ranking or rich-result benefits.', 'm7tawa-faq-manager-posts' ); ?></p>
						</div>
					</div>
				</section>
			</form>

			<section id="m7tawafaq-panel-tools" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="tools" role="tabpanel" hidden>
				<div class="m7tawafaq-dashboard-grid">
					<div class="m7tawafaq-card"><div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Export settings', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-download" aria-hidden="true"></span></div><p><?php esc_html_e( 'Download all current plugin settings as JSON. Post-level FAQ questions are not included.', 'm7tawa-faq-manager-posts' ); ?></p><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="m7tawafaq_export_settings"><?php wp_nonce_field( 'm7tawafaq_export_settings' ); ?><?php submit_button( __( 'Export settings', 'm7tawa-faq-manager-posts' ), 'secondary', 'submit', false ); ?></form></div>
					<div class="m7tawafaq-card"><div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Import settings', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-upload" aria-hidden="true"></span></div><form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="m7tawafaq_import_settings"><?php wp_nonce_field( 'm7tawafaq_import_settings' ); ?><label class="m7tawafaq-field"><span><?php esc_html_e( 'Import JSON file', 'm7tawa-faq-manager-posts' ); ?></span><input type="file" name="m7tawafaq_import_file" accept="application/json,.json" required></label><p class="description"><?php esc_html_e( 'Restores plugin settings only. FAQ questions stored on posts are not imported.', 'm7tawa-faq-manager-posts' ); ?></p><?php submit_button( __( 'Import settings', 'm7tawa-faq-manager-posts' ), 'secondary', 'submit', false ); ?></form></div>
					<div class="m7tawafaq-card m7tawafaq-danger-card"><div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Reset settings', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span></div><p><?php esc_html_e( 'Return global plugin options to their defaults. Saved FAQ questions and post-level overrides are not deleted.', 'm7tawa-faq-manager-posts' ); ?></p><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Reset all plugin settings to defaults?', 'm7tawa-faq-manager-posts' ) ); ?>');"><input type="hidden" name="action" value="m7tawafaq_reset_settings"><?php wp_nonce_field( 'm7tawafaq_reset_settings' ); ?><?php submit_button( __( 'Reset settings', 'm7tawa-faq-manager-posts' ), 'delete', 'submit', false ); ?></form></div>
				</div>
			</section>

			<section id="m7tawafaq-panel-about" class="m7tawafaq-tab-panel" data-m7tawafaq-panel="about" role="tabpanel" hidden>
				<div class="m7tawafaq-dashboard-grid">
					<div class="m7tawafaq-card"><div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Plugin status', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span></div><div class="m7tawafaq-status-list"><div><span><?php esc_html_e( 'Version', 'm7tawa-faq-manager-posts' ); ?></span><strong><?php echo esc_html( M7TAWAFAQ_VERSION ); ?></strong></div><div><span><?php esc_html_e( 'Shortcode', 'm7tawa-faq-manager-posts' ); ?></span><code>[m7tawa_faq]</code></div><div><span><?php esc_html_e( 'AI Client', 'm7tawa-faq-manager-posts' ); ?></span><strong><?php echo esc_html( $ai_available ? __( 'Available', 'm7tawa-faq-manager-posts' ) : __( 'Not available', 'm7tawa-faq-manager-posts' ) ); ?></strong></div></div></div>
					<div class="m7tawafaq-card"><div class="m7tawafaq-card-title"><h2><?php esc_html_e( 'Resources', 'm7tawa-faq-manager-posts' ); ?></h2><span class="dashicons dashicons-external" aria-hidden="true"></span></div><div class="m7tawafaq-resource-links"><a href="https://m7tawa.com/simple-faq-for-posts.html" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'm7tawa-faq-manager-posts' ); ?></a><a href="https://wordpress.org/support/plugin/m7tawa-faq-manager-posts/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support Forum', 'm7tawa-faq-manager-posts' ); ?></a><a href="https://wordpress.org/plugins/search/m7tawa/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'More from M7tawa', 'm7tawa-faq-manager-posts' ); ?></a><a href="https://wordpress.org/support/plugin/m7tawa-faq-manager-posts/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Rate this plugin', 'm7tawa-faq-manager-posts' ); ?></a></div></div>
				</div>
			</section>

			<footer class="m7tawafaq-settings-footer"><p><?php echo esc_html( $footer_version ); ?></p><p><?php esc_html_e( 'Developed by Ayman Abdullah', 'm7tawa-faq-manager-posts' ); ?> — <a href="https://m7tawa.com" target="_blank" rel="noopener noreferrer">m7tawa.com</a></p></footer>
		</div>
		<?php
	}

	/** Render design size and spacing fields. */
	private function render_size_fields( $settings ) {
		$size_options = array(
			'default' => __( 'Default', 'm7tawa-faq-manager-posts' ),
			'small'   => __( 'Small', 'm7tawa-faq-manager-posts' ),
			'medium'  => __( 'Medium', 'm7tawa-faq-manager-posts' ),
			'large'   => __( 'Large', 'm7tawa-faq-manager-posts' ),
		);
		?>
		<label class="m7tawafaq-field"><span><?php esc_html_e( 'Section title size', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-size="title" name="<?php echo esc_attr( self::OPTION ); ?>[title_size]"><?php foreach ( $size_options as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['title_size'], $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
		<label class="m7tawafaq-field"><span><?php esc_html_e( 'Question size', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-size="question" name="<?php echo esc_attr( self::OPTION ); ?>[question_size]"><?php foreach ( $size_options as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['question_size'], $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
		<label class="m7tawafaq-field"><span><?php esc_html_e( 'Answer size', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-size="answer" name="<?php echo esc_attr( self::OPTION ); ?>[answer_size]"><?php foreach ( $size_options as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['answer_size'], $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
		<label class="m7tawafaq-field"><span><?php esc_html_e( 'Space between questions', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-spacing name="<?php echo esc_attr( self::OPTION ); ?>[item_spacing]"><option value="default" <?php selected( $settings['item_spacing'], 'default' ); ?>><?php esc_html_e( 'Default', 'm7tawa-faq-manager-posts' ); ?></option><option value="tight" <?php selected( $settings['item_spacing'], 'tight' ); ?>><?php esc_html_e( 'Tight', 'm7tawa-faq-manager-posts' ); ?></option><option value="normal" <?php selected( $settings['item_spacing'], 'normal' ); ?>><?php esc_html_e( 'Normal', 'm7tawa-faq-manager-posts' ); ?></option><option value="wide" <?php selected( $settings['item_spacing'], 'wide' ); ?>><?php esc_html_e( 'Wide', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
		<label class="m7tawafaq-field"><span><?php esc_html_e( 'Border thickness', 'm7tawa-faq-manager-posts' ); ?></span><select data-preview-border-width name="<?php echo esc_attr( self::OPTION ); ?>[border_width]"><option value="default" <?php selected( $settings['border_width'], 'default' ); ?>><?php esc_html_e( 'Default', 'm7tawa-faq-manager-posts' ); ?></option><option value="none" <?php selected( $settings['border_width'], 'none' ); ?>><?php esc_html_e( 'None', 'm7tawa-faq-manager-posts' ); ?></option><option value="thin" <?php selected( $settings['border_width'], 'thin' ); ?>><?php esc_html_e( 'Thin', 'm7tawa-faq-manager-posts' ); ?></option><option value="medium" <?php selected( $settings['border_width'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'm7tawa-faq-manager-posts' ); ?></option><option value="thick" <?php selected( $settings['border_width'], 'thick' ); ?>><?php esc_html_e( 'Thick', 'm7tawa-faq-manager-posts' ); ?></option></select></label>
		<?php
	}

	/** Export settings. */
	public function export_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'm7tawa-faq-manager-posts' ) );
		}
		check_admin_referer( 'm7tawafaq_export_settings' );
		$data = wp_json_encode( self::get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=m7tawa-faq-manager-posts-settings-' . gmdate( 'Y-m-d' ) . '.json' );
		echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON is generated from sanitized plugin settings.
		exit;
	}

	/** Import settings. */
	public function import_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'm7tawa-faq-manager-posts' ) );
		}
		check_admin_referer( 'm7tawafaq_import_settings' );
		if ( empty( $_FILES['m7tawafaq_import_file'] ) || ! is_array( $_FILES['m7tawafaq_import_file'] ) ) {
			$this->redirect_with_message( 'import_missing' );
		}
		$file       = wp_unslash( $_FILES['m7tawafaq_import_file'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File metadata is validated and sanitized below.
		$tmp_name   = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$file_name  = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : '';
		$file_size  = isset( $file['size'] ) ? absint( $file['size'] ) : 0;
		$file_error = isset( $file['error'] ) ? absint( $file['error'] ) : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_OK !== $file_error || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) || 0 === $file_size || $file_size > 1024 * 1024 ) {
			$this->redirect_with_message( 'import_invalid' );
		}
		$file_type = wp_check_filetype( $file_name, array( 'json' => 'application/json' ) );
		if ( 'json' !== $file_type['ext'] ) {
			$this->redirect_with_message( 'import_invalid' );
		}
		$contents = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a validated local upload.
		if ( false === $contents || '' === trim( $contents ) ) {
			$this->redirect_with_message( 'import_invalid' );
		}
		$decoded = json_decode( $contents, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) || array_values( $decoded ) === $decoded ) {
			$this->redirect_with_message( 'import_invalid' );
		}
		$allowed_keys  = array_keys( self::defaults() );
		$provided_keys = array_keys( $decoded );
		if ( empty( array_intersect( $provided_keys, $allowed_keys ) ) || ! empty( array_diff( $provided_keys, $allowed_keys ) ) ) {
			$this->redirect_with_message( 'import_invalid' );
		}
		update_option( self::OPTION, $this->sanitize_settings( $decoded ) );
		$this->redirect_with_message( 'import_success' );
	}

	/** Reset settings. */
	public function reset_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'm7tawa-faq-manager-posts' ) );
		}
		check_admin_referer( 'm7tawafaq_reset_settings' );
		update_option( self::OPTION, self::defaults() );
		$this->redirect_with_message( 'reset_success' );
	}

	/** Redirect back with a notice. */
	private function redirect_with_message( $message ) {
		$transient_key = 'm7tawafaq_notice_' . get_current_user_id();
		set_transient( $transient_key, sanitize_key( $message ), MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'page', 'm7tawa-faq-manager-posts', admin_url( 'options-general.php' ) ) );
		exit;
	}
}
