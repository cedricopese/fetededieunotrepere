<?php
/**
 * FDNP — Splide géant des lettres : navigation, préchargement et rendu des slides.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Séquence ordonnée de toutes les lettres du recueil.
 *
 * @return array<int,array{id:int,ref:string,title:string,url:string}>
 */
function fdnp_letter_nav_sequence() {
	static $sequence = null;
	if ( null !== $sequence ) {
		return $sequence;
	}
	$sequence = array();
	$seen     = array();
	foreach ( fdnp_get_parts() as $part ) {
		foreach ( $part['chapters'] as $chapter ) {
			foreach ( $chapter['letters'] as $letter ) {
				$id = (int) $letter->ID;
				if ( isset( $seen[ $id ] ) ) {
					continue;
				}
				$seen[ $id ] = true;
				$sequence[]  = array(
					'id'    => $id,
					'ref'   => fdnp_ref_label( $letter ),
					'title' => get_the_title( $letter ),
					'url'   => get_permalink( $letter ),
				);
			}
		}
	}
	return $sequence;
}

/**
 * Position d'une lettre et voisines précédente / suivante.
 *
 * @param int $post_id ID de la lettre.
 * @return array
 */
function fdnp_letter_nav_meta( $post_id ) {
	$post_id  = (int) $post_id;
	$sequence = fdnp_letter_nav_sequence();
	$index    = 0;
	$current  = null;
	foreach ( $sequence as $i => $item ) {
		if ( (int) $item['id'] === $post_id ) {
			$index   = $i;
			$current = $item;
			break;
		}
	}
	if ( ! $current ) {
		$current = array(
			'id'    => $post_id,
			'ref'   => fdnp_ref_label( $post_id ),
			'title' => get_the_title( $post_id ),
			'url'   => get_permalink( $post_id ),
		);
	}
	return array(
		'index'   => $index,
		'total'   => count( $sequence ),
		'current' => $current,
		'prev'    => $index > 0 && isset( $sequence[ $index - 1 ] ) ? $sequence[ $index - 1 ] : null,
		'next'    => isset( $sequence[ $index + 1 ] ) ? $sequence[ $index + 1 ] : null,
	);
}

/**
 * Contexte éditorial d'une lettre (année, chapitre, personnages, textes liés).
 *
 * @param int $post_id ID de la lettre.
 * @return array
 */
function fdnp_letter_context( $post_id ) {
	$post_id  = (int) $post_id;
	$post     = get_post( $post_id );
	$year     = fdnp_letter_year( $post_id );
	$ref      = fdnp_ref_label( $post_id );
	$figures  = fdnp_personnages_for_letter( $post_id );
	$year_cat = $year ? get_term_by( 'slug', (string) $year, 'category' ) : null;

	$chapter = null;
	$part    = null;
	$all_cats = get_the_category( $post_id );
	foreach ( $all_cats as $cat ) {
		if ( fdnp_is_year_term( $cat ) ) {
			continue;
		}
		if ( $cat->parent ) {
			$parent = get_term( $cat->parent, 'category' );
			if ( $parent && 'recueil-des-demandes' !== $parent->slug ) {
				$chapter = $cat;
				$part    = $parent;
			}
		}
	}

	$related = array();
	foreach ( fdnp_get_parts() as $part_data ) {
		foreach ( $part_data['chapters'] as $chapter_data ) {
			foreach ( $chapter_data['letters'] as $letter ) {
				if ( (int) $letter->ID === $post_id ) {
					continue;
				}
				$score = 0;
				if ( $year && fdnp_letter_year( $letter ) === $year ) {
					$score += 3;
				}
				if ( $chapter && in_array( $chapter->term_id, wp_get_post_categories( $letter->ID ), true ) ) {
					$score += 2;
				}
				if ( $score > 0 ) {
					$related[] = array( 'post' => $letter, 'score' => $score );
				}
			}
		}
	}
	usort(
		$related,
		function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);
	$related = array_slice( $related, 0, 6 );

	return array(
		'post'     => $post,
		'year'     => $year,
		'ref'      => $ref,
		'figures'  => $figures,
		'year_cat' => $year_cat,
		'chapter'  => $chapter,
		'part'     => $part,
		'related'  => $related,
	);
}

/**
 * Rend le HTML d'une slide de lettre complète.
 *
 * @param int $post_id ID de la lettre.
 * @return string
 */
function fdnp_render_letter_slide_html( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	$previous_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
	$GLOBALS['fdnp_letter_slide_render'] = true;
	$GLOBALS['post'] = $post;
	setup_postdata( $post );
	ob_start();
	get_template_part( 'template-parts/letter-slide', null, array( 'post' => $post ) );
	$html = ob_get_clean();
	$GLOBALS['fdnp_letter_slide_render'] = false;
	$GLOBALS['post'] = $previous_post;
	if ( $previous_post ) {
		setup_postdata( $previous_post );
	}
	return $html;
}

/**
 * Rend le HTML des sections complémentaires (personnages + autres lettres).
 *
 * @param int $post_id ID de la lettre.
 * @return string
 */
function fdnp_render_letter_extras_html( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return '';
	}
	$previous_post = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
	$GLOBALS['post'] = $post;
	setup_postdata( $post );
	ob_start();
	get_template_part( 'template-parts/letter-extras', null, array( 'post' => $post ) );
	$html = ob_get_clean();
	$GLOBALS['post'] = $previous_post;
	if ( $previous_post ) {
		setup_postdata( $previous_post );
	}
	return trim( $html );
}

/**
 * Route REST : slide d'une lettre (utilisée pour précharger les voisines).
 */
function fdnp_register_letter_slide_route() {
	register_rest_route(
		'fdnp/v1',
		'/letter/(?P<id>\d+)',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'fdnp_rest_letter_slide',
		)
	);
}
add_action( 'rest_api_init', 'fdnp_register_letter_slide_route' );

/**
 * Réponse REST d'une slide de lettre.
 *
 * @param WP_REST_Request $request Requête.
 * @return WP_REST_Response|WP_Error
 */
function fdnp_rest_letter_slide( $request ) {
	$id   = (int) $request['id'];
	$post = get_post( $id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'fdnp_letter_not_found', 'Lettre introuvable.', array( 'status' => 404 ) );
	}
	$html   = fdnp_render_letter_slide_html( $id );
	$extras = fdnp_render_letter_extras_html( $id );
	return rest_ensure_response(
		array(
			'meta'   => fdnp_letter_nav_meta( $id ),
			'html'   => $html,
			'extras' => $extras,
		)
	);
}

/**
 * Marqueur pour autoriser les filtres de contenu lors du rendu des slides.
 *
 * @return bool
 */
function fdnp_is_rendering_letter_slide() {
	return ! empty( $GLOBALS['fdnp_letter_slide_render'] );
}
