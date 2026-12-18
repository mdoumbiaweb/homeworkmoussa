# Explication : tri des articles par catégorie, auteur et commentaires

Ce document explique le tri des articles réalisé dans `ArticleRepository`, l'appel depuis le contrôleur et l'affichage du nombre de commentaires.

## 1. Choix du tri dans la page

Dans `templates/article/index.html.twig`, les en-têtes du tableau permettent de trier par titre, date de publication, catégorie, auteur, prix et nombre de commentaires. Le lien envoie `tri` et `ordre` au contrôleur. Dans `templates/categorie/index.html.twig`, le lien « Voir les articles » ouvre la liste filtrée sur cette catégorie.

## 2. Le contrôleur transmet la demande

Dans `ArticleController`, `afficherListe()` lit les paramètres de l'URL, vérifie que le champ et le sens du tri font partie des valeurs autorisées, puis appelle le repository :

```php
'articles' => $categorie
    ? $articleRepository->findByCategorie($categorie, $tri, $ordre)
    : $articleRepository->findSortedBy($tri, $ordre),
```

Le tri par défaut est la catégorie en ordre croissant. Le contrôleur ne construit pas la requête SQL/DQL : il transmet les critères au repository.

Pour la page d'une catégorie, la route `article_par_categorie` reçoit son identifiant. Symfony fournit l'objet `Categorie` à l'action, qui le transmet à `findByCategorie()`.

## 3. Le repository construit le tri avec QueryBuilder

Dans `ArticleRepository`, la requête part d'`Article` avec l'alias `a`. Elle joint les relations catégorie, auteur et commentaires :

```php
$this->createQueryBuilder('a')
    ->leftJoin('a.categorie', 'categorie')
    ->leftJoin('a.auteur', 'auteur')
    ->leftJoin('a.commentaires', 'commentaire')
    ->addSelect('COUNT(DISTINCT commentaire.id) AS nombreCommentaires')
    ->groupBy('a.id');
```

Les jointures sont nécessaires pour trier sur le titre de la catégorie, le nom de l'auteur et le nombre de commentaires. Elles sont en `LEFT JOIN` pour conserver les articles qui n'ont pas d'auteur ou pas de commentaires. `COUNT(DISTINCT ...)` donne un compte correct par article et `GROUP BY a.id` regroupe le résultat par article.

Par défaut, le tri est :

1. titre de la catégorie (`ASC`) ;
2. nom puis prénom de l'auteur (`ASC`) ;
3. nombre de commentaires (`ASC`) ;
4. titre de l'article (`ASC`) pour départager les égalités.

Les autres tris (`titre`, `prix`, `datePublication`) restent disponibles. Les champs et directions sont validés dans le repository avant de construire le `ORDER BY`.

Pour filtrer une catégorie, `findByCategorie()` ajoute `a.categorie = :categorie` et transmet l'objet comme paramètre. Doctrine connaît cette association et la compare à sa clé étrangère. La requête utilise aussi le tri et le compte des commentaires.

## 4. Affichage du compte

Le résultat du repository contient, pour chaque ligne, l'entité `Article` et le compte `nombreCommentaires`. Le template affiche ce compte directement :

```twig
{% for ligne in articles %}
    {% set article = ligne.article %}
    {# afficher les champs de l'article #}
    {{ ligne.nombreCommentaires }}
{% endfor %}
```

Le nombre affiché vient ainsi du `COUNT` dans la requête, plutôt que de charger la collection de commentaires de chaque article pour la compter dans Twig.

## Fichiers concernés

- `src/Repository/ArticleRepository.php` : construit les requêtes de tri, filtre par catégorie et calcule les comptes.
- `src/Controller/ArticleController.php` : valide les paramètres et appelle le repository.
- `templates/article/index.html.twig` : fournit les liens de tri et affiche les articles et leur compte de commentaires.
- `templates/categorie/index.html.twig` : fournit le lien vers les articles d'une catégorie.
- `tests/Controller/ArticleControllerTest.php` : vérifie les tris, les filtres et les comptes.
