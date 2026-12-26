<?php
/**
 * Admin screens: Write with AI, Settings.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu.
 */
function twaw_admin_menu() {
	add_menu_page(
		__( 'AI Article Writer', 'takasworks-ai-article-writer' ),
		__( 'AI Writer', 'takasworks-ai-article-writer' ),
		twaw_generate_capability(),
		'twaw-write',
		'twaw_render_write_page',
		'dashicons-edit-large',
		32
	);
	add_submenu_page( 'twaw-write', __( 'Write an article', 'takasworks-ai-article-writer' ), __( 'Write an article', 'takasworks-ai-article-writer' ), twaw_generate_capability(), 'twaw-write', 'twaw_render_write_page' );
	add_submenu_page( 'twaw-write', __( 'AI Writer Settings', 'takasworks-ai-article-writer' ), __( 'Settings', 'takasworks-ai-article-writer' ), 'manage_options', 'twaw-settings', 'twaw_render_settings_page' );
}
add_action( 'admin_menu', 'twaw_admin_menu' );

/**
 * Script for the Write screen.
 *
 * @param string $hook Screen hook.
 */
function twaw_admin_assets( $hook ) {
	if ( 'toplevel_page_twaw-write' !== $hook ) {
		return;
	}
	wp_enqueue_script( 'twaw-admin', TWAW_URL . 'assets/admin.js', array(), TWAW_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'twaw_admin_assets' );

/**
 * Handle the Write form (admin-post.php).
 */
function twaw_handle_generate() {
	if ( ! current_user_can( twaw_generate_capability() ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'takasworks-ai-article-writer' ), 403 );
	}
	check_admin_referer( 'twaw_generate' );

	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Gemini can take a few minutes.
	}

	$status  = isset( $_POST['post_status'] ) ? sanitize_key( wp_unslash( $_POST['post_status'] ) ) : 'draft';
	$request = array(
		'topic'       => isset( $_POST['topic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['topic'] ) ) : '',
		'category'    => isset( $_POST['category'] ) ? absint( $_POST['category'] ) : 0,
		'cat_auto'    => isset( $_POST['category'] ) && 'auto' === $_POST['category'],
		'post_status' => in_array( $status, array( 'draft', 'pending', 'publish' ), true ) ? $status : 'draft',
		'add_toc'     => ! empty( $_POST['add_toc'] ),
		'add_image'   => ! empty( $_POST['add_image'] ),
		// Other fields of the form, for add-ons (text only).
		'form'        => map_deep( wp_unslash( $_POST ), 'sanitize_textarea_field' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized with map_deep().
	);

	$result = twaw_generate_post( $request );
	$notice = is_wp_error( $result )
		? array(
			'type'  => 'error',
			'text'  => $result->get_error_message(),
			'topic' => $request['topic'],
		)
		: array(
			'type'    => 'success',
			'post_id' => (int) $result,
		);
	set_transient( 'twaw_notice_' . get_current_user_id(), $notice, 10 * MINUTE_IN_SECONDS );

	wp_safe_redirect( admin_url( 'admin.php?page=twaw-write' ) );
	exit;
}
add_action( 'admin_post_twaw_generate', 'twaw_handle_generate' );

/**
 * Write screen.
 */
function twaw_render_write_page() {
	if ( ! current_user_can( twaw_generate_capability() ) ) {
		return;
	}
	$notice = get_transient( 'twaw_notice_' . get_current_user_id() );
	delete_transient( 'twaw_notice_' . get_current_user_id() );
	$topic = '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Write an article with AI', 'takasworks-ai-article-writer' ); ?></h1>
		<?php
		if ( is_array( $notice ) ) {
			if ( 'success' === $notice['type'] ) {
				$post_id = (int) $notice['post_id'];
				echo '<div class="notice notice-success"><p>';
				printf(
					/* translators: %s: post title. */
					esc_html__( 'The article "%s" is ready.', 'takasworks-ai-article-writer' ),
					esc_html( get_the_title( $post_id ) )
				);
				echo ' <a href="' . esc_url( (string) get_edit_post_link( $post_id ) ) . '">' . esc_html__( 'Edit', 'takasworks-ai-article-writer' ) . '</a> | <a href="' . esc_url( (string) get_preview_post_link( $post_id ) ) . '" target="_blank">' . esc_html__( 'Preview', 'takasworks-ai-article-writer' ) . '</a>';
				$used = get_post_meta( $post_id, '_twaw_model', true );
				if ( is_array( $used ) && ! empty( $used['model'] ) ) {
					$providers = twaw_providers();
					$label     = isset( $providers[ $used['provider'] ] ) ? $providers[ $used['provider'] ]['label'] : $used['provider'];
					/* translators: 1: AI service name, 2: model. */
					echo '<br>' . esc_html( sprintf( __( 'Written by %1$s (%2$s).', 'takasworks-ai-article-writer' ), $label, $used['model'] ) );
					if ( ! empty( $used['backup'] ) ) {
						echo ' ' . esc_html__( 'The main model was busy or unavailable, so the backup model wrote it. Backup models can be lower quality; you can change the backup model on the Settings screen.', 'takasworks-ai-article-writer' );
					}
				}
				$note = twaw_category_note( $post_id );
				if ( '' !== $note ) {
					echo '<br>' . esc_html( $note );
				}
				if ( ! has_post_thumbnail( $post_id ) && twaw_setting( 'add_image' ) && ( twaw_setting( 'unsplash_key' ) || twaw_setting( 'pexels_key' ) ) ) {
					echo '<br>' . esc_html__( 'No matching photo was found, so there is no featured image.', 'takasworks-ai-article-writer' );
				}
				echo '</p></div>';
			} else {
				$topic = isset( $notice['topic'] ) ? $notice['topic'] : '';
				echo '<div class="notice notice-error"><p>' . esc_html( $notice['text'] ) . '</p></div>';
			}
		}

		if ( '' === twaw_api_key() && 'wpai' !== twaw_provider() ) {
			echo '<div class="notice notice-warning"><p>';
			if ( current_user_can( 'manage_options' ) ) {
				printf(
					/* translators: %s: link to the Settings screen. */
					esc_html__( 'First choose an AI and add its API key on the %s screen.', 'takasworks-ai-article-writer' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=twaw-settings' ) ) . '">' . esc_html__( 'Settings', 'takasworks-ai-article-writer' ) . '</a>'
				);
			} else {
				esc_html_e( 'Ask an administrator to add an AI API key.', 'takasworks-ai-article-writer' );
			}
			echo '</p></div>';
		}
		twaw_render_category_suggestions();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="twaw-form">
			<input type="hidden" name="action" value="twaw_generate">
			<?php wp_nonce_field( 'twaw_generate' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="twaw-topic"><?php esc_html_e( 'Topic and angle', 'takasworks-ai-article-writer' ); ?></label></th>
					<td>
						<textarea name="topic" id="twaw-topic" rows="5" class="large-text"><?php echo esc_textarea( $topic ); ?></textarea>
						<p class="description"><?php esc_html_e( 'What the article is about, who it is for, and any points you want included.', 'takasworks-ai-article-writer' ); ?></p>
					</td>
				</tr>
				<?php do_action( 'twaw_write_form_rows' ); ?>
				<tr>
					<th scope="row"><label for="cat"><?php esc_html_e( 'Category', 'takasworks-ai-article-writer' ); ?></label></th>
					<td>
						<?php twaw_category_dropdown(); ?>
						<p class="description"><?php esc_html_e( '"Let the AI choose" picks one of your existing categories. When none fits, a new category is only suggested, never created by itself.', 'takasworks-ai-article-writer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Save as', 'takasworks-ai-article-writer' ); ?></th>
					<td>
						<select name="post_status">
							<option value="draft"><?php esc_html_e( 'Draft', 'takasworks-ai-article-writer' ); ?></option>
							<option value="pending"><?php esc_html_e( 'Pending review', 'takasworks-ai-article-writer' ); ?></option>
							<?php if ( current_user_can( 'publish_posts' ) ) : ?>
								<option value="publish"><?php esc_html_e( 'Publish now', 'takasworks-ai-article-writer' ); ?></option>
							<?php endif; ?>
						</select>
						<p class="description"><?php esc_html_e( 'AI can make mistakes. We recommend saving as a draft and checking facts before publishing. You are responsible for what you publish.', 'takasworks-ai-article-writer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Options', 'takasworks-ai-article-writer' ); ?></th>
					<td>
						<label><input type="checkbox" name="add_toc" value="1" <?php checked( twaw_setting( 'add_toc' ) ); ?>> <?php esc_html_e( 'Add a table of contents', 'takasworks-ai-article-writer' ); ?></label><br>
						<label><input type="checkbox" name="add_image" value="1" <?php checked( twaw_setting( 'add_image' ) ); ?>> <?php esc_html_e( 'Add a featured image (Unsplash / Pexels)', 'takasworks-ai-article-writer' ); ?></label>
					</td>
				</tr>
			</table>
			<p class="submit">
				<button type="submit" class="button button-primary" id="twaw-submit"><?php esc_html_e( 'Write the article', 'takasworks-ai-article-writer' ); ?></button>
				<span class="spinner" id="twaw-spinner" style="float:none"></span>
				<span id="twaw-wait" class="description" hidden><?php esc_html_e( 'Writing… this usually takes 30 seconds to 2 minutes. Please keep this page open.', 'takasworks-ai-article-writer' ); ?></span>
			</p>
		</form>
		<?php do_action( 'twaw_write_page_after' ); ?>
	</div>
	<?php
}

/**
 * Settings screen.
 */
function twaw_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s          = twaw_settings();
	$providers  = twaw_providers();
	$key_fields = array(
		'unsplash_key' => array(
			__( 'Unsplash Access Key', 'takasworks-ai-article-writer' ),
			/* translators: %s: Unsplash developers URL. */
			sprintf( __( 'Optional. For featured images. %s', 'takasworks-ai-article-writer' ), '<a href="https://unsplash.com/developers" target="_blank" rel="noopener">unsplash.com/developers</a>' ),
		),
		'pexels_key'   => array(
			__( 'Pexels API key', 'takasworks-ai-article-writer' ),
			/* translators: %s: Pexels API URL. */
			sprintf( __( 'Optional. Used when Unsplash has no photo. %s', 'takasworks-ai-article-writer' ), '<a href="https://www.pexels.com/api/" target="_blank" rel="noopener">pexels.com/api</a>' ),
		),
	);
	$allowed    = array(
		'a' => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AI Writer Settings', 'takasworks-ai-article-writer' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'twaw_settings_group' ); ?>
			<h2><?php esc_html_e( 'AI', 'takasworks-ai-article-writer' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'AI to use', 'takasworks-ai-article-writer' ); ?></th>
					<td>
						<?php foreach ( $providers as $id => $p ) : ?>
							<label style="margin-right:1.5em"><input type="radio" name="twaw_settings[provider]" value="<?php echo esc_attr( $id ); ?>" <?php checked( twaw_provider(), $id ); ?>> <?php echo esc_html( $p['label'] ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'You only need a key for the AI you use. Each service charges you directly for what you use.', 'takasworks-ai-article-writer' ); ?></p>
					</td>
				</tr>
				<?php
				foreach ( $providers as $id => $p ) :
					if ( ! empty( $p['no_key'] ) ) {
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $p['label'] ); ?></th>
							<td>
								<p><?php esc_html_e( 'Uses the AI services connected in Settings > Connectors (WordPress 7.0 or later). No API key is needed here.', 'takasworks-ai-article-writer' ); ?></p>
								<p>
									<label for="twaw-model-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Preferred models (optional, comma separated)', 'takasworks-ai-article-writer' ); ?></label><br>
									<input type="text" id="twaw-model-<?php echo esc_attr( $id ); ?>" name="twaw_settings[models][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( twaw_model( $id ) ); ?>" class="regular-text">
								</p>
							</td>
						</tr>
						<?php
						continue;
					}
					$saved   = isset( $s['api_keys'][ $id ] ) && '' !== $s['api_keys'][ $id ];
					$by_cfg  = defined( $p['constant'] ) && constant( $p['constant'] );
					$suggest = array_unique( array_merge( $p['suggest'], twaw_available_models( $id ) ) );
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $p['label'] ); ?></th>
						<td>
							<p>
								<label for="twaw-key-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'API key', 'takasworks-ai-article-writer' ); ?></label><br>
								<?php if ( $by_cfg ) : ?>
									<?php
									/* translators: %s: constant name. */
									printf( esc_html__( 'Set in wp-config.php (%s).', 'takasworks-ai-article-writer' ), esc_html( $p['constant'] ) );
									?>
								<?php else : ?>
									<input type="password" id="twaw-key-<?php echo esc_attr( $id ); ?>" name="twaw_settings[api_keys][<?php echo esc_attr( $id ); ?>]" value="" class="regular-text" autocomplete="new-password" placeholder="<?php echo $saved ? esc_attr__( 'Saved (leave empty to keep)', 'takasworks-ai-article-writer' ) : ''; ?>">
									<?php if ( $saved ) : ?>
										<label><input type="checkbox" name="twaw_settings[clear_keys][<?php echo esc_attr( $id ); ?>]" value="1"> <?php esc_html_e( 'Remove', 'takasworks-ai-article-writer' ); ?></label>
									<?php endif; ?>
									<a href="<?php echo esc_url( $p['key_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get a key', 'takasworks-ai-article-writer' ); ?></a>
								<?php endif; ?>
							</p>
							<p>
								<label for="twaw-model-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Model', 'takasworks-ai-article-writer' ); ?></label><br>
								<input type="text" id="twaw-model-<?php echo esc_attr( $id ); ?>" name="twaw_settings[models][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( twaw_model( $id ) ); ?>" class="regular-text" list="twaw-models-<?php echo esc_attr( $id ); ?>">
								<datalist id="twaw-models-<?php echo esc_attr( $id ); ?>">
									<?php foreach ( $suggest as $model ) : ?>
										<option value="<?php echo esc_attr( $model ); ?>"></option>
									<?php endforeach; ?>
								</datalist>
							</p>
							<p>
								<label for="twaw-backup-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Backup model (used when the model above is busy)', 'takasworks-ai-article-writer' ); ?></label><br>
								<input type="text" id="twaw-backup-<?php echo esc_attr( $id ); ?>" name="twaw_settings[backup_models][<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( twaw_backup_model( $id ) ); ?>" class="regular-text" list="twaw-models-<?php echo esc_attr( $id ); ?>">
							</p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<p class="description"><?php esc_html_e( 'Cheaper models (Flash-Lite, mini, Haiku) cost less; larger models write better. When a new model comes out, type its name and save. If a service is busy, the plugin tries again a few times and then uses the backup model (leave it empty to not use one). After you save a key, the models your key can use appear as suggestions (refreshed every 12 hours or when you save).', 'takasworks-ai-article-writer' ); ?></p>

			<h2><?php esc_html_e( 'Photo services', 'takasworks-ai-article-writer' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( $key_fields as $field => $info ) : ?>
					<tr>
						<th scope="row"><label for="twaw-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $info[0] ); ?></label></th>
						<td>
								<input type="password" id="twaw-<?php echo esc_attr( $field ); ?>" name="twaw_settings[<?php echo esc_attr( $field ); ?>]" value="" class="regular-text" autocomplete="new-password"
									placeholder="<?php echo '' !== $s[ $field ] ? esc_attr__( 'Saved (leave empty to keep)', 'takasworks-ai-article-writer' ) : ''; ?>">
								<?php if ( '' !== $s[ $field ] ) : ?>
									<label><input type="checkbox" name="twaw_settings[clear_<?php echo esc_attr( $field ); ?>]" value="1"> <?php esc_html_e( 'Remove', 'takasworks-ai-article-writer' ); ?></label>
								<?php endif; ?>
							<p class="description"><?php echo wp_kses( $info[1], $allowed ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php esc_html_e( 'Writing style', 'takasworks-ai-article-writer' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="twaw-site-label"><?php esc_html_e( 'Site name for the AI', 'takasworks-ai-article-writer' ); ?></label></th>
					<td><input type="text" id="twaw-site-label" name="twaw_settings[site_label]" value="<?php echo esc_attr( $s['site_label'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Empty uses the site title.', 'takasworks-ai-article-writer' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="twaw-audience"><?php esc_html_e( 'Readers', 'takasworks-ai-article-writer' ); ?></label></th>
					<td><input type="text" id="twaw-audience" name="twaw_settings[audience]" value="<?php echo esc_attr( $s['audience'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="twaw-tone"><?php esc_html_e( 'Tone', 'takasworks-ai-article-writer' ); ?></label></th>
					<td><input type="text" id="twaw-tone" name="twaw_settings[tone]" value="<?php echo esc_attr( $s['tone'] ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="twaw-min"><?php esc_html_e( 'Length (characters)', 'takasworks-ai-article-writer' ); ?></label></th>
					<td><input type="number" id="twaw-min" name="twaw_settings[min_chars]" value="<?php echo esc_attr( (string) $s['min_chars'] ); ?>" min="300" max="10000" step="100" class="small-text"></td>
				</tr>
				<tr>
					<th scope="row"><label for="twaw-rules"><?php esc_html_e( 'Extra rules', 'takasworks-ai-article-writer' ); ?></label></th>
					<td><textarea id="twaw-rules" name="twaw_settings[rules]" rows="4" class="large-text"><?php echo esc_textarea( $s['rules'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Anything the AI should always follow, such as words to avoid or how to end the article.', 'takasworks-ai-article-writer' ); ?></p></td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Defaults', 'takasworks-ai-article-writer' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'New articles', 'takasworks-ai-article-writer' ); ?></th>
					<td>
						<label><input type="checkbox" name="twaw_settings[add_toc]" value="1" <?php checked( $s['add_toc'] ); ?>> <?php esc_html_e( 'Add a table of contents', 'takasworks-ai-article-writer' ); ?></label><br>
						<label><input type="checkbox" name="twaw_settings[add_image]" value="1" <?php checked( $s['add_image'] ); ?>> <?php esc_html_e( 'Add a featured image', 'takasworks-ai-article-writer' ); ?></label><br>
						<label><input type="checkbox" name="twaw_settings[en_slug]" value="1" <?php checked( $s['en_slug'] ); ?>> <?php esc_html_e( 'Make a short English slug (URL name) for each post', 'takasworks-ai-article-writer' ); ?></label>
						<p class="description"><?php esc_html_e( 'Japanese URLs turn into long encoded strings when shared. With this on, the AI names the post URL in short English, such as /pour-over-coffee-basics/.', 'takasworks-ai-article-writer' ); ?></p>
					</td>
				</tr>
				<?php twaw_render_category_settings( $s ); ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Meta description', 'takasworks-ai-article-writer' ); ?></th>
					<td>
						<label><input type="checkbox" name="twaw_settings[seo_meta]" value="1" <?php checked( $s['seo_meta'] ); ?>> <?php esc_html_e( 'Print the meta description when no SEO plugin is active', 'takasworks-ai-article-writer' ); ?></label>
						<p class="description">
							<?php
							$seo = twaw_seo_plugin();
							if ( 'none' === $seo ) {
								esc_html_e( 'No SEO plugin found.', 'takasworks-ai-article-writer' );
							} else {
								$names = array(
									'yoast'    => 'Yoast SEO',
									'rankmath' => 'Rank Math',
									'seopress' => 'SEOPress',
									'aioseo'   => 'All in One SEO',
								);
								/* translators: %s: SEO plugin name. */
								printf( esc_html__( '%s is active: the description is saved for it.', 'takasworks-ai-article-writer' ), esc_html( $names[ $seo ] ) );
								if ( 'aioseo' === $seo ) {
									echo ' ' . esc_html__( '(For All in One SEO, the description is saved as the post excerpt.)', 'takasworks-ai-article-writer' );
								}
							}
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<p class="description"><?php esc_html_e( 'This plugin sends your topic and writing settings to the AI you choose (Google Gemini, OpenAI or Anthropic), the names of your categories when the AI chooses the category, and search words to Unsplash / Pexels when you add a featured image. Please check each service\'s terms and pricing.', 'takasworks-ai-article-writer' ); ?></p>
	</div>
	<?php
}

/**
 * Category rows of the Settings screen.
 *
 * @param array $s Settings.
 */
function twaw_render_category_settings( $s ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
		)
	);
	$terms = is_array( $terms ) ? $terms : array();
	?>
	<tr>
		<th scope="row"><?php esc_html_e( 'Category', 'takasworks-ai-article-writer' ); ?></th>
		<td>
			<label><input type="checkbox" name="twaw_settings[cat_auto]" value="1" <?php checked( $s['cat_auto'] ); ?>> <?php esc_html_e( 'Start with "Let the AI choose" on the Write screen', 'takasworks-ai-article-writer' ); ?></label>
			<p class="description"><?php esc_html_e( 'The AI chooses the category in the same request as the article. The category names are sent to the AI, which makes the request slightly larger.', 'takasworks-ai-article-writer' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Categories the AI must not choose', 'takasworks-ai-article-writer' ); ?></th>
		<td>
			<fieldset style="max-height:14em;overflow:auto">
				<legend class="screen-reader-text"><?php esc_html_e( 'Categories the AI must not choose', 'takasworks-ai-article-writer' ); ?></legend>
				<?php foreach ( $terms as $term ) : ?>
					<label><input type="checkbox" name="twaw_settings[cat_exclude][]" value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php checked( in_array( (int) $term->term_id, (array) $s['cat_exclude'], true ) ); ?>> <?php echo esc_html( twaw_category_plain_name( $term->name ) ); ?></label><br>
				<?php endforeach; ?>
			</fieldset>
			<p class="description"><?php esc_html_e( 'For categories that are not a subject, such as "Featured" or "News". Their names are not sent to the AI.', 'takasworks-ai-article-writer' ); ?></p>
			<?php if ( count( $terms ) - count( (array) $s['cat_exclude'] ) > twaw_category_limit() ) : ?>
				<p class="description">
					<?php
					/* translators: %d: number of categories. */
					printf( esc_html__( 'Only the %d most used categories are offered to the AI.', 'takasworks-ai-article-writer' ), (int) twaw_category_limit() );
					?>
				</p>
			<?php endif; ?>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="twaw-cat-fallback"><?php esc_html_e( 'When no category fits', 'takasworks-ai-article-writer' ); ?></label></th>
		<td>
			<?php
			wp_dropdown_categories(
				array(
					'name'              => 'twaw_settings[cat_fallback]',
					'id'                => 'twaw-cat-fallback',
					'hide_empty'        => 0,
					'hierarchical'      => 1,
					'show_option_none'  => __( 'Default category', 'takasworks-ai-article-writer' ),
					'option_none_value' => 0,
					'selected'          => (int) $s['cat_fallback'],
				)
			);
			?>
			<p class="description"><?php esc_html_e( 'The article is put here, and a new category is suggested on the Write screen.', 'takasworks-ai-article-writer' ); ?></p>
		</td>
	</tr>
	<?php
}
