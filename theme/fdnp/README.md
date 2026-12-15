# FDNP — Fête de Dieu Notre Père

Thème WordPress éditorial et documentaire pour le recueil **Fête de Dieu Notre Père** (version 1.3.0).

## Parti pris

- **Typographies** : catalogue complet Google Fonts (1961 familles) et Fontshare (100 familles) ; réglage par groupe d’éléments (titres, textes, lettres, citations, boutons, menu) avec propriétés avancées masquées dans chaque groupe : taille, graisse, interlignage, variante, style.
- **Couleurs** : palette de 12 couleurs modifiable par sliders en pourcentage ou saisie directe (pourcentage / hexadécimal) ; couleurs indépendantes par section pour chaque page et sections communes (navigation, menu, pied de page, loader/scrollbar), toutes référencées sur les variables de la palette pour rester dynamiques.
- **Presets complets** : enregistrement et réapplication de tous les réglages (palette + typographie + couleurs de sections).
- **Aucune ombre, aucun halo, aucun dégradé** sur les éléments d’interface.

## Fonctionnalités

- **Accueil** : carte 3D Deus Abba dans un cadre blanc avec zoom léger au centre, rayons pointillés/tiretés en rotation horaire lente, rectangle arrière et textes en couleurs inversées ; manifeste, chiffres, carrousel, textes pour commencer, citation, téléchargement du recueil.
- **Loader** : croix chrétienne animée en deux barres (verticale longue, horizontale plus courte et haute), pause de 0,33 s, sortie inversée ; même animation sur le logo de l’en-tête et du pied de page.
- **Navigation** : barre escamotable au scroll, révélée après 140 px de remontée, aux couleurs du menu ouvert ; menu plein écran avec fermeture animée.
- **Rolly** sur toutes les pages bureau avec sticky émulé ; barre de défilement personnalisée dont la poignée atteint le bas de page.
- **Chronologie** : section fixe sans secousses, compteur d’années continu de 1932 à 2024 (dates clés en couleur accent), pagination animée, groupes de texte en fondu avec animations indépendantes, curseur physique (accélération/décélération lentes, lancer), molette sur la barre pour faire défiler la chronologie sans déplacer la page.
- **Bandeau déroulant** : icône main, glisser-lancer physique dans le bon sens.
- **Lettres** : Poppins, mise en page magazine, citations EB Garamond, notes compactes et grasses, notice collante.
- **Contenus** : 39 fiches Personnages liées automatiquement, FAQ, pages légales, téléchargement PDF, newsletter, mode maintenance, éditeur DEV.

## Installation

1. Téléverser `fdnp-theme-1.3.0.zip` dans **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.

## Personnalisation

- Bouton **DEV · Réglages** en bas à droite du site public pour les administrateurs connectés : presets complets, palette, couleurs par section selon la page courante, typographie avancée par élément.
- **Réglages → FDNP** : mode maintenance et réinitialisation de la palette.

## Dépendances

- GSAP 3.12.5 (CDN jsDelivr), Three.js 0.149.0 (CDN jsDelivr, accueil uniquement)
- Rolly.js 0.4.0 et Splide.js 4.1.4 (copiés localement dans `assets/vendor/`)
- Polices Google Fonts et Fontshare chargées dynamiquement selon les réglages actifs
