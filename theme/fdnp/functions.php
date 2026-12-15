<?php
/**
 * FDNP — fonctions du thème.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FDNP_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/setup.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/personnages-data.php';

/**
 * Réglages du thème.
 */
function fdnp_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 80, 'flex-height' => true, 'flex-width' => true ) );

	register_nav_menus(
		array(
			'primary' => __( 'Navigation principale', 'fdnp' ),
		)
	);

	// Images éditoriales.
	add_image_size( 'fdnp-portrait', 900, 1100, true );
	add_image_size( 'fdnp-wide', 1800, 1100, true );
}
add_action( 'after_setup_theme', 'fdnp_theme_setup' );

/**
 * Styles et scripts.
 */
function fdnp_enqueue_assets() {
	$css_path = get_template_directory() . '/assets/css/main.css';
	$js_path  = get_template_directory() . '/assets/js/main.js';

	// Typographies : EB Garamond (display, menus, boutons), Poppins (interface), IM Fell DW Pica (lettres).
	wp_enqueue_style(
		'fdnp-fonts',
		'https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400..800;1,400..800&family=IM+Fell+DW+Pica:ital@0;1&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400&display=swap',
		array(),
		null
	);

	wp_enqueue_style( 'fdnp-rolly', get_template_directory_uri() . '/assets/vendor/rolly.css', array(), '0.4.0' );
	wp_enqueue_style( 'fdnp-splide', get_template_directory_uri() . '/assets/vendor/splide.min.css', array(), '4.1.4' );
	wp_enqueue_style( 'fdnp-main', get_template_directory_uri() . '/assets/css/main.css', array( 'fdnp-fonts', 'fdnp-rolly', 'fdnp-splide' ), file_exists( $css_path ) ? filemtime( $css_path ) : FDNP_VERSION );

	// GSAP (CDN) + Splide + Rolly (local) + script du thème.
	wp_enqueue_script( 'fdnp-gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', array(), '3.12.5', true );
	wp_enqueue_script( 'fdnp-splide', get_template_directory_uri() . '/assets/vendor/splide.min.js', array(), '4.1.4', true );
	if ( is_front_page() ) {
		wp_enqueue_script( 'fdnp-rolly', get_template_directory_uri() . '/assets/vendor/rolly.min.js', array(), '0.4.0', true );
	}
	wp_enqueue_script( 'fdnp-main', get_template_directory_uri() . '/assets/js/main.js', array( 'fdnp-gsap', 'fdnp-splide' ), file_exists( $js_path ) ? filemtime( $js_path ) : FDNP_VERSION, true );
	wp_localize_script(
		'fdnp-main',
		'fdnpData',
		array(
			'homeUrl'  => esc_url_raw( home_url( '/' ) ),
			'isFront'  => is_front_page(),
			'ajaxUrl'  => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'copyText' => __( 'Lien copié', 'fdnp' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'fdnp_enqueue_assets' );

/**
 * Retire les styles inline historiques du contenu des lettres et ajoute des classes éditoriales.
 *
 * @param string $content Contenu.
 * @return string
 */
function fdnp_letter_content_filter( $content ) {
	if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	// Supprime les attributs style des paragraphes et titres hérités de l'ancienne mise en page.
	$content = preg_replace( '/<(p|h[1-6])([^>]*?)\sstyle="[^"]*"([^>]*)>/i', '<$1$2$3>', $content );

	// Classe les deux premiers paragraphes (référence + présentation).
	$count = 0;
	$content = preg_replace_callback(
		'/<p(\s[^>]*)?>/i',
		function ( $matches ) use ( &$count ) {
			$count++;
			if ( 1 === $count ) {
				return '<p class="letter-kicker"' . ( isset( $matches[1] ) ? $matches[1] : '' ) . '>';
			}
			if ( 2 === $count ) {
				return '<p class="letter-intro"' . ( isset( $matches[1] ) ? $matches[1] : '' ) . '>';
			}
			return $matches[0];
		},
		$content
	);

	// Les images et signatures de bas de page.
	$content = str_replace( '<figure class="wp-block-image size-large">', '<figure class="wp-block-image size-large letter-figure">', $content );

	return $content;
}
add_filter( 'the_content', 'fdnp_letter_content_filter', 15 );

/**
 * Longueur d'extrait.
 *
 * @param int $length Longueur.
 * @return int
 */
function fdnp_excerpt_length( $length ) {
	return is_admin() ? $length : 24;
}
add_filter( 'excerpt_length', 'fdnp_excerpt_length' );

/**
 * Suite de l'extrait.
 *
 * @param string $more Suite.
 * @return string
 */
function fdnp_excerpt_more( $more ) {
	return is_admin() ? $more : '…';
}
add_filter( 'excerpt_more', 'fdnp_excerpt_more' );

/**
 * Enregistre les emails de la newsletter.
 */
function fdnp_handle_newsletter() {
	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect = remove_query_arg( array( 'fdnp_newsletter' ), $redirect );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( isset( $_POST['fdnp_consent'] ) && ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'fdnp_newsletter', 'error', $redirect ) . '#footer-newsletter' );
		exit;
	}

	$subscribers = get_option( 'fdnp_newsletter_subscribers', array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}
	if ( ! in_array( $email, $subscribers, true ) ) {
		$subscribers[] = $email;
		update_option( 'fdnp_newsletter_subscribers', $subscribers, false );
	}

	wp_safe_redirect( add_query_arg( 'fdnp_newsletter', 'ok', $redirect ) . '#footer-newsletter' );
	exit;
}
add_action( 'admin_post_nopriv_fdnp_newsletter', 'fdnp_handle_newsletter' );
add_action( 'admin_post_fdnp_newsletter', 'fdnp_handle_newsletter' );
