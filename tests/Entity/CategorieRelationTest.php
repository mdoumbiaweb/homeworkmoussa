<?php

namespace App\Tests\Entity;

use App\Entity\Article;
use App\Entity\Categorie;
use PHPUnit\Framework\TestCase;

final class CategorieRelationTest extends TestCase
{
    public function testChangingCategoryUpdatesBothSides(): void
    {
        $article = new Article();
        $premiere = new Categorie();
        $seconde = new Categorie();

        $premiere->addArticle($article);
        self::assertSame($premiere, $article->getCategorie());
        self::assertTrue($premiere->getArticles()->contains($article));

        $article->setCategorie($seconde);
        self::assertFalse($premiere->getArticles()->contains($article));
        self::assertTrue($seconde->getArticles()->contains($article));

        $seconde->removeArticle($article);
        self::assertNull($article->getCategorie());
        self::assertFalse($seconde->getArticles()->contains($article));
    }
}
