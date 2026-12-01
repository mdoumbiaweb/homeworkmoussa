# Bilan du travail du 1er décembre 2026

## Relation entre articles et catégories

L'entité `Article` possédait auparavant un champ texte `categorie`. Elle possède maintenant une relation Doctrine **ManyToOne** vers l'entité `Categorie` : un article appartient à une catégorie, et une catégorie peut regrouper plusieurs articles grâce à sa relation **OneToMany**.

Les anciennes catégories textuelles ont été transférées dans la table `categorie`, et les articles ont été associés à leur catégorie. Une sauvegarde de la base a été réalisée avant les modifications.

## Entité et gestion des catégories

L'entité `Categorie` possède un identifiant `id`, les deux attributs demandés `titre` et `description`, et la collection des articles associés. L'identifiant et la collection servent respectivement à identifier la catégorie et à gérer la relation avec les articles.

L'ancien champ `nom` a été renommé `titre` sans supprimer ses valeurs. La description est facultative : elle est vide pour les catégories qui existaient avant son ajout et peut être renseignée en les modifiant.

Le contrôleur `CategorieController` propose :

- **affichage** : liste des catégories à l'adresse `/categories` ;
- **ajouter** : création d'une catégorie à l'adresse `/categories/ajouter` ;
- **editer** : modification d'une catégorie à l'adresse `/categories/{id}/editer`.

Le formulaire et les pages des catégories utilisent `titre` et `description`. Dans les formulaires et les pages des articles, la catégorie est sélectionnée et affichée par son titre.

## Base de données et vérifications

Les tables `article`, `categorie` et `utilisateur` ont été converties en InnoDB par une migration Doctrine, car leur moteur précédent MyISAM ne prenait pas en charge les clés étrangères. Les clés étrangères vers la catégorie et l'auteur ont ensuite été créées. Une nouvelle migration a renommé `nom` en `titre` et ajouté `description`.

Pour contrôler la synchronisation avec Doctrine :

```powershell
php bin\console doctrine:schema:validate
```

Les tests automatisés couvrent la gestion des catégories, la création d'un article et la synchronisation de la relation dans les deux sens :

```powershell
php vendor\bin\phpunit tests\Controller\CategorieControllerTest.php tests\Entity\CategorieRelationTest.php
```

Les tests de contrôleur utilisent une base SQLite temporaire en mémoire, distincte de la base de travail.
