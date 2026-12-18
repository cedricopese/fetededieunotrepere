# FDNP — Fête de Dieu Notre Père

Thème WordPress éditorial et documentaire pour le recueil **Fête de Dieu Notre Père** (version 1.6.11).

## Parti pris

- **Typographies** : catalogue complet Google Fonts (1961 familles) et Fontshare (100 familles) ; réglage par groupe d’éléments (titres, textes, lettres, citations, boutons, menu) avec propriétés avancées masquées dans chaque groupe : taille, graisse, interlignage, variante, style.
- **Couleurs** : palette de 12 couleurs aux libellés dynamiques dans l’éditeur DEV (« Couleur #HEX »), modifiable par sliders en pourcentage ou saisie directe (pourcentage / hexadécimal) ; couleurs indépendantes par section pour chaque page et parties communes (navigation, menu, pied de page, loader/scrollbar), toutes référencées sur les variables de la palette pour rester dynamiques.
- **Couleurs de sections détaillées** : fonds, textes, titres, accents, liens, boutons (fond, texte, bordure, survol) et états de survol des cartes, listes et filtres sont réglables groupe par groupe ; les menus déroulants affichent directement les couleurs de la palette. Pour les parties communes (navigation, menu, pied de page, loader), une case à cocher permet d’appliquer l’édition **globalement à tout le site** ou **uniquement à la page courante**.
- **Presets complets** : enregistrement et réapplication de tous les réglages (palette + typographie + couleurs de sections). Le bouton **Réinitialiser** de l’éditeur DEV prépare les valeurs par défaut sans les appliquer ni les enregistrer avant un clic sur **Enregistrer**.
- **Aucune ombre, aucun halo, aucun dégradé** sur les éléments d’interface.

## Fonctionnalités

- **Accueil** : carte 3D Deus Abba dans un cadre blanc avec zoom prononcé au centre, rayons pointillés/tiretés en rotation horaire lente dont l’inertie suit le déplacement latéral de la souris ; citation et mission avec boutons sur une ligne ; **Manifeste** avec scène épinglée plein écran et carrousel de photos 3/4 en rotation à 180° vers la droite, sans tube ni liens sur les images : photos toujours à l’endroit, occupant toute la hauteur disponible et entièrement visibles, perspective 3D et vacillement sur ses axes au mouvement latéral de la souris, carte de nom animée à distance de la photo, rotation automatique arrêtée à la prise, accélération lente au geste, décélération lente au lancer, verrou jusqu’au tour complet automatique ou par le scroll Rolly ; **Réglages DEV « Carrousel 3D — caméra, disposition, photos & nom »** : champ de vision, position et rotation de la caméra (Z auto ou fixe), rotation, position et échelle de l’objet carrousel ; dispositions géométriques **Anneau, Ruban (courbure + torsion), Spirale, Hélice, Coverflow** ; **radius** du carrousel, **depth of field**, torsion/courbure du ruban, tours et hauteur ; jeu commun de position / rotation / échelle appliqué **à chaque photo sur ses propres axes et autour de son centre** ; position de la **carte des noms** en X/Y (%) ; bouton **Copier les paramètres** (JSON prêt à transmettre) ; **Manifeste bureau** : section plein écran **100vh**, grand D et textes d’accompagnement supprimés, carrousel élargi à gauche (45 %), groupe de texte à droite (55 %) à l’identique, 11 figures au carrousel ; **réglages par défaut bureau** : caméra FOV 24,5 / position (2,05 ; -0,11 ; 8,05) / rotation (16,5° ; 14,5° ; 0°), objet position (-0,23 ; 1,59 ; 1,2) / rotation (-5° ; 16,5° ; -65°) / échelle 1, photos décalage Z 0,03 et rotation Z 90° sur leurs axes propres, anneau de radius 2,14, depth of field 0, ruban torsion -35° / courbure 0,75, 0,5 tour, hauteur 0, carte des noms à 77,5 % / 38,5 % ; **cadrage responsive** : le cadrage fixe est normalisé par rapport au viewport de référence 2560×1323 (colonne carrousel 1152×1323) et mis à l’échelle uniformément sur la largeur du conteneur pour conserver la même composition sur tous les écrans bureau (le mobile garde son rendu d’origine) ; sur bureau, le rendu original des textes du Manifeste (lettrine, grands titres, deux colonnes) est restauré après la scène ; sur mobile, la roue horizontale reste placée entre les deux paragraphes.
- **Loader** : croix chrétienne animée en deux barres (verticale longue, horizontale plus courte et haute), pause de 0,33 s, sortie inversée ; même animation sur le logo de l’en-tête et du pied de page.
- **Navigation** : barre escamotable au scroll, révélée après 140 px de remontée, aux couleurs du menu ouvert ; menu plein écran fluide avec libellé Menu/Fermer animé. La barre reste masquée pendant tout le verrouillage de la chronologie.
- **Rolly** sur toutes les pages (bureau, tablette et mobile, lissage plus réactif sur mobile) avec scroll natif lissé et sticky émulé sur bureau ; barre de défilement personnalisée dont la poignée atteint le bas de page.
- **Sommaire** : classement par année, liste décalée à gauche et menu « Sur cette page » collant à droite (parties et chapitres).
- **Chronologie (À propos)** : section épinglée pleine hauteur pilotée par le scroll Rolly, parfaitement fixe, progression strictement linéaire sans magnétisme ni inertie, année géante continue, repères et compteur synchronisés, révélation du texte image par image selon le scroll ; curseur de la barre de progression libre et linéaire pendant la prise, poignée, barre et repères interactifs.
- **Lettres** : Splide géant limité à la partie lettre (en-tête + texte & notice) ; sections Personnages et Autres lettres restent des sections à part entière hors du Splide, avec leurs propres couleurs, actualisées à chaque changement de lettre ; flèches `<` `>` fixes centrées verticalement à la page uniquement tant que la section lettre est visible ; préchargement et déchargement intelligents des lettres précédente et suivante (route REST dédiée) ; glissement lent avec accélération/décélération ; les paramètres Rolly sont recalculés après chaque changement de hauteur de page.
- **Personnages** : type de contenu `personnage` avec champs structurés (titre/civilité, prénom, nom, fonction, date de naissance, date de décès, pays/lieu, groupe, couleur, photo, dates affichées, lettres liées).
- **Recherche** : résultats de lettres affichables en grille ou en **coverflow 3D Three.js** (glisser, molette, flèches, clic pour ouvrir).
- **Bandeau déroulant** : agrandi en hauteur à taille de texte inchangée, défilement automatique inversé par rapport au sens du glisser, glisser-lancer physique, icône main masquée.
- **Pied de page** : boutons Télécharger et S’inscrire lisibles au survol, note d’indépendance placée après le bouton de téléchargement, réseaux soulignés comme les autres menus, bordures de séparation allégées.
- **Lettres (contenus)** : Poppins, mise en page magazine, citations EB Garamond, notes compactes et grasses, notice collante, mention « le père Michel Corteville » partout.
- **Contenus** : 39 fiches Personnages liées automatiquement, FAQ, pages légales (responsable de publication : Cédric Opese, lien vers cedricopese.com ; contact : contact@fetededieunotrepere.fr ; responsable du site : Olivier Tavano), téléchargement PDF, newsletter, mode maintenance, éditeur DEV.

## Installation

1. Téléverser `fdnp-theme-1.6.11.zip` dans **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.

## Personnalisation

- Bouton **DEV · Réglages** en bas à droite du site public pour les administrateurs connectés : presets complets, palette, couleurs par section selon la page courante, portée globale ou par page des parties communes, typographie avancée par élément.
- **Réglages → FDNP** : mode maintenance et réinitialisation de la palette.

## Dépendances

- GSAP 3.12.5 (CDN jsDelivr), Three.js 0.149.0 (CDN jsDelivr, accueil et recherche)
- Rolly.js 0.4.0 et Splide.js 4.1.4 (copiés localement dans `assets/vendor/`)
- Polices Google Fonts et Fontshare chargées dynamiquement selon les réglages actifs

## Page Contact

- Gabarit `page-contact.php` : formulaire de contact (nom et prénom, e-mail, objet, message, consentement RGPD, piège anti-robots) avec messages de statut.
- Traitement via `admin-post.php` (action `fdnp_contact`) : validation, nonce, limitation simple (20 s par IP) et envoi par e-mail vers `contact@fetededieunotrepere.fr` (Reply-To de l’expéditeur).
- Page `contact` et entrée de menu créées automatiquement (version de contenu 6), liens dans le pied de page et la note de la FAQ, politique de confidentialité mise à jour.
- Réglages DEV de couleurs « Contact — En-tête » et « Contact — Formulaire ».

## Options du thème (Réglages → FDNP)

- **Mode maintenance** : page d’attente publique (HTTP 503) hors thème ; les administrateurs connectés voient le site normalement.
- **Masquer les réglages DEV** : masque le bouton « DEV · Réglages » et le panneau de réglages en direct sur le site public, même pour les administrateurs (les réglages enregistrés restent actifs). Décochable à tout moment.
- **Flèches < > des sections de lettres** : masquées sur les pages lettres (navigation clavier et glisser conservés).

- Pied de page : mention « Réalisation agence Attractives » ajoutée après le copyright, avec lien vers https://attractives.fr.

## Administration des Personnages (1.6.11)

- **Vue simple d’édition** : l’édition d’un personnage ouvre une page dédiée (identité, nom affiché, groupe, couleur, dates, photo, liste à choix multiples des lettres liées) au lieu de l’éditeur WordPress par défaut. Bouton « Ouvrir dans l’éditeur WordPress » pour rédiger la biographie, avec retour vers la vue simple.
- **Photo canonique** : la photo du personnage est choisie via la médiathèque (image mise en avant). Elle est utilisée partout sur le site (fiche, galerie, carrousel du Manifeste, cartes liées aux lettres) avec repli sur l’ancienne URL `_fdnp_photo` puis les images du thème. Photo obligatoire dans la vue simple ; colonne « Photo » dans la liste des personnages avec alerte « Photo manquante ».
