# Base de données

## Fichiers

- `fetededieunotrepere-database-2026-12-15.sql.gz` : dump de la base WordPress au 15 décembre 2026, **avant** l’activation du thème `fetededieunotrepere` (site sous Twenty Twenty-Five avec les personnalisations de contenu et de styles). Correspond à la version 1.0.0.
- `fetededieunotrepere-database-finale.sql.gz` : dump **final**, après activation du thème `fetededieunotrepere` (thème actif, navigation du thème, base des 74 lettres et des quatre pages). Correspond à la version 2.0.0.

## Contenu et précautions

- Préfixe des tables : `mod96_`.
- Les dumps publics ont été **assainis** :
  - mots de passe des comptes remplacés par des empreintes aléatoires inconnues ;
  - adresses e-mail remplacées par `admin@example.com` et `invite@example.com` ;
  - jetons de session et mots de passe d’application supprimés ;
  - options des extensions de sauvegarde retirées ;
  - tâches cron remises à vide (WordPress les recrée) ;
  - `active_plugins` ne conserve que `unbored-connector/unbored-connector.php`.
- `wp-config.php` n’est pas inclus : recréez-le avec vos identifiants de base de données et de nouvelles clés de sécurité.
- Après import, réinitialisez le mot de passe et l’adresse e-mail de l’administrateur (`admin1802`).

## Restauration rapide

```bash
# Importer le dump dans une base vide (adapter le nom de la base)
gunzip < fetededieunotrepere-database-finale.sql.gz | wp db import -
wp search-replace 'http://fetededieunotrepere.fr' 'https://votre-domaine.fr' --all-tables
wp cache flush
```

Pour restaurer le site complet, utilisez plutôt l’archive `.wpress` (All-in-One WP Migration) conservée localement par le propriétaire du site, ou la sauvegarde publique (`backup/`).
