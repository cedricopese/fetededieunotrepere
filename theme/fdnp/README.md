# FDNP — Fête de Dieu Notre Père

Thème WordPress éditorial et documentaire pour le recueil **Fête de Dieu Notre Père** (version 1.4.0).

## Parti pris

- **Typographies** : catalogue complet Google Fonts (1961 familles) et Fontshare (100 familles) ; réglage par groupe d’éléments (titres, textes, lettres, citations, boutons, menu) avec propriétés avancées masquées dans chaque groupe : taille, graisse, interlignage, variante, style.
- **Couleurs** : palette de 12 couleurs modifiable par sliders en pourcentage ou saisie directe (pourcentage / hexadécimal) ; couleurs indépendantes par section pour chaque page et sections communes (navigation, menu, pied de page, loader/scrollbar), toutes référencées sur les variables de la palette pour rester dynamiques.
- **Presets complets** : enregistrement et réapplication de tous les réglages (palette + typographie + couleurs de sections). Le bouton **Réinitialiser** de l’éditeur DEV prépare les valeurs par défaut sans les appliquer ni les enregistrer avant un clic sur **Enregistrer**.
- **Aucune ombre, aucun halo, aucun dégradé** sur les éléments d’interface.

## Fonctionnalités

- **Accueil** : carte 3D Deus Abba dans un cadre blanc avec zoom prononcé au centre, rayons pointillés/tiretés en rotation horaire lente dont l’inertie suit le déplacement latéral de la souris (ralentit jusqu’à inverser vers la gauche, accélère vers la droite, reprend son sens à l’arrêt) ; bouton « Découvrir le projet » en vert forêt ; citation et mission avec boutons sur une ligne et citation centrée ; quatre portes d’entrée aux survols contrastés ; **roue inertielle Three.js** des figures du recueil dans le manifeste (verticale sur bureau, horizontale sur mobile, photos 9/16 ou monogrammes, flou et diffusion selon la distance, noms sur le côté, scroll + prise manuelle + rotation automatique lente + physique).
- **Loader** : croix chrétienne animée en deux barres (verticale longue, horizontale plus courte et haute), pause de 0,33 s, sortie inversée ; même animation sur le logo de l’en-tête et du pied de page.
- **Navigation** : barre escamotable au scroll, révélée après 140 px de remontée, aux couleurs du menu ouvert ; menu plein écran fluide avec libellé Menu/Fermer animé et fermeture animée.
- **Rolly** sur toutes les pages (bureau, tablette et mobile) avec scroll natif lissé et sticky émulé sur bureau ; barre de défilement personnalisée dont la poignée atteint le bas de page.
- **Sommaire** : classement par année, liste décalée à gauche et menu « Sur cette page » collant à droite (parties et chapitres).
- **Chronologie (À propos)** : section épinglée pleine hauteur pilotée par le scroll Rolly, magnétisme aux repères (pauses du curseur), année géante continue, repères et compteur synchronisés, révélation du texte image par image en fonction de la position de scroll, poignée déplaçable, clics sur la barre et les repères.
- **Recherche** : résultats de lettres affichables en grille ou en **coverflow 3D Three.js** (glisser, molette, flèches, clic pour ouvrir).
- **Bandeau déroulant** : plus haut à taille de texte inchangée, défilement automatique inversé par rapport au sens du glisser, glisser-lancer physique, icône main masquée.
- **Partage réseaux sociaux** : changement de couleur seul, sans mouvement des icônes.
- **Boutons** : icônes-fleches animées en va-et-vient continu dans leur direction.
- **Lettres** : Poppins, mise en page magazine, citations EB Garamond, notes compactes et grasses, notice collante.
- **Contenus** : 39 fiches Personnages liées automatiquement, FAQ, pages légales, téléchargement PDF, newsletter, mode maintenance, éditeur DEV.

## Installation

1. Téléverser `fdnp-theme-1.4.0.zip` dans **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.

## Personnalisation

- Bouton **DEV · Réglages** en bas à droite du site public pour les administrateurs connectés : presets complets, palette, couleurs par section selon la page courante, typographie avancée par élément.
- **Réglages → FDNP** : mode maintenance et réinitialisation de la palette.

## Dépendances

- GSAP 3.12.5 (CDN jsDelivr), Three.js 0.149.0 (CDN jsDelivr, accueil et recherche)
- Rolly.js 0.4.0 et Splide.js 4.1.4 (copiés localement dans `assets/vendor/`)
- Polices Google Fonts et Fontshare chargées dynamiquement selon les réglages actifs
