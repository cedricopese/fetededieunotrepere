# FDNP — Fête de Dieu Notre Père

Thème WordPress éditorial et documentaire, pensé pour le recueil **Fête de Dieu Notre Père**.

## Parti pris

- **Typographies** : EB Garamond pour le display, les menus et les boutons ; Poppins pour l’interface et les textes courants (25 px sur bureau) ; IM Fell DW Pica pour le texte des lettres.
- **Palette** : parchemin, encre, vert forêt, vermillon et safran. Aucune ombre, aucun dégradé, aucun halo.
- **Mouvement** : GSAP (apparitions séquentielles de caractères, menu plein écran, accordéons, chronologie, compteurs), Rolly pour le scroll de la page d’accueil sur bureau, Splide pour les carrousels.
- **Défilement** : barre personnalisée collée au bord droit, poignée rectangulaire rouge de 26 px passant à 35 px au survol.
- **Boutons** : grands et larges, sans déplacement du bouton ; seuls le texte et l’icône évoluent. Les liens texte sont soulignés d’une barre de 4 px au survol.
- **Cartes** : entièrement cliquables, curseur main.

## Fonctionnalités

- Page d’accueil complète (hero, manifeste, chiffres, carrousel des parties, textes pour commencer, citation, pied de page).
- **Sommaire des lettres** : filtre instantané, classement par partie et chapitre, et **catégories par année** créées automatiquement à l’activation.
- **Personnages** : type de contenu dédié, 38 fiches installées à l’activation, filtres par famille, pages de fiches reliées aux lettres et aux notes.
- **Chronologie** scrollytelling dans À propos : paragraphes centrés qui se succèdent au fil du scroll, barre de progression et repères cliquables.
- **FAQ** avec accordéons animés.
- **Pied de page** pleine largeur : marquee, navigation, partage (e-mail, WhatsApp, X, copie du lien, GitHub) et formulaire de newsletter.
- **Formulaire de newsletter** fonctionnel (enregistrement des adresses dans une option WordPress).
- **Recherche** limitée aux textes du recueil.

## Installation

1. Téléverser `fdnp.zip` dans **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.
2. À l’activation, le thème crée ou relie automatiquement :
   - les catégories **Années** et une catégorie par année, puis classe chaque texte ;
   - les **38 fiches Personnages** et leurs liens vers les textes ;
   - les pages **Accueil**, **Sommaire des lettres**, **Personnages**, **À propos** et **FAQ**, avec leurs gabarits ;
   - le menu **Navigation FDNP** affecté à l’emplacement principal.
3. Les pages existantes ne sont jamais écrasées : seuls leur gabarit et leur statut sont mis à jour.

## Personnalisation

- Couleurs, polices et espacements : variables en tête de `assets/css/main.css`.
- Photos des personnages : renseigner le champ `_fdnp_photo` ou définir une **image mise en avant** sur la fiche.
- Textes de la chronologie et de la FAQ : `page-a-propos.php` et `page-faq.php`.
- Citation et chiffres de l’accueil : `front-page.php`.
- Données des personnages installés : `inc/personnages-data.php`.

## Dépendances

- GSAP 3.12.5 (CDN jsDelivr)
- Rolly.js 0.4.0 (copie locale, licence MIT)
- Splide 4.1.4 (copie locale, licence MIT)
- Polices Google Fonts : EB Garamond, IM Fell DW Pica, Poppins (SIL Open Font License)
- Icône : croix SVG intégrée ; visuel de la page d’accueil et portrait de Mgr Arizmendi issus du recueil.
