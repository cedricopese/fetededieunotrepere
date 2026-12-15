# FDNP — Fête de Dieu Notre Père

Thème WordPress éditorial et documentaire pour le recueil **Fête de Dieu Notre Père** (version 1.2.0).

## Parti pris

- **Typographies par élément** : EB Garamond et Poppins par défaut, avec 11 polices disponibles et un réglage indépendant pour les titres, les textes d’interface, les lettres, les citations, les boutons et le menu.
- **Palette** : 12 couleurs modifiables en direct par sliders en pourcentage ou saisie hexadécimale, presets enregistrables et réinitialisation aux réglages usine.
- **Mouvement** : GSAP, Rolly sur toutes les pages bureau (avec sticky émulé), Splide, Three.js sur l’accueil, bandeau déroulant physique draggable.
- **Aucune ombre, aucun halo, aucun dégradé** sur les éléments d’interface.

## Fonctionnalités

- **Accueil** : hero avec carte 3D Deus Abba dans un cadre blanc, rayons pointillés/tiretés animés dans tout le hero, manifeste, chiffres, carrousel des parties, textes pour commencer, citation, téléchargement du recueil.
- **Loader** : croix en deux barres animée (verticale puis horizontale à l’entrée, verticale puis horizontale à la sortie) ; même animation sur le logo de l’en-tête et à l’apparition du logo du pied de page.
- **Menu plein écran** : ouverture et fermeture animées, sans bordure superflue.
- **Sommaire** : filtre instantané, catégories par année, classement par partie et chapitre.
- **Personnages** : 39 fiches installées à l’activation, liens automatiques vers les fiches dans les contenus.
- **À propos** : chronologie scrollytelling horizontale avec poignée déplaçable et apparition séquentielle des chiffres et des titres.
- **Lettres** : texte en Poppins, mise en page magazine, citations en EB Garamond, notes compactes, notice collante.
- **FAQ** : accordéons animés.
- **Pied de page** : bandeau défilant draggable avec icône main, navigation, partage (e-mail, WhatsApp, Facebook), téléchargement du recueil PDF, newsletter, liens légaux.
- **Pages légales** : Mentions légales et Politique de confidentialité créées automatiquement.
- **Mode maintenance** et **éditeur DEV** (palette, presets, typographie) réservés aux administrateurs.
- **Barre de navigation** plus grande, escamotable au scroll, aux couleurs du menu ouvert ; barre de défilement personnalisée au premier plan.

## Installation

1. Téléverser `fdnp-theme-1.2.0.zip` dans **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.
2. À l’activation ou à la mise à jour, le thème crée ou complète les catégories Années, les fiches Personnages, les pages (dont les pages légales) et le menu principal sans écraser les contenus existants.

## Personnalisation

- Palette, presets de couleurs et polices par élément : bouton **DEV · Réglages** en bas à droite du site public lorsqu’on est connecté en administrateur, ou **Réglages → FDNP** pour le mode maintenance et la réinitialisation de la palette.
- Photos des personnages : champ `_fdnp_photo` ou image mise en avant.
- Téléchargement du recueil : option `fdnp_recueil_pdf` ou filtre `fdnp_recueil_pdf_url`.

## Dépendances

- GSAP 3.12.5 (CDN jsDelivr), Three.js 0.149.0 (CDN jsDelivr, accueil uniquement)
- Rolly.js 0.4.0 et Splide.js 4.1.4 (copiés localement dans `assets/vendor/`)
- Polices Google Fonts
