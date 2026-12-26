<?php
/**
 * AI providers: Google Gemini, OpenAI (ChatGPT), Anthropic (Claude).
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Providers and their defaults.
 *
 * @return array
 */
function twaw_providers() {
	$providers = array(
		'gemini' => array(
			'label'      => 'Google Gemini',
			'model'      => 'gemini-flash-latest',
			'suggest'    => array( 'gemini-flash-latest', 'gemini-flash-lite-latest', 'gemini-pro-latest' ),
			'key_url'    => 'https://aistudio.google.com/apikey',
			'billing'    => 'https://aistudio.google.com/usage',
			'constant'   => 'TWAW_GEMINI_API_KEY',
			'models_url' => 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000',
		),
		'openai' => array(
			'label'      => 'OpenAI (ChatGPT)',
			'model'      => 'gpt-6.1-terra',
			'suggest'    => array( 'gpt-6.1-terra', 'gpt-6.2-sol', 'gpt-6-luna' ),
			'key_url'    => 'https://platform.openai.com/api-keys',
			'billing'    => 'https://platform.openai.com/settings/organization/billing/overview',
			'constant'   => 'TWAW_OPENAI_API_KEY',
			'models_url' => 'https://api.openai.com/v1/models',
		),
		'claude' => array(
			'label'      => 'Anthropic (Claude)',
			'model'      => 'claude-opus-5-5',
			'suggest'    => array( 'claude-opus-5-5', 'claude-sonnet-5-5', 'claude-haiku-5-5' ),
			'key_url'    => 'https://platform.claude.com/settings/keys',
			'billing'    => 'https://platform.claude.com/settings/billing',
			'constant'   => 'TWAW_CLAUDE_API_KEY',
			'models_url' => 'https://api.anthropic.com/v1/models?limit=1000',
		),
	);
	// WordPress 7.0+ AI Client: uses the AI services set up in Settings > Connectors.
	if ( twaw_wp_ai_available() ) {
		$providers = array(
			'wpai' => array(
				'label'      => __( 'WordPress AI (Settings > Connectors)', 'takasworks-ai-article-writer' ),
				'model'      => '',
				'suggest'    => array(),
				'key_url'    => admin_url( 'options-general.php' ),
				'constant'   => '',
				'models_url' => '',
				'no_key'     => true,
			),
		) + $providers;
	}
	return apply_filters( 'twaw_providers', $providers );
}

/**
 * Is the WordPress AI Client (WordPress 7.0+) available?
 *
 * @return bool
 */
function twaw_wp_ai_available() {
	return function_exists( 'wp_ai_client_prompt' );
}

/**
 * Write with the WordPress AI Client.
 *
 * @param string $prompt Prompt.
 * @param array  $schema JSON Schema.
 * @return array|WP_Error
 */
function twaw_wp_ai_request( $prompt, $schema ) {
	$builder = wp_ai_client_prompt( $prompt );
	if ( method_exists( $builder, 'is_supported_for_text_generation' ) && ! $builder->is_supported_for_text_generation() ) {
		return new WP_Error( 'twaw_wp_ai_none', __( 'No AI service that can write text is connected. Set one up in Settings > Connectors, or choose another AI on the Settings screen.', 'takasworks-ai-article-writer' ) );
	}
	$models = array_filter( array_map( 'trim', explode( ',', twaw_model( 'wpai' ) ) ) );
	if ( $models ) {
		$builder = $builder->using_model_preference( ...$models );
	}
	$text = $builder->as_json_response( $schema )->using_max_tokens( 16000 )->generate_text();
	if ( is_wp_error( $text ) ) {
		return new WP_Error(
			'twaw_wp_ai_error',
			sprintf(
				/* translators: %s: error message from the WordPress AI Client. */
				__( 'WordPress AI could not write the article: %s Check the AI services in Settings > Connectors, or choose another AI on the Settings screen.', 'takasworks-ai-article-writer' ),
				$text->get_error_message()
			)
		);
	}
	$text  = (string) $text;
	$start = strpos( $text, '{' );
	$end   = strrpos( $text, '}' );
	if ( false !== $start && false !== $end && $end > $start ) {
		$json = json_decode( substr( $text, $start, $end - $start + 1 ), true );
		if ( is_array( $json ) ) {
			return $json;
		}
	}
	return new WP_Error( 'twaw_bad_json', __( 'The AI answered, but the article could not be read. Please try again.', 'takasworks-ai-article-writer' ) );
}

/**
 * Current provider id.
 *
 * @return string
 */
function twaw_provider() {
	$provider = (string) twaw_setting( 'provider' );
	$all      = twaw_providers();
	return isset( $all[ $provider ] ) ? $provider : 'gemini';
}

/**
 * API key of a provider. A wp-config.php constant wins over the saved value.
 *
 * @param string $provider Provider id. Empty for the current one.
 * @return string
 */
function twaw_api_key( $provider = '' ) {
	$provider = $provider ? $provider : twaw_provider();
	$all      = twaw_providers();
	if ( ! empty( $all[ $provider ]['constant'] ) && defined( $all[ $provider ]['constant'] ) ) {
		$value = constant( $all[ $provider ]['constant'] );
		if ( is_string( $value ) && '' !== $value ) {
			return $value;
		}
	}
	$keys = (array) twaw_setting( 'api_keys' );
	return isset( $keys[ $provider ] ) ? (string) $keys[ $provider ] : '';
}

/**
 * Model of a provider.
 *
 * @param string $provider Provider id. Empty for the current one.
 * @return string
 */
function twaw_model( $provider = '' ) {
	$provider = $provider ? $provider : twaw_provider();
	$models   = (array) twaw_setting( 'models' );
	if ( ! empty( $models[ $provider ] ) ) {
		return twaw_current_model_name( (string) $models[ $provider ] );
	}
	$all = twaw_providers();
	return isset( $all[ $provider ]['model'] ) ? $all[ $provider ]['model'] : '';
}

/**
 * Models the services have shut down, and what to use instead.
 *
 * @return array old => new.
 */
function twaw_retired_models() {
	return apply_filters(
		'twaw_retired_models',
		array(
			// OpenAI shut these down on 2026-12-11.
			'gpt-5'      => 'gpt-6.2-sol',
			'gpt-5-pro'  => 'gpt-6.2-sol',
			'gpt-5-mini' => 'gpt-6.1-terra',
			'gpt-5-nano' => 'gpt-6-luna',
			'o3'         => 'gpt-6.2-sol',
			'o3-pro'     => 'gpt-6.2-sol',
		)
	);
}

/**
 * Swap a retired model name (or its dated snapshot, such as gpt-5-mini-2025-08-07) for its successor.
 *
 * @param string $model Model name.
 * @return string
 */
function twaw_current_model_name( $model ) {
	$retired = twaw_retired_models();
	$base    = preg_replace( '/-\d{4}-\d{2}-\d{2}$/', '', $model );
	return isset( $retired[ $base ] ) ? $retired[ $base ] : $model;
}

/**
 * Send a prompt and get JSON matching the schema back.
 *
 * @param string $prompt Prompt.
 * @param array  $schema JSON Schema (type object, lowercase types).
 * @return array|WP_Error
 */
function twaw_ai_request( $prompt, $schema ) {
	$provider = twaw_provider();
	if ( 'wpai' === $provider ) {
		return twaw_wp_ai_request( $prompt, $schema );
	}
	$key = twaw_api_key( $provider );
	if ( '' === $key ) {
		return new WP_Error( 'twaw_no_key', __( 'The API key for the selected AI is not set. Add it on the Settings screen.', 'takasworks-ai-article-writer' ) );
	}
	$model  = twaw_model( $provider );
	$result = twaw_ai_request_model( $provider, $model, $key, $prompt, $schema );
	twaw_used_model( $provider, $model, false );

	if ( ! is_wp_error( $result ) || ! in_array( $result->get_error_code(), array( 'twaw_busy', 'twaw_model_gone' ), true ) ) {
		return $result;
	}

	// Busy even after retries, or the model was shut down: try the backup model, then the default model.
	$tried = array( $model );
	$next  = array( twaw_backup_model( $provider ) );
	if ( 'twaw_model_gone' === $result->get_error_code() ) {
		$next[] = twaw_providers()[ $provider ]['model'];
	}
	foreach ( $next as $other ) {
		if ( '' === $other || in_array( $other, $tried, true ) ) {
			continue;
		}
		$tried[] = $other;
		$second  = twaw_ai_request_model( $provider, $other, $key, $prompt, $schema );
		if ( ! is_wp_error( $second ) ) {
			twaw_used_model( $provider, $other, true );
			if ( 'twaw_model_gone' === $result->get_error_code() ) {
				twaw_replace_gone_model( $provider, $model, $other );
			}
			return $second;
		}
	}
	return $result;
}

/**
 * The saved model no longer exists but another one worked: save the working one, and tell the admin once.
 *
 * @param string $provider Provider id.
 * @param string $gone     Model that was shut down.
 * @param string $working  Model that worked.
 */
function twaw_replace_gone_model( $provider, $gone, $working ) {
	$settings = get_option( 'twaw_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	if ( ! empty( $settings['models'][ $provider ] ) ) {
		$settings['models'][ $provider ] = $working;
		update_option( 'twaw_settings', $settings );
	}
	update_option(
		'twaw_model_switched',
		array(
			'provider' => $provider,
			'from'     => $gone,
			'to'       => $working,
		),
		false
	);
}

/**
 * Notice after a model was switched automatically.
 */
function twaw_model_switched_notice() {
	$info = get_option( 'twaw_model_switched' );
	if ( ! is_array( $info ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	delete_option( 'twaw_model_switched' );
	$providers = twaw_providers();
	$label     = isset( $providers[ $info['provider'] ] ) ? $providers[ $info['provider'] ]['label'] : $info['provider'];
	echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html(
		sprintf(
			/* translators: 1: AI service name, 2: old model, 3: new model. */
			__( '%1$s no longer offers the model %2$s, so AI Writer switched to %3$s. You can change it on the Settings screen.', 'takasworks-ai-article-writer' ),
			$label,
			$info['from'],
			$info['to']
		)
	) . '</p></div>';
}
add_action( 'admin_notices', 'twaw_model_switched_notice' );

/**
 * Remember (or read) which model wrote the last article.
 *
 * @param string|null $provider Provider id, or null to read.
 * @param string      $model    Model.
 * @param bool        $backup   Whether a backup model was used.
 * @return array provider, model, backup.
 */
function twaw_used_model( $provider = null, $model = '', $backup = false ) {
	static $used = array();
	if ( null !== $provider ) {
		$used = array(
			'provider' => $provider,
			'model'    => $model,
			'backup'   => $backup,
		);
	}
	return $used;
}

/**
 * Backup model used when the main model is busy.
 *
 * @param string $provider Provider id.
 * @return string Empty when none.
 */
function twaw_backup_model( $provider ) {
	$backups = (array) twaw_setting( 'backup_models' );
	if ( isset( $backups[ $provider ] ) ) {
		return '' === $backups[ $provider ] ? '' : twaw_current_model_name( (string) $backups[ $provider ] );
	}
	$defaults = array(
		'gemini' => 'gemini-pro-latest',
		'openai' => 'gpt-6-luna',
		'claude' => 'claude-sonnet-5-5',
	);
	return isset( $defaults[ $provider ] ) ? $defaults[ $provider ] : '';
}

/**
 * Whether an error response means the account has no credits or quota left. Waiting or another model will not help.
 *
 * @param int   $status HTTP status.
 * @param mixed $data   Decoded response body.
 * @return bool
 */
function twaw_is_no_credit( $status, $data ) {
	if ( ! is_array( $data ) || ! in_array( (int) $status, array( 400, 402, 403, 429 ), true ) ) {
		return false;
	}
	$message = isset( $data['error']['message'] ) ? strtolower( (string) $data['error']['message'] ) : '';
	$code    = isset( $data['error']['code'] ) ? strtolower( (string) $data['error']['code'] ) : '';
	$type    = isset( $data['error']['type'] ) ? strtolower( (string) $data['error']['type'] ) : '';
	if ( 402 === (int) $status || in_array( 'insufficient_quota', array( $code, $type ), true ) || 'billing_hard_limit_reached' === $code ) {
		return true;
	}
	foreach ( array( 'no credits', 'credit balance is too low', 'credits are depleted', 'insufficient credit', 'insufficient balance', 'billing hard limit' ) as $needle ) {
		if ( false !== strpos( $message, $needle ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Whether an error response means the model does not exist (any more).
 *
 * @param int   $status HTTP status.
 * @param mixed $data   Decoded response body.
 * @return bool
 */
function twaw_is_model_gone( $status, $data ) {
	$message = is_array( $data ) && isset( $data['error']['message'] ) ? strtolower( (string) $data['error']['message'] ) : '';
	$code    = is_array( $data ) && isset( $data['error']['code'] ) ? strtolower( (string) $data['error']['code'] ) : '';
	if ( 404 === (int) $status ) {
		return true;
	}
	if ( 'model_not_found' === $code || false !== strpos( $message, 'deprecated' ) || false !== strpos( $message, 'has been shut down' ) ) {
		return true;
	}
	return in_array( (int) $status, array( 400, 403 ), true ) && false !== strpos( $message, 'model' ) && ( false !== strpos( $message, 'not found' ) || false !== strpos( $message, 'does not exist' ) || false !== strpos( $message, 'not supported' ) );
}

/**
 * HTTP status codes that mean "busy, try again".
 *
 * @param int $status HTTP status.
 * @return bool
 */
function twaw_is_busy_status( $status ) {
	return in_array( (int) $status, array( 429, 500, 502, 503, 504, 529 ), true );
}

/**
 * One model: send the prompt, retrying a few times when the service is busy.
 *
 * @param string $provider Provider id.
 * @param string $model    Model.
 * @param string $key      API key.
 * @param string $prompt   Prompt.
 * @param array  $schema   JSON Schema.
 * @return array|WP_Error
 */
function twaw_ai_request_model( $provider, $model, $key, $prompt, $schema ) {
	$timeout = (int) apply_filters( 'twaw_request_timeout', 240 );

	switch ( $provider ) {
		case 'openai':
			$url     = 'https://api.openai.com/v1/chat/completions';
			$headers = array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $key,
			);
			$body    = array(
				'model'           => $model,
				'messages'        => array(
					array(
						'role'    => 'user',
						'content' => $prompt,
					),
				),
				'response_format' => array(
					'type'        => 'json_schema',
					'json_schema' => array(
						'name'   => 'article',
						'strict' => true,
						'schema' => $schema,
					),
				),
			);
			break;

		case 'claude':
			$url     = 'https://api.anthropic.com/v1/messages';
			$headers = array(
				'Content-Type'      => 'application/json',
				'x-api-key'         => $key,
				'anthropic-version' => '2026-10-21',
				'anthropic-beta'    => 'server-side-fallback-2026-07-01',
			);
			$body    = array(
				'model'         => $model,
				'max_tokens'    => 16000,
				'messages'      => array(
					array(
						'role'    => 'user',
						'content' => $prompt,
					),
				),
				'output_config' => array(
					'format' => array(
						'type'   => 'json_schema',
						'schema' => $schema,
					),
				),
			);
			// If a safety check declines, let the API retry on a suitable model (models that support it).
			if ( preg_match( '/^claude-(opus-5|sonnet-5-5|fable-5)/', $model ) ) {
				$body['fallbacks'] = 'default';
			} else {
				unset( $headers['anthropic-beta'] );
			}
			break;

		default:
			$url     = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';
			$headers = array(
				'Content-Type'   => 'application/json',
				'x-goog-api-key' => $key,
			);
			$body    = array(
				'contents'         => array(
					array(
						'role'  => 'user',
						'parts' => array( array( 'text' => $prompt ) ),
					),
				),
				'generationConfig' => array(
					'responseMimeType' => 'application/json',
					'responseSchema'   => twaw_gemini_schema( $schema ),
				),
			);
	}

	$body    = apply_filters( 'twaw_ai_request_body', $body, $provider, $prompt );
	$label   = twaw_providers()[ $provider ]['label'];
	$waits   = (array) apply_filters( 'twaw_retry_waits', array( 3, 8 ) );
	$attempt = 0;
	do {
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => $timeout,
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
			)
		);
		$status   = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( ! twaw_is_busy_status( $status ) || ! isset( $waits[ $attempt ] ) ) {
			break;
		}
		if ( twaw_is_no_credit( $status, json_decode( wp_remote_retrieve_body( $response ), true ) ) ) {
			break;
		}
		sleep( (int) $waits[ $attempt ] );
		++$attempt;
	} while ( true );

	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( twaw_is_no_credit( $status, $data ) ) {
		$detail  = ! empty( $data['error']['message'] ) ? ' (' . sanitize_text_field( $data['error']['message'] ) . ')' : '';
		$billing = isset( twaw_providers()[ $provider ]['billing'] ) ? twaw_providers()[ $provider ]['billing'] : '';
		return new WP_Error(
			'twaw_no_credit',
			sprintf(
				/* translators: 1: AI service name, 2: billing page URL, 3: message from the service. */
				__( 'Your %1$s account has no credits left, so the article was not written. Add credits (prepaid balance) on the billing page and try again: %2$s%3$s', 'takasworks-ai-article-writer' ),
				$label,
				$billing,
				$detail
			)
		);
	}

	if ( twaw_is_busy_status( $status ) ) {
		$detail = ( is_array( $data ) && ! empty( $data['error']['message'] ) ) ? ' (' . sanitize_text_field( $data['error']['message'] ) . ')' : '';
		return new WP_Error(
			'twaw_busy',
			sprintf(
				/* translators: 1: AI service name, 2: model, 3: HTTP status, 4: message from the service. */
				__( '%1$s is busy right now (model %2$s, HTTP %3$d). This is temporary on the service side. We tried again a few times. Please wait a few minutes and try again, or choose another model on the Settings screen.%4$s', 'takasworks-ai-article-writer' ),
				$label,
				$model,
				$status,
				$detail
			)
		);
	}

	if ( ! is_array( $data ) ) {
		/* translators: 1: AI service name, 2: HTTP status code. */
		return new WP_Error( 'twaw_bad_response', sprintf( __( '%1$s returned an unreadable response (HTTP %2$d).', 'takasworks-ai-article-writer' ), $label, $status ) );
	}
	if ( twaw_is_model_gone( $status, $data ) ) {
		$detail = ! empty( $data['error']['message'] ) ? ' (' . sanitize_text_field( $data['error']['message'] ) . ')' : '';
		return new WP_Error(
			'twaw_model_gone',
			sprintf(
				/* translators: 1: AI service name, 2: model, 3: HTTP status, 4: message from the service. */
				__( '%1$s cannot use the model %2$s (HTTP %3$d). It may have been shut down or renamed. Choose another model on the Settings screen.%4$s', 'takasworks-ai-article-writer' ),
				$label,
				$model,
				$status,
				$detail
			)
		);
	}
	if ( ! empty( $data['error']['message'] ) ) {
		/* translators: 1: AI service name, 2: HTTP status code, 3: error message. */
		return new WP_Error( 'twaw_api_error', sprintf( __( '%1$s error (HTTP %2$d): %3$s', 'takasworks-ai-article-writer' ), $label, $status, sanitize_text_field( $data['error']['message'] ) ) );
	}

	$text   = '';
	$reason = '';
	if ( 'openai' === $provider ) {
		$message = isset( $data['choices'][0]['message'] ) ? $data['choices'][0]['message'] : array();
		if ( ! empty( $message['refusal'] ) ) {
			$reason = 'refusal';
		} elseif ( isset( $message['content'] ) && is_string( $message['content'] ) ) {
			$text = $message['content'];
		}
		if ( '' === $text && '' === $reason && ! empty( $data['choices'][0]['finish_reason'] ) ) {
			$reason = $data['choices'][0]['finish_reason'];
		}
	} elseif ( 'claude' === $provider ) {
		$stop = isset( $data['stop_reason'] ) ? $data['stop_reason'] : '';
		if ( 'refusal' === $stop || 'max_tokens' === $stop ) {
			$reason = $stop;
		} elseif ( ! empty( $data['content'] ) && is_array( $data['content'] ) ) {
			foreach ( $data['content'] as $block ) {
				if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] && is_string( $block['text'] ) ) {
					$text .= $block['text'];
				}
			}
		}
	} else {
		if ( ! empty( $data['candidates'][0]['content']['parts'] ) && is_array( $data['candidates'][0]['content']['parts'] ) ) {
			foreach ( $data['candidates'][0]['content']['parts'] as $part ) {
				if ( is_array( $part ) && isset( $part['text'] ) && is_string( $part['text'] ) && empty( $part['thought'] ) ) {
					$text .= $part['text'];
				}
			}
		}
		if ( '' === trim( $text ) ) {
			if ( ! empty( $data['promptFeedback']['blockReason'] ) ) {
				$reason = $data['promptFeedback']['blockReason'];
			} elseif ( ! empty( $data['candidates'][0]['finishReason'] ) ) {
				$reason = $data['candidates'][0]['finishReason'];
			}
		}
	}

	if ( '' === trim( $text ) ) {
		/* translators: 1: AI service name, 2: reason code such as SAFETY. */
		return new WP_Error( 'twaw_empty', sprintf( __( '%1$s returned no article (%2$s). Please try again or change the topic.', 'takasworks-ai-article-writer' ), $label, sanitize_text_field( $reason ? $reason : 'unknown' ) ) );
	}

	$start = strpos( $text, '{' );
	$end   = strrpos( $text, '}' );
	if ( false !== $start && false !== $end && $end > $start ) {
		$json = json_decode( substr( $text, $start, $end - $start + 1 ), true );
		if ( is_array( $json ) ) {
			return $json;
		}
	}
	/* translators: %s: AI service name. */
	return new WP_Error( 'twaw_bad_json', sprintf( __( '%s answered, but the article could not be read. Please try again.', 'takasworks-ai-article-writer' ), $label ) );
}

/**
 * Convert a JSON Schema to Gemini's responseSchema form (uppercase types, no additionalProperties).
 *
 * @param array $schema Schema.
 * @return array
 */
function twaw_gemini_schema( $schema ) {
	$out = array();
	foreach ( $schema as $key => $value ) {
		if ( 'additionalProperties' === $key ) {
			continue;
		}
		if ( 'type' === $key && is_string( $value ) ) {
			$out[ $key ] = strtoupper( $value );
		} elseif ( 'properties' === $key && is_array( $value ) ) {
			$out[ $key ] = array();
			foreach ( $value as $name => $sub ) {
				$out[ $key ][ $name ] = twaw_gemini_schema( $sub );
			}
		} elseif ( 'items' === $key && is_array( $value ) ) {
			$out[ $key ] = twaw_gemini_schema( $value );
		} else {
			$out[ $key ] = $value;
		}
	}
	return $out;
}

/**
 * Models the current key can use, for suggestions on the Settings screen. Cached for 12 hours.
 *
 * @param string $provider Provider id.
 * @return string[]
 */
function twaw_available_models( $provider ) {
	$cache_key = 'twaw_models_' . $provider;
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$key = twaw_api_key( $provider );
	$all = twaw_providers();
	if ( '' === $key || empty( $all[ $provider ]['models_url'] ) ) {
		return array();
	}
	$headers = array();
	if ( 'gemini' === $provider ) {
		$headers['x-goog-api-key'] = $key;
	} elseif ( 'openai' === $provider ) {
		$headers['Authorization'] = 'Bearer ' . $key;
	} elseif ( 'claude' === $provider ) {
		$headers['x-api-key']         = $key;
		$headers['anthropic-version'] = '2026-10-21';
	}
	$response = wp_remote_get(
		$all[ $provider ]['models_url'],
		array(
			'timeout' => 15,
			'headers' => $headers,
		)
	);
	$models   = array();
	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$list = array();
		if ( 'gemini' === $provider && ! empty( $data['models'] ) ) {
			foreach ( (array) $data['models'] as $m ) {
				if ( ! empty( $m['name'] ) && in_array( 'generateContent', (array) ( isset( $m['supportedGenerationMethods'] ) ? $m['supportedGenerationMethods'] : array() ), true ) ) {
					$list[] = preg_replace( '/^models\//', '', $m['name'] );
				}
			}
			$list = preg_grep( '/^gemini/', $list );
		} elseif ( ! empty( $data['data'] ) ) {
			foreach ( (array) $data['data'] as $m ) {
				if ( ! empty( $m['id'] ) ) {
					$list[] = $m['id'];
				}
			}
			if ( 'openai' === $provider ) {
				$list = preg_grep( '/^(gpt|o\d)/', $list );
			}
		}
		$list   = preg_grep( '/(embedding|tts|image|banana|audio|realtime|transcribe|search|live|moderation)/', $list, PREG_GREP_INVERT );
		$models = array_values( array_map( 'sanitize_text_field', $list ) );
		sort( $models );
	}
	set_transient( $cache_key, $models, 12 * HOUR_IN_SECONDS );
	return $models;
}
