<?php

namespace App\DataFixtures;

use App\Entity\Membre;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $membre = new Membre();
        $membre->setNom('Durand');
        $membre->setPrenom('Alice');
        $membre->setFontion('Assistante');
        $membre->setDateemploi('2024-01-15');

        $manager->persist($membre);

        $manager->flush();
    }
}
