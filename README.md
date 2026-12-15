# Fête de Dieu Notre Père

Dépôt du site documentaire **fetededieunotrepere.fr** : recueil de 74 lettres et documents autour de la demande d’une fête liturgique en l’honneur de Dieu le Père.

Le site tourne actuellement sur le thème **FDNP** (`theme/fdnp/`), un thème éditorial haut de gamme : typographies EB Garamond, Poppins et IM Fell DW Pica, grandes mises en page, animations GSAP, scroll Rolly sur la page d’accueil, carrousels Splide, catégories par année, fiches Personnages et chronologie scrollytelling.

## Contenu du dépôt

| Dossier | Description |
| --- | --- |
| `theme/fdnp/` | **Thème FDNP** (version 1.0.0, thème actif du site) |
| `theme/fetededieunotrepere/` | Ancien thème autonome (version 1.0.0), conservé dans le dépôt |
| `database/` | Dumps SQL assainis (préfixe `mod96_`) : avant et après activation de l’ancien thème |
| `backup/` | Sauvegardes publiques assainies : base + médias + langues (+ thème pour la version finale) |

## Versions

- **v1.0.0** — Base de données du site après refonte éditoriale et sauvegarde publique (thème Twenty Twenty-Five personnalisé).
- **v2.0.0** — Premier thème autonome `fetededieunotrepere` (version 1.0.0) et base de données finale avec ce thème activé.
- **v3.0.0** — Nouveau thème **FDNP** (version 1.0.0) : design haut de gamme, GSAP, Rolly, Splide, catégories Années, 38 fiches Personnages, chronologie scrollytelling, newsletter. Le thème est actif sur le site.
- **v3.0.1** — FDNP 1.0.1 : liens de menu nettoyés (plus de `/index.php/`), permaliens propres activés sur le site et redirections 301 des anciennes URL `/index.php/...` vers les URL propres.

Les archives ZIP des thèmes et les sauvegardes publiques sont attachées aux releases GitHub :
https://github.com/cedricopese/fetededieunotrepere/releases

## Installer le thème FDNP

1. Télécharger `fdnp-theme-1.0.1.zip` depuis la release **v3.0.1** (ou `fdnp-theme-1.0.0.zip` depuis la v3.0.0).
2. Dans WordPress : **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.
3. À l’activation, FDNP crée ou relie automatiquement :
   - les catégories **Années** et une catégorie par année, puis classe chaque texte du recueil ;
   - les **38 fiches Personnages** avec leurs liens vers les lettres ;
   - les pages **Accueil**, **Sommaire des lettres**, **Personnages**, **À propos** et **FAQ** (gabarits affectés sans écraser le contenu existant) ;
   - le menu **Navigation FDNP** affecté à l’emplacement principal.

Le thème fonctionne seul pour l’habillage et les pages dynamiques ; la base `database/fetededieunotrepere-database-finale.sql.gz` et les médias permettent de retrouver les 74 lettres et leurs illustrations.

## Restaurer le site complet (base v2.0.0 ou antérieure)

1. Installer WordPress (PHP 8.2+, MySQL/MariaDB) avec le préfixe de tables `mod96_`.
2. Importer `database/fetededieunotrepere-database-finale.sql.gz`.
3. Installer le thème `theme/fdnp/` (release v3.0.0).
4. Recréer `wp-config.php` et réinitialiser le mot de passe et l’e-mail du compte `admin1802`.
5. Vérifier les permaliens : le site utilise désormais des URL propres (`/%postname%/`) sans `/index.php/`, avec les règles de réécriture WordPress dans `.htaccess`.

## Sécurité et données

Les fichiers SQL publiés sont **assainis** : mots de passe remplacés par des empreintes aléatoires, e-mails remplacés, jetons de session et mots de passe d’application supprimés, options des extensions de sauvegarde retirées, cron remis à vide. `wp-config.php` n’est jamais publié.

La sauvegarde complète non assainie (archive `.wpress` All-in-One WP Migration contenant la base brute) est conservée localement par le propriétaire du site et n’est pas publiée dans ce dépôt public.

## Site

- Production : https://fetededieunotrepere.fr/
- Dépôt : https://github.com/cedricopese/fetededieunotrepere
