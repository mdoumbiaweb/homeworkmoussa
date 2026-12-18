<?php

namespace App\Controller;

use App\Entity\Membre;
use App\Repository\MembreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MembreController extends AbstractController
{
    // Afficher la liste des membres
    #[Route('/membre', name: 'app_membre', methods: ['GET'])]
    public function index(Request $request, MembreRepository $membreRepository): Response
    {
        // Récupérer la propriété demandée
        $propriete = $request->query->get('propriete', 'nom');

        // Définir les propriétés disponibles
        $proprietes = [
            'nom' => 'Nom',
            'prenom' => 'Prénom',
            'fonction' => 'Fonction',
            'dateemploi' => "Date d'emploi",
        ];

        // Vérifier que la propriété demandée existe
        if (!is_string($propriete) || !array_key_exists($propriete, $proprietes)) {
            throw new BadRequestHttpException('La propriété demandée n’existe pas.');
        }

        // Récupérer les membres et transmettre les données à Twig
        return $this->render('membre/index.html.twig', [
            'membres' => $membreRepository->findAllMembers(),
            'propriete' => $propriete,
            'proprietes' => $proprietes,
        ]);
    }

    #[Route('/membre/creation', name: 'membre_creation', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $manager): Response
    {
        $membre = new Membre();
        $form = $this->createFormBuilder($membre)
            ->add('nom')
            ->add('prenom')
            ->add('fonction')
            ->add('dateemploi')
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($membre);
            $manager->flush();

            return $this->redirectToRoute('app_membre', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('membre/nouveau.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/membre/{id}', name: 'membre_affichage', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Membre $membre): Response
    {
        return $this->render('membre/affichage.html.twig', [
            'membre' => $membre,
        ]);
    }
}
