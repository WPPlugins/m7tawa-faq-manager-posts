<?php
/**
 * WordPress AI Client integration.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class M7tawaFAQ_AI {
	/** Maximum source characters sent to the configured AI provider. */
	const MAX_SOURCE_CHARS = 12000;

	/** Request timeout used only while this plugin creates an AI prompt builder. */
	const REQUEST_TIMEOUT = 90.0;

	/** Constructor. */
	public function __construct() {
		add_action( 'wp_ajax_m7tawafaq_generate_ai_faq', array( $this, 'ajax_generate' ) );
		add_action( 'wp_ajax_m7tawafaq_refine_ai_faq_item', array( $this, 'ajax_refine_item' ) );
		add_action( 'wp_ajax_m7tawafaq_test_ai', array( $this, 'ajax_test' ) );
	}

	/** Whether the WordPress AI Client is available. */
	public static function is_available() {
		return function_exists( 'wp_ai_client_prompt' );
	}

	/** Return registered AI connector count without reading or exposing credentials. */
	public static function connector_count() {
		if ( ! function_exists( 'wp_get_connectors' ) ) {
			return 0;
		}

		$count = 0;
		foreach ( wp_get_connectors() as $connector ) {
			if ( is_array( $connector ) && isset( $connector['type'] ) && 'ai_provider' === $connector['type'] ) {
				++$count;
			}
		}
		return $count;
	}

	/** Test AI connectivity on demand from the settings screen. */
	public function ajax_test() {
		check_ajax_referer( 'm7tawafaq_ai_settings', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to perform this action.', 'm7tawa-faq-manager-posts' ) ), 403 );
		}

		if ( ! self::is_available() ) {
			wp_send_json_error( array( 'message' => __( 'The WordPress AI Client is not available. WordPress 7.0 or later is required for AI generation.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}

		$result = $this->generate_text_safely( 'Reply only with: OK', 16 );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'message' => __( 'AI connection is working.', 'm7tawa-faq-manager-posts' ) ) );
	}

	/** Generate FAQ suggestions and return them to Bulk Entry without saving post data. */
	public function ajax_generate() {
		check_ajax_referer( 'm7tawafaq_ai_generate', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( $post_id ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this post.', 'm7tawa-faq-manager-posts' ) ), 403 );
			}
		} elseif ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to create FAQ content.', 'm7tawa-faq-manager-posts' ) ), 403 );
		}

		$settings = M7tawaFAQ_Settings::get();
		if ( empty( $settings['ai_enabled'] ) ) {
			wp_send_json_error( array( 'message' => __( 'AI FAQ generation is disabled in the plugin settings.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		if ( ! self::is_available() ) {
			wp_send_json_error( array( 'message' => __( 'The WordPress AI Client is not available. Configure WordPress AI and a provider connector first.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}

		$count = isset( $_POST['count'] ) ? absint( $_POST['count'] ) : absint( $settings['ai_default_count'] );
		$count = max( 1, min( M7tawaFAQ_Meta_Box::MAX_ITEMS, $count ) );
		$create_mode = isset( $_POST['create_mode'] ) ? sanitize_key( wp_unslash( $_POST['create_mode'] ) ) : 'add';
		$create_mode = 'replace' === $create_mode ? 'replace' : 'add';

		$title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$content = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$content = strip_shortcodes( $content );
		$content = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $content ) ) );
		if ( function_exists( 'mb_substr' ) ) {
			$content = mb_substr( $content, 0, self::MAX_SOURCE_CHARS );
		} else {
			$content = substr( $content, 0, self::MAX_SOURCE_CHARS );
		}

		if ( '' === trim( $title . $content ) ) {
			wp_send_json_error( array( 'message' => __( 'Add a post title or content before generating FAQ suggestions.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}

		$existing_raw = isset( $_POST['existing'] ) ? wp_unslash( $_POST['existing'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; JSON fields are sanitized after decoding.
		$existing     = $this->sanitize_existing_items( $existing_raw );
		$remaining = 'replace' === $create_mode ? M7tawaFAQ_Meta_Box::MAX_ITEMS : M7tawaFAQ_Meta_Box::MAX_ITEMS - count( $existing );
		if ( $remaining < 1 ) {
			wp_send_json_error( array( 'message' => __( 'This post already has the maximum number of FAQ items. Choose Replace existing FAQs to generate a replacement set.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		$count = min( $count, $remaining );
		$requested_count = $count;

		$prompt = $this->build_prompt( $title, $content, $existing, $count, $settings, $create_mode );
		$text   = $this->generate_text_safely( $prompt, $this->faq_max_tokens( $count ) );
		if ( is_wp_error( $text ) ) {
			wp_send_json_error( array( 'message' => $text->get_error_message() ), 400 );
		}

		$dedupe_against = 'replace' === $create_mode ? array() : $existing;
		$items = $this->parse_items( $text, $dedupe_against, $count );
		if ( empty( $items ) ) {
			wp_send_json_error( array( 'message' => __( 'The AI response did not contain usable FAQ pairs. Please try again.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}

		$lines = array();
		foreach ( $items as $item ) {
			$lines[] = $item['question'];
			$lines[] = $item['answer'];
			$lines[] = '';
		}

		wp_send_json_success(
			array(
				'items'           => $items,
				'text'            => trim( implode( "\n", $lines ) ),
				'count'           => count( $items ),
				'requested_count' => $requested_count,
				'create_mode'     => $create_mode,
			)
		);
	}

	/** Improve one FAQ answer or regenerate a complete question-and-answer pair. */
	public function ajax_refine_item() {
		check_ajax_referer( 'm7tawafaq_ai_generate', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to edit this post.', 'm7tawa-faq-manager-posts' ) ), 403 );
		}
		$settings = M7tawaFAQ_Settings::get();
		if ( empty( $settings['ai_enabled'] ) || ! self::is_available() ) {
			wp_send_json_error( array( 'message' => __( 'AI FAQ generation is not available. Check the plugin setting and WordPress AI connector.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		$task = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
		if ( ! in_array( $task, array( 'improve_answer', 'regenerate_pair' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'The requested AI action is not supported.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		$question = isset( $_POST['question'] ) ? sanitize_text_field( wp_unslash( $_POST['question'] ) ) : '';
		$answer   = isset( $_POST['answer'] ) ? sanitize_textarea_field( wp_unslash( $_POST['answer'] ) ) : '';
		$title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$content  = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		$content  = trim( preg_replace( '/\\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $content ) ) ) );
		$content  = function_exists( 'mb_substr' ) ? mb_substr( $content, 0, self::MAX_SOURCE_CHARS ) : substr( $content, 0, self::MAX_SOURCE_CHARS );
		if ( '' === $question || '' === $answer ) {
			wp_send_json_error( array( 'message' => __( 'Complete the question and answer before using this AI action.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		if ( 'improve_answer' === $task ) {
			$prompt  = "Improve the existing FAQ answer for clarity, accuracy, and usefulness. Preserve the article's language. Use only facts supported by the article and do not add unsupported details. Return only valid JSON: {\"answer\":\"...\"}.\n";
			$prompt .= "ARTICLE TITLE:\n" . $title . "\nARTICLE CONTENT:\n" . $content . "\nQUESTION:\n" . $question . "\nCURRENT ANSWER:\n" . $answer;
			$text = $this->generate_text_safely( $prompt, 700 );
			if ( is_wp_error( $text ) ) {
				wp_send_json_error( array( 'message' => $text->get_error_message() ), 400 );
			}
			$data = $this->decode_ai_json( $text );
			$new_answer = isset( $data['answer'] ) && is_string( $data['answer'] ) ? sanitize_textarea_field( $data['answer'] ) : '';
			if ( '' === trim( $new_answer ) ) {
				wp_send_json_error( array( 'message' => __( 'The AI response did not contain a usable answer. Your existing text was kept.', 'm7tawa-faq-manager-posts' ) ), 400 );
			}
			wp_send_json_success( array( 'task' => $task, 'answer' => $new_answer ) );
		}
		$prompt  = "Rewrite this FAQ as a more useful question and answer pair for the article. Preserve the article's language. Use only supported facts and do not invent details. Return only valid JSON with this exact shape: {\"question\":\"...\",\"answer\":\"...\"}.\n";
		$prompt .= "ARTICLE TITLE:\n" . $title . "\nARTICLE CONTENT:\n" . $content . "\nCURRENT QUESTION:\n" . $question . "\nCURRENT ANSWER:\n" . $answer;
		$text = $this->generate_text_safely( $prompt, 900 );
		if ( is_wp_error( $text ) ) {
			wp_send_json_error( array( 'message' => $text->get_error_message() ), 400 );
		}
		$data = $this->decode_ai_json( $text );
		$new_question = isset( $data['question'] ) && is_string( $data['question'] ) ? sanitize_text_field( $data['question'] ) : '';
		$new_answer   = isset( $data['answer'] ) && is_string( $data['answer'] ) ? sanitize_textarea_field( $data['answer'] ) : '';
		if ( '' === trim( $new_question ) || '' === trim( $new_answer ) ) {
			wp_send_json_error( array( 'message' => __( 'The AI response did not contain a complete question-and-answer pair. Your existing text was kept.', 'm7tawa-faq-manager-posts' ) ), 400 );
		}
		wp_send_json_success( array( 'task' => $task, 'question' => $new_question, 'answer' => $new_answer ) );
	}

	/** Decode plain or fenced JSON returned by an AI provider. */
	private function decode_ai_json( $text ) {
		$text = is_string( $text ) ? trim( $text ) : '';
		$text = preg_replace( '/^\\s*```(?:json)?\\s*/i', '', $text );
		$text = preg_replace( '/\\s*```\\s*$/', '', $text );
		$data = json_decode( $text, true );
		if ( ! is_array( $data ) && preg_match( '/\\{.*\\}/s', $text, $matches ) ) {
			$data = json_decode( $matches[0], true );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Generate text through the WordPress AI Client with one controlled retry.
	 *
	 * The normal WordPress AI Client request timeout is 30 seconds. This plugin
	 * temporarily raises it only while its own prompt builder is constructed,
	 * then immediately removes the filter so other AI features are unaffected.
	 *
	 * @param string $prompt     Prompt text.
	 * @param int    $max_tokens Maximum generated tokens.
	 * @return string|WP_Error
	 */
	private function generate_text_safely( $prompt, $max_tokens ) {
		if ( ! self::is_available() ) {
			return new WP_Error(
				'm7tawafaq_ai_unavailable',
				__( 'The WordPress AI Client is not available. Configure WordPress AI and a provider connector first.', 'm7tawa-faq-manager-posts' )
			);
		}

		$last_error = null;

		for ( $attempt = 0; $attempt < 2; $attempt++ ) {
			$result = $this->run_text_generation_attempt( $prompt, $max_tokens );

			if ( ! is_wp_error( $result ) ) {
				return $result;
			}

			$last_error = $result;
			if ( 0 === $attempt && $this->is_retryable_provider_error( $result ) ) {
				continue;
			}

			break;
		}

		return $this->friendly_ai_error( $last_error );
	}

	/**
	 * Run one text-generation attempt with a fresh prompt builder.
	 *
	 * @param string $prompt     Prompt text.
	 * @param int    $max_tokens Maximum generated tokens.
	 * @return string|WP_Error
	 */
	private function run_text_generation_attempt( $prompt, $max_tokens ) {
		try {
			add_filter( 'wp_ai_client_default_request_timeout', array( __CLASS__, 'filter_request_timeout' ), 9999 );
			try {
				$builder = wp_ai_client_prompt( $prompt );
			} finally {
				remove_filter( 'wp_ai_client_default_request_timeout', array( __CLASS__, 'filter_request_timeout' ), 9999 );
			}

			if ( is_wp_error( $builder ) ) {
				return $builder;
			}

			// Model names are preferences only. WordPress AI Client may fall back
			// to any configured model that supports text generation.
			$builder = $builder->using_model_preference(
				'gemini-flash-lite-latest',
				'gemini-3.5-flash-lite',
				'gemini-2.5-flash-lite',
				'gemini-flash-latest',
				'gemini-3.8-flash',
				'gemini-3.5-flash'
			);
			$builder = $builder->using_max_tokens( max( 8, absint( $max_tokens ) ) );

			$supported = $builder->is_supported_for_text_generation();
			if ( is_wp_error( $supported ) ) {
				return $supported;
			}
			if ( ! $supported ) {
				return new WP_Error(
					'm7tawafaq_ai_text_generation_unavailable',
					__( 'No configured AI model currently supports text generation. Review the provider approval and Connector settings, then try again.', 'm7tawa-faq-manager-posts' )
				);
			}

			$result = $builder->generate_text();
			if ( is_wp_error( $result ) ) {
				return $result;
			}

			return is_string( $result ) ? $result : '';
		} catch ( Throwable $throwable ) {
			return new WP_Error(
				'm7tawafaq_ai_exception',
				sanitize_text_field( $throwable->getMessage() )
			);
		}
	}

	/**
	 * Raise the default AI timeout only while this plugin creates its builder.
	 *
	 * @param float $timeout Existing timeout.
	 * @return float
	 */
	public static function filter_request_timeout( $timeout ) {
		return max( (float) $timeout, self::REQUEST_TIMEOUT );
	}

	/** Return a bounded output token budget for the requested FAQ count. */
	private function faq_max_tokens( $count ) {
		$count = max( 1, min( M7tawaFAQ_Meta_Box::MAX_ITEMS, absint( $count ) ) );
		return min( 2200, 350 + ( $count * 180 ) );
	}

	/** Determine whether a provider failure should receive one fresh retry. */
	private function is_retryable_provider_error( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return false;
		}

		$haystack = strtolower( $error->get_error_code() . ' ' . $error->get_error_message() . ' ' . wp_json_encode( $error->get_error_data() ) );
		$needles  = array(
			'429',
			'502',
			'503',
			'504',
			'too many requests',
			'rate limit',
			'rate-limit',
			'high demand',
			'service unavailable',
			'bad gateway',
			'gateway timeout',
		);

		foreach ( $needles as $needle ) {
			if ( false !== strpos( $haystack, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/** Determine whether the provider request exceeded the configured timeout. */
	private function is_timeout_error( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return false;
		}

		$haystack = strtolower( $error->get_error_code() . ' ' . $error->get_error_message() . ' ' . wp_json_encode( $error->get_error_data() ) );
		return false !== strpos( $haystack, 'curl error 28' ) || false !== strpos( $haystack, 'timed out' ) || false !== strpos( $haystack, 'timeout' );
	}

	/** Convert provider/network errors into concise admin-facing messages. */
	private function friendly_ai_error( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return new WP_Error(
				'm7tawafaq_ai_request_failed',
				__( 'The AI request could not be completed. Check the Connector and try again.', 'm7tawa-faq-manager-posts' )
			);
		}

		$message = $error->get_error_message();
		$lower   = strtolower( $error->get_error_code() . ' ' . $message );

		if ( false !== strpos( $lower, 'no models found' ) || false !== strpos( $lower, 'text_generation' ) || false !== strpos( $lower, 'text generation unavailable' ) ) {
			return new WP_Error(
				'm7tawafaq_ai_text_generation_unavailable',
				__( 'No configured AI model currently supports text generation. Review the provider approval and Connector settings, then try again.', 'm7tawa-faq-manager-posts' )
			);
		}

		if ( $this->is_timeout_error( $error ) ) {
			return new WP_Error(
				'm7tawafaq_ai_timeout',
				__( 'The AI provider took too long to respond. Please try again.', 'm7tawa-faq-manager-posts' )
			);
		}

		if ( $this->is_retryable_provider_error( $error ) ) {
			return new WP_Error(
				'm7tawafaq_ai_temporarily_unavailable',
				__( 'The AI provider is temporarily busy or unavailable. Please try again shortly.', 'm7tawa-faq-manager-posts' )
			);
		}

		return new WP_Error(
			'm7tawafaq_ai_request_failed',
			__( 'The AI request could not be completed. Check the Connector and try again.', 'm7tawa-faq-manager-posts' )
		);
	}

	/** Read existing FAQ pairs sent from the current editor state. */
	private function sanitize_existing_items( $raw ) {
		if ( ! is_string( $raw ) || '' === $raw ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$items = array();
		foreach ( array_slice( $decoded, 0, M7tawaFAQ_Meta_Box::MAX_ITEMS ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$question = isset( $item['question'] ) ? sanitize_text_field( $item['question'] ) : '';
			$answer   = isset( $item['answer'] ) ? sanitize_textarea_field( $item['answer'] ) : '';
			if ( '' !== trim( $question ) ) {
				$items[] = array( 'question' => $question, 'answer' => $answer );
			}
		}
		return $items;
	}

	/** Build a provider-agnostic text prompt for FAQ suggestions. */
	private function build_prompt( $title, $content, $existing, $count, $settings, $create_mode = 'add' ) {
		$prompt  = "Generate useful FAQ question-and-answer pairs for a WordPress article.\n";
		$prompt .= "Use only information supported by the article. Do not invent facts, prices, dates, guarantees, or claims.\n";
		$prompt .= "Write in the same language as the article. Keep questions natural and answers concise but complete.\n";
		$prompt .= "Return only valid JSON with this exact shape: {\"faqs\":[{\"question\":\"...\",\"answer\":\"...\"}]}. Do not use markdown fences.\n";
		$prompt .= 'Generate exactly ' . absint( $count ) . " pairs. Before responding, verify that the faqs array contains exactly that many complete question-and-answer objects.\n";
		if ( 'replace' === $create_mode ) {
			$prompt .= "Create a complete replacement FAQ set for this article. Existing FAQs are context only; cover the most useful reader questions even if similar topics existed before.\n";
		} elseif ( ! empty( $settings['ai_avoid_duplicates'] ) && ! empty( $existing ) ) {
			$prompt .= "Do not repeat or paraphrase the existing FAQ questions. Generate complementary questions only.\n";
		}

		$prompt .= "\nARTICLE TITLE:\n" . $title . "\n\nARTICLE CONTENT:\n" . $content . "\n";
		if ( ! empty( $existing ) && ( ! empty( $settings['ai_use_existing'] ) || ! empty( $settings['ai_avoid_duplicates'] ) ) ) {
			$prompt .= "\nEXISTING FAQS:\n";
			foreach ( $existing as $index => $item ) {
				$prompt .= ( $index + 1 ) . '. Q: ' . $item['question'] . "\n";
				if ( ! empty( $settings['ai_use_existing'] ) && '' !== trim( $item['answer'] ) ) {
					$answer = $item['answer'];
					if ( function_exists( 'mb_substr' ) ) {
						$answer = mb_substr( $answer, 0, 700 );
					} else {
						$answer = substr( $answer, 0, 700 );
					}
					$prompt .= 'A: ' . $answer . "\n";
				}
			}
		}
		return $prompt;
	}

	/** Parse and validate an AI JSON response defensively. */
	private function parse_items( $text, $existing, $limit ) {
		$text = is_string( $text ) ? trim( $text ) : '';
		$text = preg_replace( '/^\s*```(?:json)?\s*/i', '', $text );
		$text = preg_replace( '/\s*```\s*$/', '', $text );

		$data = json_decode( $text, true );
		if ( ! is_array( $data ) && preg_match( '/\{.*\}/s', $text, $matches ) ) {
			$data = json_decode( $matches[0], true );
		}
		if ( ! is_array( $data ) || empty( $data['faqs'] ) || ! is_array( $data['faqs'] ) ) {
			return array();
		}

		$seen = array();
		foreach ( $existing as $item ) {
			$seen[ $this->normalize_question( $item['question'] ) ] = true;
		}

		$clean = array();
		foreach ( $data['faqs'] as $item ) {
			if ( count( $clean ) >= $limit || ! is_array( $item ) ) {
				break;
			}
			$question = isset( $item['question'] ) ? sanitize_text_field( $item['question'] ) : '';
			$answer   = isset( $item['answer'] ) ? sanitize_textarea_field( $item['answer'] ) : '';
			$question = trim( preg_replace( '/\s+/u', ' ', $question ) );
			$answer   = trim( preg_replace( '/\s+/u', ' ', $answer ) );
			if ( '' === $question || '' === $answer ) {
				continue;
			}
			$normalized = $this->normalize_question( $question );
			if ( '' === $normalized || isset( $seen[ $normalized ] ) ) {
				continue;
			}
			$seen[ $normalized ] = true;
			$clean[] = array( 'question' => $question, 'answer' => $answer );
		}
		return $clean;
	}

	/** Normalize a question for duplicate checks across Latin and Arabic text. */
	private function normalize_question( $question ) {
		$question = html_entity_decode( wp_strip_all_tags( $question ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		$question = remove_accents( trim( $question ) );
		$question = function_exists( 'mb_strtolower' ) ? mb_strtolower( $question ) : strtolower( $question );
		$question = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $question );
		return trim( preg_replace( '/\s+/u', ' ', $question ) );
	}
}
