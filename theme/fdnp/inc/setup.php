<?php
/**
 * FDNP — installation du thème : type Personnage, catégories Années, pages, menu.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Type de contenu « Personnage ».
 */
function fdnp_register_personnage_cpt() {
	register_post_type(
		'personnage',
		array(
			'labels' => array(
				'name'          => __( 'Personnages', 'fdnp' ),
				'singular_name' => __( 'Personnage', 'fdnp' ),
				'add_new_item'  => __( 'Ajouter un personnage', 'fdnp' ),
				'edit_item'     => __( 'Modifier le personnage', 'fdnp' ),
				'all_items'     => __( 'Tous les personnages', 'fdnp' ),
			),
			'public'             => true,
			'has_archive'        => false,
			'show_in_rest'       => true,
			'menu_icon'          => 'dashicons-groups',
			'menu_position'      => 21,
			'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
			'rewrite'            => array( 'slug' => 'personnages', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'fdnp_register_personnage_cpt' );

/**
 * Activation du thème : prépare le contenu structurant.
 */
function fdnp_after_switch_theme() {
	fdnp_register_personnage_cpt();
	fdnp_install_years();
	fdnp_install_pages();
	fdnp_install_menu();
	fdnp_ensure_contact_page();
	fdnp_ensure_contact_menu_item();
	fdnp_install_personnages();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'fdnp_after_switch_theme' );

/**
 * Crée la catégorie parente « Années » et une catégorie enfant par année.
 * Affecte chaque texte à son année.
 */
function fdnp_install_years() {
	$parent = get_term_by( 'slug', 'annees', 'category' );
	if ( ! $parent ) {
		$new = wp_insert_term(
			'Années',
			'category',
			array(
				'slug'        => 'annees',
				'description' => 'Les lettres et documents du recueil, classés par année de rédaction.',
			)
		);
		if ( is_wp_error( $new ) ) {
			return;
		}
		$parent = get_term( $new['term_id'], 'category' );
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
		)
	);

	$year_terms = array();
	foreach ( $posts as $post ) {
		$year = fdnp_letter_year( $post );
		if ( ! $year ) {
			continue;
		}
		if ( ! isset( $year_terms[ $year ] ) ) {
			$slug = (string) $year;
			$term = get_term_by( 'slug', $slug, 'category' );
			if ( ! $term ) {
				$new = wp_insert_term(
					(string) $year,
					'category',
					array(
						'slug'        => $slug,
						'parent'      => $parent->term_id,
						'description' => 'Lettres et documents de l’année ' . $year . '.',
					)
				);
				if ( ! is_wp_error( $new ) ) {
					$term = get_term( $new['term_id'], 'category' );
				}
			}
			if ( $term && ! is_wp_error( $term ) ) {
				$year_terms[ $year ] = (int) $term->term_id;
				wp_update_term( $term->term_id, 'category', array( 'parent' => $parent->term_id ) );
			}
		}
		if ( empty( $year_terms[ $year ] ) ) {
			continue;
		}
		$cats = wp_get_post_categories( $post->ID );
		$cats = array_map( 'intval', $cats );
		// Retire une éventuelle ancienne année.
		$cats = array_values(
			array_filter(
				$cats,
				function ( $cid ) use ( $parent ) {
					$t = get_term( $cid, 'category' );
					return $t && ! is_wp_error( $t ) && (int) $t->parent !== (int) $parent->term_id && (int) $t->term_id !== (int) $parent->term_id;
				}
			)
		);
		$cats[] = $year_terms[ $year ];
		wp_set_post_categories( $post->ID, array_values( array_unique( $cats ) ) );
	}
}

/**
 * Crée les pages du thème si nécessaire et leur affecte leur gabarit.
 * Le contenu des pages existantes n'est jamais écrasé.
 */
function fdnp_install_pages() {
	$definitions = array(
		'accueil'              => array( 'title' => 'Accueil', 'template' => '' ),
		'sommaire-des-lettres' => array( 'title' => 'Sommaire des lettres', 'template' => 'page-sommaire.php' ),
		'personnages'          => array( 'title' => 'Personnages', 'template' => 'page-personnages.php' ),
		'a-propos'             => array( 'title' => 'À propos', 'template' => 'page-a-propos.php' ),
		'faq'                  => array( 'title' => 'FAQ', 'template' => 'page-faq.php' ),
		'contact'              => array( 'title' => 'Contact', 'template' => 'page-contact.php' ),
	);

	$ids = array();
	foreach ( $definitions as $slug => $def ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page ) {
			$id = (int) $page->ID;
			if ( 'publish' !== $page->post_status ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			}
		} else {
			$id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $def['title'],
					'post_name'      => $slug,
					'post_content'   => '',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				)
			);
		}
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = (int) $id;
			update_post_meta( $id, '_wp_page_template', $def['template'] );
		}
	}

	if ( ! empty( $ids['accueil'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['accueil'] );
	}
	if ( 10 === (int) get_option( 'posts_per_page' ) ) {
		update_option( 'posts_per_page', 12 );
	}
	$title = get_option( 'blogname' );
	if ( ! $title || in_array( $title, array( 'Site Web', 'My WordPress Site', 'Mon site WordPress', 'WordPress' ), true ) ) {
		update_option( 'blogname', 'Fête de Dieu Notre Père' );
	}
	$desc = get_option( 'blogdescription' );
	if ( ! $desc || in_array( $desc, array( 'Un autre site WordPress', 'Just another WordPress site', 'Un site utilisant WordPress' ), true ) ) {
		update_option( 'blogdescription', 'Recueil de lettres et de documents' );
	}
}

/**
 * Crée et affecte le menu principal.
 */
function fdnp_install_menu() {
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) && wp_get_nav_menu_object( $locations['primary'] ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( 'Navigation FDNP' );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( 'Navigation FDNP' );
		$pages   = array(
			'Accueil'     => array( 'url' => home_url( '/' ), 'desc' => 'Le recueil, en ouverture' ),
			'Sommaire'    => array( 'url' => fdnp_page_url( 'sommaire-des-lettres' ), 'desc' => '74 textes, par partie et par année' ),
			'Personnages' => array( 'url' => fdnp_page_url( 'personnages' ), 'desc' => 'Celles et ceux qui ont écrit, plaidé, témoigné' ),
			'À propos'    => array( 'url' => fdnp_page_url( 'a-propos' ), 'desc' => 'Le projet, les sources, la chronologie' ),
			'FAQ'         => array( 'url' => fdnp_page_url( 'faq' ), 'desc' => 'Lire, comprendre, citer' ),
			'Contact'     => array( 'url' => fdnp_page_url( 'contact' ), 'desc' => 'Une question, une remarque, écrire au site' ),
		);
		foreach ( $pages as $label => $data ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'       => $label,
					'menu-item-url'         => $data['url'],
					'menu-item-description' => $data['desc'],
					'menu-item-status'      => 'publish',
					'menu-item-type'        => 'custom',
				)
			);
		}
	} else {
		$menu_id = (int) $menu->term_id;
	}
	$locations['primary'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Garantit l’existence de la page Contact et son gabarit.
 *
 * @return int ID de la page (0 en cas d’échec).
 */
function fdnp_ensure_contact_page() {
	$page = get_page_by_path( 'contact', OBJECT, 'page' );
	if ( $page ) {
		$id = (int) $page->ID;
		if ( 'publish' !== $page->post_status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
	} else {
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => 'Contact',
				'post_name'      => 'contact',
				'post_content'   => '',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);
	}
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( (int) $id, '_wp_page_template', 'page-contact.php' );
		return (int) $id;
	}
	return 0;
}

/**
 * Ajoute l’entrée « Contact » au menu principal si elle n’y est pas déjà.
 */
function fdnp_ensure_contact_menu_item() {
	$locations = get_nav_menu_locations();
	if ( empty( $locations['primary'] ) ) {
		return;
	}
	$menu_id = (int) $locations['primary'];
	$items   = wp_get_nav_menu_items( $menu_id );
	if ( is_array( $items ) ) {
		foreach ( $items as $item ) {
			if ( (int) $item->menu_item_parent !== 0 ) {
				continue;
			}
			$title = trim( wp_strip_all_tags( (string) $item->title ) );
			$url   = (string) $item->url;
			if ( false !== stripos( $title, 'contact' ) || false !== strpos( $url, '/contact' ) ) {
				return;
			}
		}
	}
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'       => 'Contact',
			'menu-item-url'         => fdnp_page_url( 'contact' ),
			'menu-item-description' => 'Une question, une remarque, écrire au site',
			'menu-item-status'      => 'publish',
			'menu-item-type'        => 'custom',
		)
	);
}

/**
 * Installe les fiches Personnages à partir des données du thème.
 * Les fiches existantes (même slug) ne sont pas modifiées.
 */
function fdnp_install_personnages() {
	$data = fdnp_personnages_data();
	if ( empty( $data ) || ! post_type_exists( 'personnage' ) ) {
		return;
	}
	$by_ref = fdnp_letters_by_ref();
	$order   = 0;
	foreach ( $data as $entry ) {
		$order++;
		$existing = get_page_by_path( $entry['slug'], OBJECT, 'personnage' );
		if ( $existing ) {
			// Complète uniquement les liaisons si elles sont vides.
			if ( ! get_post_meta( $existing->ID, '_fdnp_letters', true ) ) {
				$ids = array();
				foreach ( $entry['refs'] as $ref ) {
					if ( isset( $by_ref[ $ref ] ) ) {
						$ids[] = (int) $by_ref[ $ref ]->ID;
					}
				}
				update_post_meta( $existing->ID, '_fdnp_letters', ',' . implode( ',', $ids ) . ',' );
			}
			continue;
		}
		$ids = array();
		foreach ( $entry['refs'] as $ref ) {
			if ( isset( $by_ref[ $ref ] ) ) {
				$ids[] = (int) $by_ref[ $ref ]->ID;
			}
		}
		$content = '';
		foreach ( (array) $entry['bio'] as $paragraph ) {
			$content .= '<!-- wp:paragraph --><p>' . esc_html( $paragraph ) . '</p><!-- /wp:paragraph -->';
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'personnage',
				'post_status'  => 'publish',
				'post_title'   => $entry['name'],
				'post_name'    => $entry['slug'],
				'post_excerpt' => is_array( $entry['bio'] ) ? $entry['bio'][0] : $entry['bio'],
				'post_content' => wp_slash( $content ),
				'menu_order'   => isset( $entry['order'] ) ? (int) $entry['order'] : $order,
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		update_post_meta( $id, '_fdnp_role', $entry['role'] );
		update_post_meta( $id, '_fdnp_dates', isset( $entry['dates'] ) ? $entry['dates'] : '' );
		update_post_meta( $id, '_fdnp_group', isset( $entry['group'] ) ? $entry['group'] : 'Autres figures' );
		update_post_meta( $id, '_fdnp_color', isset( $entry['color'] ) ? $entry['color'] : 'paper' );
		$photo = isset( $entry['photo'] ) ? $entry['photo'] : '';
		if ( 0 === strpos( $photo, 'theme:' ) ) {
			$photo = get_template_directory_uri() . '/' . substr( $photo, 6 );
		}
		update_post_meta( $id, '_fdnp_photo', $photo );
		update_post_meta( $id, '_fdnp_initials', isset( $entry['initials'] ) ? $entry['initials'] : fdnp_initials( $entry['name'] ) );
		update_post_meta( $id, '_fdnp_letters', ',' . implode( ',', $ids ) . ',' );
		$derived = fdnp_personnage_derive_fields( $entry );
		foreach ( $derived as $meta_key => $meta_value ) {
			update_post_meta( $id, $meta_key, $meta_value );
		}
	}
}

/**
 * Champs structurés d’un personnage (métadonnées).
 *
 * @return array
 */
function fdnp_personnage_meta_fields() {
	return array(
		'_fdnp_title'      => array( 'label' => 'Titre / civilité', 'placeholder' => 'Père, Mgr, Sœur…' ),
		'_fdnp_first_name' => array( 'label' => 'Prénom', 'placeholder' => 'Prénom' ),
		'_fdnp_last_name'  => array( 'label' => 'Nom', 'placeholder' => 'Nom' ),
		'_fdnp_role'       => array( 'label' => 'Fonction / qualité', 'placeholder' => 'Titre ou fonction' ),
		'_fdnp_birth_date' => array( 'label' => 'Date de naissance', 'placeholder' => '1940, XXe s.' ),
		'_fdnp_death_date' => array( 'label' => 'Date de décès', 'placeholder' => 'facultatif' ),
		'_fdnp_place'      => array( 'label' => 'Pays / lieu', 'placeholder' => 'France, Mexique…' ),
		'_fdnp_group'      => array( 'label' => 'Groupe', 'placeholder' => 'Évêques & responsables' ),
		'_fdnp_color'      => array( 'label' => 'Couleur de la fiche', 'placeholder' => 'paper, flame, saffron, forest' ),
		'_fdnp_photo'      => array( 'label' => 'Photo (URL de secours)', 'placeholder' => 'https://…' ),
		'_fdnp_dates'      => array( 'label' => 'Dates affichées', 'placeholder' => '1919-2008' ),
	);
}

/**
 * Devine le pays / lieu à partir de la fonction ou de la biographie.
 *
 * @param string $text Texte.
 * @return string
 */
function fdnp_guess_place( $text ) {
	$map = array(
		'belge' => 'Belgique', 'camerounais' => 'Cameroun', 'américain' => 'États-Unis', 'polonais' => 'Pologne',
		'allemand' => 'Allemagne', 'irlandais' => 'Irlande', 'espagnol' => 'Espagne', 'italien' => 'Italie',
		'arménien' => 'Arménie', 'canadien' => 'Canada', 'portugais' => 'Portugal', 'argentin' => 'Argentine',
		'colombien' => 'Colombie', 'australien' => 'Australie', 'français' => 'France', 'française' => 'France',
		'mexicain' => 'Mexique', 'chilien' => 'Chili', 'brésilien' => 'Brésil', 'suisse' => 'Suisse',
		'néerlandais' => 'Pays-Bas', 'anglais' => 'Royaume-Uni', 'écossais' => 'Royaume-Uni', 'indien' => 'Inde',
		'libanais' => 'Liban', 'syrien' => 'Syrie', 'congolais' => 'République démocratique du Congo',
		'rwandais' => 'Rwanda', 'burkinabè' => 'Burkina Faso', 'béninois' => 'Bénin', 'ivoirien' => 'Côte d’Ivoire',
		'sénégalais' => 'Sénégal', 'malgache' => 'Madagascar', 'vietnamien' => 'Viêt Nam', 'chinois' => 'Chine',
		'japonais' => 'Japon', 'coréen' => 'Corée', 'philippin' => 'Philippines', 'ukrainien' => 'Ukraine',
		'russe' => 'Russie', 'autrichien' => 'Autriche', 'hongrois' => 'Hongrie', 'tchèque' => 'Tchéquie',
		'slovaque' => 'Slovaquie', 'croate' => 'Croatie', 'serbe' => 'Serbie', 'grec' => 'Grèce', 'turc' => 'Turquie',
		'égyptien' => 'Égypte', 'algérien' => 'Algérie', 'marocain' => 'Maroc', 'tunisien' => 'Tunisie',
		'nigérian' => 'Nigéria', 'sud-africain' => 'Afrique du Sud', 'néo-zélandais' => 'Nouvelle-Zélande',
	);
	$lower = mb_strtolower( (string) $text );
	foreach ( $map as $needle => $place ) {
		if ( false !== mb_strpos( $lower, $needle ) ) {
			return $place;
		}
	}
	return '';
}

/**
 * Champs dérivés d’une entrée de fdnp_personnages_data().
 *
 * @param array $entry Entrée.
 * @return array Métadonnées.
 */
function fdnp_personnage_derive_fields( $entry ) {
	$name  = isset( $entry['name'] ) ? trim( $entry['name'] ) : '';
	$title = isset( $entry['title'] ) ? $entry['title'] : '';
	$base  = $name;
	if ( '' === $title && preg_match( '/^(Mgr|Card\.|Père|Sœur|Sour|Mère|Dom|Abbé)\s+/iu', $name, $m ) ) {
		$title = $m[1];
	}
	if ( '' !== $title ) {
		$base = preg_replace( '/^' . preg_quote( $title, '/' ) . '\s+/iu', '', $base );
	}
	$first = $base;
	$last  = '';
	if ( 0 === mb_strpos( $base, '«' ) ) {
		$first = '';
		$last  = $base;
	} elseif ( preg_match( '/^([^\s]+)\s+(.+)$/u', $base, $m ) ) {
		$first = $m[1];
		$last  = $m[2];
	}
	$dates = isset( $entry['dates'] ) ? $entry['dates'] : '';
	$birth = '';
	$death = '';
	if ( preg_match( '/(\d{4})\s*[-–—]\s*(\d{4})/u', $dates, $m ) ) {
		$birth = $m[1];
		$death = $m[2];
	} elseif ( preg_match( '/(?:né en|née en|né au|née au)\s+(\d{4})/iu', $dates, $m ) ) {
		$birth = $m[1];
	} elseif ( preg_match( '/\b(1[89]\d{2}|20\d{2})\b/u', $dates, $m ) ) {
		$birth = $m[1];
	}
	$place = isset( $entry['place'] ) ? $entry['place'] : fdnp_guess_place( ( isset( $entry['role'] ) ? $entry['role'] : '' ) . ' ' . implode( ' ', (array) ( isset( $entry['bio'] ) ? $entry['bio'] : array() ) ) );
	return array(
		'_fdnp_title'      => $title,
		'_fdnp_first_name' => $first,
		'_fdnp_last_name'  => $last,
		'_fdnp_birth_date' => $birth,
		'_fdnp_death_date' => $death,
		'_fdnp_place'      => $place,
	);
}

/**
 * Boîte à onglets des champs Personnage dans l’administration.
 */
function fdnp_add_personnage_meta_boxes() {
	// L’édition structurée se fait dans la vue simple ; l’éditeur WordPress est réservé au contenu.
	if ( ! empty( $_GET['fdnp_wp_editor'] ) || ( function_exists( 'fdnp_personnage_in_wp_editor' ) && fdnp_personnage_in_wp_editor() ) ) {
		return;
	}
	add_meta_box( 'fdnp-personnage-fields', 'Champs du personnage', 'fdnp_render_personnage_meta_box', 'personnage', 'normal', 'high' );
	add_meta_box( 'fdnp-personnage-letters', 'Lettres liées', 'fdnp_render_personnage_letters_box', 'personnage', 'side', 'default' );
}
add_action( 'add_meta_boxes_personnage', 'fdnp_add_personnage_meta_boxes' );

/**
 * Rend la boîte des champs structurés.
 *
 * @param WP_Post $post Fiche.
 */
function fdnp_render_personnage_meta_box( $post ) {
	wp_nonce_field( 'fdnp_personnage_fields', 'fdnp_personnage_nonce' );
	echo '<div class="fdnp-admin-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 20px;">';
	foreach ( fdnp_personnage_meta_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<p style="margin:0;"><label for="' . esc_attr( $key ) . '" style="display:block;font-weight:600;margin-bottom:4px;">' . esc_html( $field['label'] ) . '</label>';
		echo '<input type="text" class="widefat" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '"></p>';
	}
	echo '</div>';
	echo '<p style="margin:14px 0 0;color:#646970;">Le titre de l’article sert de nom affiché (ex. « Père Michel Corteville »). La biographie se rédige dans l’éditeur ci-dessus.</p>';
}

/**
 * Rend la boîte des lettres liées.
 *
 * @param WP_Post $post Fiche.
 */
function fdnp_render_personnage_letters_box( $post ) {
	$ids = fdnp_personnage_letter_ids( $post->ID );
	echo '<p style="margin-top:0;color:#646970;">Cochez les lettres et documents liés à ce personnage.</p>';
	echo '<div style="max-height:340px;overflow:auto;border:1px solid #dcdcde;padding:8px 10px;">';
	foreach ( fdnp_get_parts() as $part ) {
		$part_label = 'intro' === $part['type'] ? 'Introduction' : $part['label'] . ' — ' . $part['short'];
		echo '<p style="margin:10px 0 4px;font-weight:700;">' . esc_html( $part_label ) . '</p>';
		foreach ( $part['chapters'] as $chapter ) {
			if ( ! empty( $chapter['name'] ) ) {
				echo '<p style="margin:8px 0 3px;font-weight:600;color:#50575e;">' . esc_html( $chapter['name'] ) . '</p>';
			}
			foreach ( $chapter['letters'] as $letter ) {
				$checked = in_array( (int) $letter->ID, $ids, true ) ? ' checked' : '';
				echo '<label style="display:block;margin:2px 0 2px 12px;font-size:12px;line-height:1.4;"><input type="checkbox" name="fdnp_letters[]" value="' . esc_attr( $letter->ID ) . '"' . $checked . '> ' . esc_html( fdnp_ref_label( $letter ) ) . ' — ' . esc_html( get_the_title( $letter ) ) . '</label>';
			}
		}
	}
	echo '</div>';
}

/**
 * Enregistre les champs Personnage.
 *
 * @param int $post_id ID.
 */
function fdnp_save_personnage_meta( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['fdnp_personnage_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fdnp_personnage_nonce'] ) ), 'fdnp_personnage_fields' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( fdnp_personnage_meta_fields() as $key => $field ) {
		if ( isset( $_POST[ $key ] ) ) {
			$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			if ( '_fdnp_photo' === $key ) {
				$value = esc_url_raw( $value );
			}
			update_post_meta( $post_id, $key, $value );
		}
	}
	$ids = array();
	if ( isset( $_POST['fdnp_letters'] ) && is_array( $_POST['fdnp_letters'] ) ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', wp_unslash( $_POST['fdnp_letters'] ) ) ) ) );
	}
	update_post_meta( $post_id, '_fdnp_letters', $ids ? ',' . implode( ',', $ids ) . ',' : '' );
}
add_action( 'save_post_personnage', 'fdnp_save_personnage_meta' );

/**
 * Complète les champs structurés des fiches existantes (mise à niveau du thème).
 */
function fdnp_upgrade_personnages_fields() {
	$data = fdnp_personnages_data();
	foreach ( $data as $entry ) {
		$post = get_page_by_path( $entry['slug'], OBJECT, 'personnage' );
		if ( ! $post ) {
			continue;
		}
		if ( isset( $entry['name'] ) && $entry['name'] !== $post->post_title && 'Père Michel Corteville' === $entry['name'] ) {
			wp_update_post( array( 'ID' => (int) $post->ID, 'post_title' => $entry['name'] ) );
		}
		$derived = fdnp_personnage_derive_fields( $entry );
		foreach ( $derived as $meta_key => $meta_value ) {
			if ( '' === $meta_value ) {
				continue;
			}
			$current = get_post_meta( $post->ID, $meta_key, true );
			if ( '' === $current || null === $current ) {
				update_post_meta( $post->ID, $meta_key, $meta_value );
			}
		}
	}
}
