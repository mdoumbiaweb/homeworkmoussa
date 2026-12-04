<?php

namespace App\Tests\Entity;

use App\Entity\Article;
use App\Entity\Commentaire;
use PHPUnit\Framework\TestCase;

final class CommentaireRelationTest extends TestCase
{
    public function testChangingArticleUpdatesBothSides(): void
    {
        $commentaire = new Commentaire();
        $premier = new Article();
        $second = new Article();

        $premier->addCommentaire($commentaire);
        $premier->addCommentaire($commentaire);
        self::assertSame($premier, $commentaire->getArticle());
        self::assertCount(1, $premier->getCommentaires());

        $commentaire->setArticle($second);
        self::assertFalse($premier->getCommentaires()->contains($commentaire));
        self::assertSame($second, $commentaire->getArticle());
        self::assertTrue($second->getCommentaires()->contains($commentaire));

        $second->removeCommentaire($commentaire);
        self::assertNull($commentaire->getArticle());
        self::assertFalse($second->getCommentaires()->contains($commentaire));

        $commentaire->setArticle($premier);
        $second->addCommentaire($commentaire);
        self::assertSame($second, $commentaire->getArticle());
        self::assertFalse($premier->getCommentaires()->contains($commentaire));
        self::assertTrue($second->getCommentaires()->contains($commentaire));
    }
}
