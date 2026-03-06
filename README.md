# Exporteur de cours — ZwiiCampus

## Ce que fait le module

Ce module ajoute, dans un espace ZwiiCampus, une page d’export qui permet de composer un export complet ou partiel du contenu pédagogique.

Il sait :

- exporter les **pages du cours** ;
- exporter les **blogs de l’espace** ;
- exporter un **blog entier** ou **seulement certains articles** ;
- produire trois formats : **PDF**, **Markdown** et **EPUB**.

## Logique d’usage

L’interface présente :

- la liste des pages du cours ;
- les blogs de l’espace, chacun avec ses articles publiés ;
- des boutons pour tout sélectionner, tout désélectionner, ou inverser une sélection.

Un formateur peut donc :

- sortir un support complet de cours ;
- fabriquer un polycopié PDF ;
- créer un fichier Markdown pour réédition ;
- produire un EPUB de lecture hors ligne ;
- ne prendre qu’un seul blog, ou seulement quelques billets ciblés.

## Formats d’export

### PDF

Le module ouvre une **vue imprimable raffinée**.
Le navigateur affiche ensuite la boîte d’impression, ce qui permet d’**enregistrer en PDF**.

Avantage :

- aucune dépendance externe ;
- fonctionnement simple ;
- rendu propre pour impression ou archivage.

### Markdown

Le module télécharge un fichier `.md` :

- facile à relire ;
- facile à rééditer ;
- pratique pour Obsidian, VS Code, Typora ou Git.

### EPUB

Le module génère un `.epub` avec :

- une couverture ;
- une table des matières ;
- un chapitre par page ;
- un regroupement clair des articles de blog ;
- l’embarquement des images locales quand elles sont trouvées sur le serveur.

## Installation

Déposer le dossier `coursexport` dans `module/`.

Structure attendue :

```text
module/
└── coursexport/
    ├── coursexport.php
    ├── enum.json
    ├── README.md
    ├── i18n/
    ├── profil/
    └── view/
```

Ensuite, dans un espace ZwiiCampus :

1. créer ou éditer une page ;
2. choisir le module **Exporteur de cours** ;
3. enregistrer ;
4. ouvrir la configuration du module si besoin.

## Configuration

La configuration permet d’activer ou non :

- le PDF ;
- le Markdown ;
- l’EPUB ;
- l’inclusion des blogs ;
- l’ajout des métadonnées ;
- une note finale personnalisée dans les exports.

## Détails techniques

### Portée des contenus

Le module travaille dans le **contexte de l’espace courant**.
Il récupère :

- les pages de l’espace ;
- les pages de type blog ;
- les articles publiés stockés dans les données du module blog.

### Ordonnancement

Les pages sont sorties selon l’ordre hiérarchique de l’espace :

- parent / enfant ;
- position ;
- chemin pédagogique conservé.

### EPUB

L’EPUB est généré en PHP via `ZipArchive`.
Le module construit :

- `mimetype` ;
- `META-INF/container.xml` ;
- `OEBPS/content.opf` ;
- `OEBPS/toc.ncx` ;
- les chapitres XHTML ;
- la feuille `style.css`.

### Images

Pour l’EPUB, le module tente de résoudre les images locales du site et de les embarquer dans l’archive.
Les images externes restent simplement référencées si elles ne peuvent pas être intégrées.

### Prérequis serveur

- **PHP avec ZipArchive** pour l’EPUB ;
- aucun paquet Composer requis ;
- aucun script externe requis.

## Cas d’usage typiques

- livrer un cours complet à un apprenant ;
- archiver une session de formation ;
- réemployer un contenu pédagogique dans un autre outil ;
- transformer un blog de suivi pédagogique en livret EPUB ;
- imprimer un recueil d’articles ou de leçons.
