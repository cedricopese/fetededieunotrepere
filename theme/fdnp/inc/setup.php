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
	}
}
