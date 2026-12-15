# Base de données

## Fichiers

- `fetededieunotrepere-database-2026-12-15.sql.gz` : dump de la base WordPress au 15 décembre 2026, **avant** l’activation du thème `fetededieunotrepere` (site sous Twenty Twenty-Five avec les personnalisations de contenu et de styles). C’est la base correspondant à la version 1.0.0.

La version 2.0.0 ajoute `fetededieunotrepere-database-finale.sql.gz`, dump après activation du thème.

## Contenu et précautions

- Préfixe des tables : `mod96_`.
- Le dump public a été **assaini** :
  - les mots de passe des comptes sont remplacés par des empreintes aléatoires inconnues ;
  - les adresses e-mail sont remplacées par `admin@example.com` et `invite@example.com` ;
  - les jetons de session et mots de passe d’application sont supprimés ;
  - les options des extensions de sauvegarde sont retirées ;
  - `active_plugins` ne conserve que `unbored-connector/unbored-connector.php`.
- `wp-config.php` n’est pas inclus : recréez-le avec vos identifiants de base de données et de nouvelles clés de sécurité.
- Après import, réinitialisez le mot de passe et l’adresse e-mail de l’administrateur (`admin1802`).

## Restauration rapide

```bash
# Importer le dump dans une base vide (adapter le nom de la base)
gunzip < fetededieunotrepere-database-2026-12-15.sql.gz | wp db import -
wp search-replace 'http://fetededieunotrepere.fr' 'https://votre-domaine.fr' --all-tables
wp cache flush
```

Pour restaurer le site complet, utilisez plutôt l’archive `.wpress` (All-in-One WP Migration) conservée localement par le propriétaire du site, ou la sauvegarde publique (`backup/`).
