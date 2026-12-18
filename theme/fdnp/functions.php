<?php
/**
 * FDNP — fonctions du thème.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FDNP_VERSION', '1.6.11' );

require_once get_template_directory() . '/inc/setup.php';
require_once get_template_directory() . '/inc/features.php';
require_once get_template_directory() . '/inc/section-colors.php';
require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/personnages-data.php';
require_once get_template_directory() . '/inc/letter-slider.php';
require_once get_template_directory() . '/inc/personnage-admin.php';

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

	// Typographies actives : Google Fonts et Fontshare chargées dynamiquement selon les réglages.
	$typo  = fdnp_get_typography();
	$seen  = array();
	$count = 0;
	foreach ( $typo as $group ) {
		$family = isset( $group['family'] ) ? $group['family'] : '';
		if ( '' === $family || isset( $seen[ $family ] ) ) {
			continue;
		}
		$seen[ $family ] = true;
		$font_url        = fdnp_font_url( $family );
		if ( $font_url ) {
			$count++;
			wp_enqueue_style( 'fdnp-font-' . $count . '-' . substr( md5( $family ), 0, 6 ), $font_url, array(), null );
		}
	}

	wp_enqueue_style( 'fdnp-rolly', get_template_directory_uri() . '/assets/vendor/rolly.css', array(), '0.4.0' );
	wp_enqueue_style( 'fdnp-splide', get_template_directory_uri() . '/assets/vendor/splide.min.css', array(), '4.1.4' );
	wp_enqueue_style( 'fdnp-main', get_template_directory_uri() . '/assets/css/main.css', array( 'fdnp-rolly', 'fdnp-splide' ), file_exists( $css_path ) ? filemtime( $css_path ) : FDNP_VERSION );

	// GSAP (CDN) + Three.js sur l’accueil (CDN) + Splide + Rolly (local) + script du thème.
	wp_enqueue_script( 'fdnp-gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', array(), '3.12.5', true );
	wp_enqueue_script( 'fdnp-splide', get_template_directory_uri() . '/assets/vendor/splide.min.js', array(), '4.1.4', true );
	wp_enqueue_script( 'fdnp-rolly', get_template_directory_uri() . '/assets/vendor/rolly.min.js', array(), '0.4.0', true );
	$deps = array( 'fdnp-gsap', 'fdnp-splide', 'fdnp-rolly' );
	if ( is_front_page() || is_search() ) {
		wp_enqueue_script( 'fdnp-three', 'https://cdn.jsdelivr.net/npm/three@0.149.0/build/three.min.js', array(), '0.149.0', true );
		$deps[] = 'fdnp-three';
	}
	wp_enqueue_script( 'fdnp-main', get_template_directory_uri() . '/assets/js/main.js', $deps, file_exists( $js_path ) ? filemtime( $js_path ) : FDNP_VERSION, true );

	$palette_defaults = fdnp_default_palette();
	$palette_active   = fdnp_get_palette();
	$palette_labels   = array();
	foreach ( $palette_defaults as $key => $hex ) {
		$palette_labels[ $key ] = fdnp_palette_label( $key );
	}
	$fdnp_can_dev = current_user_can( 'edit_theme_options' ) && ! fdnp_dev_is_hidden();
	$fdnp_data = array(
		'homeUrl'     => esc_url_raw( home_url( '/' ) ),
		'isFront'     => is_front_page(),
		'ajaxUrl'     => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
		'canEditPalette' => $fdnp_can_dev,
	);
	if ( is_singular( 'post' ) ) {
		$fdnp_data['letterNav']      = fdnp_letter_nav_meta( get_queried_object_id() );
		$fdnp_data['letterEndpoint'] = esc_url_raw( rest_url( 'fdnp/v1/letter/' ) );
	}
	if ( $fdnp_can_dev ) {
		$fdnp_data = array_merge(
			$fdnp_data,
			array(
				'paletteNonce'       => wp_create_nonce( 'fdnp_palette' ),
				'palette'            => $palette_active,
				'paletteDefaults'    => $palette_defaults,
				'paletteLabels'      => $palette_labels,
				'palettePresets'     => fdnp_get_palette_presets(),
				'typography'         => fdnp_get_typography(),
				'typographyDefaults' => fdnp_default_typography(),
				'typographyLabels'   => fdnp_typography_labels(),
				'typographyRules'    => fdnp_typography_rules(),
				'fontCatalog'        => fdnp_font_catalog(),
				'sectionGroups'      => fdnp_section_color_groups( fdnp_current_context() ),
				'sectionGroupsAll'   => fdnp_all_section_color_groups(),
				'sectionColorTokens' => fdnp_section_color_tokens(),
				'sectionColors'      => fdnp_get_section_colors(),
				'context'            => fdnp_current_context(),
				'recueilPdfUrl'      => esc_url_raw( fdnp_recueil_pdf_url() ),
			)
		);
	}
	wp_localize_script( 'fdnp-main', 'fdnpData', $fdnp_data );
}
add_action( 'wp_enqueue_scripts', 'fdnp_enqueue_assets' );

/**
 * Recherche : les résultats portent toujours sur les lettres (articles).
 *
 * @param WP_Query $query Requête.
 */
function fdnp_search_query_letters( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
		$query->set( 'post_type', 'post' );
	}
}
add_action( 'pre_get_posts', 'fdnp_search_query_letters' );

/**
 * Enveloppe les citations entre guillemets français dans une balise dédiée
 * (typographie EB Garamond dans les textes des lettres).
 *
 * @param string $html Contenu HTML.
 * @return string
 */
function fdnp_wrap_citations( $html ) {
	if ( false === strpos( $html, '«' ) && false === strpos( $html, '&laquo;' ) ) {
		return $html;
	}
	$parts = preg_split( '/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $parts ) {
		return $html;
	}
	$out   = '';
	$buf   = '';
	$depth = 0;
	foreach ( $parts as $part ) {
		if ( '' === $part ) {
			continue;
		}
		if ( '<' === $part[0] ) {
			$out .= $buf;
			$buf  = '';
			if ( $depth > 0 && preg_match( '#^</(p|h[1-6]|li|blockquote|figcaption|div)\s*>#i', $part ) ) {
				$out  .= str_repeat( '</span>', $depth );
				$depth = 0;
			}
			$out .= $part;
			continue;
		}
		$tokens = preg_split( '/(&laquo;|&raquo;|«|»)/u', $part, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $tokens ) {
			$buf .= $part;
			continue;
		}
		foreach ( $tokens as $k => $tok ) {
			if ( '' === $tok ) {
				continue;
			}
			if ( 1 === ( $k % 2 ) ) {
				if ( '«' === $tok || '&laquo;' === $tok ) {
					if ( 0 === $depth ) {
						$out .= $buf . '<span class="citation">';
						$buf  = '';
					}
					$depth++;
					$buf .= $tok;
				} else {
					$buf .= $tok;
					if ( $depth > 0 ) {
						$depth--;
						if ( 0 === $depth ) {
							$out .= $buf . '</span>';
							$buf  = '';
						}
					}
				}
			} else {
				$buf .= $tok;
			}
		}
	}
	$out .= $buf;
	if ( $depth > 0 ) {
		$out .= str_repeat( '</span>', $depth );
	}
	return $out;
}

/**
 * Retire les styles inline historiques du contenu des lettres et ajoute des classes éditoriales.
 *
 * @param string $content Contenu.
 * @return string
 */
function fdnp_letter_content_filter( $content ) {
	$slide_render = function_exists( 'fdnp_is_rendering_letter_slide' ) && fdnp_is_rendering_letter_slide();
	if ( is_admin() || ( ! $slide_render && ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) ) ) {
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

	// Paragraphes vides (ancre « more ») et première lettre ornée du texte.
	$dropcap_done = false;
	$content = preg_replace_callback(
		'/<p([^>]*)>(.*?)<\/p>/is',
		function ( $matches ) use ( &$dropcap_done ) {
			$open  = $matches[1];
			$inner = $matches[2];
			$plain = trim( preg_replace( '/\s+/u', ' ', str_replace( array( '&nbsp;', "\xC2\xA0" ), ' ', wp_strip_all_tags( $inner ) ) ) );
			if ( '' === $plain ) {
				if ( false === strpos( $open, 'letter-' ) ) {
					$open .= ' class="letter-more"';
				}
				return '<p' . $open . '>' . $inner . '</p>';
			}
			if ( ! $dropcap_done && preg_match( '/^\p{L}/u', $plain ) && mb_strlen( $plain ) > 60 && false === strpos( $open, 'letter-kicker' ) && false === strpos( $open, 'letter-intro' ) && false === strpos( $open, 'class=' ) ) {
				$dropcap_done = true;
				$open        .= ' class="letter-dropcap"';
			}
			return '<p' . $open . '>' . $inner . '</p>';
		},
		$content
	);

	// Les citations entre guillemets passent en EB Garamond.
	$content = fdnp_wrap_citations( $content );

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

/**
 * Traite l’envoi du formulaire de contact et l’envoie par e-mail à l’adresse du site.
 */
function fdnp_handle_contact() {
	$contact_url = remove_query_arg( array( 'fdnp_contact', 'fdnp_reason' ), fdnp_page_url( 'contact' ) );

	$fail = function ( $reason ) use ( $contact_url ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'fdnp_contact' => 'error',
					'fdnp_reason'  => $reason,
				),
				$contact_url
			)
		);
		exit;
	};

	$nonce = isset( $_POST['fdnp_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['fdnp_contact_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'fdnp_contact' ) ) {
		$fail( 'nonce' );
	}

	// Piège à robots : le champ caché doit rester vide.
	$website = isset( $_POST['website'] ) ? trim( (string) wp_unslash( $_POST['website'] ) ) : '';
	if ( '' !== $website ) {
		wp_safe_redirect( add_query_arg( 'fdnp_contact', 'ok', $contact_url ) );
		exit;
	}

	// Limitation simple : un message toutes les 20 secondes par adresse IP.
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'fdnp_contact_wait_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$fail( 'wait' );
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	$consent = isset( $_POST['consent'] ) ? sanitize_key( wp_unslash( $_POST['consent'] ) ) : '';

	$name    = mb_substr( $name, 0, 120 );
	$subject = mb_substr( $subject, 0, 160 );
	$message = mb_substr( $message, 0, 5000 );

	if ( '' === $name || '' === $subject || '' === $message || '1' !== $consent ) {
		$fail( 'fields' );
	}
	if ( ! is_email( $email ) ) {
		$fail( 'email' );
	}

	$to          = 'contact@fetededieunotrepere.fr';
	$mail_subject = '[Contact — Fête de Dieu Notre Père] ' . $subject;
	$body        = "Nouveau message envoyé depuis le formulaire de contact du site.\n\n"
		. 'Nom : ' . $name . "\n"
		. 'E-mail : ' . $email . "\n"
		. 'Objet : ' . $subject . "\n\n"
		. "Message :\n" . $message . "\n\n"
		. '—' . "\n"
		. 'Envoyé le ' . date_i18n( 'j F Y à H:i' ) . "\n"
		. 'Depuis : ' . home_url( '/' );
	$headers     = array(
		'Reply-To: ' . $name . ' <' . $email . '>',
		'Content-Type: text/plain; charset=UTF-8',
	);

	if ( ! wp_mail( $to, $mail_subject, $body, $headers ) ) {
		$fail( 'send' );
	}

	set_transient( $key, 1, 20 );
	wp_safe_redirect( add_query_arg( 'fdnp_contact', 'ok', $contact_url ) );
	exit;
}
add_action( 'admin_post_nopriv_fdnp_contact', 'fdnp_handle_contact' );
add_action( 'admin_post_fdnp_contact', 'fdnp_handle_contact' );
