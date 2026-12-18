<?php
/**
 * FDNP — fonctions d'affichage et données du recueil.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ordre des textes par chapitre (références T.x).
 *
 * @return array
 */
function fdnp_chapter_refs() {
	return array(
		'recueil-introduction'                  => array( 'T.36', 'T.43' ),
		'recueil-partie-1-chapitre-1'           => array( 'T.13', 'T.11', 'T.10', 'T.12', 'T.19', 'T.14', 'T.27', 'T.32', 'T.35' ),
		'recueil-partie-1-chapitre-2'           => array( 'T.18', 'T.20', 'T.25', 'T.26', 'T.29', 'T.30', 'T.33', 'T.34', 'T.48', 'T.51', 'T.55', 'T.56', 'T.41', 'T.69', 'T.75' ),
		'recueil-partie-1-chapitre-3'           => array( 'T.28', 'T.31', 'T.52', 'T.53', 'T.57', 'T.59', 'T.60', 'T.61' ),
		'recueil-partie-1-chapitre-4'           => array( 'T.38', 'T.42', 'T.44', 'T.54' ),
		'recueil-partie-1-chapitre-5'           => array( 'T.50', 'T.40' ),
		'recueil-partie-2-chapitre-1'           => array( 'T.16', 'T.9', 'T.39' ),
		'recueil-partie-2-chapitre-2'           => array( 'T.5', 'T.7' ),
		'recueil-partie-2-chapitre-3'           => array( 'T.17', 'T.8' ),
		'recueil-partie-2-chapitre-4'           => array( 'T.22' ),
		'recueil-partie-2-chapitre-5'           => array( 'T.37', 'T.4' ),
		'recueil-partie-2-chapitre-6'           => array( 'T.15', 'T.21' ),
		'recueil-partie-2-chapitre-7'           => array( 'T.24', 'T.1a', 'T.1b' ),
		'recueil-partie-3-chapitre-1'           => array( 'T.23', 'T.45', 'T.46', 'T.47', 'T.49', 'T.70', 'T.63' ),
		'recueil-partie-3-chapitre-2'           => array( 'T.3', 'T.2' ),
		'recueil-partie-3-chapitre-3'           => array( 'T.58', 'T.62', 'T.64', 'T.67', 'T.72', 'T.66', 'T.73', 'T.65', 'T.71', 'T.77' ),
	);
}

/**
 * Index de tous les textes par référence (T.x), mis en cache.
 *
 * @return array
 */
function fdnp_letters_by_ref() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = array();
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);
	foreach ( $posts as $post ) {
		$ref = fdnp_letter_ref( $post );
		if ( $ref ) {
			$index[ $ref ] = $post;
		}
	}
	return $index;
}

/**
 * Index des textes par identifiant.
 *
 * @return array
 */
function fdnp_letters_by_id() {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$index = array();
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
		)
	);
	foreach ( $posts as $post ) {
		$index[ $post->ID ] = $post;
	}
	return $index;
}

/**
 * Référence T.x d'un texte à partir de son slug.
 *
 * @param int|WP_Post $post Texte.
 * @return string
 */
function fdnp_letter_ref( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( preg_match( '/^t(\d+[ab]?)-/i', $post->post_name, $m ) ) {
		return 'T.' . strtolower( $m[1] );
	}
	return '';
}

/**
 * Année principale d'un texte.
 *
 * @param int|WP_Post $post Texte.
 * @return int
 */
function fdnp_letter_year( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$title = get_the_title( $post );
	if ( preg_match( '/\b(19\d{2}|20\d{2})\b/', $title, $m ) ) {
		return (int) $m[1];
	}
	// Textes sans année explicite dans le titre.
	$fallback = array( 't8-' => 1937 );
	foreach ( $fallback as $prefix => $year ) {
		if ( 0 === strpos( $post->post_name, $prefix ) ) {
			return $year;
		}
	}
	return 0;
}

/**
 * Texte formaté « T.63 ».
 *
 * @param int|WP_Post $post Texte.
 * @return string
 */
function fdnp_ref_label( $post ) {
	$ref = fdnp_letter_ref( $post );
	return $ref ? strtoupper( $ref ) : '';
}

/**
 * Structure complète du recueil : parties, chapitres et textes ordonnés.
 *
 * @return array
 */
function fdnp_get_parts() {
	static $parts = null;
	if ( null !== $parts ) {
		return $parts;
	}
	$parts   = array();
	$by_ref  = fdnp_letters_by_ref();
	$order   = fdnp_chapter_refs();

	$intro = get_category_by_slug( 'recueil-introduction' );
	if ( $intro ) {
		$letters = array();
		foreach ( $order['recueil-introduction'] as $ref ) {
			if ( isset( $by_ref[ $ref ] ) ) {
				$letters[] = $by_ref[ $ref ];
			}
		}
		$parts[] = array(
			'type'        => 'intro',
			'color'       => 'paper',
			'numeral'     => 'Intro',
			'name'        => $intro->name,
			'short_name'  => 'Introduction',
			'description' => $intro->description,
			'link'        => get_category_link( $intro ),
			'chapters'    => array(
				array(
					'term'    => $intro,
					'name'    => '',
					'description' => '',
					'letters' => $letters,
				),
			),
			'count'       => count( $letters ),
		);
	}

	$part_defs = array(
		array( 'slug' => 'recueil-partie-1', 'numeral' => 'I', 'label' => 'Première partie', 'short' => 'Suppliques à Rome', 'color' => 'flame' ),
		array( 'slug' => 'recueil-partie-2', 'numeral' => 'II', 'label' => 'Deuxième partie', 'short' => 'Religieuses étudiées à Rome', 'color' => 'saffron' ),
		array( 'slug' => 'recueil-partie-3', 'numeral' => 'III', 'label' => 'Troisième partie', 'short' => 'Évêques, écrivains, théologiens', 'color' => 'forest' ),
	);
	foreach ( $part_defs as $def ) {
		$term = get_category_by_slug( $def['slug'] );
		if ( ! $term ) {
			continue;
		}
		$children = get_categories(
			array(
				'parent'   => $term->term_id,
				'hide_empty' => false,
				'orderby'  => 'term_id',
				'order'    => 'ASC',
			)
		);
		$chapters = array();
		$total    = 0;
		foreach ( $children as $child ) {
			$letters = array();
			$refs    = isset( $order[ $child->slug ] ) ? $order[ $child->slug ] : array();
			foreach ( $refs as $ref ) {
				if ( isset( $by_ref[ $ref ] ) ) {
					$letters[] = $by_ref[ $ref ];
				}
			}
			$total += count( $letters );
			$chapters[] = array(
				'term'        => $child,
				'name'        => $child->name,
				'description' => $child->description,
				'letters'     => $letters,
			);
		}
		$parts[] = array(
			'type'        => 'part',
			'numeral'     => $def['numeral'],
			'label'       => $def['label'],
			'short'       => $def['short'],
			'color'       => $def['color'],
			'name'        => $term->name,
			'description' => $term->description,
			'link'        => get_category_link( $term ),
			'chapters'    => $chapters,
			'count'       => $total,
		);
	}
	return $parts;
}

/**
 * Toutes les années présentes dans le recueil, avec leur catégorie.
 *
 * @return array
 */
function fdnp_get_years() {
	static $years = null;
	if ( null !== $years ) {
		return $years;
	}
	$years = array();
	foreach ( fdnp_letters_by_ref() as $post ) {
		$year = fdnp_letter_year( $post );
		if ( ! $year ) {
			continue;
		}
		if ( ! isset( $years[ $year ] ) ) {
			$years[ $year ] = array(
				'year'  => $year,
				'count' => 0,
				'link'  => '',
			);
		}
		$years[ $year ]['count']++;
	}
	ksort( $years );
	foreach ( $years as $year => $data ) {
		$cat = get_term_by( 'slug', (string) $year, 'category' );
		if ( $cat ) {
			$years[ $year ]['link'] = get_category_link( $cat );
		}
	}
	return $years;
}

/**
 * Indique si une catégorie est une année (enfant de « Années »).
 *
 * @param WP_Term|null $term Terme.
 * @return bool
 */
function fdnp_is_year_term( $term ) {
	if ( ! $term || is_wp_error( $term ) ) {
		return false;
	}
	$parent = get_term_by( 'slug', 'annees', 'category' );
	return $parent && ( (int) $term->parent === (int) $parent->term_id || (int) $term->term_id === (int) $parent->term_id );
}

/**
 * URL d'une page par son slug.
 *
 * @param string $slug Slug.
 * @return string
 */
function fdnp_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}

/**
 * Éléments du menu principal.
 *
 * @return array
 */
function fdnp_get_nav_items() {
	$locations = get_nav_menu_locations();
	$items     = array();
	if ( ! empty( $locations['primary'] ) ) {
		$menu_items = wp_get_nav_menu_items( $locations['primary'] );
		if ( is_array( $menu_items ) ) {
			foreach ( $menu_items as $item ) {
				if ( (int) $item->menu_item_parent !== 0 ) {
					continue;
				}
				$url = $item->url;
				// Nettoie les anciennes URL de menu qui contiennent encore /index.php/.
				if ( false !== strpos( $url, '/index.php/' ) ) {
					$relative = wp_make_link_relative( $url );
					$url      = home_url( str_replace( '/index.php', '', $relative ) );
				}
				$items[] = array(
					'label' => $item->title,
					'url'   => $url,
					'desc'  => $item->description,
				);
			}
		}
	}
	if ( empty( $items ) ) {
		$items = array(
			array( 'label' => 'Accueil', 'url' => home_url( '/' ), 'desc' => 'Le recueil, en ouverture' ),
			array( 'label' => 'Sommaire', 'url' => fdnp_page_url( 'sommaire-des-lettres' ), 'desc' => '74 textes, par partie et par année' ),
			array( 'label' => 'Personnages', 'url' => fdnp_page_url( 'personnages' ), 'desc' => 'Celles et ceux qui ont écrit, plaidé, témoigné' ),
			array( 'label' => 'À propos', 'url' => fdnp_page_url( 'a-propos' ), 'desc' => 'Le projet, les sources, la chronologie' ),
			array( 'label' => 'FAQ', 'url' => fdnp_page_url( 'faq' ), 'desc' => 'Lire, comprendre, citer' ),
			array( 'label' => 'Contact', 'url' => fdnp_page_url( 'contact' ), 'desc' => 'Une question, une remarque, écrire au site' ),
		);
	}
	return $items;
}

/**
 * Fiches Personnages liées à un texte.
 *
 * @param int $post_id ID du texte.
 * @return WP_Post[]
 */
function fdnp_personnages_for_letter( $post_id ) {
	$all = get_posts(
		array(
			'post_type'      => 'personnage',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	$out = array();
	foreach ( $all as $perso ) {
		$ids = fdnp_personnage_letter_ids( $perso->ID );
		if ( in_array( (int) $post_id, $ids, true ) ) {
			$out[] = $perso;
		}
	}
	return $out;
}

/**
 * IDs des textes liés à une fiche Personnage.
 *
 * @param int $perso_id ID de la fiche.
 * @return int[]
 */
function fdnp_personnage_letter_ids( $perso_id ) {
	$raw = get_post_meta( $perso_id, '_fdnp_letters', true );
	if ( ! $raw ) {
		return array();
	}
	return array_values( array_filter( array_map( 'intval', explode( ',', trim( $raw, ',' ) ) ) ) );
}

/**
 * Initiales à partir d'un nom.
 *
 * @param string $name Nom.
 * @return string
 */
function fdnp_initials( $name ) {
	$name = remove_accents( $name );
	$name = preg_replace( '/^(Mgr|Card\.|Père|Sœur|Mère|Dom|R\.P\.|Abbé)\s+/i', '', $name );
	$parts = preg_split( '/\s+/', trim( $name ) );
	$out   = '';
	foreach ( $parts as $part ) {
		if ( $part && ctype_alpha( $part[0] ) ) {
			$out .= strtoupper( $part[0] );
			if ( strlen( $out ) >= 2 ) {
				break;
			}
		}
	}
	return $out ? $out : 'FD';
}

/**
 * Rendu d'une carte Personnage (entièrement cliquable).
 *
 * @param WP_Post $perso Fiche.
 * @param string  $class Classe supplémentaire.
 */
/**
 * Photo canonique d’un Personnage.
 * Priorité : image mise en avant (emplacement photo de la fiche), puis ancienne
 * URL _fdnp_photo, puis photo fournie par les données du thème.
 *
 * @param int|WP_Post $perso Fiche ou ID.
 * @param string      $size  Taille d’image demandée.
 * @return string URL de la photo (vide si aucune photo ou photo retirée).
 */
function fdnp_personnage_photo_url( $perso, $size = 'fdnp-portrait' ) {
	$id = $perso instanceof WP_Post ? (int) $perso->ID : (int) $perso;
	if ( ! $id ) {
		return '';
	}
	if ( '1' === (string) get_post_meta( $id, '_fdnp_photo_hidden', true ) ) {
		return '';
	}
	if ( has_post_thumbnail( $id ) ) {
		$thumb = get_the_post_thumbnail_url( $id, $size );
		if ( $thumb ) {
			return $thumb;
		}
	}
	$legacy = get_post_meta( $id, '_fdnp_photo', true );
	if ( $legacy ) {
		return $legacy;
	}
	static $theme_photos = null;
	if ( null === $theme_photos ) {
		$theme_photos = array();
		if ( function_exists( 'fdnp_personnages_data' ) ) {
			foreach ( fdnp_personnages_data() as $entry ) {
				if ( empty( $entry['slug'] ) || empty( $entry['photo'] ) ) {
					continue;
				}
				$url = $entry['photo'];
				if ( 0 === strpos( $url, 'theme:' ) ) {
					$url = get_template_directory_uri() . '/' . substr( $url, 6 );
				}
				$theme_photos[ $entry['slug'] ] = $url;
			}
		}
	}
	$slug = get_post_field( 'post_name', $id );
	return ( $slug && isset( $theme_photos[ $slug ] ) ) ? $theme_photos[ $slug ] : '';
}

function fdnp_personnage_card( $perso, $class = '' ) {
	$role   = get_post_meta( $perso->ID, '_fdnp_role', true );
	$dates  = get_post_meta( $perso->ID, '_fdnp_dates', true );
	$photo  = fdnp_personnage_photo_url( $perso );
	$color  = get_post_meta( $perso->ID, '_fdnp_color', true );
	$color  = $color ? $color : 'paper';
	$ids    = fdnp_personnage_letter_ids( $perso->ID );
	?>
	<a class="perso-card perso-card--<?php echo esc_attr( $color ); ?> <?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( get_permalink( $perso ) ); ?>">
		<span class="perso-card__media">
			<?php if ( $photo ) : ?>
				<img src="<?php echo esc_url( $photo ); ?>" alt="<?php echo esc_attr( $perso->post_title ); ?>" loading="lazy" decoding="async">
			<?php else : ?>
				<span class="perso-card__initials" aria-hidden="true"><?php echo esc_html( fdnp_initials( $perso->post_title ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="perso-card__body">
			<span class="perso-card__name"><?php echo esc_html( $perso->post_title ); ?></span>
			<?php if ( $role ) : ?><span class="perso-card__role"><?php echo esc_html( $role ); ?></span><?php endif; ?>
			<span class="perso-card__meta"><?php echo $dates ? esc_html( $dates ) . ' · ' : ''; ?><?php echo count( $ids ); ?> texte<?php echo count( $ids ) > 1 ? 's' : ''; ?></span>
		</span>
		<span class="perso-card__arrow" aria-hidden="true">→</span>
	</a>
	<?php
}

/**
 * Logotype : une croix simple.
 *
 * @param string $class Classe CSS.
 */
function fdnp_cross( $class = 'cross' ) {
	?>
	<svg class="<?php echo esc_attr( $class ); ?>" viewBox="0 0 40 56" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path class="cross__v" d="M20 2v52" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="square"/><path class="cross__h" d="M4 18h32" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="square"/></svg>
	<?php
}

/**
 * Petites icônes linéaires.
 *
 * @param string $name Nom.
 * @return string
 */
function fdnp_icon( $name ) {
	$icons = array(
		'mail'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>',
		'link'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.2 1.2"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1.2-1.2"/></svg>',
		'github' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 19c-4 1.2-4-2-5.5-2.5M15 21v-3.3c0-1 .1-1.4-.5-2 2.5-.3 5.2-1.3 5.2-5.8a4.5 4.5 0 0 0-1.3-3.1 4.2 4.2 0 0 0-.1-3.1s-1-.3-3.4 1.3a11.5 11.5 0 0 0-6 0C6.5 3.4 5.4 3.7 5.4 3.7a4.2 4.2 0 0 0-.1 3.1A4.5 4.5 0 0 0 4 9.9c0 4.5 2.7 5.5 5.2 5.8-.5.5-.5 1-.5 2V21"/></svg>',
		'whatsapp' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 11.7a8 8 0 0 1-11.9 7L4 20l1.3-4A8 8 0 1 1 20 11.7Z"/><path d="M9 8.7c.2-.4.4-.4.7-.4h.4c.2 0 .4 0 .5.4l.6 1.5c.1.2 0 .4-.1.6l-.5.6c-.1.2-.2.3 0 .6.5.8 1.2 1.5 2.1 2 .3.2.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.5.7c.3.1.4.3.4.5 0 .7-.5 1.6-1.2 1.8-.6.2-1.4.3-4-.9-3-1.5-4.6-4.2-4.6-5.7 0-.9.3-1.6.7-2.1Z"/></svg>',
		'x'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4.5 4.5h4.2l10.8 15h-4.2zM19.2 4.5l-6.1 6.9M10.8 19.5l6.4-7.4"/></svg>',
		'facebook' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M14.5 8.5h2.3V5h-2.4c-2.1 0-3.4 1.4-3.4 3.5v1.7H8.5v3H11V20h3.2v-6.8h2.4l.4-3h-2.8V9c0-.4.1-.5.3-.5Z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * URL courante.
 *
 * @return string
 */
function fdnp_current_url() {
	global $wp;
	return home_url( add_query_arg( array(), $wp->request ?? '' ) );
}

/**
 * Identifiants ordonnés des textes d'une catégorie (partie, chapitre, année).
 *
 * @param string $slug Slug de catégorie.
 * @return int[]
 */
function fdnp_ordered_ids_for_category( $slug ) {
	if ( empty( $slug ) ) {
		return array();
	}
	$all_refs = array();
	foreach ( fdnp_chapter_refs() as $refs ) {
		$all_refs = array_merge( $all_refs, $refs );
	}
	$refs = array();
	$map  = fdnp_chapter_refs();
	if ( in_array( $slug, array( 'recueil-des-demandes', 'annees' ), true ) ) {
		$refs = $all_refs;
	} elseif ( isset( $map[ $slug ] ) ) {
		$refs = $map[ $slug ];
	} else {
		// Partie : concatène ses chapitres.
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( $term ) {
			$children = get_categories( array( 'parent' => $term->term_id, 'hide_empty' => false, 'orderby' => 'term_id', 'order' => 'ASC' ) );
			foreach ( $children as $child ) {
				$map = fdnp_chapter_refs();
				if ( isset( $map[ $child->slug ] ) ) {
					$refs = array_merge( $refs, $map[ $child->slug ] );
				}
			}
		}
	}
	$by_ref = fdnp_letters_by_ref();
	$ids    = array();
	foreach ( $refs as $ref ) {
		if ( isset( $by_ref[ $ref ] ) ) {
			$ids[] = (int) $by_ref[ $ref ]->ID;
		}
	}

	// Catégorie d'année : filtre par année.
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term && ctype_digit( $slug ) ) {
		$ids = array_values(
			array_filter(
				$ids,
				function ( $id ) use ( $term ) {
					$post = get_post( $id );
					return $post && has_category( (int) $term->term_id, $post );
				}
			)
		);
	}
	return $ids;
}

/**
 * Pagination sobre.
 *
 * @param WP_Query $query Requête.
 */
function fdnp_pagination( $query ) {
	if ( ! $query || $query->max_num_pages <= 1 ) {
		return;
	}
	$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	$links = paginate_links(
		array(
			'total'     => (int) $query->max_num_pages,
			'current'   => $paged,
			'prev_text' => '← Précédent',
			'next_text' => 'Suivant →',
			'type'      => 'array',
			'mid_size'  => 1,
		)
	);
	if ( empty( $links ) ) {
		return;
	}
	echo '<nav class="pagination" aria-label="Pagination">';
	foreach ( $links as $link ) {
		echo '<span class="pagination__item">' . $link . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</nav>';
}

/**
 * Temps de lecture estimé.
 *
 * @param int|WP_Post $post Texte.
 * @return int
 */
function fdnp_reading_time( $post ) {
	$post = get_post( $post );
	$words = $post ? str_word_count( wp_strip_all_tags( $post->post_content ) ) : 0;
	return max( 1, (int) ceil( $words / 170 ) );
}
