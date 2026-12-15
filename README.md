# Fête de Dieu Notre Père

Dépôt du site documentaire **fetededieunotrepere.fr** : recueil de 74 lettres et documents autour de la demande d’une fête liturgique en l’honneur de Dieu le Père.

## Contenu du dépôt

| Dossier | Description |
| --- | --- |
| `database/` | Dumps SQL assainis (préfixe `mod96_`) |
| `backup/` | Sauvegarde publique : base assainie + médias + fichiers de langues |
| `theme/fetededieunotrepere/` | Thème WordPress autonome (version 2.0.0) |

## Versions

- **v1.0.0** — Base de données du site après refonte éditoriale et sauvegarde publique (thème Twenty Twenty-Five personnalisé, avant conversion en thème dédié).
- **v2.0.0** — Thème autonome `fetededieunotrepere` (version 1.0.0) et base de données finale avec le thème activé.

## Sécurité et données

Les fichiers SQL publiés sont **assainis** : mots de passe remplacés par des empreintes aléatoires, e-mails remplacés, jetons de session et mots de passe d’application supprimés, options des extensions de sauvegarde retirées. `wp-config.php` n’est jamais publié.

La sauvegarde complète non assainie (archive `.wpress` All-in-One WP Migration contenant la base brute) est conservée localement par le propriétaire du site et n’est pas publiée dans ce dépôt public.

## Restauration

1. Installer une version récente de WordPress (PHP 8.2+, MySQL/MariaDB) avec le préfixe de tables `mod96_`.
2. Importer le dump SQL (`database/`).
3. Installer et activer le thème `theme/fetededieunotrepere/` (ou son archive ZIP de release).
4. Se connecter avec le compte `admin1802` après avoir réinitialisé son mot de passe et son adresse e-mail.
5. Vérifier que `wp-config.php` ne contient pas les anciennes valeurs publiées.

## Site

- Production : https://fetededieunotrepere.fr/
- Dépôt : https://github.com/cedricopese/fetededieunotrepere
