<?php
/**
 * FDNP — couleurs indépendantes par section / groupe d’éléments.
 * Chaque réglage référence une variable de la palette (var(--token)) afin de rester
 * dynamique lorsque la palette change.
 *
 * @package fdnp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jetons de palette utilisables pour les couleurs de sections.
 *
 * @return array
 */
function fdnp_section_color_tokens() {
	return array(
		'paper'        => 'Parchemin',
		'paper-2'      => 'Parchemin ombré',
		'sand'         => 'Sable',
		'cream'        => 'Crème',
		'ink'          => 'Encre',
		'ink-soft'     => 'Encre douce',
		'muted'        => 'Gris texte',
		'flame'        => 'Vermillon',
		'flame-dark'   => 'Vermillon foncé',
		'saffron'      => 'Safran',
		'saffron-deep' => 'Safran foncé',
		'forest'       => 'Vert forêt',
	);
}

/**
 * Contexte de la page courante (pour n’afficher que les réglages utiles).
 *
 * @return string
 */
function fdnp_current_context() {
	if ( is_front_page() ) {
		return 'front';
	}
	if ( is_page( 'sommaire-des-lettres' ) ) {
		return 'sommaire';
	}
	if ( is_page( 'a-propos' ) ) {
		return 'about';
	}
	if ( is_page( 'faq' ) ) {
		return 'faq';
	}
	if ( is_page( 'personnages' ) ) {
		return 'personnages';
	}
	if ( is_singular( 'personnage' ) ) {
		return 'personnage';
	}
	if ( is_singular( 'post' ) ) {
		return 'letter';
	}
	if ( is_page( 'mentions-legales' ) || is_page( 'politique-de-confidentialite' ) ) {
		return 'legal';
	}
	if ( is_search() ) {
		return 'search';
	}
	if ( is_archive() ) {
		return 'archive';
	}
	if ( is_404() ) {
		return '404';
	}
	return 'default';
}

/**
 * Raccourci de règle CSS.
 *
 * @param string $sel  Sélecteur.
 * @param string $prop Propriété.
 * @return array
 */
function fdnp_sc_rule( $sel, $prop ) {
	return array( 'sel' => $sel, 'prop' => $prop );
}

/**
 * Règles par défaut d’un Groupe (fond, texte, accent).
 *
 * @param string $bg_sel     Sélecteur fond.
 * @param string $text_sel   Sélecteur texte.
 * @param string $accent_sel Sélecteur accent.
 * @param array  $bg          Défaut fond.
 * @param array  $text        Défaut texte.
 * @param array  $accent      Défaut accent.
 * @param array  $extra       Règles supplémentaires [champ => règles].
 * @return array
 */
function fdnp_sc_triplet( $bg_sel, $text_sel, $accent_sel, $bg = 'paper', $text = 'ink', $accent = 'flame', $extra = array() ) {
	$fields = array();
	$fields['bg'] = array(
		'label'   => 'Fond',
		'default' => $bg,
		'rules'   => $bg_sel ? array( fdnp_sc_rule( $bg_sel, 'background-color' ) ) : array(),
	);
	$fields['text'] = array(
		'label'   => 'Texte',
		'default' => $text,
		'rules'   => $text_sel ? array( fdnp_sc_rule( $text_sel, 'color' ) ) : array(),
	);
	$fields['accent'] = array(
		'label'   => 'Accent',
		'default' => $accent,
		'rules'   => $accent_sel ? array( fdnp_sc_rule( $accent_sel, 'color' ) ) : array(),
	);
	foreach ( $extra as $field_key => $rules ) {
		if ( isset( $fields[ $field_key ] ) ) {
			$fields[ $field_key ]['rules'] = array_merge( $fields[ $field_key ]['rules'], $rules );
		}
	}
	return $fields;
}

/**
 * Groupes de couleurs communs à toutes les pages.
 *
 * @return array
 */
function fdnp_sc_common_groups() {
	$groups = array();

	$groups['common_nav'] = array(
		'label'  => 'Barre de navigation',
		'common' => true,
		'fields' => fdnp_sc_triplet(
			'.site-head, .site-head.is-scrolled',
			'.site-head, .site-head:not(.is-menu) .brand, .site-head:not(.is-menu) .brand__name, .site-head:not(.is-menu) .menu-toggle',
			'.site-head:not(.is-menu) .brand__cross, .site-head .site-head__note span, .site-head:not(.is-menu) .menu-toggle:hover .menu-toggle__label',
			'paper',
			'ink',
			'flame'
		),
	);

	$groups['common_menu'] = array(
		'label'  => 'Menu plein écran',
		'common' => true,
		'fields' => fdnp_sc_triplet(
			'.site-menu__bg, .site-head.is-menu',
			'.site-menu__link, .site-menu__label, .site-menu__quote, .site-menu__parts a, .site-head.is-menu, .site-head.is-menu .brand, .site-head.is-menu .brand__name, .site-head.is-menu .menu-toggle',
			'.site-menu__num, .site-menu__cite, .site-menu__parts span, .site-menu__link:hover, .site-menu__link:focus-visible, .site-menu__parts a:hover, .site-head.is-menu .brand__cross, .site-head.is-menu .site-head__note span, .site-head.is-menu .menu-toggle:hover .menu-toggle__label, .search-line--menu button:hover, .search-line--menu input:focus',
			'forest',
			'paper',
			'saffron',
			array(
				'accent' => array( fdnp_sc_rule( '.search-line--menu input:focus', 'border-color' ) ),
			)
		),
	);

	$groups['common_footer'] = array(
		'label'  => 'Pied de page',
		'common' => true,
		'fields' => fdnp_sc_triplet(
			'.site-foot',
			'.site-foot, .site-foot__statement, .site-foot__marquee span, .site-foot__nav .text-link, .site-foot .brand, .site-foot__bottom a, .share-btn, .site-foot__bottom, .newsletter-form input, .site-foot__edition',
			'.site-foot__title, .site-foot__kicker, .site-foot__edition em, .site-foot__marquee .cross--inline, .site-foot .brand__cross, .site-foot__marquee-hand, .site-foot__nav .text-link:hover, .share-btn:hover, .site-foot__bottom a:hover, .site-foot__bottom span, .btn--foot-download, .btn--newsletter, .site-foot__social-note strong, .newsletter-note--ok',
			'ink',
			'paper',
			'saffron',
			array(
				'accent' => array(
					fdnp_sc_rule( '.site-foot__nav .text-link::after', 'background-color' ),
					fdnp_sc_rule( '.btn--foot-download:hover', 'background-color' ),
					fdnp_sc_rule( '.btn--foot-download:hover', 'border-color' ),
					fdnp_sc_rule( '.newsletter-form input:focus', 'border-color' ),
					fdnp_sc_rule( '.btn--newsletter', 'border-color' ),
					fdnp_sc_rule( '.site-foot__marquee.is-dragging .site-foot__marquee-hand', 'border-color' ),
				),
			)
		),
	);

	$groups['common_global'] = array(
		'label'  => 'Loader & barre de défilement',
		'common' => true,
		'fields' => array(
			'accent'  => array(
				'label'   => 'Accent principal',
				'default' => 'flame',
				'rules'   => array(
					fdnp_sc_rule( '.page-veil__bar', 'background-color' ),
					fdnp_sc_rule( '.fdnp-scrollbar__thumb', 'background-color' ),
					fdnp_sc_rule( '.reading-progress i', 'background-color' ),
					fdnp_sc_rule( '.scroll-cue__line i', 'background-color' ),
				),
			),
			'accent2' => array(
				'label'   => 'Accent secondaire',
				'default' => 'saffron',
				'rules'   => array(
					fdnp_sc_rule( '.fdnp-scrollbar:hover .fdnp-scrollbar__thumb', 'background-color' ),
					fdnp_sc_rule( '.fdnp-scrollbar.is-dragging .fdnp-scrollbar__thumb', 'background-color' ),
				),
			),
		),
	);

	return $groups;
}

/**
 * Groupes de couleurs propres à chaque page.
 *
 * @param string $context Contexte.
 * @return array
 */
function fdnp_sc_page_groups( $context ) {
	$groups = array();
	switch ( $context ) {
		case 'front':
			$groups['hero'] = array(
				'label'  => 'Accueil · Hero',
				'fields' => fdnp_sc_triplet(
					'.hero',
					'.hero, .hero__title, .hero__lead, .hero .kicker, .hero__edition',
					'.hero__title em, .hero__ref',
					'paper',
					'ink',
					'flame',
					array( 'accent' => array( fdnp_sc_rule( '.scroll-cue__line i', 'background-color' ) ) )
				),
			);
			$groups['hero_block'] = array(
				'label'  => 'Accueil · Rectangle derrière la carte 3D',
				'fields' => fdnp_sc_triplet(
					'.hero__block',
					'.hero__caption, .hero__vertical',
					'.hero__caption .hero__ref, .hero__vertical',
					'ink',
					'saffron',
					'saffron'
				),
			);
			$groups['manifeste'] = array(
				'label'  => 'Accueil · Manifeste',
				'fields' => fdnp_sc_triplet(
					'.manifeste',
					'.manifeste, .manifeste__title, .manifeste__more p, .manifeste__aside-note, .manifeste__lead, .manifeste__cols p, .manifeste__cols .lead',
					'.manifeste__dropcap, .manifeste .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['chiffres'] = array(
				'label'  => 'Accueil · Le recueil en chiffres',
				'fields' => fdnp_sc_triplet(
					'.chiffres',
					'.chiffres, .chiffre__label, .chiffres__note, .chiffres .kicker',
					'.chiffre__num, .chiffre--range .chiffre__num i',
					'forest',
					'paper',
					'saffron'
				),
			);
			$groups['parties'] = array(
				'label'  => 'Accueil · Explorer (carrousel des parties)',
				'fields' => fdnp_sc_triplet(
					'.parties',
					'.parties, .parties .section-head__lead, .parties .kicker',
					'.parties .splide__arrow:hover, .parties .splide__pagination__page.is-active',
					'sand',
					'ink',
					'flame',
					array( 'accent' => array( fdnp_sc_rule( '.parties .splide__arrow:hover', 'border-color' ) ) )
				),
			);
			$groups['commencer'] = array(
				'label'  => 'Accueil · Pour commencer',
				'fields' => fdnp_sc_triplet(
					'.commencer',
					'.commencer, .commencer .section-head__lead, .commencer .kicker, .doc-row, .doc-row__title, .doc-row__excerpt',
					'.doc-row__ref, .doc-row__ref i, .doc-row__num',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['mission'] = array(
				'label'  => 'Accueil · Citation & mission',
				'fields' => fdnp_sc_triplet(
					'.mission',
					'.mission, .mission__quote blockquote, .mission__cite, .mission__text, .mission .kicker',
					'.mission .kicker',
					'flame',
					'ink',
					'ink'
				),
			);
			break;
		case 'sommaire':
			$groups['sommaire_head'] = array(
				'label'  => 'Sommaire · En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--sommaire',
					'.page-head--sommaire, .page-head--sommaire .lead, .page-head--sommaire .kicker',
					'.page-head--sommaire .page-head__anchors .text-link::after',
					'paper',
					'ink',
					'flame',
					array( 'accent' => array( fdnp_sc_rule( '.page-head--sommaire .text-link::after', 'background-color' ) ) )
				),
			);
			$groups['years'] = array(
				'label'  => 'Sommaire · Classement par année',
				'fields' => fdnp_sc_triplet(
					'.years',
					'.years, .years__intro, .year-card',
					'.years .year-card:hover .year-card__count',
					'sand',
					'ink',
					'saffron'
				),
			);
			$groups['toc'] = array(
				'label'  => 'Sommaire · Classement du recueil',
				'fields' => fdnp_sc_triplet(
					'.toc',
					'.toc, .toc-part__intro p:not(.kicker), .letter-row__title, .toc-chapter__desc, .toc-part__intro .display',
					'.toc-part__num, .letter-row__ref',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
		case 'about':
			$groups['about_head'] = array(
				'label'  => 'À propos · En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--about',
					'.page-head--about',
					'.page-head--about .kicker',
					'saffron',
					'ink',
					'ink'
				),
			);
			$groups['about_intro'] = array(
				'label'  => 'À propos · Le projet',
				'fields' => fdnp_sc_triplet(
					'.apropos-intro',
					'.apropos-intro, .apropos-intro__text p, .apropos-intro__text .lead',
					'.apropos-intro .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['chrono'] = array(
				'label'  => 'À propos · Chronologie',
				'fields' => fdnp_sc_triplet(
					'.chrono, .chrono__stage',
					'.chrono, .chrono__year, .chrono__step, .chrono__step p, .chrono__step h3, .chrono__span, .chrono__mark, .chrono__counter',
					'.chrono__year.is-key, .chrono__bar-fill, .chrono__handle, .chrono__mark.is-active, .chrono__counter i, .chrono__span',
					'sand',
					'ink',
					'flame',
					array(
						'accent' => array(
							fdnp_sc_rule( '.chrono__bar-fill', 'background-color' ),
							fdnp_sc_rule( '.chrono__handle', 'background-color' ),
							fdnp_sc_rule( '.chrono__mark.is-active i', 'background-color' ),
						),
					)
				),
			);
			$groups['about_content'] = array(
				'label'  => 'À propos · Le contenu',
				'fields' => fdnp_sc_triplet(
					'.apropos-content',
					'.apropos-content, .apropos-content__aside p, .stat-row span, .stat-row small, .quote-block p',
					'.stat-row strong, .apropos-content .kicker',
					'paper',
					'ink',
					'flame',
					array( 'accent' => array( fdnp_sc_rule( '.quote-block', 'border-left-color' ) ) )
				),
			);
			$groups['about_sources'] = array(
				'label'  => 'À propos · Sources & indépendance',
				'fields' => fdnp_sc_triplet(
					'.apropos-sources',
					'.apropos-sources, .apropos-sources__text p, .apropos-sources__text .lead',
					'.apropos-sources .kicker, .apropos-sources .notice-box strong, .apropos-sources__text a:not(.text-link)',
					'forest',
					'paper',
					'saffron'
				),
			);
			$groups['about_cta'] = array(
				'label'  => 'À propos · Bandeau final',
				'fields' => fdnp_sc_triplet(
					'.page-cta.bg-saffron',
					'.page-cta.bg-saffron, .page-cta.bg-saffron .display',
					'.page-cta.bg-saffron .kicker',
					'saffron',
					'ink',
					'ink'
				),
			);
			break;
		case 'faq':
			$groups['faq_head'] = array(
				'label'  => 'FAQ · En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--faq',
					'.page-head--faq, .page-head--faq .lead, .page-head--faq .display',
					'.page-head--faq .kicker',
					'forest',
					'paper',
					'saffron'
				),
			);
			$groups['faq_body'] = array(
				'label'  => 'FAQ · Questions & réponses',
				'fields' => fdnp_sc_triplet(
					'.faq',
					'.faq, .acc__trigger, .acc__content p, .faq__aside-note, .faq__nav .text-link',
					'.faq .kicker, .acc__num',
					'paper',
					'ink',
					'flame',
					array(
						'accent' => array(
							fdnp_sc_rule( '.acc.is-open .acc__icon', 'background-color' ),
							fdnp_sc_rule( '.acc.is-open .acc__icon', 'border-color' ),
						),
					)
				),
			);
			$groups['faq_cta'] = array(
				'label'  => 'FAQ · Bandeau final',
				'fields' => fdnp_sc_triplet(
					'.page-cta.bg-flame',
					'.page-cta.bg-flame, .page-cta.bg-flame .display',
					'.page-cta.bg-flame .kicker',
					'flame',
					'ink',
					'ink'
				),
			);
			break;
		case 'personnages':
			$groups['persos_head'] = array(
				'label'  => 'Personnages · En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--persos',
					'.page-head--persos, .page-head--persos .lead, .page-head--persos .page-head__count',
					'.page-head--persos .kicker',
					'flame',
					'ink',
					'ink'
				),
			);
			$groups['persos_body'] = array(
				'label'  => 'Personnages · Galerie',
				'fields' => fdnp_sc_triplet(
					'.persos',
					'.persos, .perso-card, .perso-card__role, .perso-card__name, .persos .display',
					'.perso-card__meta, .perso-card__initials, .persos .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['persos_cta'] = array(
				'label'  => 'Personnages · Bandeau final',
				'fields' => fdnp_sc_triplet(
					'.page-cta.bg-forest',
					'.page-cta.bg-forest, .page-cta.bg-forest .display',
					'.page-cta.bg-forest .kicker',
					'forest',
					'paper',
					'saffron'
				),
			);
			break;
		case 'personnage':
			$groups['perso_hero'] = array(
				'label'  => 'Fiche · En-tête',
				'fields' => fdnp_sc_triplet(
					'',
					'.perso-hero, .perso-hero .display, .perso-hero__role, .perso-hero__dates',
					'.perso-hero .kicker, .perso-hero .breadcrumb a:hover',
					'',
					'',
					'flame'
				),
			);
			$groups['perso_body'] = array(
				'label'  => 'Fiche · Portrait & biographie',
				'fields' => fdnp_sc_triplet(
					'.perso-body',
					'.perso-body, .perso-body__text, .prose p, .perso-body__meta',
					'.perso-body .kicker, .perso-body .text-link::after',
					'paper',
					'ink',
					'flame',
					array(
						'accent' => array(
							fdnp_sc_rule( '.perso-body .text-link::after', 'background-color' ),
							fdnp_sc_rule( '.prose p:first-of-type::first-letter', 'color' ),
						),
					)
				),
			);
			$groups['perso_letters'] = array(
				'label'  => 'Fiche · Textes liés',
				'fields' => fdnp_sc_triplet(
					'.perso-letters',
					'.perso-letters, .perso-letters .letter-card',
					'.perso-letters .kicker',
					'sand',
					'ink',
					'flame'
				),
			);
			$groups['perso_others'] = array(
				'label'  => 'Fiche · Autres figures',
				'fields' => fdnp_sc_triplet(
					'.perso-others',
					'.perso-others, .perso-others .perso-card',
					'.perso-others .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
		case 'letter':
			$groups['letter_hero'] = array(
				'label'  => 'Lettre · En-tête',
				'fields' => fdnp_sc_triplet(
					'.letter-hero',
					'.letter-hero, .letter-hero .display--title, .letter-hero__meta, .letter-hero__chapter',
					'.letter-hero__ref, .letter-hero .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['letter_body'] = array(
				'label'  => 'Lettre · Texte & notice',
				'fields' => fdnp_sc_triplet(
					'.letter-single, .letter-layout',
					'.letter-main, .letter-body, .letter-body p, .letter-body > hr + p, .letter-side, .letter-side__note, .letter-side__facts dd, .letter-body ol.recueil-notes',
					'.letter-body a, .letter-body .personnage-link, .letter-side__facts dd a',
					'paper',
					'ink',
					'flame-dark',
					array(
						'accent' => array(
							fdnp_sc_rule( '.letter-body blockquote', 'border-left-color' ),
							fdnp_sc_rule( '.letter-body .letter-figure figcaption', 'border-left-color' ),
						),
					)
				),
			);
			$groups['letter_notes'] = array(
				'label'  => 'Lettre · Notes',
				'fields' => fdnp_sc_triplet(
					'',
					'.letter-body ol.recueil-notes, .letter-body ol.recueil-notes li',
					'.letter-body sup.recueil-note-ref a, .letter-body .recueil-note-ref a',
					'',
					'ink-soft',
					'flame'
				),
			);
			$groups['letter_related'] = array(
				'label'  => 'Lettre · Textes liés & figures',
				'fields' => fdnp_sc_triplet(
					'.letter-related, .letter-related-figures',
					'.letter-related, .letter-related-figures, .letter-card, .letter-card__title',
					'.letter-related .kicker, .letter-related-figures .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
		case 'legal':
		case 'default':
			$groups['legal_body'] = array(
				'label'  => 'Page · Contenu',
				'fields' => fdnp_sc_triplet(
					'.page-default',
					'.page-default, .prose p, .prose li, .prose .display',
					'.prose a, .prose h2',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
		case 'search':
		case 'archive':
			$groups['archive_head'] = array(
				'label'  => 'Archive / recherche · En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--archive, .page-head--search',
					'.page-head--archive, .page-head--search, .page-head--archive .lead, .page-head--search .lead',
					'.page-head--archive .kicker, .page-head--search .kicker',
					'sand',
					'ink',
					'flame'
				),
			);
			$groups['archive_body'] = array(
				'label'  => 'Archive / recherche · Résultats',
				'fields' => fdnp_sc_triplet(
					'.archive-body',
					'.archive-body, .archive-body .letter-card, .empty-state p',
					'.archive-body .kicker, .archive-body .letter-card__meta',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
		case '404':
			$groups['error_page'] = array(
				'label'  => 'Page 404',
				'fields' => fdnp_sc_triplet(
					'.error-page',
					'.error-page, .error-page .display, .error-page__code, .error-page .lead',
					'.error-page .kicker',
					'flame',
					'ink',
					'paper'
				),
			);
			break;
	}
	return $groups;
}

/**
 * Tous les groupes pour un contexte (communs + page).
 *
 * @param string $context Contexte.
 * @return array
 */
function fdnp_section_color_groups( $context = '' ) {
	if ( '' === $context ) {
		$context = fdnp_current_context();
	}
	return array_merge( fdnp_sc_common_groups(), fdnp_sc_page_groups( $context ) );
}


/**
 * Tous les groupes de toutes les pages (pour les presets complets).
 *
 * @return array
 */
function fdnp_all_section_color_groups() {
	$all = fdnp_sc_common_groups();
	foreach ( array( 'front', 'sommaire', 'about', 'faq', 'personnages', 'personnage', 'letter', 'legal', 'default', 'search', 'archive', '404' ) as $ctx ) {
		$all = array_merge( $all, fdnp_sc_page_groups( $ctx ) );
	}
	return $all;
}

/**
 * Couleurs de sections enregistrées (toutes pages confondues).
 *
 * @return array
 */
function fdnp_get_section_colors() {
	$saved = get_option( 'fdnp_section_colors', array() );
	return is_array( $saved ) ? $saved : array();
}

/**
 * Nettoie une carte de couleurs de sections.
 *
 * @param mixed $data Données.
 * @return array
 */
function fdnp_sanitize_section_colors( $data ) {
	if ( is_string( $data ) ) {
		$data = json_decode( wp_unslash( $data ), true );
	}
	if ( ! is_array( $data ) ) {
		$data = array();
	}
	$tokens = fdnp_section_color_tokens();
	$out    = array();
	// Tous les contextes possibles pour conserver les réglages des autres pages.
	$all_groups = array();
	foreach ( array( 'front', 'sommaire', 'about', 'faq', 'personnages', 'personnage', 'letter', 'legal', 'default', 'search', 'archive', '404' ) as $ctx ) {
		$all_groups = array_merge( $all_groups, fdnp_section_color_groups( $ctx ) );
	}
	foreach ( $all_groups as $gkey => $group ) {
		foreach ( $group['fields'] as $fkey => $field ) {
			$k = $gkey . '.' . $fkey;
			if ( ! isset( $data[ $k ] ) ) {
				continue;
			}
			$val = (string) $data[ $k ];
			if ( '' === $val ) {
				$out[ $k ] = '';
			} elseif ( isset( $tokens[ $val ] ) ) {
				$out[ $k ] = $val;
			}
		}
	}
	return $out;
}

/**
 * CSS des couleurs de sections pour le contexte courant.
 * Les valeurs sont toujours des références var(--token) de la palette.
 *
 * @param array  $values  Valeurs enregistrées.
 * @param string $context Contexte.
 * @return string
 */
function fdnp_section_colors_css( $values, $context = '' ) {
	if ( '' === $context ) {
		$context = fdnp_current_context();
	}
	$tokens = fdnp_section_color_tokens();
	$groups = fdnp_section_color_groups( $context );
	$css    = '';
	foreach ( $groups as $gkey => $group ) {
		foreach ( $group['fields'] as $fkey => $field ) {
			$k     = $gkey . '.' . $fkey;
			$value = isset( $values[ $k ] ) && '' !== $values[ $k ] ? $values[ $k ] : ( isset( $field['default'] ) ? $field['default'] : '' );
			if ( '' === $value || ! isset( $tokens[ $value ] ) ) {
				continue;
			}
			$token = 'var(--' . $value . ') !important;';
			foreach ( $field['rules'] as $rule ) {
				$css .= $rule['sel'] . '{' . $rule['prop'] . ':' . $token . '}';
			}
		}
	}
	return $css;
}

/**
 * Injecte le CSS des couleurs de sections dans le head.
 */
function fdnp_print_section_colors() {
	$css = fdnp_section_colors_css( fdnp_get_section_colors(), fdnp_current_context() );
	echo "<style id=\"fdnp-section-colors\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'fdnp_print_section_colors', 101 );
