<?php

namespace App\Tests\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ArticleControllerTest extends WebTestCase
{
    #[RunInSeparateProcess]
    public function testArticlesTriesParTitreEtFiltresParPrix(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        $client = static::createClient();
        $client->disableReboot();
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($manager))->createSchema([
            $manager->getClassMetadata(Categorie::class),
            $manager->getClassMetadata(Utilisateur::class),
            $manager->getClassMetadata(Article::class),
            $manager->getClassMetadata(Commentaire::class),
        ]);

        $categorie = (new Categorie())->setTitre('Formation');
        $manager->persist($categorie);
        foreach ([
            ['Zulu', '10.01'],
            ['Article à 10 euros', '10.00'],
            ['Alpha', '20.00'],
            ['Moins de 10 euros', '9.99'],
        ] as [$titre, $prix]) {
            $manager->persist((new Article())
                ->setTitre($titre)
                ->setCategorie($categorie)
                ->setDatePublication(new \DateTimeImmutable())
                ->setPrix($prix)
                ->setResume('Résumé')
                ->setImage('image.jpg')
                ->setCommentaire('Commentaire'));
        }
        $manager->flush();

        $client->request('GET', '/articles');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Article à 10 euros', 'Moins de 10 euros', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->request('GET', '/articles/prix-superieur-10');

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        foreach ($manager->getRepository(Article::class)->findBy(['titre' => ['Alpha', 'Zulu']]) as $article) {
            $manager->remove($article);
        }
        $manager->flush();

        $client->request('GET', '/articles/prix-superieur-10');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('tbody', 'Aucun article à afficher.');
    }

    #[RunInSeparateProcess]
    public function testAjouterUnCommentaire(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        $client = static::createClient();
        $client->disableReboot();
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($manager))->createSchema([
            $manager->getClassMetadata(Categorie::class),
            $manager->getClassMetadata(Utilisateur::class),
            $manager->getClassMetadata(Article::class),
            $manager->getClassMetadata(Commentaire::class),
        ]);

        $categorie = (new Categorie())->setTitre('Formation');
        $article = (new Article())
            ->setTitre('Un article')
            ->setCategorie($categorie)
            ->setDatePublication(new \DateTimeImmutable())
            ->setPrix('10')
            ->setResume('Résumé')
            ->setImage('image.jpg')
            ->setCommentaire('Ancien commentaire');
        $manager->persist($categorie);
        $manager->persist($article);
        $ancienCommentaire = (new Commentaire())
            ->setAuteur('Auteur inconnu')
            ->setCONTENU('Ancien commentaire')
            ->setArticle($article);
        $manager->persist($ancienCommentaire);
        $manager->flush();

        $url = '/articles/'.$article->getId();
        $client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Auteur inconnu');
        self::assertSelectorTextContains('body', 'Date inconnue');
        self::assertSelectorTextContains('body', 'Ancien commentaire');
        $client->submitForm('Envoyer', [
            'form[auteur]' => '',
            'form[CONTENU]' => '',
        ]);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $manager->getRepository(Commentaire::class)->findAll());

        $client->submitForm('Envoyer', [
            'form[auteur]' => 'Alice',
            'form[CONTENU]' => 'Merci pour cet article.',
        ]);
        self::assertResponseRedirects($url, 303);
        $commentaires = $manager->getRepository(Commentaire::class)->findAll();
        self::assertCount(2, $commentaires);
        $commentaire = $manager->getRepository(Commentaire::class)->findOneBy(['auteur' => 'Alice']);
        self::assertNotNull($commentaire);
        self::assertSame('Merci pour cet article.', $commentaire->getCONTENU());
        self::assertSame($article->getId(), $commentaire->getArticle()->getId());
        self::assertNotNull($commentaire->getDATE());
        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Alice');
        self::assertSelectorTextContains('body', 'Merci pour cet article.');
        $client->request('GET', '/articles');
        self::assertSelectorTextSame('tbody tr td:nth-child(7)', '2');
    }
}
