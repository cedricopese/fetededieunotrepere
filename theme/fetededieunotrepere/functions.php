<?php
/**
 * Fête de Dieu Notre Père — fonctions du thème.
 *
 * @package fetededieunotrepere
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FDNP_THEME_VERSION', '1.0.0' );

/**
 * Réglages de base du thème.
 */
function fdnp_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_editor_style( 'assets/css/site.css' );
}
add_action( 'after_setup_theme', 'fdnp_setup' );

/**
 * Feuilles de style et script du thème.
 */
function fdnp_enqueue_assets() {
	$css_path = get_template_directory() . '/assets/css/site.css';
	$js_path  = get_template_directory() . '/assets/js/theme.js';

	wp_enqueue_style(
		'fdnp-site',
		get_template_directory_uri() . '/assets/css/site.css',
		array(),
		file_exists( $css_path ) ? filemtime( $css_path ) : FDNP_THEME_VERSION
	);

	if ( file_exists( $js_path ) ) {
		wp_enqueue_script(
			'fdnp-theme',
			get_template_directory_uri() . '/assets/js/theme.js',
			array(),
			filemtime( $js_path ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'fdnp_enqueue_assets', 20 );

/**
 * Retourne l'identifiant de la navigation principale du thème.
 *
 * @return int
 */
function fdnp_navigation_id() {
	$nav_id = (int) get_option( 'fdnp_primary_navigation_id', 0 );
	if ( $nav_id && 'wp_navigation' === get_post_type( $nav_id ) && 'publish' === get_post_status( $nav_id ) ) {
		return $nav_id;
	}
	return 0;
}

/**
 * Injecte la navigation principale dans le bloc core/navigation.
 *
 * @param array    $parsed_block Bloc analysé.
 * @param array    $source_block Bloc source.
 * @param WP_Block $parent_block Bloc parent.
 * @return array
 */
function fdnp_filter_navigation_block( $parsed_block, $source_block, $parent_block ) {
	if ( isset( $parsed_block['blockName'] ) && 'core/navigation' === $parsed_block['blockName'] ) {
		$nav_id = fdnp_navigation_id();
		if ( $nav_id ) {
			$parsed_block['attrs']['ref'] = $nav_id;
		}
	}
	return $parsed_block;
}
add_filter( 'render_block_data', 'fdnp_filter_navigation_block', 10, 3 );

/**
 * Remplace les jetons {{home}}, {{page:slug}} et {{cat:slug}} dans les blocs HTML.
 *
 * @param string $content Contenu HTML.
 * @return string
 */
function fdnp_replace_tokens( $content ) {
	if ( false === strpos( $content, '{{' ) ) {
		return $content;
	}

	$replacements = array(
		'{{home}}' => esc_url( home_url( '/' ) ),
	);

	foreach ( array( 'accueil', 'sommaire-des-lettres', 'a-propos', 'faq' ) as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		$url  = $page ? get_permalink( $page ) : home_url( '/index.php/' . $slug . '/' );
		$replacements[ '{{page:' . $slug . '}}' ] = esc_url( $url );
	}

	foreach ( array( 'recueil-partie-1', 'recueil-partie-2', 'recueil-partie-3', 'recueil-introduction' ) as $slug ) {
		$term = get_category_by_slug( $slug );
		$url  = $term ? get_category_link( $term->term_id ) : home_url( '/index.php/category/recueil-des-demandes/' . $slug . '/' );
		$replacements[ '{{cat:' . $slug . '}}' ] = esc_url( $url );
	}

	return strtr( $content, $replacements );
}

/**
 * Filtre les blocs HTML pour y remplacer les jetons dynamiques.
 *
 * @param string $block_content Contenu du bloc.
 * @param array  $block         Bloc.
 * @return string
 */
function fdnp_filter_html_block( $block_content, $block ) {
	if ( is_string( $block_content ) && false !== strpos( $block_content, '{{' ) ) {
		return fdnp_replace_tokens( $block_content );
	}
	return $block_content;
}
add_filter( 'render_block_core/html', 'fdnp_filter_html_block', 10, 2 );

/**
 * Crée ou met à jour la navigation principale du thème.
 *
 * @param array $ids Identifiants des pages par slug.
 */
function fdnp_ensure_navigation( $ids = array() ) {
	if ( empty( $ids ) ) {
		foreach ( array( 'accueil', 'sommaire-des-lettres', 'a-propos', 'faq' ) as $slug ) {
			$page = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $page ) {
				$ids[ $slug ] = (int) $page->ID;
			}
		}
	}

	if ( fdnp_navigation_id() ) {
		return;
	}

	$links = array(
		array( 'label' => 'Accueil', 'url' => home_url( '/' ) ),
		array( 'label' => 'Sommaire', 'url' => ! empty( $ids['sommaire-des-lettres'] ) ? get_permalink( $ids['sommaire-des-lettres'] ) : home_url( '/index.php/sommaire-des-lettres/' ) ),
		array( 'label' => 'À propos', 'url' => ! empty( $ids['a-propos'] ) ? get_permalink( $ids['a-propos'] ) : home_url( '/index.php/a-propos/' ) ),
		array( 'label' => 'FAQ', 'url' => ! empty( $ids['faq'] ) ? get_permalink( $ids['faq'] ) : home_url( '/index.php/faq/' ) ),
	);

	$blocks = '';
	foreach ( $links as $link ) {
		$attrs   = array(
			'label' => $link['label'],
			'url'   => $link['url'],
			'kind'  => 'custom',
		);
		$blocks .= '<!-- wp:navigation-link ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE ) . ' /-->' . "\n";
	}

	$existing = get_page_by_path( 'navigation-principale', OBJECT, 'wp_navigation' );
	if ( $existing ) {
		$nav_id = (int) $existing->ID;
		wp_update_post(
			array(
				'ID'           => $nav_id,
				'post_status'  => 'publish',
				'post_content' => wp_slash( $blocks ),
			)
		);
	} else {
		$nav_id = wp_insert_post(
			array(
				'post_type'    => 'wp_navigation',
				'post_status'  => 'publish',
				'post_title'   => 'Navigation principale',
				'post_name'    => 'navigation-principale',
				'post_content' => wp_slash( $blocks ),
			),
			true
		);
	}

	if ( ! is_wp_error( $nav_id ) && $nav_id ) {
		update_option( 'fdnp_primary_navigation_id', (int) $nav_id );
	}
}

/**
 * Installe l'emblème du site comme icône si aucune icône n'est définie.
 */
function fdnp_ensure_site_icon() {
	if ( (int) get_option( 'site_icon' ) ) {
		return;
	}

	$source = get_template_directory() . '/assets/images/embleme.png';
	if ( ! file_exists( $source ) ) {
		return;
	}

	$upload = wp_upload_bits( 'embleme-fete-de-dieu-notre-pere.png', null, file_get_contents( $source ) );
	if ( ! empty( $upload['error'] ) ) {
		return;
	}

	$filetype   = wp_check_filetype( $upload['file'] );
	$attachment = array(
		'post_mime_type' => $filetype['type'],
		'post_title'     => 'Emblème — Fête de Dieu Notre Père',
		'post_content'   => '',
		'post_status'    => 'inherit',
	);
	$attach_id  = wp_insert_attachment( $attachment, $upload['file'] );
	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	wp_update_attachment_metadata( $attach_id, $attach_data );
	update_option( 'site_icon', (int) $attach_id );
}

/**
 * Installe les pages de démonstration, la navigation et les réglages de base.
 * Les pages existantes ne sont jamais écrasées.
 */
function fdnp_setup_site_content() {
	$title = get_option( 'blogname' );
	if ( ! $title || in_array( $title, array( 'Site Web', 'My WordPress Site', 'Mon site WordPress', 'WordPress' ), true ) ) {
		update_option( 'blogname', 'Fête de Dieu Notre Père' );
	}

	$description = get_option( 'blogdescription' );
	if ( ! $description || in_array( $description, array( 'Un autre site WordPress', 'Just another WordPress site', 'Un site utilisant WordPress' ), true ) ) {
		update_option( 'blogdescription', 'Recueil de lettres et de documents' );
	}

	$definitions = array(
		'accueil'              => array( 'title' => 'Accueil', 'order' => 1 ),
		'sommaire-des-lettres' => array( 'title' => 'Sommaire des lettres (T.1 à T.77)', 'order' => 2 ),
		'a-propos'             => array( 'title' => 'À propos', 'order' => 3 ),
		'faq'                  => array( 'title' => 'FAQ', 'order' => 4 ),
	);

	$meta      = array();
	$meta_file = get_template_directory() . '/inc/demo-content/pages-meta.json';
	if ( file_exists( $meta_file ) ) {
		$decoded = json_decode( file_get_contents( $meta_file ), true );
		if ( is_array( $decoded ) && ! empty( $decoded['pages'] ) ) {
			$meta = $decoded['pages'];
		}
	}

	$ids     = array();
	$created = array();

	foreach ( $definitions as $slug => $info ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			$ids[ $slug ] = (int) $existing->ID;
			continue;
		}

		$file    = get_template_directory() . '/inc/demo-content/' . $slug . '.html';
		$content = file_exists( $file ) ? file_get_contents( $file ) : '';
		$page_meta = isset( $meta[ $slug ] ) && is_array( $meta[ $slug ] ) ? $meta[ $slug ] : array();

		$postarr = array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => isset( $page_meta['title'] ) ? $page_meta['title'] : $info['title'],
			'post_name'      => $slug,
			'post_content'   => wp_slash( $content ),
			'post_excerpt'   => wp_slash( isset( $page_meta['excerpt'] ) ? $page_meta['excerpt'] : '' ),
			'menu_order'     => isset( $page_meta['menu_order'] ) ? (int) $page_meta['menu_order'] : (int) $info['order'],
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		);

		$id = wp_insert_post( $postarr, true );
		if ( ! is_wp_error( $id ) && $id ) {
			$ids[ $slug ]     = (int) $id;
			$created[ $slug ] = (int) $id;
			if ( ! empty( $page_meta['template'] ) ) {
				update_post_meta( $id, '_wp_page_template', $page_meta['template'] );
			}
		}
	}

	// Réécrit les liens internes des pages nouvellement créées vers les permaliens du site.
	if ( ! empty( $created ) ) {
		foreach ( $created as $id ) {
			$old = get_post_field( 'post_content', $id );
			$new = $old;
			foreach ( array( 'accueil', 'sommaire-des-lettres', 'a-propos', 'faq' ) as $target ) {
				if ( empty( $ids[ $target ] ) ) {
					continue;
				}
				$url = get_permalink( $ids[ $target ] );
				$new = str_replace( '/index.php/' . $target . '/#', $url . '#', $new );
				$new = str_replace( '/index.php/' . $target . '/', $url, $new );
			}
			if ( $new !== $old ) {
				wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $new ) ) );
			}
		}
	}

	if ( ! empty( $ids['accueil'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['accueil'] );
	}
	if ( 10 === (int) get_option( 'posts_per_page' ) ) {
		update_option( 'posts_per_page', 12 );
	}

	fdnp_ensure_navigation( $ids );
	fdnp_ensure_site_icon();
}

/**
 * À l'activation du thème : contenu de démonstration et règles de réécriture.
 */
function fdnp_after_switch_theme() {
	fdnp_setup_site_content();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'fdnp_after_switch_theme' );
