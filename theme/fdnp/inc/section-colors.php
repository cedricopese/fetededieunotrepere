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
		'paper'        => 'Fond principal',
		'paper-2'      => 'Fond secondaire',
		'sand'         => 'Fond alterné',
		'cream'        => 'Fond clair',
		'ink'          => 'Texte principal',
		'ink-soft'     => 'Texte secondaire',
		'muted'        => 'Texte atténué',
		'flame'        => 'Accent principal',
		'flame-dark'   => 'Accent principal soutenu',
		'saffron'      => 'Accent secondaire',
		'saffron-deep' => 'Accent secondaire soutenu',
		'forest'       => 'Marque',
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
	if ( is_page( 'contact' ) ) {
		return 'contact';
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
					'.letter-hero, .letter-section--hero',
					'.letter-hero, .letter-hero .display--title, .letter-hero__meta, .letter-hero__chapter, .letter-hero .breadcrumb',
					'.letter-hero__ref, .letter-hero .kicker',
					'paper',
					'ink',
					'flame'
				),
			);
			$groups['letter_reading'] = array(
				'label'  => 'Lettre · Texte & notice',
				'fields' => fdnp_sc_triplet(
					'.letter-section--body, .letter-content',
					'.letter-content, .letter-side, .letter-body, .letter-body p, .letter-body > hr + p, .letter-side__note, .letter-side__facts dd, .letter-body ol.recueil-notes',
					'.letter-body a:not(.personnage-link), .letter-side__facts dd a, .letter-side__note em',
					'sand',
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
			$groups['letter_figures'] = array(
				'label'  => 'Lettre · Personnages',
				'fields' => fdnp_sc_triplet(
					'.letter-section--figures, .letter-related-figures',
					'.letter-section--figures, .letter-section--figures .display, .letter-section--figures .section-head__lead, .letter-section--figures .text-link--light',
					'.letter-section--figures .kicker, .letter-section--figures .text-link--light:hover, .letter-section--figures .perso-card__meta',
					'forest',
					'paper',
					'saffron'
				),
			);
			$groups['letter_more'] = array(
				'label'  => 'Lettre · Autres lettres',
				'fields' => fdnp_sc_triplet(
					'.letter-section--related, .letter-related',
					'.letter-section--related, .letter-section--related .display',
					'.letter-section--related .kicker, .letter-section--related .text-link',
					'flame',
					'ink',
					'ink',
					array(
						'accent' => array( fdnp_sc_rule( '.letter-section--related .text-link::after', 'background-color' ) ),
					)
				),
			);
			break;
		case 'legal':
		case 'contact':
			$groups['contact_head'] = array(
				'label'  => 'Contact — En-tête',
				'fields' => fdnp_sc_triplet(
					'.page-head--contact',
					'.page-head--contact, .page-head--contact .display, .page-head--contact .lead',
					'.page-head--contact .kicker',
					'ink',
					'paper',
					'saffron'
				),
			);
			$groups['contact_body'] = array(
				'label'  => 'Contact — Formulaire',
				'fields' => fdnp_sc_triplet(
					'.contact',
					'.contact, .contact .display, .contact__text, .contact__links, .contact-form label, .contact-form input, .contact-form textarea, .contact-status',
					'.contact .kicker, .contact__label, .contact-form label span',
					'paper',
					'ink',
					'flame'
				),
			);
			break;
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
 * Raccourci : règles pour plusieurs sélecteurs.
 *
 * @param string|array $selectors Sélecteurs.
 * @param string       $prop      Propriété.
 * @return array
 */
function fdnp_sc_rules( $selectors, $prop = 'color' ) {
	$out = array();
	foreach ( (array) $selectors as $sel ) {
		$out[] = fdnp_sc_rule( $sel, $prop );
	}
	return $out;
}

/**
 * Ajoute un champ de couleur à un groupe.
 *
 * @param array        $group     Groupe (par référence).
 * @param string       $key       Clé du champ.
 * @param string       $label     Libellé.
 * @param string       $default   Couleur par défaut (vide = automatique).
 * @param string|array $selectors Sélecteurs.
 * @param string       $prop      Propriété CSS.
 */
function fdnp_sc_add( &$group, $key, $label, $default, $selectors, $prop = 'color' ) {
	if ( ! isset( $group['fields'] ) ) {
		return;
	}
	$group['fields'][ $key ] = array(
		'label'   => $label,
		'default' => $default,
		'rules'   => fdnp_sc_rules( $selectors, $prop ),
	);
}

/**
 * Champs détaillés des groupes communs (navigation, menu, pied de page, global).
 *
 * @param array $groups Groupes.
 * @return array
 */
function fdnp_sc_extend_common_groups( $groups ) {
	if ( isset( $groups['common_nav'] ) ) {
		$g =& $groups['common_nav'];
		fdnp_sc_add( $g, 'note', 'Note & méta', 'muted', '.site-head__note' );
		fdnp_sc_add( $g, 'hover', 'Survol du menu (texte & icône)', 'flame', '.site-head:not(.is-menu) .menu-toggle:hover .menu-toggle__label, .site-head:not(.is-menu) .menu-toggle:hover .menu-toggle__icon' );
		fdnp_sc_add( $g, 'brand_note', 'Croix & puce de la note', 'flame', '.site-head:not(.is-menu) .brand__cross, .site-head .site-head__note span' );
		fdnp_sc_add( $g, 'border', 'Bordure inférieure', '', '.site-head, .site-head.is-scrolled', 'border-bottom-color' );
		fdnp_sc_add( $g, 'label', 'Libellé Menu / Fermer', 'ink', '.site-head:not(.is-menu) .menu-toggle__label' );
		unset( $g );
	}
	if ( isset( $groups['common_menu'] ) ) {
		$g =& $groups['common_menu'];
		fdnp_sc_add( $g, 'title', 'Titres & textes', 'paper', '.site-menu__label, .site-menu__quote, .site-menu__cite, .site-menu__link' );
		fdnp_sc_add( $g, 'muted', 'Descriptions & secondaire', '', '.site-menu__desc, .site-menu__cite' );
		fdnp_sc_add( $g, 'link_hover', 'Survol des liens du menu', 'saffron', '.site-menu__link:hover, .site-menu__link:focus-visible, .site-menu__link:hover .site-menu__label, .site-menu__link:hover .site-menu__num, .site-menu__link:hover .site-menu__arrow' );
		fdnp_sc_add( $g, 'num', 'Numéros & accents', 'saffron', '.site-menu__num, .site-menu__cite, .site-menu__parts span, .site-menu__mark, .site-menu__eyebrow, .site-menu__link:hover .site-menu__arrow' );
		fdnp_sc_add( $g, 'search_text', 'Recherche · texte saisi', 'paper', '.search-line--menu input' );
		fdnp_sc_add( $g, 'search_border', 'Recherche · bordure', '', '.search-line--menu input', 'border-color' );
		fdnp_sc_add( $g, 'search_focus', 'Recherche · focus (texte & bordure)', 'saffron', '.search-line--menu input:focus' );
		fdnp_sc_add( $g, 'search_focus_border', 'Recherche · focus bordure', 'saffron', '.search-line--menu input:focus', 'border-color' );
		fdnp_sc_add( $g, 'search_button', 'Recherche · bouton', 'paper', '.search-line--menu button' );
		fdnp_sc_add( $g, 'search_button_hover', 'Recherche · bouton au survol', 'saffron', '.search-line--menu button:hover, .search-line--menu button:focus-visible' );
		fdnp_sc_add( $g, 'parts_link', 'Liens des parties', 'paper', '.site-menu__parts a' );
		fdnp_sc_add( $g, 'parts_hover', 'Liens des parties au survol', 'saffron', '.site-menu__parts a:hover' );
		unset( $g );
	}
	if ( isset( $groups['common_footer'] ) ) {
		$g =& $groups['common_footer'];
		fdnp_sc_add( $g, 'muted', 'Textes secondaires', '', '.site-foot__small, .site-foot__independence, .site-foot__download-note, .site-foot__edition, .site-foot__social-note' );
		fdnp_sc_add( $g, 'newsletter_title', 'Infolettre · titre', 'paper', '.site-foot__newsletter h2' );
		fdnp_sc_add( $g, 'newsletter_text', 'Infolettre · texte', '', '.site-foot__newsletter-head p, .newsletter-note' );
		fdnp_sc_add( $g, 'input_text', 'Infolettre · texte du champ', 'paper', '.newsletter-form input' );
		fdnp_sc_add( $g, 'input_border', 'Infolettre · bordure du champ', '', '.newsletter-form input', 'border-bottom-color' );
		fdnp_sc_add( $g, 'input_focus_border', 'Infolettre · focus bordure', 'saffron', '.newsletter-form input:focus', 'border-bottom-color' );
		fdnp_sc_add( $g, 'btn_download_border', 'Bouton Télécharger · bordure', 'saffron', '.site-foot .btn--foot-download', 'border-color' );
		fdnp_sc_add( $g, 'btn_download_text', 'Bouton Télécharger · texte & icône', 'saffron', '.site-foot .btn--foot-download, .site-foot .btn--foot-download .btn__icon' );
		fdnp_sc_add( $g, 'btn_download_hover_bg', 'Bouton Télécharger · fond au survol', 'saffron', '.site-foot .btn--foot-download:hover, .site-foot .btn--foot-download:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_download_hover_text', 'Bouton Télécharger · texte au survol', 'ink', '.site-foot .btn--foot-download:hover, .site-foot .btn--foot-download:focus-visible, .site-foot .btn--foot-download:hover .btn__icon, .site-foot .btn--foot-download:focus-visible .btn__icon' );
		fdnp_sc_add( $g, 'btn_newsletter_bg', 'Bouton S’inscrire · fond', 'saffron', '.site-foot .btn--newsletter', 'background-color' );
		fdnp_sc_add( $g, 'btn_newsletter_text', 'Bouton S’inscrire · texte', 'ink', '.site-foot .btn--newsletter, .site-foot .btn--newsletter .btn__icon' );
		fdnp_sc_add( $g, 'btn_newsletter_border', 'Bouton S’inscrire · bordure', 'saffron', '.site-foot .btn--newsletter', 'border-color' );
		fdnp_sc_add( $g, 'btn_newsletter_hover_bg', 'Bouton S’inscrire · fond au survol', '', '.site-foot .btn--newsletter:hover, .site-foot .btn--newsletter:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_newsletter_hover_text', 'Bouton S’inscrire · texte au survol', 'saffron', '.site-foot .btn--newsletter:hover, .site-foot .btn--newsletter:focus-visible, .site-foot .btn--newsletter:hover .btn__icon, .site-foot .btn--newsletter:focus-visible .btn__icon' );
		fdnp_sc_add( $g, 'share_text', 'Réseaux · texte', 'paper', '.share-btn, .share-btn span' );
		fdnp_sc_add( $g, 'share_hover', 'Réseaux · texte au survol', 'saffron', '.share-btn:hover, .share-btn:hover span, .share-btn:hover svg, .share-btn:focus-visible' );
		fdnp_sc_add( $g, 'share_bar', 'Réseaux · trait de soulignement', 'saffron', '.site-foot__social .share-btn::after', 'background-color' );
		fdnp_sc_add( $g, 'nav_hover', 'Liens Explorer au survol', 'saffron', '.site-foot__nav .text-link:hover' );
		fdnp_sc_add( $g, 'bottom_hover', 'Liens légaux au survol', 'saffron', '.site-foot__bottom a:hover' );
		unset( $g );
	}
	if ( isset( $groups['common_global'] ) ) {
		$g =& $groups['common_global'];
		fdnp_sc_add( $g, 'veil_bg', 'Fond du voile de chargement', 'paper', '.page-veil', 'background-color' );
		fdnp_sc_add( $g, 'scrollbar_track', 'Piste de la barre de défilement', '', '.fdnp-scrollbar', 'background-color' );
		unset( $g );
	}
	return $groups;
}

/**
 * Champs détaillés des groupes de page (textes, boutons et états de survol).
 *
 * @param array $groups Groupes.
 * @return array
 */
function fdnp_sc_extend_page_groups( $groups ) {
	// ---------------------------------------------------------------- Accueil
	if ( isset( $groups['hero'] ) ) {
		$g =& $groups['hero'];
		fdnp_sc_add( $g, 'title', 'Titre principal', 'ink', '.hero__title' );
		fdnp_sc_add( $g, 'title_em', 'Titre · mot accentué', 'flame', '.hero__title em' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.hero .kicker' );
		fdnp_sc_add( $g, 'lead', 'Paragraphe d’introduction', 'ink-soft', '.hero__lead' );
		fdnp_sc_add( $g, 'muted', 'Mentions & Édition', '', '.hero__edition, .hero .kicker span' );
		fdnp_sc_add( $g, 'edition_title', 'Édition · titre en italique', 'ink', '.hero__edition em' );
		fdnp_sc_add( $g, 'scroll_cue', 'Indicateur de défilement', 'ink', '.hero .scroll-cue' );
		fdnp_sc_add( $g, 'btn_solid_bg', 'Bouton principal · fond', 'flame', '.hero .btn--solid', 'background-color' );
		fdnp_sc_add( $g, 'btn_solid_border', 'Bouton principal · bordure', 'flame', '.hero .btn--solid', 'border-color' );
		fdnp_sc_add( $g, 'btn_solid_text', 'Bouton principal · texte', 'paper', '.hero .btn--solid' );
		fdnp_sc_add( $g, 'btn_solid_hover_bg', 'Bouton principal · fond au survol', 'flame-dark', '.hero .btn--solid:hover, .hero .btn--solid:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_solid_hover_border', 'Bouton principal · bordure au survol', 'flame-dark', '.hero .btn--solid:hover, .hero .btn--solid:focus-visible', 'border-color' );
		fdnp_sc_add( $g, 'btn_solid_hover_text', 'Bouton principal · texte au survol', 'paper', '.hero .btn--solid:hover, .hero .btn--solid:focus-visible' );
		fdnp_sc_add( $g, 'btn_line_border', 'Bouton secondaire · bordure', 'forest', '.hero .btn--line', 'border-color' );
		fdnp_sc_add( $g, 'btn_line_text', 'Bouton secondaire · texte & icône', 'forest', '.hero .btn--line' );
		fdnp_sc_add( $g, 'btn_line_hover_bg', 'Bouton secondaire · fond au survol', 'forest', '.hero .btn--line:hover, .hero .btn--line:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_line_hover_text', 'Bouton secondaire · texte au survol', 'paper', '.hero .btn--line:hover, .hero .btn--line:focus-visible' );
		unset( $g );
	}
	if ( isset( $groups['hero_block'] ) ) {
		$g =& $groups['hero_block'];
		fdnp_sc_add( $g, 'caption_ref', 'Référence (T.1a · 1932)', 'saffron', '.hero__ref' );
		fdnp_sc_add( $g, 'caption_text', 'Légende Deus Abba', 'ink', '.hero__caption em' );
		fdnp_sc_add( $g, 'vertical', 'Texte vertical', 'saffron', '.hero__vertical' );
		unset( $g );
	}
	if ( isset( $groups['manifeste'] ) ) {
		$g =& $groups['manifeste'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.manifeste__title' );
		fdnp_sc_add( $g, 'lead', 'Chapeau', 'ink', '.manifeste__lead' );
		fdnp_sc_add( $g, 'text', 'Paragraphes', 'ink', '.manifeste__more p, .manifeste__cols p' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.manifeste .kicker' );
		fdnp_sc_add( $g, 'muted', 'Note latérale', '', '.manifeste__aside-note' );
		fdnp_sc_add( $g, 'wheel_name', 'Roue · nom', 'ink', '.manifeste-wheel__person, .manifeste-wheel__name' );
		fdnp_sc_add( $g, 'wheel_role', 'Roue · fonction', '', '.manifeste-wheel__role' );
		fdnp_sc_add( $g, 'wheel_hover', 'Roue · nom au survol', 'flame', '.manifeste-wheel__name:hover .manifeste-wheel__person, .manifeste-wheel__name:hover .manifeste-wheel__arrow' );
		fdnp_sc_add( $g, 'wheel_border', 'Roue · filet de la carte', 'flame', '.manifeste-wheel__name', 'border-left-color' );
		fdnp_sc_add( $g, 'wheel_hint', 'Roue · indication', 'muted', '.manifeste-wheel__hint' );
		unset( $g );
	}
	if ( isset( $groups['chiffres'] ) ) {
		$g =& $groups['chiffres'];
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'paper', '.chiffres .kicker' );
		fdnp_sc_add( $g, 'note', 'Note', 'paper-2', '.chiffres__note' );
		fdnp_sc_add( $g, 'num', 'Nombres', 'saffron', '.chiffre__num, .chiffre--range .chiffre__num i' );
		fdnp_sc_add( $g, 'label', 'Libellés', 'paper', '.chiffre__label' );
		unset( $g );
	}
	if ( isset( $groups['parties'] ) ) {
		$g =& $groups['parties'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.parties .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.parties .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.parties .section-head__lead' );
		fdnp_sc_add( $g, 'arrow_bg', 'Flèches du carrousel · fond', 'paper', '.parties .splide__arrow', 'background-color' );
		fdnp_sc_add( $g, 'arrow_border', 'Flèches du carrousel · bordure', 'ink', '.parties .splide__arrow', 'border-color' );
		fdnp_sc_add( $g, 'arrow_text', 'Flèches du carrousel · icône', 'ink', '.parties .splide__arrow' );
		fdnp_sc_add( $g, 'arrow_hover_bg', 'Flèches au survol · fond', 'ink', '.parties .splide__arrow:hover', 'background-color' );
		fdnp_sc_add( $g, 'arrow_hover_text', 'Flèches au survol · icône', 'paper', '.parties .splide__arrow:hover' );
		fdnp_sc_add( $g, 'dot', 'Pagination · point actif', 'flame', '.parties .splide__pagination__page.is-active', 'background-color' );
		unset( $g );
	}
	if ( isset( $groups['commencer'] ) ) {
		$g =& $groups['commencer'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.commencer .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.commencer .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.commencer .section-head__lead' );
		fdnp_sc_add( $g, 'item_title', 'Titres des textes', 'ink', '.doc-row__title' );
		fdnp_sc_add( $g, 'item_excerpt', 'Extraits', 'muted', '.doc-row__excerpt' );
		fdnp_sc_add( $g, 'item_bg_hover', 'Fond au survol', 'ink', '.doc-row:hover, a.doc-row:hover', 'background-color' );
		fdnp_sc_add( $g, 'item_text_hover', 'Titre & flèche au survol', 'paper', '.doc-row:hover, .doc-row:hover .doc-row__title, .doc-row:hover .doc-row__arrow' );
		fdnp_sc_add( $g, 'item_excerpt_hover', 'Extrait au survol', '', '.doc-row:hover .doc-row__excerpt' );
		fdnp_sc_add( $g, 'item_accent_hover', 'Numéro & référence au survol', 'saffron', '.doc-row:hover .doc-row__num, .doc-row:hover .doc-row__ref, .doc-row:hover .doc-row__ref i' );
		unset( $g );
	}
	if ( isset( $groups['mission'] ) ) {
		$g =& $groups['mission'];
		fdnp_sc_add( $g, 'quote', 'Citation', 'ink', '.mission__quote blockquote' );
		fdnp_sc_add( $g, 'cite', 'Attribution', 'ink', '.mission__cite' );
		fdnp_sc_add( $g, 'text', 'Paragraphe', 'ink', '.mission__text' );
		fdnp_sc_add( $g, 'btn_paper_bg', 'Bouton À propos · fond', 'paper', '.mission .btn--paper', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_text', 'Bouton À propos · texte', 'ink', '.mission .btn--paper' );
		fdnp_sc_add( $g, 'btn_paper_hover_bg', 'Bouton À propos · fond au survol', 'saffron', '.mission .btn--paper:hover, .mission .btn--paper:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_hover_text', 'Bouton À propos · texte au survol', 'ink', '.mission .btn--paper:hover, .mission .btn--paper:focus-visible' );
		fdnp_sc_add( $g, 'btn_ghost_border', 'Bouton FAQ · bordure', '', '.mission .btn--ghost-light', 'border-color' );
		fdnp_sc_add( $g, 'btn_ghost_text', 'Bouton FAQ · texte', 'ink', '.mission .btn--ghost-light' );
		fdnp_sc_add( $g, 'btn_ghost_hover_bg', 'Bouton FAQ · fond au survol', '', '.mission .btn--ghost-light:hover, .mission .btn--ghost-light:focus-visible', 'background-color' );
		fdnp_sc_add( $g, 'btn_ghost_hover_text', 'Bouton FAQ · texte au survol', 'ink', '.mission .btn--ghost-light:hover, .mission .btn--ghost-light:focus-visible' );
		unset( $g );
	}

	// ---------------------------------------------------------------- Sommaire
	if ( isset( $groups['sommaire_head'] ) ) {
		$g =& $groups['sommaire_head'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-head--sommaire .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.page-head--sommaire .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.page-head--sommaire .lead' );
		fdnp_sc_add( $g, 'link', 'Liens d’accès', 'ink', '.page-head--sommaire .text-link' );
		fdnp_sc_add( $g, 'link_hover', 'Liens d’accès au survol', 'flame', '.page-head--sommaire .text-link:hover' );
		fdnp_sc_add( $g, 'link_bar', 'Liens d’accès · trait', 'flame', '.page-head--sommaire .text-link::after', 'background-color' );
		unset( $g );
	}
	if ( isset( $groups['years'] ) ) {
		$g =& $groups['years'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.years .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.years .kicker' );
		fdnp_sc_add( $g, 'intro', 'Introduction', 'ink', '.years__intro' );
		fdnp_sc_add( $g, 'card_bg', 'Cartes année · fond', '', '.year-card', 'background-color' );
		fdnp_sc_add( $g, 'card_text', 'Cartes année · texte', 'ink', '.year-card, .year-card__year' );
		fdnp_sc_add( $g, 'card_border', 'Cartes année · bordure', '', '.year-card', 'border-color' );
		fdnp_sc_add( $g, 'card_count', 'Cartes année · compteur', '', '.year-card__count' );
		fdnp_sc_add( $g, 'card_hover_bg', 'Cartes année · fond au survol', 'ink', 'a.year-card:hover, .year-card:hover', 'background-color' );
		fdnp_sc_add( $g, 'card_hover_text', 'Cartes année · texte au survol', 'paper', 'a.year-card:hover, .year-card:hover, .year-card:hover .year-card__year' );
		fdnp_sc_add( $g, 'card_hover_count', 'Cartes année · compteur au survol', 'saffron', '.years .year-card:hover .year-card__count' );
		unset( $g );
	}
	if ( isset( $groups['toc'] ) ) {
		$g =& $groups['toc'];
		fdnp_sc_add( $g, 'title', 'Titres', 'ink', '.toc .display, .toc-chapter__title' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.toc .kicker' );
		fdnp_sc_add( $g, 'text', 'Paragraphes', 'ink', '.toc-part__intro p:not(.kicker), .toc-chapter__desc' );
		fdnp_sc_add( $g, 'num', 'Numéros de partie', 'flame', '.toc-part__num' );
		fdnp_sc_add( $g, 'link', 'Liens de chapitre', 'ink', '.toc .text-link' );
		fdnp_sc_add( $g, 'link_hover', 'Liens au survol', 'flame', '.toc .text-link:hover' );
		fdnp_sc_add( $g, 'aside_title', 'Menu latéral · titre & liens', 'ink', '.toc__nav .text-link, .toc__aside .kicker' );
		fdnp_sc_add( $g, 'aside_num', 'Menu latéral · numéros', 'flame', '.toc__nav .text-link span' );
		fdnp_sc_add( $g, 'aside_hover', 'Menu latéral · survol', 'flame', '.toc__nav .text-link:hover, .toc__nav .text-link.is-active, .toc__nav-sub a:hover, .toc__nav-sub a.is-active' );
		fdnp_sc_add( $g, 'aside_sub', 'Menu latéral · sous-liens', 'muted', '.toc__nav-sub a' );
		fdnp_sc_add( $g, 'aside_note', 'Menu latéral · note', 'muted', '.toc__aside-note' );
		fdnp_sc_add( $g, 'row_ref', 'Liste · références', 'flame', '.letter-row__ref' );
		fdnp_sc_add( $g, 'row_year', 'Liste · année', 'muted', '.letter-row__year' );
		fdnp_sc_add( $g, 'row_title', 'Liste · titres', 'ink', '.letter-row__title' );
		fdnp_sc_add( $g, 'row_bg_hover', 'Liste · fond au survol', 'ink', '.letter-row a:hover', 'background-color' );
		fdnp_sc_add( $g, 'row_text_hover', 'Liste · titre & flèche au survol', 'paper', '.letter-row a:hover, .letter-row a:hover .letter-row__title, .letter-row a:hover .letter-row__arrow' );
		fdnp_sc_add( $g, 'row_ref_hover', 'Liste · référence au survol', 'saffron', '.letter-row a:hover .letter-row__ref' );
		fdnp_sc_add( $g, 'row_year_hover', 'Liste · année au survol', '', '.letter-row a:hover .letter-row__year' );
		unset( $g );
	}

	// ---------------------------------------------------------------- À propos
	if ( isset( $groups['about_head'] ) ) {
		$g =& $groups['about_head'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-head--about .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.page-head--about .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.page-head--about .lead' );
		fdnp_sc_add( $g, 'facts_label', 'Repères · libellés', '', '.page-head__facts dt' );
		fdnp_sc_add( $g, 'facts_value', 'Repères · valeurs', 'ink', '.page-head__facts dd' );
		unset( $g );
	}
	if ( isset( $groups['about_intro'] ) ) {
		$g =& $groups['about_intro'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.apropos-intro .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.apropos-intro .kicker' );
		fdnp_sc_add( $g, 'lead', 'Chapeau', 'ink', '.apropos-intro__text .lead' );
		fdnp_sc_add( $g, 'text', 'Paragraphes', 'ink-soft', '.apropos-intro__text p' );
		unset( $g );
	}
	if ( isset( $groups['chrono'] ) ) {
		$g =& $groups['chrono'];
		fdnp_sc_add( $g, 'year', 'Année géante', 'ink', '.chrono__year' );
		fdnp_sc_add( $g, 'year_key', 'Année géante · date clé', 'flame', '.chrono__year.is-key' );
		fdnp_sc_add( $g, 'title', 'Titres des étapes', 'ink', '.chrono__step h3' );
		fdnp_sc_add( $g, 'text', 'Textes des étapes', 'ink-soft', '.chrono__step > p:not(.chrono__span), .chrono__step p' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre Chronologie', 'flame', '.chrono .kicker' );
		fdnp_sc_add( $g, 'span', 'Périodes', 'flame', '.chrono__span' );
		fdnp_sc_add( $g, 'mark', 'Repères · texte', 'ink', '.chrono__mark' );
		fdnp_sc_add( $g, 'mark_active', 'Repères · actif', 'flame', '.chrono__mark.is-active, .chrono__mark:hover' );
		fdnp_sc_add( $g, 'mark_dot', 'Repères · point actif', 'flame', '.chrono__mark.is-active i', 'background-color' );
		fdnp_sc_add( $g, 'bar', 'Barre · fond', '', '.chrono__bar', 'background-color' );
		fdnp_sc_add( $g, 'bar_fill', 'Barre · remplissage', 'flame', '.chrono__bar-fill', 'background-color' );
		fdnp_sc_add( $g, 'handle_bg', 'Poignée · fond', 'ink', '.chrono__handle', 'background-color' );
		fdnp_sc_add( $g, 'handle_text', 'Poignée · trait', 'paper', '.chrono__handle' );
		fdnp_sc_add( $g, 'handle_hover_bg', 'Poignée · fond au survol', 'flame', '.chrono__handle:hover, .chrono__handle:focus-visible, .chrono__handle.is-dragging', 'background-color' );
		fdnp_sc_add( $g, 'counter', 'Compteur', '', '.chrono__counter' );
		fdnp_sc_add( $g, 'counter_accent', 'Compteur · séparateur', 'flame', '.chrono__counter i' );
		unset( $g );
	}
	if ( isset( $groups['about_content'] ) ) {
		$g =& $groups['about_content'];
		fdnp_sc_add( $g, 'title', 'Titres', 'ink', '.apropos-content .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.apropos-content .kicker' );
		fdnp_sc_add( $g, 'text', 'Textes', 'ink', '.apropos-content__aside p, .quote-block p' );
		fdnp_sc_add( $g, 'link', 'Lien', 'ink', '.apropos-content .text-link' );
		fdnp_sc_add( $g, 'link_hover', 'Lien au survol', 'flame', '.apropos-content .text-link:hover' );
		fdnp_sc_add( $g, 'stat_num', 'Chiffres clés', 'flame', '.stat-row strong' );
		fdnp_sc_add( $g, 'stat_label', 'Libellés des chiffres', '', '.stat-row span, .stat-row small' );
		fdnp_sc_add( $g, 'quote_border', 'Citation · filet', 'flame', '.quote-block', 'border-left-color' );
		unset( $g );
	}
	if ( isset( $groups['about_sources'] ) ) {
		$g =& $groups['about_sources'];
		fdnp_sc_add( $g, 'title', 'Titre', 'paper', '.apropos-sources .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'saffron', '.apropos-sources .kicker' );
		fdnp_sc_add( $g, 'lead', 'Chapeau', 'paper', '.apropos-sources__text .lead' );
		fdnp_sc_add( $g, 'text', 'Paragraphes', 'paper', '.apropos-sources__text p' );
		fdnp_sc_add( $g, 'link', 'Liens dans le texte', 'saffron', '.apropos-sources__text a:not(.text-link)' );
		fdnp_sc_add( $g, 'link_hover', 'Liens au survol', 'saffron', '.apropos-sources__text a:hover' );
		fdnp_sc_add( $g, 'notice_bg', 'Encadré · fond', '', '.apropos-sources .notice-box', 'background-color' );
		fdnp_sc_add( $g, 'notice_border', 'Encadré · bordure', '', '.apropos-sources .notice-box', 'border-color' );
		fdnp_sc_add( $g, 'notice_text', 'Encadré · texte', 'paper', '.apropos-sources .notice-box p, .apropos-sources .notice-box strong' );
		unset( $g );
	}
	if ( isset( $groups['about_cta'] ) ) {
		$g =& $groups['about_cta'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-cta.bg-saffron .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.page-cta.bg-saffron .kicker' );
		fdnp_sc_add( $g, 'btn_ink_bg', 'Bouton principal · fond', 'ink', '.page-cta.bg-saffron .btn--ink', 'background-color' );
		fdnp_sc_add( $g, 'btn_ink_text', 'Bouton principal · texte', 'paper', '.page-cta.bg-saffron .btn--ink' );
		fdnp_sc_add( $g, 'btn_ink_hover_bg', 'Bouton principal · fond au survol', 'paper', '.page-cta.bg-saffron .btn--ink:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_ink_hover_text', 'Bouton principal · texte au survol', 'ink', '.page-cta.bg-saffron .btn--ink:hover' );
		fdnp_sc_add( $g, 'btn_line_border', 'Bouton secondaire · bordure', 'ink', '.page-cta.bg-saffron .btn--ink-line', 'border-color' );
		fdnp_sc_add( $g, 'btn_line_text', 'Bouton secondaire · texte', 'ink', '.page-cta.bg-saffron .btn--ink-line' );
		fdnp_sc_add( $g, 'btn_line_hover_bg', 'Bouton secondaire · fond au survol', 'ink', '.page-cta.bg-saffron .btn--ink-line:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_line_hover_text', 'Bouton secondaire · texte au survol', 'paper', '.page-cta.bg-saffron .btn--ink-line:hover' );
		unset( $g );
	}

	// ---------------------------------------------------------------- FAQ
	if ( isset( $groups['faq_head'] ) ) {
		$g =& $groups['faq_head'];
		fdnp_sc_add( $g, 'title', 'Titre', 'paper', '.page-head--faq .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'saffron', '.page-head--faq .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'paper', '.page-head--faq .lead' );
		unset( $g );
	}
	if ( isset( $groups['faq_body'] ) ) {
		$g =& $groups['faq_body'];
		fdnp_sc_add( $g, 'title', 'Titres de groupe', 'ink', '.faq .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.faq .kicker' );
		fdnp_sc_add( $g, 'question', 'Questions', 'ink', '.acc__trigger' );
		fdnp_sc_add( $g, 'question_hover', 'Questions au survol', 'flame', '.acc__trigger:hover' );
		fdnp_sc_add( $g, 'num', 'Numéros des questions', 'flame', '.acc__num' );
		fdnp_sc_add( $g, 'answer', 'Réponses', 'ink', '.acc__content p' );
		fdnp_sc_add( $g, 'answer_link', 'Liens dans les réponses', 'ink', '.acc__content a' );
		fdnp_sc_add( $g, 'aside_link', 'Menu latéral', 'ink', '.faq__nav .text-link' );
		fdnp_sc_add( $g, 'aside_num', 'Menu latéral · numéros', 'flame', '.faq__nav .text-link span' );
		fdnp_sc_add( $g, 'aside_link_hover', 'Menu latéral au survol', 'flame', '.faq__nav .text-link:hover' );
		fdnp_sc_add( $g, 'aside_note', 'Note latérale', 'muted', '.faq__aside-note' );
		fdnp_sc_add( $g, 'icon', 'Icône · fermée', 'ink', '.acc__icon' );
		fdnp_sc_add( $g, 'icon_open_bg', 'Icône ouverte · fond', 'flame', '.acc.is-open .acc__icon', 'background-color' );
		fdnp_sc_add( $g, 'icon_open_border', 'Icône ouverte · bordure', 'flame', '.acc.is-open .acc__icon', 'border-color' );
		fdnp_sc_add( $g, 'icon_open_text', 'Icône ouverte · trait', 'ink', '.acc.is-open .acc__icon' );
		unset( $g );
	}
	if ( isset( $groups['faq_cta'] ) ) {
		$g =& $groups['faq_cta'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-cta.bg-flame .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.page-cta.bg-flame .kicker' );
		fdnp_sc_add( $g, 'btn_paper_bg', 'Bouton sommaire · fond', 'paper', '.page-cta.bg-flame .btn--paper', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_text', 'Bouton sommaire · texte', 'ink', '.page-cta.bg-flame .btn--paper' );
		fdnp_sc_add( $g, 'btn_paper_hover_bg', 'Bouton sommaire · fond au survol', 'saffron', '.page-cta.bg-flame .btn--paper:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_hover_text', 'Bouton sommaire · texte au survol', 'ink', '.page-cta.bg-flame .btn--paper:hover' );
		fdnp_sc_add( $g, 'btn_ghost_border', 'Bouton personnages · bordure', 'ink', '.page-cta.bg-flame .btn--ghost-light', 'border-color' );
		fdnp_sc_add( $g, 'btn_ghost_text', 'Bouton personnages · texte', 'ink', '.page-cta.bg-flame .btn--ghost-light' );
		fdnp_sc_add( $g, 'btn_ghost_hover_bg', 'Bouton personnages · fond au survol', '', '.page-cta.bg-flame .btn--ghost-light:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_ghost_hover_text', 'Bouton personnages · texte au survol', 'ink', '.page-cta.bg-flame .btn--ghost-light:hover' );
		unset( $g );
	}

	// ---------------------------------------------------------------- Personnages
	if ( isset( $groups['persos_head'] ) ) {
		$g =& $groups['persos_head'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-head--persos .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.page-head--persos .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.page-head--persos .lead' );
		fdnp_sc_add( $g, 'count', 'Compteur', 'ink', '.page-head__count' );
		unset( $g );
	}
	if ( isset( $groups['persos_body'] ) ) {
		$g =& $groups['persos_body'];
		fdnp_sc_add( $g, 'title', 'Titres', 'ink', '.persos .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.persos .kicker' );
		fdnp_sc_add( $g, 'filter', 'Filtres', 'muted', '.filter-btn' );
		fdnp_sc_add( $g, 'filter_hover', 'Filtres au survol / actifs', 'ink', '.filter-btn:hover, .filter-btn.is-active' );
		fdnp_sc_add( $g, 'filter_bar', 'Filtres · trait actif', 'flame', '.filter-btn::after', 'background-color' );
		fdnp_sc_add( $g, 'card_bg', 'Cartes · fond', 'cream', '.perso-card', 'background-color' );
		fdnp_sc_add( $g, 'card_border', 'Cartes · bordure', '', '.perso-card', 'border-color' );
		fdnp_sc_add( $g, 'card_name', 'Cartes · nom', 'ink', '.perso-card__name' );
		fdnp_sc_add( $g, 'card_role', 'Cartes · fonction', '', '.perso-card__role' );
		fdnp_sc_add( $g, 'card_meta', 'Cartes · dates & compteur', 'flame', '.perso-card__meta' );
		fdnp_sc_add( $g, 'card_hover_bg', 'Cartes · fond au survol', 'ink', 'a.perso-card:hover, .perso-card:hover', 'background-color' );
		fdnp_sc_add( $g, 'card_hover_text', 'Cartes · nom & flèche au survol', 'paper', 'a.perso-card:hover, .perso-card:hover, .perso-card:hover .perso-card__name, .perso-card:hover .perso-card__arrow' );
		fdnp_sc_add( $g, 'card_role_hover', 'Cartes · fonction au survol', '', '.perso-card:hover .perso-card__role' );
		fdnp_sc_add( $g, 'card_meta_hover', 'Cartes · compteur au survol', 'saffron', '.perso-card:hover .perso-card__meta' );
		unset( $g );
	}
	if ( isset( $groups['persos_cta'] ) ) {
		$g =& $groups['persos_cta'];
		fdnp_sc_add( $g, 'title', 'Titre', 'paper', '.page-cta.bg-forest .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'saffron', '.page-cta.bg-forest .kicker' );
		fdnp_sc_add( $g, 'btn_paper_bg', 'Bouton sommaire · fond', 'paper', '.page-cta.bg-forest .btn--paper', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_text', 'Bouton sommaire · texte', 'ink', '.page-cta.bg-forest .btn--paper' );
		fdnp_sc_add( $g, 'btn_paper_hover_bg', 'Bouton sommaire · fond au survol', 'saffron', '.page-cta.bg-forest .btn--paper:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_hover_text', 'Bouton sommaire · texte au survol', 'ink', '.page-cta.bg-forest .btn--paper:hover' );
		fdnp_sc_add( $g, 'btn_ghost_border', 'Bouton secondaire · bordure', '', '.page-cta.bg-forest .btn--ghost-light', 'border-color' );
		fdnp_sc_add( $g, 'btn_ghost_text', 'Bouton secondaire · texte', 'paper', '.page-cta.bg-forest .btn--ghost-light' );
		fdnp_sc_add( $g, 'btn_ghost_hover_bg', 'Bouton secondaire · fond au survol', '', '.page-cta.bg-forest .btn--ghost-light:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_ghost_hover_text', 'Bouton secondaire · texte au survol', 'paper', '.page-cta.bg-forest .btn--ghost-light:hover' );
		unset( $g );
	}
	if ( isset( $groups['perso_hero'] ) ) {
		$g =& $groups['perso_hero'];
		fdnp_sc_add( $g, 'title', 'Nom', 'ink', '.perso-hero .display' );
		fdnp_sc_add( $g, 'role', 'Fonction', 'ink', '.perso-hero__role' );
		fdnp_sc_add( $g, 'dates', 'Dates & lieu', 'ink', '.perso-hero__dates, .perso-hero__place' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.perso-hero .kicker' );
		fdnp_sc_add( $g, 'breadcrumb', 'Fil d’Ariane', '', '.perso-hero .breadcrumb' );
		fdnp_sc_add( $g, 'breadcrumb_hover', 'Fil d’Ariane au survol', 'flame', '.perso-hero .breadcrumb a:hover' );
		unset( $g );
	}
	if ( isset( $groups['perso_body'] ) ) {
		$g =& $groups['perso_body'];
		fdnp_sc_add( $g, 'title', 'Titres', 'ink', '.perso-body .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.perso-body .kicker' );
		fdnp_sc_add( $g, 'text', 'Biographie', 'ink', '.perso-body__text, .prose p' );
		fdnp_sc_add( $g, 'meta', 'Mentions', 'muted', '.perso-body__meta' );
		fdnp_sc_add( $g, 'facts_label', 'Champs · libellés', 'muted', '.perso-body__facts dt' );
		fdnp_sc_add( $g, 'facts_value', 'Champs · valeurs', 'ink', '.perso-body__facts dd' );
		fdnp_sc_add( $g, 'link', 'Liens', 'ink', '.perso-body .text-link' );
		fdnp_sc_add( $g, 'link_hover', 'Liens au survol', 'flame', '.perso-body .text-link:hover' );
		fdnp_sc_add( $g, 'link_bar', 'Liens · trait', 'flame', '.perso-body .text-link::after', 'background-color' );
		unset( $g );
	}
	if ( isset( $groups['perso_letters'] ) ) {
		$g =& $groups['perso_letters'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.perso-letters .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.perso-letters .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.perso-letters .section-head__lead' );
		fdnp_sc_add( $g, 'link', 'Liens', 'ink', '.perso-letters .text-link' );
		unset( $g );
	}
	if ( isset( $groups['perso_others'] ) ) {
		$g =& $groups['perso_others'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.perso-others .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.perso-others .kicker' );
		unset( $g );
	}

	// ---------------------------------------------------------------- Lettres
	if ( isset( $groups['letter_hero'] ) ) {
		$g =& $groups['letter_hero'];
		fdnp_sc_add( $g, 'title', 'Titre de la lettre', 'ink', '.letter-hero .display--title' );
		fdnp_sc_add( $g, 'ref', 'Référence', 'flame', '.letter-hero__ref' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre / chapitre', 'flame', '.letter-hero .kicker, .letter-hero__chapter' );
		fdnp_sc_add( $g, 'meta', 'Métadonnées', 'muted', '.letter-hero__meta' );
		fdnp_sc_add( $g, 'breadcrumb', 'Fil d’Ariane', 'muted', '.letter-hero .breadcrumb' );
		fdnp_sc_add( $g, 'breadcrumb_hover', 'Fil d’Ariane au survol', 'flame', '.letter-hero .breadcrumb a:hover' );
		unset( $g );
	}
	if ( isset( $groups['letter_reading'] ) ) {
		$g =& $groups['letter_reading'];
		fdnp_sc_add( $g, 'heading', 'Titres internes', 'ink', '.letter-body h2, .letter-body h3, .letter-body h4' );
		fdnp_sc_add( $g, 'text', 'Texte de la lettre', 'ink', '.letter-body, .letter-body p' );
		fdnp_sc_add( $g, 'kicker', 'Notice · sur-titres', 'flame', '.letter-side .kicker' );
		fdnp_sc_add( $g, 'note', 'Notice · note de source', '', '.letter-side__note' );
		fdnp_sc_add( $g, 'facts_label', 'Notice · libellés', 'muted', '.letter-side__facts dt' );
		fdnp_sc_add( $g, 'facts_value', 'Notice · valeurs', 'ink', '.letter-side__facts dd' );
		fdnp_sc_add( $g, 'link', 'Liens du texte', 'flame-dark', '.letter-body a:not(.personnage-link), .letter-side__facts dd a' );
		fdnp_sc_add( $g, 'link_hover', 'Liens du texte au survol', 'ink', '.letter-body a:hover' );
		fdnp_sc_add( $g, 'personnage_link_hover', 'Liens Personnages au survol', 'flame-dark', '.letter-body .personnage-link:hover' );
		fdnp_sc_add( $g, 'blockquote_border', 'Citations · filet', 'flame-dark', '.letter-body blockquote', 'border-left-color' );
		fdnp_sc_add( $g, 'intro', 'Chapeau (introduction)', 'ink-soft', '.letter-intro' );
		fdnp_sc_add( $g, 'figcaption', 'Légendes d’images', 'muted', '.letter-body .letter-figure figcaption' );
		fdnp_sc_add( $g, 'next_link', 'Texte précédent / suivant', 'ink', '.letter-next__link' );
		fdnp_sc_add( $g, 'next_hover_bg', 'Texte suivant · fond au survol', 'ink', '.letter-next__link:hover', 'background-color' );
		fdnp_sc_add( $g, 'next_hover_text', 'Texte suivant · texte au survol', 'paper', '.letter-next__link:hover, .letter-next__link:hover .kicker' );
		unset( $g );
	}
	if ( isset( $groups['letter_notes'] ) ) {
		$g =& $groups['letter_notes'];
		fdnp_sc_add( $g, 'text', 'Notes', 'ink-soft', '.letter-body ol.recueil-notes, .letter-body ol.recueil-notes li' );
		fdnp_sc_add( $g, 'ref', 'Appels de note', 'flame', '.letter-body sup.recueil-note-ref a, .letter-body .recueil-note-ref a' );
		unset( $g );
	}
	if ( isset( $groups['letter_figures'] ) ) {
		$g =& $groups['letter_figures'];
		fdnp_sc_add( $g, 'title', 'Titre', 'paper', '.letter-section--figures .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'saffron', '.letter-section--figures .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', '', '.letter-section--figures .section-head__lead' );
		fdnp_sc_add( $g, 'link', 'Lien galerie', 'paper', '.letter-section--figures .text-link--light' );
		fdnp_sc_add( $g, 'link_hover', 'Lien galerie au survol', 'saffron', '.letter-section--figures .text-link--light:hover' );
		fdnp_sc_add( $g, 'link_bar', 'Lien galerie · trait', 'saffron', '.letter-section--figures .text-link::after', 'background-color' );
		unset( $g );
	}
	if ( isset( $groups['letter_more'] ) ) {
		$g =& $groups['letter_more'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.letter-section--related .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.letter-section--related .kicker' );
		fdnp_sc_add( $g, 'link', 'Lien sommaire', 'ink', '.letter-section--related .text-link' );
		fdnp_sc_add( $g, 'link_hover', 'Lien sommaire au survol', 'ink', '.letter-section--related .text-link:hover' );
		fdnp_sc_add( $g, 'link_bar', 'Lien sommaire · trait', 'ink', '.letter-section--related .text-link::after', 'background-color' );
		unset( $g );
	}

	// ---------------------------------------------------------------- Pages & archives
	if ( isset( $groups['legal_body'] ) ) {
		$g =& $groups['legal_body'];
		fdnp_sc_add( $g, 'title', 'Titres', 'ink', '.page-default .display, .prose h2' );
		fdnp_sc_add( $g, 'text', 'Textes', 'ink', '.prose p, .prose li' );
		fdnp_sc_add( $g, 'link', 'Liens', 'flame', '.prose a' );
		fdnp_sc_add( $g, 'link_hover', 'Liens au survol', 'ink', '.prose a:hover' );
		unset( $g );
	}
	if ( isset( $groups['archive_head'] ) ) {
		$g =& $groups['archive_head'];
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.page-head--archive .display, .page-head--search .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'flame', '.page-head--archive .kicker, .page-head--search .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte d’introduction', 'ink', '.page-head--archive .lead, .page-head--search .lead' );
		fdnp_sc_add( $g, 'search_input', 'Recherche · champ', 'ink', '.search-line input' );
		fdnp_sc_add( $g, 'search_focus', 'Recherche · focus', 'flame', '.search-line input:focus', 'border-color' );
		fdnp_sc_add( $g, 'search_button', 'Recherche · bouton', 'ink', '.search-line button' );
		fdnp_sc_add( $g, 'search_button_hover', 'Recherche · bouton au survol', 'flame', '.search-line button:hover' );
		unset( $g );
	}
	if ( isset( $groups['archive_body'] ) ) {
		$g =& $groups['archive_body'];
		fdnp_sc_add( $g, 'title', 'Titres des cartes', 'ink', '.letter-card__title, .empty-state .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titres', 'flame', '.archive-body .kicker' );
		fdnp_sc_add( $g, 'card_bg', 'Cartes · fond', 'cream', 'a.letter-card, .letter-card', 'background-color' );
		fdnp_sc_add( $g, 'card_border', 'Cartes · bordure', '', '.letter-card', 'border-color' );
		fdnp_sc_add( $g, 'card_text', 'Cartes · texte', 'ink', '.archive-body, .empty-state p' );
		fdnp_sc_add( $g, 'card_ref', 'Cartes · référence', 'flame', '.letter-card__ref' );
		fdnp_sc_add( $g, 'card_year', 'Cartes · année', '', '.letter-card__year' );
		fdnp_sc_add( $g, 'card_excerpt', 'Cartes · extrait', '', '.letter-card__excerpt' );
		fdnp_sc_add( $g, 'card_more', 'Cartes · pied', 'ink', '.letter-card__more' );
		fdnp_sc_add( $g, 'card_hover_bg', 'Cartes · fond au survol', 'ink', 'a.letter-card:hover, .letter-card:hover', 'background-color' );
		fdnp_sc_add( $g, 'card_hover_text', 'Cartes · titre & pied au survol', 'paper', 'a.letter-card:hover, .letter-card:hover, .letter-card:hover .letter-card__title, .letter-card:hover .letter-card__more' );
		fdnp_sc_add( $g, 'card_hover_excerpt', 'Cartes · extrait au survol', '', '.letter-card:hover .letter-card__excerpt' );
		fdnp_sc_add( $g, 'card_hover_ref', 'Cartes · référence au survol', 'saffron', '.letter-card:hover .letter-card__ref' );
		fdnp_sc_add( $g, 'card_hover_year', 'Cartes · année au survol', '', '.letter-card:hover .letter-card__year' );
		fdnp_sc_add( $g, 'toggle', 'Vue · bouton', 'ink', '.search-view__btn' );
		fdnp_sc_add( $g, 'toggle_active_bg', 'Vue · bouton actif fond', 'ink', '.search-view__btn.is-active', 'background-color' );
		fdnp_sc_add( $g, 'toggle_active_text', 'Vue · bouton actif texte', 'paper', '.search-view__btn.is-active' );
		fdnp_sc_add( $g, 'pagination', 'Pagination · texte', 'ink', '.pagination a, .pagination .current' );
		fdnp_sc_add( $g, 'pagination_active_bg', 'Pagination · actif fond', 'ink', '.pagination .current, .pagination a:hover', 'background-color' );
		fdnp_sc_add( $g, 'pagination_active_text', 'Pagination · actif texte', 'paper', '.pagination .current, .pagination a:hover' );
		unset( $g );
	}
	if ( isset( $groups['error_page'] ) ) {
		$g =& $groups['error_page'];
		fdnp_sc_add( $g, 'code', 'Code 404', 'paper', '.error-page__code' );
		fdnp_sc_add( $g, 'title', 'Titre', 'ink', '.error-page .display' );
		fdnp_sc_add( $g, 'kicker', 'Sur-titre', 'ink', '.error-page .kicker' );
		fdnp_sc_add( $g, 'lead', 'Texte', 'ink', '.error-page .lead' );
		fdnp_sc_add( $g, 'btn_paper_bg', 'Bouton sommaire · fond', 'ink', '.error-page .btn--paper', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_text', 'Bouton sommaire · texte', 'paper', '.error-page .btn--paper' );
		fdnp_sc_add( $g, 'btn_paper_hover_bg', 'Bouton sommaire · fond au survol', 'paper', '.error-page .btn--paper:hover', 'background-color' );
		fdnp_sc_add( $g, 'btn_paper_hover_text', 'Bouton sommaire · texte au survol', 'ink', '.error-page .btn--paper:hover' );
		unset( $g );
	}
	return $groups;
}

/**
 * Tous les groupes pour un contexte (communs + page), enrichis.
 *
 * @param string $context Contexte.
 * @return array
 */
function fdnp_section_color_groups( $context = '' ) {
	if ( '' === $context ) {
		$context = fdnp_current_context();
	}
	$common = fdnp_sc_extend_common_groups( fdnp_sc_common_groups() );
	$page   = fdnp_sc_extend_page_groups( fdnp_sc_page_groups( $context ) );
	return array_merge( $common, $page );
}

/**
 * Tous les groupes de toutes les pages (pour les presets complets et le sanitize).
 *
 * @return array
 */
function fdnp_all_section_color_groups() {
	$all = fdnp_sc_extend_common_groups( fdnp_sc_common_groups() );
	foreach ( array( 'front', 'sommaire', 'about', 'faq', 'personnages', 'personnage', 'letter', 'legal', 'default', 'search', 'archive', '404' ) as $ctx ) {
		$all = array_merge( $all, fdnp_sc_extend_page_groups( fdnp_sc_page_groups( $ctx ) ) );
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
 * Les parties communes acceptent une clé globale « groupe.champ » et une
 * surcharge par page « contexte::groupe.champ ».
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
	$tokens   = fdnp_section_color_tokens();
	$contexts = array( 'front', 'sommaire', 'about', 'faq', 'personnages', 'personnage', 'letter', 'legal', 'default', 'search', 'archive', '404' );
	$allowed  = array();
	foreach ( $contexts as $ctx ) {
		foreach ( fdnp_section_color_groups( $ctx ) as $gkey => $group ) {
			$is_common = ! empty( $group['common'] );
			foreach ( $group['fields'] as $fkey => $field ) {
				$k = $gkey . '.' . $fkey;
				$allowed[ $k ] = true;
				if ( $is_common ) {
					$allowed[ $ctx . '::' . $k ] = true;
				}
			}
		}
	}
	$out = array();
	foreach ( $data as $k => $val ) {
		if ( ! isset( $allowed[ $k ] ) ) {
			continue;
		}
		$val = (string) $val;
		if ( '' === $val || isset( $tokens[ $val ] ) ) {
			$out[ $k ] = $val;
		}
	}
	return $out;
}

/**
 * CSS des couleurs de sections pour le contexte courant.
 * Les valeurs sont des références var(--token) de la palette ; pour les parties
 * communes, la surcharge de la page courante est prioritaire sur le réglage global.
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
		$is_common = ! empty( $group['common'] );
		foreach ( $group['fields'] as $fkey => $field ) {
			$k     = $gkey . '.' . $fkey;
			$value = '';
			if ( $is_common ) {
				$override_key = $context . '::' . $k;
				if ( isset( $values[ $override_key ] ) && '' !== $values[ $override_key ] ) {
					$value = $values[ $override_key ];
				} elseif ( isset( $values[ $k ] ) && '' !== $values[ $k ] ) {
					$value = $values[ $k ];
				}
			} elseif ( isset( $values[ $k ] ) && '' !== $values[ $k ] ) {
				$value = $values[ $k ];
			}
			if ( '' === $value ) {
				$value = isset( $field['default'] ) ? $field['default'] : '';
			}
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
