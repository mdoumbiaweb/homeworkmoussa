<?php

namespace App\Tests\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Utilisateur;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CategorieControllerTest extends WebTestCase
{
    #[RunInSeparateProcess]
    public function testAjouterEtEditerCategorie(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        $client = static::createClient();
        $client->disableReboot();
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(SQLitePlatform::class, $manager->getConnection()->getDatabasePlatform());
        (new SchemaTool($manager))->createSchema([
            $manager->getClassMetadata(Categorie::class),
            $manager->getClassMetadata(Utilisateur::class),
            $manager->getClassMetadata(Article::class),
            $manager->getClassMetadata(Commentaire::class),
        ]);

        $client->request('GET', '/categories/ajouter');
        self::assertResponseIsSuccessful();
        $client->submitForm('Enregistrer', ['categorie[titre]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.form-error-message, .invalid-feedback, ul li');

        $client->request('GET', '/categories/ajouter');
        $client->submitForm('Enregistrer', [
            'categorie[titre]' => 'Formation',
            'categorie[description]' => 'Cours et apprentissage',
        ]);
        self::assertResponseRedirects('/categories', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('li', 'Formation');
        self::assertSelectorTextContains('li', 'Cours et apprentissage');

        $client->clickLink('Modifier');
        self::assertResponseIsSuccessful();
        $client->submitForm('Enregistrer', [
            'categorie[titre]' => 'Informatique',
            'categorie[description]' => 'Articles numériques',
        ]);
        self::assertResponseRedirects('/categories', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('li', 'Informatique');
        self::assertSelectorTextContains('li', 'Articles numériques');

        $categorie = $manager->getRepository(Categorie::class)->findOneBy(['titre' => 'Informatique']);
        self::assertNotNull($categorie);
        $client->request('GET', '/articles/creation2');
        self::assertResponseIsSuccessful();
        $client->submitForm('Enregistrer l’article', [
            'form[titre]' => 'Article de test',
            'form[categorie]' => (string) $categorie->getId(),
            'form[datePublication]' => '2026-12-01',
            'form[prix]' => '10',
            'form[resume]' => 'Résumé de test',
            'form[image]' => 'image.jpg',
            'form[commentaire]' => 'Commentaire de test',
        ]);
        self::assertResponseRedirects('/articles', 303);
        $client->followRedirect();
        self::assertSelectorTextContains('td', 'Article de test');
        self::assertSelectorTextContains('td:nth-child(3)', 'Informatique');
        $client->clickLink("Voir l'article");
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Catégorie : Informatique');
    }
}
