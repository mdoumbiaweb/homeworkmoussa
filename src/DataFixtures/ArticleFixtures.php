<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class ArticleFixtures extends Fixture implements FixtureGroupInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $categories = [];
        foreach ([
    'Actualité',
    'Conseils',
    'Formation',
    'Développement web',
    'Programmation',
    'Sécurité',
    'Intelligence artificielle',
    'Réseaux',
    'Bases de données',
    'Design',
] as $titre) {

            $categorie = new Categorie();
            $categorie->setTitre($titre);
            $manager->persist($categorie);
            $categories[] = $categorie;
        }

        $auteurs = [];
        for ($i = 0; $i < 100; ++$i) {
            $auteur = new Utilisateur();
            $auteur->setNoms($faker->lastName());
            $auteur->setPrenom($faker->firstName());
            $auteur->setAdresse($faker->address());
            $auteur->setDateNaissance(
                \DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-80 years', '-18 years'))
            );
            $auteur->setGenre($faker->randomElement(['Femme', 'Homme']));
            $auteur->setTelephone($faker->phoneNumber());
            $auteur->setEmail($faker->unique()->safeEmail());
            $auteur->setLogin($faker->unique()->userName());

            $manager->persist($auteur);
            $auteurs[] = $auteur;
        }

        $resumes = [
            'Cet article présente les nouvelles tendances du développement web et les outils utilisés par les développeurs.',
            'Découvrez les bonnes pratiques pour améliorer vos compétences en informatique et réussir vos projets numériques.',
            'Cet article explique les différentes étapes de création d’une application web avec les technologies modernes.',
            'Apprenez à utiliser les outils informatiques pour développer des solutions adaptées aux besoins des utilisateurs.',
            'Ce guide vous accompagne dans la découverte des nouvelles technologies et de leurs applications professionnelles.',
            'Découvrez comment améliorer la qualité de votre code et optimiser les performances de vos applications.',
            'Cet article vous présente les fondamentaux de la programmation et les méthodes de travail des développeurs.',
            'Explorez les différentes possibilités offertes par les frameworks modernes pour créer des applications performantes.',
            'Découvrez les conseils pratiques pour réussir votre apprentissage du développement web.',
            'Cet article aborde les enjeux de la transformation numérique et son importance dans les entreprises.'
        ];

        $commentaires = [
            'Un article très intéressant et facile à comprendre.',
            'Merci pour ces explications particulièrement utiles.',
            'Un excellent contenu pour les personnes qui débutent.',
            'Les informations présentées sont très pertinentes.',
            'Un sujet passionnant qui mérite d’être approfondi.',
            'Cet article m’a beaucoup aidé dans mon apprentissage.',
            'Une présentation claire et bien structurée.',
            'Merci pour ce partage de connaissances.',
            'Un contenu enrichissant et très instructif.',
            'Très bon article, vivement le prochain.'
        ];

        for ($i = 0; $i < 200; ++$i) {

            $article = new Article();

            $article->setTitre($faker->sentence(4));

            $article->setDatePublication(
                \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-1 year', 'now')
                )
            );

            $article->setCategorie($faker->randomElement($categories));
            $article->setAuteur($faker->randomElement($auteurs));

            $article->setPrix(
                number_format(
                    $faker->numberBetween(0, 10000) / 100,
                    2,
                    '.',
                    ''
                )
            );

            $article->setResume(
                $faker->randomElement($resumes)
            );

            $article->setImage('Image non renseignée');

            $article->setCommentaire(
                $faker->randomElement($commentaires)
            );

            $manager->persist($article);
        }

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['articles'];
    }
}
