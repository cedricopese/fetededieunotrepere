# Fête de Dieu Notre Père

Dépôt du site documentaire **fetededieunotrepere.fr** : recueil de 74 lettres et documents autour de la demande d’une fête liturgique en l’honneur de Dieu le Père.

Le site est désormais porté par un **thème WordPress autonome** (`theme/fetededieunotrepere/`) qui reprend toute l’apparence et tous les gabarits : accueil éditorial, sommaire filtrable, pages de lecture, archives, recherche, page 404, en-tête et pied de page.

## Contenu du dépôt

| Dossier | Description |
| --- | --- |
| `theme/fetededieunotrepere/` | Thème WordPress autonome (version 1.0.0) |
| `database/` | Dumps SQL assainis (préfixe `mod96_`) : avant et après activation du thème |
| `backup/` | Sauvegardes publiques assainies : base + médias + langues (+ thème pour la version finale) |

## Versions

- **v1.0.0** — Base de données du site après refonte éditoriale et sauvegarde publique (thème Twenty Twenty-Five personnalisé, avant conversion en thème dédié).
- **v2.0.0** — Thème autonome `fetededieunotrepere` (version 1.0.0), base de données finale avec le thème activé et sauvegarde publique finale.

Les archives ZIP du thème et les sauvegardes publiques sont attachées aux releases GitHub :
https://github.com/cedricopese/fetededieunotrepere/releases

## Installer le thème

1. Télécharger `fetededieunotrepere.zip` depuis la release v2.0.0.
2. Dans WordPress : **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis activer.
3. À l’activation, le thème crée les pages **Accueil**, **Sommaire des lettres**, **À propos** et **FAQ** si elles n’existent pas, définit la page d’accueil, crée le menu principal et installe l’emblème du site.

Le thème fonctionne seul (pages de démonstration et habillage). Pour retrouver les **74 lettres**, les catégories et les médias, importer la base `database/fetededieunotrepere-database-finale.sql.gz` et les médias (`backup/`).

## Restaurer le site complet

1. Installer WordPress (PHP 8.2+, MySQL/MariaDB) avec le préfixe de tables `mod96_`.
2. Importer `database/fetededieunotrepere-database-finale.sql.gz`.
3. Installer le thème depuis `theme/fetededieunotrepere/` (ou l’archive ZIP de la release).
4. Récréer `wp-config.php` et réinitialiser le mot de passe et l’e-mail du compte `admin1802`.
5. Vérifier les permaliens (le site d’origine utilise `/index.php/...`).

## Sécurité et données

Les fichiers SQL publiés sont **assainis** : mots de passe remplacés par des empreintes aléatoires, e-mails remplacés, jetons de session et mots de passe d’application supprimés, options des extensions de sauvegarde retirées, cron remis à vide. `wp-config.php` n’est jamais publié.

La sauvegarde complète non assainie (archive `.wpress` All-in-One WP Migration contenant la base brute) est conservée localement par le propriétaire du site et n’est pas publiée dans ce dépôt public.

## Site

- Production : https://fetededieunotrepere.fr/
- Dépôt : https://github.com/cedricopese/fetededieunotrepere
