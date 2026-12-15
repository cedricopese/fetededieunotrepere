# Fête de Dieu Notre Père

Dépôt du site documentaire **fetededieunotrepere.fr** : recueil de 74 lettres et documents autour de la demande d’une fête liturgique en l’honneur de Dieu le Père.

Le site tourne sur le thème **FDNP** (`theme/fdnp/`), thème éditorial haut de gamme : palette et typographie entièrement personnalisables en direct (toutes les polices Google Fonts et Fontshare, propriétés avancées par élément, couleurs par section), presets complets, scroll Rolly sur toutes les pages bureau, carte 3D Three.js, chronologie interactive à compteur d’années, loader en croix chrétienne animée, pages légales et téléchargement du recueil en PDF.

## Contenu du dépôt

| Dossier | Description |
| --- | --- |
| `theme/fdnp/` | **Thème FDNP** (version 1.3.0, thème actif du site) |
| `theme/fetededieunotrepere/` | Ancien thème autonome (version 1.0.0), conservé dans le dépôt |
| `database/` | Dumps SQL assainis (préfixe `mod96_`) |
| `backup/` | Sauvegardes publiques assainies |

## Versions

- **v1.0.0** — Base de données du site après refonte éditoriale et sauvegarde publique.
- **v2.0.0** — Premier thème autonome `fetededieunotrepere` (version 1.0.0).
- **v3.0.0** — Nouveau thème **FDNP** (version 1.0.0).
- **v3.0.1** — FDNP 1.0.1 : liens de menu sans `/index.php/`, permaliens propres et redirections 301.
- **v3.1.0** — FDNP 1.1.0 : mode maintenance, palette en direct, lettres en mise en page magazine, chronologie à poignée, carte 3D, liens Personnages, partage Facebook.
- **v3.1.1** — FDNP 1.1.1 : carte 3D pleine taille avec cadre blanc, rayons pointillés dans le hero, hologramme atténué, poignée Rolly stabilisée, navigation mobile collée en haut.
- **v3.2.0** — FDNP 1.2.0 : Rolly sur toutes les pages, fermeture animée du menu, loader et logos animés, bandeau déroulant draggable, presets, sliders en pourcentage, polices configurables, navigation escamotable, pages légales, téléchargement du recueil.
- **v3.3.0** — FDNP 1.3.0 : poignée de défilement arrivant en bas de page ; toutes les polices Google Fonts (1961) et Fontshare (100) ; propriétés avancées par groupe (taille, graisse, interlignage, variante, style) ; couleurs par section dynamiques (communes + spécifiques à chaque page) ; presets complets (palette + typographie + sections) ; sens du glisser/lancer du bandeau corrigé ; chronologie repensée (compteur d’années continu 1932→2024 avec dates clés en accent, pagination animée, fondu des groupes, curseur physique, molette sur la barre sans secousses) ; barre de navigation révélée après 140 px de remontée ; loader en croix chrétienne avec pause de 0,33 s ; zoom de la carte 3D au centre et mouvements ralentis en ressort ; rayons en rotation horaire lente ; inversion des couleurs du rectangle derrière la carte 3D.

Les archives ZIP des thèmes et les sauvegardes publiques sont attachées aux releases GitHub :
https://github.com/cedricopese/fetededieunotrepere/releases

## Installer le thème FDNP

1. Télécharger `fdnp-theme-1.3.0.zip` depuis la release **v3.3.0**.
2. Dans WordPress : **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis remplacer/activer.
3. À l’activation ou à la mise à jour, FDNP crée ou relie automatiquement :
   - les catégories **Années** et une catégorie par année, puis classe chaque texte du recueil ;
   - les **39 fiches Personnages** avec leurs liens vers les lettres ;
   - les pages **Accueil**, **Sommaire des lettres**, **Personnages**, **À propos**, **FAQ**, **Mentions légales** et **Politique de confidentialité** ;
   - le menu **Navigation FDNP** affecté à l’emplacement principal.

## Restaurer le site complet

1. Installer WordPress (PHP 8.2+, MySQL/MariaDB) avec le préfixe de tables `mod96_`.
2. Importer `database/fetededieunotrepere-database-finale.sql.gz`.
3. Installer le thème `theme/fdnp/` (release v3.3.0).
4. Recréer `wp-config.php` et réinitialiser le mot de passe et l’e-mail du compte `admin1802`.
5. Vérifier les permaliens : URL propres (`/%postname%/`) sans `/index.php/`, avec les règles de réécriture WordPress dans `.htaccess`.
6. Le mode maintenance est actif par défaut à la première exécution : le désactiver dans **Réglages → FDNP** pour ouvrir le site au public.

## Sécurité et données

Les fichiers SQL publiés sont **assainis**. `wp-config.php` n’est jamais publié. La sauvegarde complète non assainie locale est conservée par le propriétaire du site et n’est pas publiée dans ce dépôt public.

## Site

- Production : https://fetededieunotrepere.fr/
- Dépôt : https://github.com/cedricopese/fetededieunotrepere
