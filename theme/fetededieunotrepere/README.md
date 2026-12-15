# Fête de Dieu Notre Père — thème WordPress

Thème bloc (Full Site Editing) conçu pour le recueil documentaire **Fête de Dieu Notre Père**.
Il reprend l’apparence et les gabarits du site : accueil éditorial, sommaire filtrable, pages de lecture, archives, recherche, page 404, en-tête et pied de page.

## Installation

1. Dans WordPress : **Apparence → Thèmes → Ajouter → Téléverser un thème**, puis choisir `fetededieunotrepere.zip`.
2. Activer le thème.
3. À l’activation, le thème :
   - crée les pages **Accueil**, **Sommaire des lettres**, **À propos** et **FAQ** si elles n’existent pas (sans jamais écraser une page existante) ;
   - définit **Accueil** comme page d’accueil statique ;
   - crée le menu principal (Accueil, Sommaire, À propos, FAQ) ;
   - installe l’emblème comme icône du site s’il n’y en a pas ;
   - règle le titre et le slogan s’ils sont encore ceux par défaut de WordPress.

Pour retrouver aussi les **74 lettres**, les catégories et les médias, importer la base de données fournie avec le dépôt (`database/`). Le thème seul installe l’habillage et les quatre pages principales.

## Structure du thème

```
fetededieunotrepere/
├── style.css                    En-tête du thème
├── theme.json                   Palette, typographies, tailles, gabarits
├── functions.php                Réglages, navigation, installation du contenu
├── templates/
│   ├── front-page.html          Page d’accueil (contenu de la page Accueil)
│   ├── page.html                Page standard
│   ├── page-no-title.html       Page pleine largeur (Accueil, Sommaire, À propos, FAQ)
│   ├── single.html              Lettre / document
│   ├── archive.html             Catégories et archives
│   ├── search.html              Résultats de recherche
│   ├── home.html / index.html   Liste des lettres (blog)
│   └── 404.html                 Page introuvable
├── parts/
│   ├── header.html              En-tête : marque, navigation, recherche
│   └── footer.html              Pied de page
├── assets/
│   ├── css/site.css             Styles du thème
│   ├── js/theme.js              Recherche, navigation active, en-tête
│   ├── fonts/                   Platypi et Ysabeau Office (SIL OFL)
│   └── images/embleme.png       Emblème / icône
├── inc/demo-content/            Contenu des pages Accueil, Sommaire, À propos, FAQ
└── screenshot.png               Capture du thème
```

## Personnalisation

- **Couleurs, polices, tailles** : `theme.json` et variables CSS en tête de `assets/css/site.css`.
- **Menu** : le menu créé à l’activation s’édite dans **Apparence → Navigation** (ou l’éditeur de site). Le thème injecte automatiquement ce menu dans l’en-tête.
- **Contenu d’accueil** : page **Accueil** (blocs HTML). Les sections sont commentées dans le fichier `inc/demo-content/accueil.html`.
- **Sommaire** : page **Sommaire des lettres**, avec filtre instantané par référence, auteur, titre ou année.
- **Pages de lettres** : gabarit `single.html`; le contenu de chaque lettre reste dans l’éditeur de l’article.

## Remarques

- Les liens internes du contenu de démonstration utilisent `/index.php/...` car le site d’origine fonctionne avec des permaliens préfixés par `index.php`. Sur une installation avec des permaliens simples, les liens vers les catégories peuvent nécessiter une réécriture.
- Les textes et illustrations du recueil restent la propriété de leurs auteurs et ayants droit respectifs.
- Polices : Platypi et Ysabeau Office, distribuées sous SIL Open Font License.
