<?php

namespace App\DataFixtures;

use App\Entity\Article;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class ArticleFixtures extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        for ($i = 0; $i < 10; ++$i) {
            $article = new Article();
            $article->setTitre($faker->sentence(4));
            $article->setDatePublication(\DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year', 'now')));
            $article->setCategorie($faker->randomElement(['Actualité', 'Conseils', 'Formation']));
            $article->setPrix(number_format($faker->numberBetween(0, 10000) / 100, 2, '.', ''));
            $article->setResume($faker->paragraph());
            $article->setImage('Image non renseignée');
            $article->setCommentaire($faker->sentence());

            $manager->persist($article);
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['articles'];
    }
}
