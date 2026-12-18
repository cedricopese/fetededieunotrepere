<?php
/**
 * FDNP — Administration des Personnages.
 * Vue d’édition simple (identité, photo, lettres liées) et photo canonique.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirige l’édition standard des Personnages vers la vue simple,
 * sauf demande explicite de l’éditeur WordPress (fdnp_wp_editor=1).
 */
const FDNP_PERSONNAGE_EDITOR_COOKIE = 'fdnp_personnage_wp_editor';

/**
 * Définit ou efface le cookie de session de l’éditeur WordPress d’un Personnage.
 *
 * @param bool $active Activer l’éditeur WordPress.
 */
function fdnp_personnage_editor_cookie( $active ) {
	$path   = defined( 'ADMIN_COOKIE_PATH' ) ? ADMIN_COOKIE_PATH : '/wp-admin';
	$domain = defined( 'COOKIE_DOMAIN' ) ? COOKIE_DOMAIN : '';
	$args   = array(
		'expires'  => $active ? time() + 2 * HOUR_IN_SECONDS : time() - HOUR_IN_SECONDS,
		'path'     => $path,
		'domain'   => $domain,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	);
	setcookie( FDNP_PERSONNAGE_EDITOR_COOKIE, $active ? '1' : '', $args );
	$_COOKIE[ FDNP_PERSONNAGE_EDITOR_COOKIE ] = $active ? '1' : '';
}

/**
 * Sommes-nous dans la session « éditeur WordPress » d’un Personnage ?
 *
 * @return bool
 */
function fdnp_personnage_in_wp_editor() {
	if ( ! empty( $_GET['fdnp_wp_editor'] ) ) {
		return true;
	}
	return ! empty( $_COOKIE[ FDNP_PERSONNAGE_EDITOR_COOKIE ] );
}

function fdnp_personnage_maybe_redirect_editor() {
	if ( ! is_admin() || wp_doing_ajax() ) {
		return;
	}
	global $pagenow;
	$is_personnage_editor = false;
	$post_id              = 0;

	if ( 'post-new.php' === $pagenow ) {
		$post_type            = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		$is_personnage_editor = ( 'personnage' === $post_type );
	} elseif ( 'post.php' === $pagenow ) {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$is_personnage_editor = ( $post_id && 'edit' === $action && 'personnage' === get_post_type( $post_id ) );
	}

	if ( $is_personnage_editor ) {
		if ( ! empty( $_GET['fdnp_wp_editor'] ) ) {
			fdnp_personnage_editor_cookie( true );
			return;
		}
		if ( fdnp_personnage_in_wp_editor() ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
		if ( 'post.php' === $pagenow && 'GET' !== $method ) {
			return;
		}
		$url = admin_url( 'admin.php?page=fdnp-personnage-edit' );
		if ( $post_id ) {
			$url = add_query_arg( 'post', $post_id, $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	// Hors éditeur WordPress d’un Personnage : la session WP editor est refermée.
	if ( ! empty( $_COOKIE[ FDNP_PERSONNAGE_EDITOR_COOKIE ] ) ) {
		fdnp_personnage_editor_cookie( false );
	}
}
add_action( 'admin_init', 'fdnp_personnage_maybe_redirect_editor', 5 );

/**
 * Page d’édition simple cachée du menu.
 */
function fdnp_personnage_admin_menu() {
	add_submenu_page(
		'',
		'Éditer un personnage',
		'Éditer un personnage',
		'edit_posts',
		'fdnp-personnage-edit',
		'fdnp_render_personnage_simple_editor'
	);
}
add_action( 'admin_menu', 'fdnp_personnage_admin_menu' );

/**
 * Scripts et styles de la vue simple.
 */
function fdnp_personnage_admin_assets() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'fdnp-personnage-edit' !== $page ) {
		return;
	}
	wp_enqueue_media();

	$css = get_template_directory() . '/assets/admin/personnage-admin.css';
	$js  = get_template_directory() . '/assets/admin/personnage-admin.js';
	wp_enqueue_style(
		'fdnp-personnage-admin',
		get_template_directory_uri() . '/assets/admin/personnage-admin.css',
		array(),
		file_exists( $css ) ? filemtime( $css ) : FDNP_VERSION
	);
	wp_enqueue_script(
		'fdnp-personnage-admin',
		get_template_directory_uri() . '/assets/admin/personnage-admin.js',
		array( 'jquery', 'media-editor' ),
		file_exists( $js ) ? filemtime( $js ) : FDNP_VERSION,
		true
	);
	wp_localize_script(
		'fdnp-personnage-admin',
		'fdnpPersoAdmin',
		array(
			'chooseTitle'  => 'Choisir la photo du personnage',
			'chooseButton' => 'Utiliser cette photo',
		)
	);
}
add_action( 'admin_enqueue_scripts', 'fdnp_personnage_admin_assets' );

/**
 * Colonne Photo dans la liste des Personnages.
 */
function fdnp_personnage_admin_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$out['fdnp_photo'] = 'Photo';
		}
		$out[ $key ] = $label;
	}
	if ( ! isset( $out['fdnp_photo'] ) ) {
		$out['fdnp_photo'] = 'Photo';
	}
	return $out;
}
add_filter( 'manage_personnage_posts_columns', 'fdnp_personnage_admin_columns', 20 );

/**
 * Contenu de la colonne Photo.
 *
 * @param string $column  Colonne.
 * @param int    $post_id ID.
 */
function fdnp_personnage_admin_column_content( $column, $post_id ) {
	if ( 'fdnp_photo' !== $column ) {
		return;
	}
	$photo = fdnp_personnage_photo_url( $post_id, 'thumbnail' );
	if ( $photo ) {
		echo '<img src="' . esc_url( $photo ) . '" alt="" style="display:block;width:44px;height:56px;object-fit:cover;border:1px solid #c3c4c7;background:#f6f7f7;">';
		return;
	}
	echo '<a href="' . esc_url( admin_url( 'admin.php?page=fdnp-personnage-edit&post=' . (int) $post_id ) ) . '" style="display:inline-block;padding:3px 7px;border:1px solid #d63638;background:#fcf0f1;color:#b32d2e;font-size:11px;line-height:1.4;text-decoration:none;">Photo manquante</a>';
}
add_action( 'manage_personnage_posts_custom_column', 'fdnp_personnage_admin_column_content', 10, 2 );

/**
 * Affiche une photo ou un avertissement dans l’éditeur WordPress.
 */
function fdnp_personnage_wp_editor_notice() {
	global $pagenow, $post;
	if ( ! is_admin() ) {
		return;
	}
	if ( 'post.php' === $pagenow && fdnp_personnage_in_wp_editor() && $post && 'personnage' === $post->post_type ) {
		$simple = admin_url( 'admin.php?page=fdnp-personnage-edit&post=' . (int) $post->ID );
		echo '<div class="notice notice-info"><p><strong>Éditeur WordPress</strong> — rédigez ici la biographie et le contenu. L’identité, la photo et les lettres se règlent dans la vue simple. <a class="button button-small" href="' . esc_url( $simple ) . '">← Revenir à la vue simple</a></p></div>';
		if ( ! fdnp_personnage_photo_url( $post->ID ) ) {
			echo '<div class="notice notice-warning"><p>Ce personnage n’a pas encore de photo. Ajoutez-la depuis la vue simple.</p></div>';
		}
		return;
	}
	if ( 'post-new.php' === $pagenow && isset( $_GET['post_type'] ) && 'personnage' === sanitize_key( wp_unslash( $_GET['post_type'] ) ) && fdnp_personnage_in_wp_editor() ) {
		$simple = admin_url( 'admin.php?page=fdnp-personnage-edit' );
		echo '<div class="notice notice-info"><p><strong>Éditeur WordPress</strong> — rédigez ici la biographie et le contenu. L’identité, la photo et les lettres se règlent dans la vue simple. <a class="button button-small" href="' . esc_url( $simple ) . '">← Revenir à la vue simple</a></p></div>';
	}
}
add_action( 'admin_notices', 'fdnp_personnage_wp_editor_notice' );

/**
 * Champs d’identité affichés dans la vue simple.
 *
 * @return array
 */
function fdnp_personnage_simple_fields() {
	$fields = fdnp_personnage_meta_fields();
	unset( $fields['_fdnp_photo'] );
	return $fields;
}

/**
 * Palette de couleurs autorisées pour une fiche Personnage.
 *
 * @return array
 */
function fdnp_personnage_color_choices() {
	return array(
		'paper'   => 'Papier (fond clair)',
		'flame'   => 'Flamme (jaune)',
		'saffron' => 'Safran',
		'forest'  => 'Forêt (bleu-vert)',
		'ink'     => 'Encre (fond sombre)',
	);
}

/**
 * Groupes connus pour la proposition de saisie.
 *
 * @return array
 */
function fdnp_personnage_group_suggestions() {
	return array( 'Théologiens & écrivains', 'Évêques & responsables', 'Religieuses & religieux', 'Laïcs & témoins', 'Le recueil', 'Autres figures' );
}

/**
 * Rend la vue simple d’édition d’un Personnage.
 */
function fdnp_render_personnage_simple_editor() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Vous n’avez pas les droits nécessaires pour modifier un personnage.' );
	}

	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( $post_id && ( ! $post || 'personnage' !== $post->post_type ) ) {
		wp_die( 'Personnage introuvable.' );
	}
	if ( $post && ! current_user_can( 'edit_post', $post->ID ) ) {
		wp_die( 'Vous n’avez pas les droits nécessaires pour modifier ce personnage.' );
	}

	$is_new = ! $post;
	$title  = $post ? $post->post_title : '';
	$fields = fdnp_personnage_simple_fields();
	$values = array();
	foreach ( $fields as $key => $field ) {
		$values[ $key ] = $post ? get_post_meta( $post->ID, $key, true ) : '';
	}
	$letter_ids = $post ? fdnp_personnage_letter_ids( $post->ID ) : array();
	$error      = isset( $_GET['fdnp_error'] ) ? sanitize_key( wp_unslash( $_GET['fdnp_error'] ) ) : '';
	$saved      = isset( $_GET['fdnp_saved'] ) ? sanitize_key( wp_unslash( $_GET['fdnp_saved'] ) ) : '';

	$retry = get_transient( 'fdnp_perso_simple_retry_' . get_current_user_id() );
	if ( $retry && is_array( $retry ) && isset( $retry['post_id'] ) && (int) $retry['post_id'] === $post_id ) {
		if ( isset( $retry['post_title'] ) ) {
			$title = (string) $retry['post_title'];
		}
		if ( isset( $retry['values'] ) && is_array( $retry['values'] ) ) {
			foreach ( $retry['values'] as $k => $v ) {
				if ( array_key_exists( $k, $values ) ) {
					$values[ $k ] = $v;
				}
			}
		}
		if ( isset( $retry['letter_ids'] ) && is_array( $retry['letter_ids'] ) ) {
			$letter_ids = array_map( 'intval', $retry['letter_ids'] );
		}
		delete_transient( 'fdnp_perso_simple_retry_' . get_current_user_id() );
	}

	$photo    = $post ? fdnp_personnage_photo_url( $post->ID, 'fdnp-portrait' ) : '';
	$thumb_id = $post ? (int) get_post_thumbnail_id( $post->ID ) : 0;
	$colors   = fdnp_personnage_color_choices();
	$color    = isset( $values['_fdnp_color'] ) && isset( $colors[ $values['_fdnp_color'] ] ) ? $values['_fdnp_color'] : 'paper';
	$back_url = admin_url( 'edit.php?post_type=personnage' );
	$wp_url   = $post ? admin_url( 'post.php?post=' . (int) $post->ID . '&action=edit&fdnp_wp_editor=1' ) : '';
	?>
	<div class="wrap fdnp-perso-simple-wrap">
		<div class="fdnp-simple-header">
			<div class="fdnp-simple-heading">
				<span class="fdnp-simple-eyebrow">Personnage</span>
				<h1><?php echo $is_new ? 'Nouveau personnage' : 'Modifier le personnage'; ?></h1>
				<p>Identité, photo et lettres liées. La biographie se rédige dans l’éditeur WordPress si nécessaire.</p>
			</div>
			<div class="fdnp-simple-actions">
				<a class="button" href="<?php echo esc_url( $back_url ); ?>">← Tous les personnages</a>
				<?php if ( $wp_url ) : ?>
					<a class="button" href="<?php echo esc_url( $wp_url ); ?>">Ouvrir dans l’éditeur WordPress</a>
				<?php else : ?>
					<button type="button" class="button" disabled title="Enregistrez d’abord la fiche">Ouvrir dans l’éditeur WordPress</button>
				<?php endif; ?>
				<button type="submit" form="fdnp-perso-simple-form" class="button button-primary">Enregistrer</button>
			</div>
		</div>

		<?php if ( $saved && ! $error ) : ?>
			<div class="notice notice-success is-dismissible"><p><strong>Personnage enregistré.</strong> Vous pouvez maintenant rédiger sa biographie dans l’éditeur WordPress si besoin.</p></div>
		<?php endif; ?>
		<?php if ( 'photo' === $error ) : ?>
			<div class="notice notice-error"><p><strong>Photo obligatoire.</strong> Chaque personnage doit avoir sa photo. Choisissez une image avant d’enregistrer la fiche.</p></div>
		<?php endif; ?>

		<form id="fdnp-perso-simple-form" class="fdnp-simple" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fdnp_personnage_simple_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $post_id ); ?>">
			<?php wp_nonce_field( 'fdnp_personnage_simple_save', 'fdnp_personnage_simple_nonce' ); ?>

			<div class="fdnp-simple-grid">
				<div class="fdnp-simple-main">
					<section class="fdnp-simple-card">
						<div class="fdnp-card-head">
							<div>
								<h2>Identité du personnage</h2>
								<p class="fdnp-simple-help">Le nom affiché sert partout sur le site : galerie, fiche, carrousel du Manifeste et liens depuis les lettres.</p>
							</div>
						</div>

						<div class="fdnp-field fdnp-field--full">
							<label for="fdnp-post-title">Nom affiché sur le site <span class="fdnp-req" aria-hidden="true">*</span></label>
							<input type="text" id="fdnp-post-title" name="post_title" value="<?php echo esc_attr( $title ); ?>" required maxlength="160" placeholder="Père Michel Corteville">
						</div>

						<div class="fdnp-field-grid fdnp-field-grid--3">
							<div class="fdnp-field">
								<label for="_fdnp_title"><?php echo esc_html( $fields['_fdnp_title']['label'] ); ?></label>
								<input type="text" id="_fdnp_title" name="_fdnp_title" value="<?php echo esc_attr( $values['_fdnp_title'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_title']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_first_name"><?php echo esc_html( $fields['_fdnp_first_name']['label'] ); ?></label>
								<input type="text" id="_fdnp_first_name" name="_fdnp_first_name" value="<?php echo esc_attr( $values['_fdnp_first_name'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_first_name']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_last_name"><?php echo esc_html( $fields['_fdnp_last_name']['label'] ); ?></label>
								<input type="text" id="_fdnp_last_name" name="_fdnp_last_name" value="<?php echo esc_attr( $values['_fdnp_last_name'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_last_name']['placeholder'] ); ?>">
							</div>
						</div>

						<div class="fdnp-field-grid fdnp-field-grid--2">
							<div class="fdnp-field fdnp-field--span2">
								<label for="_fdnp_role"><?php echo esc_html( $fields['_fdnp_role']['label'] ); ?></label>
								<input type="text" id="_fdnp_role" name="_fdnp_role" value="<?php echo esc_attr( $values['_fdnp_role'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_role']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_group"><?php echo esc_html( $fields['_fdnp_group']['label'] ); ?></label>
								<input type="text" id="_fdnp_group" name="_fdnp_group" value="<?php echo esc_attr( $values['_fdnp_group'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_group']['placeholder'] ); ?>" list="fdnp-group-choices" autocomplete="off">
								<datalist id="fdnp-group-choices">
									<?php foreach ( fdnp_personnage_group_suggestions() as $group_suggestion ) : ?>
										<option value="<?php echo esc_attr( $group_suggestion ); ?>"></option>
									<?php endforeach; ?>
								</datalist>
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_color"><?php echo esc_html( $fields['_fdnp_color']['label'] ); ?></label>
								<select id="_fdnp_color" name="_fdnp_color">
									<?php foreach ( $colors as $color_key => $color_label ) : ?>
										<option value="<?php echo esc_attr( $color_key ); ?>" <?php selected( $color, $color_key ); ?>><?php echo esc_html( $color_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_birth_date"><?php echo esc_html( $fields['_fdnp_birth_date']['label'] ); ?></label>
								<input type="text" id="_fdnp_birth_date" name="_fdnp_birth_date" value="<?php echo esc_attr( $values['_fdnp_birth_date'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_birth_date']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_death_date"><?php echo esc_html( $fields['_fdnp_death_date']['label'] ); ?></label>
								<input type="text" id="_fdnp_death_date" name="_fdnp_death_date" value="<?php echo esc_attr( $values['_fdnp_death_date'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_death_date']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_place"><?php echo esc_html( $fields['_fdnp_place']['label'] ); ?></label>
								<input type="text" id="_fdnp_place" name="_fdnp_place" value="<?php echo esc_attr( $values['_fdnp_place'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_place']['placeholder'] ); ?>">
							</div>
							<div class="fdnp-field">
								<label for="_fdnp_dates"><?php echo esc_html( $fields['_fdnp_dates']['label'] ); ?></label>
								<input type="text" id="_fdnp_dates" name="_fdnp_dates" value="<?php echo esc_attr( $values['_fdnp_dates'] ); ?>" placeholder="<?php echo esc_attr( $fields['_fdnp_dates']['placeholder'] ); ?>">
							</div>
						</div>
					</section>

					<section class="fdnp-simple-card fdnp-letters-card">
						<div class="fdnp-card-head fdnp-card-head--split">
							<div>
								<h2>Lettres liées au personnage</h2>
								<p class="fdnp-simple-help">Cochez une ou plusieurs lettres et documents du recueil liés à ce personnage. <strong><span data-letters-count><?php echo esc_html( count( $letter_ids ) ); ?></span> sélectionnée<?php echo count( $letter_ids ) > 1 ? 's' : ''; ?></strong>.</p>
							</div>
							<div class="fdnp-letters-search">
								<label class="screen-reader-text" for="fdnp-letters-search">Rechercher une lettre</label>
								<input type="search" id="fdnp-letters-search" data-letters-search placeholder="Filtrer par référence, auteur ou titre…">
							</div>
						</div>
						<input type="hidden" name="fdnp_letters_present" value="1">
						<div class="fdnp-letters-list" data-letters-list>
							<?php
							$checked = array_map( 'intval', $letter_ids );
							foreach ( fdnp_get_parts() as $part ) :
								$part_label = 'intro' === $part['type'] ? 'Introduction' : $part['label'] . ' — ' . $part['short'];
								?>
								<div class="fdnp-letters-group">
									<h3><?php echo esc_html( $part_label ); ?></h3>
									<?php foreach ( $part['chapters'] as $chapter ) : ?>
										<?php if ( ! empty( $chapter['name'] ) ) : ?>
											<h4><?php echo esc_html( $chapter['name'] ); ?></h4>
										<?php endif; ?>
										<?php foreach ( $chapter['letters'] as $letter ) : ?>
											<label class="fdnp-letter-item">
												<input type="checkbox" name="fdnp_letters[]" value="<?php echo esc_attr( $letter->ID ); ?>" <?php checked( in_array( (int) $letter->ID, $checked, true ) ); ?>>
												<span class="fdnp-letter-ref"><?php echo esc_html( fdnp_ref_label( $letter ) ); ?></span>
												<span class="fdnp-letter-title"><?php echo esc_html( get_the_title( $letter ) ); ?></span>
											</label>
										<?php endforeach; ?>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				</div>

				<aside class="fdnp-simple-side">
					<section class="fdnp-simple-card fdnp-photo-card">
						<div class="fdnp-card-head">
							<div>
								<h2>Photo du personnage</h2>
								<p class="fdnp-simple-help">Cette photo est l’emplacement utilisé pour illustrer le personnage sur tout le site : fiche, galerie des personnages, carrousel du Manifeste et cartes liées aux lettres.</p>
							</div>
						</div>
						<div class="fdnp-photo-frame">
							<div class="fdnp-photo-preview" data-photo-preview>
								<?php if ( $photo ) : ?>
									<img src="<?php echo esc_url( $photo ); ?>" alt="">
								<?php else : ?>
									<span class="fdnp-photo-empty">Aucune photo</span>
								<?php endif; ?>
							</div>
						</div>
						<p class="fdnp-photo-warning" data-photo-warning<?php echo $photo ? ' hidden' : ''; ?>>Photo manquante : ce personnage doit avoir sa photo.</p>
						<p class="fdnp-photo-error" data-photo-error hidden>Choisissez une photo pour ce personnage avant d’enregistrer.</p>
						<input type="hidden" name="fdnp_thumbnail_id" value="<?php echo esc_attr( $thumb_id ); ?>" data-photo-id>
						<p class="fdnp-photo-actions">
							<button type="button" class="button button-primary" data-photo-choose><?php echo $photo ? 'Remplacer la photo' : 'Choisir une photo'; ?></button>
						</p>
						<p class="fdnp-simple-help">Format conseillé : portrait 3/4. La photo est recadrée automatiquement sur le site.</p>
					</section>
				</aside>
			</div>

			<div class="fdnp-simple-footer">
				<button type="submit" class="button button-primary button-hero">Enregistrer le personnage</button>
				<a class="button" href="<?php echo esc_url( $back_url ); ?>">Annuler</a>
			</div>
		</form>
	</div>
	<?php
}

/**
 * Enregistre la vue simple d’un Personnage.
 */
function fdnp_handle_personnage_simple_save() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Vous n’avez pas les droits nécessaires.' );
	}
	check_admin_referer( 'fdnp_personnage_simple_save', 'fdnp_personnage_simple_nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'personnage' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( 'Personnage introuvable ou modification non autorisée.' );
		}
	}

	$title    = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';
	$fields   = fdnp_personnage_simple_fields();
	$values   = array();
	foreach ( $fields as $key => $field ) {
		$values[ $key ] = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}
	if ( '' === $title ) {
		$title = trim( implode( ' ', array_filter( array( $values['_fdnp_title'], $values['_fdnp_first_name'], $values['_fdnp_last_name'] ) ) ) );
	}
	if ( '' === $title ) {
		$title = 'Personnage';
	}
	$colors = fdnp_personnage_color_choices();
	if ( empty( $values['_fdnp_color'] ) || ! isset( $colors[ $values['_fdnp_color'] ] ) ) {
		$values['_fdnp_color'] = 'paper';
	}

	$letter_ids = array();
	if ( isset( $_POST['fdnp_letters'] ) && is_array( $_POST['fdnp_letters'] ) ) {
		$letter_ids = array_values( array_unique( array_filter( array_map( 'intval', wp_unslash( $_POST['fdnp_letters'] ) ) ) ) );
	}

	$thumb_id = isset( $_POST['fdnp_thumbnail_id'] ) ? absint( $_POST['fdnp_thumbnail_id'] ) : 0;
	$thumb_ok = $thumb_id > 0 && wp_attachment_is_image( $thumb_id );
	$has_photo = $thumb_ok;
	if ( ! $has_photo && $post_id && fdnp_personnage_photo_url( $post_id ) ) {
		$has_photo = true;
	}

	if ( ! $has_photo ) {
		set_transient(
			'fdnp_perso_simple_retry_' . get_current_user_id(),
			array(
				'post_id'    => $post_id,
				'post_title' => $title,
				'values'     => $values,
				'letter_ids' => $letter_ids,
			),
			10 * MINUTE_IN_SECONDS
		);
		$fail_url = admin_url( 'admin.php?page=fdnp-personnage-edit' );
		if ( $post_id ) {
			$fail_url = add_query_arg( 'post', $post_id, $fail_url );
		}
		wp_safe_redirect( add_query_arg( 'fdnp_error', 'photo', $fail_url ) );
		exit;
	}

	if ( $post_id ) {
		wp_update_post(
			array(
				'ID'         => $post_id,
				'post_title' => $title,
			)
		);
	} else {
		$post_id = wp_insert_post(
			array(
				'post_type'      => 'personnage',
				'post_status'    => 'publish',
				'post_title'     => $title,
				'post_content'   => '',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			wp_die( 'Impossible de créer le personnage.' );
		}
	}

	foreach ( $values as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}
	update_post_meta( $post_id, '_fdnp_initials', fdnp_initials( $title ) );
	if ( isset( $_POST['fdnp_letters_present'] ) ) {
		update_post_meta( $post_id, '_fdnp_letters', $letter_ids ? ',' . implode( ',', $letter_ids ) . ',' : '' );
	}

	if ( $thumb_ok ) {
		set_post_thumbnail( $post_id, $thumb_id );
		delete_post_meta( $post_id, '_fdnp_photo' );
		delete_post_meta( $post_id, '_fdnp_photo_hidden' );
	}

	delete_transient( 'fdnp_perso_simple_retry_' . get_current_user_id() );
	wp_safe_redirect( admin_url( 'admin.php?page=fdnp-personnage-edit&post=' . (int) $post_id . '&fdnp_saved=1' ) );
	exit;
}
add_action( 'admin_post_fdnp_personnage_simple_save', 'fdnp_handle_personnage_simple_save' );
