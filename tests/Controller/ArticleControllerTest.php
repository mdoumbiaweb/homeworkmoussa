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
        $autreCategorie = (new Categorie())->setTitre('Autre');
        $manager->persist($categorie);
        $manager->persist($autreCategorie);
        foreach ([
            ['Zulu', '10.01', '2023-01-01'],
            ['Article à 10 euros', '10.00', '2022-01-01'],
            ['Alpha', '20.00', '2021-01-01'],
            ['Moins de 10 euros', '9.99', '2024-01-01'],
        ] as [$titre, $prix, $date]) {
            $manager->persist((new Article())
                ->setTitre($titre)
                ->setCategorie($categorie)
                ->setDatePublication(new \DateTimeImmutable($date))
                ->setPrix($prix)
                ->setResume('Résumé')
                ->setImage('image.jpg')
                ->setCommentaire('Commentaire'));
        }
        $manager->flush();

        $articleRepository = $manager->getRepository(Article::class);
        self::assertCount(4, $articleRepository->findByCategorie($categorie));
        self::assertSame([], $articleRepository->findByCategorie($autreCategorie));

        $client->request('GET', '/articles/categorie/'.$categorie->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Articles de la catégorie Formation');
        self::assertCount(4, $client->getCrawler()->filter('tbody tr'));

        $client->click($client->getCrawler()->filter('th:nth-child(5) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Articles de la catégorie Formation');
        self::assertSame(
            ['Moins de 10 euros', 'Article à 10 euros', 'Zulu', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->request('GET', '/articles/categorie/'.$autreCategorie->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Aucun article à afficher.');

        $client->request('GET', '/articles');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Article à 10 euros', 'Moins de 10 euros', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSame(
            ['Catégorie'],
            $client->getCrawler()->filter('th[aria-sort="ascending"]')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->click($client->getCrawler()->filter('th a')->eq(0)->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Article à 10 euros', 'Moins de 10 euros', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="ascending"] a[aria-label="Trier par titre, de Z à A"]');

        $client->click($client->getCrawler()->filter('th a')->eq(0)->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Zulu', 'Moins de 10 euros', 'Article à 10 euros', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="descending"] a[aria-label="Trier par titre, de A à Z"]');

        $client->click($client->getCrawler()->filter('th:nth-child(5) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Moins de 10 euros', 'Article à 10 euros', 'Zulu', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="ascending"] a[aria-label="Trier par prix, du plus cher au moins cher"]');

        $client->click($client->getCrawler()->filter('th:nth-child(5) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu', 'Article à 10 euros', 'Moins de 10 euros'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="descending"] a[aria-label="Trier par prix, du moins cher au plus cher"]');

        $client->clickLink('Articles à plus de 10 €');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        $client->click($client->getCrawler()->filter('th:nth-child(5) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Zulu', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="ascending"] a[aria-label="Trier par prix, du plus cher au moins cher"]');

        $client->click($client->getCrawler()->filter('th:nth-child(2) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="ascending"] a[aria-label="Trier par date de publication, de la plus récente à la plus ancienne"]');

        $client->click($client->getCrawler()->filter('th:nth-child(2) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Zulu', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSelectorExists('th[aria-sort="descending"] a[aria-label="Trier par date de publication, de la plus ancienne à la plus récente"]');

        $client->clickLink('Tous les articles');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Moins de 10 euros', 'Zulu', 'Article à 10 euros', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->click($client->getCrawler()->filter('th:nth-child(2) a')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Article à 10 euros', 'Zulu', 'Moins de 10 euros'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->clickLink('Articles à plus de 10 €');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->click($client->getCrawler()->filter('th a')->eq(0)->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Alpha', 'Zulu'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        $client->click($client->getCrawler()->filter('th a')->eq(0)->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Zulu', 'Alpha'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->request('GET', '/articles?tri=resume&ordre=ASC');
        self::assertResponseStatusCodeSame(400);
        $client->request('GET', '/articles?tri=prix&ordre[]=ASC');
        self::assertResponseStatusCodeSame(400);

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
    public function testTriParCategorieAuteurEtNombreDeCommentaires(): void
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

        $categorieA = (new Categorie())->setTitre('A - Symfony');
        $categorieB = (new Categorie())->setTitre('B - PHP');
        $auteurAlice = (new Utilisateur())
            ->setNoms('Alice')
            ->setPrenom('A')
            ->setAdresse('Adresse')
            ->setDateNaissance(new \DateTimeImmutable('1990-01-01'))
            ->setGenre('Autre')
            ->setTelephone('0600000000')
            ->setEmail('alice@example.test')
            ->setLogin('alice');
        $auteurBob = (new Utilisateur())
            ->setNoms('Bob')
            ->setPrenom('B')
            ->setAdresse('Adresse')
            ->setDateNaissance(new \DateTimeImmutable('1990-01-01'))
            ->setGenre('Autre')
            ->setTelephone('0600000001')
            ->setEmail('bob@example.test')
            ->setLogin('bob');

        $manager->persist($categorieA);
        $manager->persist($categorieB);
        $manager->persist($auteurAlice);
        $manager->persist($auteurBob);

        $creerArticle = static function (
            string $titre,
            Categorie $categorie,
            Utilisateur $auteur,
            int $nombreCommentaires
        ) use ($manager): void {
            $article = (new Article())
                ->setTitre($titre)
                ->setCategorie($categorie)
                ->setAuteur($auteur)
                ->setDatePublication(new \DateTimeImmutable('2026-01-01'))
                ->setPrix('10.00')
                ->setResume('Résumé')
                ->setImage('image.jpg')
                ->setCommentaire('Commentaire');
            $manager->persist($article);

            for ($index = 0; $index < $nombreCommentaires; ++$index) {
                $manager->persist((new Commentaire())
                    ->setAuteur('Lecteur')
                    ->setCONTENU('Commentaire de test')
                    ->setArticle($article));
            }
        };

        $creerArticle('Article A', $categorieA, $auteurAlice, 2);
        $creerArticle('Article B', $categorieA, $auteurBob, 3);
        $creerArticle('Article C', $categorieA, $auteurBob, 1);
        $creerArticle('Article D', $categorieB, $auteurAlice, 0);
        $manager->flush();

        $client->request('GET', '/articles');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Article A', 'Article C', 'Article B', 'Article D'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSame(
            ['2', '1', '3', '0'],
            $client->getCrawler()->filter('tbody tr td:nth-child(7)')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->request('GET', '/articles?tri=auteur&ordre=ASC');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Article A', 'Article D', 'Article C', 'Article B'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );

        $client->request('GET', '/articles?tri=commentaires&ordre=ASC');
        self::assertResponseIsSuccessful();
        self::assertSame(
            ['Article D', 'Article C', 'Article A', 'Article B'],
            $client->getCrawler()->filter('tbody tr td:first-child')
                ->each(static fn ($cell) => trim($cell->text()))
        );
        self::assertSame(
            ['0', '1', '2', '3'],
            $client->getCrawler()->filter('tbody tr td:nth-child(7)')
                ->each(static fn ($cell) => trim($cell->text()))
        );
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
