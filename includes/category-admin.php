<?php
/**
 * Suggested categories: list on the Write screen, and the buttons to create, choose or dismiss.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current user may create categories.
 *
 * @return bool
 */
function twaw_can_create_category() {
	return current_user_can( get_taxonomy( 'category' )->cap->edit_terms );
}

/**
 * Posts with an open suggestion that the current user can edit.
 *
 * @return WP_Post[]
 */
function twaw_category_suggestions() {
	$args = array(
		'post_type'   => 'post',
		'post_status' => array( 'draft', 'pending', 'publish', 'future', 'private' ),
		'numberposts' => 20,
		'meta_key'    => '_twaw_category_suggestion', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- At most 20 posts, only on the Write screen.
	);
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		$args['author'] = get_current_user_id();
	}
	return array_filter(
		get_posts( $args ),
		function ( $post ) {
			return current_user_can( 'edit_post', $post->ID );
		}
	);
}

/**
 * List of suggestions.
 */
function twaw_render_category_suggestions() {
	$notice = get_transient( 'twaw_cat_notice_' . get_current_user_id() );
	if ( is_array( $notice ) ) {
		delete_transient( 'twaw_cat_notice_' . get_current_user_id() );
		echo '<div class="notice notice-' . esc_attr( $notice['type'] ) . '"><p>' . esc_html( $notice['text'] ) . '</p></div>';
	}
	$posts = twaw_category_suggestions();
	if ( ! $posts ) {
		return;
	}
	?>
	<h2><?php esc_html_e( 'Suggested categories', 'takasworks-ai-article-writer' ); ?></h2>
	<p><?php esc_html_e( 'No category fit these articles. Create the suggested category, choose another one, or leave the article where it is.', 'takasworks-ai-article-writer' ); ?></p>
	<table class="widefat striped">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Article', 'takasworks-ai-article-writer' ); ?></th>
			<th scope="col"><?php esc_html_e( 'New category', 'takasworks-ai-article-writer' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Existing category', 'takasworks-ai-article-writer' ); ?></th>
			<th scope="col"></th>
		</tr></thead>
		<tbody>
		<?php
		foreach ( $posts as $post ) {
			twaw_render_category_suggestion( $post );
		}
		?>
		</tbody>
	</table>
	<?php
}

/**
 * One row of the list.
 *
 * @param WP_Post $post Post.
 */
function twaw_render_category_suggestion( $post ) {
	$suggestion = get_post_meta( $post->ID, '_twaw_category_suggestion', true );
	if ( ! is_array( $suggestion ) || empty( $suggestion['name'] ) ) {
		return;
	}
	$result  = get_post_meta( $post->ID, '_twaw_category', true );
	$similar = array();
	foreach ( (array) $suggestion['similar'] as $id ) {
		$term = get_term( (int) $id, 'category' );
		if ( $term instanceof WP_Term ) {
			$similar[ $term->term_id ] = twaw_category_plain_name( $term->name );
		}
	}
	$form = 'twaw-cat-' . $post->ID;
	?>
	<tr>
		<td>
			<a href="<?php echo esc_url( (string) get_edit_post_link( $post->ID ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a>
			<?php if ( is_array( $result ) && ! empty( $result['reason'] ) ) : ?>
				<br><span class="description"><?php echo esc_html( $result['reason'] ); ?></span>
			<?php endif; ?>
		</td>
		<td>
			<?php if ( twaw_can_create_category() ) : ?>
				<label class="screen-reader-text" for="<?php echo esc_attr( $form ); ?>-name"><?php esc_html_e( 'Name of the new category', 'takasworks-ai-article-writer' ); ?></label>
				<input type="text" form="<?php echo esc_attr( $form ); ?>" id="<?php echo esc_attr( $form ); ?>-name" name="name" maxlength="40" value="<?php echo esc_attr( $suggestion['name'] ); ?>"><br>
				<label for="<?php echo esc_attr( $form ); ?>-parent"><?php esc_html_e( 'Parent', 'takasworks-ai-article-writer' ); ?></label>
				<?php
				twaw_suggestion_dropdown( $form, 'parent', __( 'None', 'takasworks-ai-article-writer' ), 0 );
				?>
				<br>
				<button type="submit" form="<?php echo esc_attr( $form ); ?>" name="op" value="create" class="button button-primary"><?php esc_html_e( 'Create and use', 'takasworks-ai-article-writer' ); ?></button>
			<?php else : ?>
				<strong><?php echo esc_html( $suggestion['name'] ); ?></strong><br>
				<span class="description"><?php esc_html_e( 'Ask an editor or administrator to create it.', 'takasworks-ai-article-writer' ); ?></span>
			<?php endif; ?>
			<?php if ( $similar ) : ?>
				<p class="description">
					<?php
					/* translators: %s: category names. */
					printf( esc_html__( 'Similar categories you already have: %s', 'takasworks-ai-article-writer' ), esc_html( implode( ', ', $similar ) ) );
					?>
				</p>
			<?php endif; ?>
		</td>
		<td>
			<label class="screen-reader-text" for="<?php echo esc_attr( $form ); ?>-existing"><?php esc_html_e( 'Existing category', 'takasworks-ai-article-writer' ); ?></label>
			<?php
			twaw_suggestion_dropdown( $form, 'existing', __( 'Choose a category', 'takasworks-ai-article-writer' ), $similar ? (int) key( $similar ) : 0 );
			?>
			<br>
			<button type="submit" form="<?php echo esc_attr( $form ); ?>" name="op" value="use" class="button"><?php esc_html_e( 'Use this category', 'takasworks-ai-article-writer' ); ?></button>
		</td>
		<td>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="<?php echo esc_attr( $form ); ?>">
				<input type="hidden" name="action" value="twaw_category">
				<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $post->ID ); ?>">
				<?php wp_nonce_field( 'twaw_category_' . $post->ID, '_wpnonce', false ); ?>
				<button type="submit" name="op" value="dismiss" class="button-link"><?php esc_html_e( 'Leave as it is', 'takasworks-ai-article-writer' ); ?></button>
			</form>
		</td>
	</tr>
	<?php
}

/**
 * Category menu that belongs to the form of a row.
 *
 * @param string $form     Form id.
 * @param string $name     Field name.
 * @param string $none     Label of the empty choice.
 * @param int    $selected Selected category.
 */
function twaw_suggestion_dropdown( $form, $name, $none, $selected ) {
	$html = wp_dropdown_categories(
		array(
			'name'              => $name,
			'id'                => $form . '-' . $name,
			'hide_empty'        => 0,
			'hierarchical'      => 1,
			'show_option_none'  => $none,
			'option_none_value' => 0,
			'selected'          => $selected,
			'echo'              => 0,
		)
	);
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by wp_dropdown_categories().
	echo preg_replace( '/<select /', '<select form="' . esc_attr( $form ) . '" ', $html, 1 );
}

/**
 * Save a message and go back to the Write screen.
 *
 * @param string $type success or error.
 * @param string $text Message.
 */
function twaw_category_back( $type, $text ) {
	set_transient(
		'twaw_cat_notice_' . get_current_user_id(),
		array(
			'type' => $type,
			'text' => $text,
		),
		10 * MINUTE_IN_SECONDS
	);
	wp_safe_redirect( admin_url( 'admin.php?page=twaw-write' ) );
	exit;
}

/**
 * Create the category of a suggestion, or return the one that already has this name.
 *
 * @param string $name      Name.
 * @param string $slug      Slug, or empty.
 * @param int    $parent_id Parent category, or 0.
 * @return int|WP_Error Term id.
 */
function twaw_create_category( $name, $slug, $parent_id ) {
	if ( ! twaw_can_create_category() ) {
		return new WP_Error( 'twaw_cat_cap', __( 'You are not allowed to create categories.', 'takasworks-ai-article-writer' ) );
	}
	$name = twaw_clean_category_name( $name );
	if ( '' === $name ) {
		return new WP_Error( 'twaw_cat_name', __( 'This name cannot be used for a category. Use up to 40 characters, without URLs or HTML.', 'takasworks-ai-article-writer' ) );
	}
	// Other articles may have led to the same category since the suggestion was made.
	$found = twaw_find_category( $name );
	if ( $found['same'] ) {
		return $found['same'];
	}
	if ( $parent_id && ! term_exists( $parent_id, 'category' ) ) {
		$parent_id = 0;
	}
	$args = array( 'parent' => $parent_id );
	// A slug that is taken would get a number; WordPress makes one from the name instead.
	if ( '' !== $slug && ! get_term_by( 'slug', $slug, 'category' ) ) {
		$args['slug'] = $slug;
	}
	$term = wp_insert_term( wp_slash( $name ), 'category', $args );
	if ( is_wp_error( $term ) ) {
		$existing = $term->get_error_data( 'term_exists' );
		return $existing ? (int) $existing : $term;
	}
	return (int) $term['term_id'];
}

/**
 * Handle the buttons of a suggestion (admin-post.php).
 */
function twaw_handle_category() {
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	check_admin_referer( 'twaw_category_' . $post_id );
	if ( ! current_user_can( twaw_generate_capability() ) || ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( get_taxonomy( 'category' )->cap->assign_terms ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'takasworks-ai-article-writer' ), 403 );
	}
	$suggestion = get_post_meta( $post_id, '_twaw_category_suggestion', true );
	if ( ! is_array( $suggestion ) ) {
		twaw_category_back( 'error', __( 'This suggestion has already been handled.', 'takasworks-ai-article-writer' ) );
	}
	$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	if ( 'dismiss' === $op ) {
		delete_post_meta( $post_id, '_twaw_category_suggestion' );
		twaw_category_back( 'success', __( 'The category of the article was not changed.', 'takasworks-ai-article-writer' ) );
	}

	if ( 'create' === $op ) {
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		// The English slug belongs to the name the AI suggested, not to a name typed over it.
		$slug = $name === $suggestion['name'] ? $suggestion['slug'] : '';
		$cat  = twaw_create_category( $name, $slug, isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0 );
		if ( is_wp_error( $cat ) ) {
			twaw_category_back( 'error', $cat->get_error_message() );
		}
	} else {
		$cat = isset( $_POST['existing'] ) ? absint( $_POST['existing'] ) : 0;
		if ( ! $cat || ! term_exists( $cat, 'category' ) ) {
			twaw_category_back( 'error', __( 'Choose a category first.', 'takasworks-ai-article-writer' ) );
		}
	}

	// Only the category the plugin put there is replaced; categories added by hand stay.
	$cats   = array_diff( array_map( 'intval', wp_get_post_categories( $post_id ) ), array( (int) $suggestion['fallback'] ) );
	$cats[] = $cat;
	$saved  = wp_set_post_categories( $post_id, array_values( array_unique( $cats ) ) );
	if ( is_wp_error( $saved ) || ! $saved ) {
		twaw_category_back( 'error', __( 'The category could not be saved. Please try again.', 'takasworks-ai-article-writer' ) );
	}
	delete_post_meta( $post_id, '_twaw_category_suggestion' );
	delete_post_meta( $post_id, '_twaw_category' );
	$term = get_term( $cat, 'category' );
	/* translators: 1: post title, 2: category name. */
	twaw_category_back( 'success', sprintf( __( '"%1$s" is now in the category "%2$s".', 'takasworks-ai-article-writer' ), html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ), twaw_category_plain_name( $term->name ) ) );
}
add_action( 'admin_post_twaw_category', 'twaw_handle_category' );
