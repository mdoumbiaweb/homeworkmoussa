<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    private const COMMENT_COUNT = 'COUNT(DISTINCT commentaire.id)';

    private const SORT_FIELDS = [
        'titre' => 'a.titre',
        'prix' => 'a.prix',
        'datePublication' => 'a.datePublication',
        'categorie' => 'categorie.titre',
        'auteur' => 'auteur.noms',
        'commentaires' => self::COMMENT_COUNT,
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * @return list<array{article: Article, nombreCommentaires: int}>
     */
    public function findSortedBy(string $field, string $direction): array
    {
        return $this->normaliserArticles(
            $this->creerRequeteDeListe($field, $direction)->getQuery()->getResult()
        );
    }

    /**
     * @return list<array{article: Article, nombreCommentaires: int}>
     */
    public function findByCategorie(
        Categorie $categorie,
        string $field = 'titre',
        string $direction = 'ASC'
    ): array {
        $queryBuilder = $this->creerRequeteDeListe($field, $direction)
            ->andWhere('a.categorie = :categorie')
            ->setParameter('categorie', $categorie);

        return $this->normaliserArticles($queryBuilder->getQuery()->getResult());
    }

    private function creerRequeteDeListe(string $field, string $direction): QueryBuilder
    {
        if (!isset(self::SORT_FIELDS[$field]) || !in_array($direction, ['ASC', 'DESC'], true)) {
            throw new \InvalidArgumentException('Paramètres de tri invalides.');
        }

        $queryBuilder = $this->createQueryBuilder('a')
            ->leftJoin('a.categorie', 'categorie')
            ->leftJoin('a.auteur', 'auteur')
            ->leftJoin('a.commentaires', 'commentaire')
            ->addSelect(self::COMMENT_COUNT.' AS nombreCommentaires')
            ->groupBy('a.id')
            ->orderBy(self::SORT_FIELDS[$field], $direction);

        if ($field === 'categorie') {
            $queryBuilder
                ->addOrderBy('auteur.noms', 'ASC')
                ->addOrderBy('auteur.prenom', 'ASC')
                ->addOrderBy(self::COMMENT_COUNT, 'ASC');
        } elseif ($field === 'auteur') {
            $queryBuilder
                ->addOrderBy('auteur.prenom', 'ASC')
                ->addOrderBy('categorie.titre', 'ASC')
                ->addOrderBy(self::COMMENT_COUNT, 'ASC');
        } elseif ($field === 'commentaires') {
            $queryBuilder
                ->addOrderBy('categorie.titre', 'ASC')
                ->addOrderBy('auteur.noms', 'ASC')
                ->addOrderBy('auteur.prenom', 'ASC');
        }

        return $queryBuilder->addOrderBy('a.titre', 'ASC');
    }

    /**
     * @param list<array{0: Article, nombreCommentaires: int|string}> $resultats
     * @return list<array{article: Article, nombreCommentaires: int}>
     */
    private function normaliserArticles(array $resultats): array
    {
        $articles = [];

        foreach ($resultats as $resultat) {
            $articles[] = [
                'article' => $resultat[0],
                'nombreCommentaires' => (int) $resultat['nombreCommentaires'],
            ];
        }

        return $articles;
    }

//    /**
//     * @return Article[] Returns an array of Article objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Article
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
