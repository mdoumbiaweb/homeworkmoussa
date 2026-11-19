<?php

namespace App\Controller;

use App\Repository\MembreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MembreController extends AbstractController
{
    #[Route('/membre', name: 'app_membre', methods: ['GET'])]
    public function index(Request $request, MembreRepository $membreRepository): Response
    {
        $propriete = $request->query->get('propriete', 'nom');
        $proprietes = [
            'nom' => 'Nom',
            'prenom' => 'Prénom',
            'fontion' => 'Fonction',
            'dateemploi' => "Date d’emploi",
        ];

        if (!is_string($propriete) || !array_key_exists($propriete, $proprietes)) {
            throw new BadRequestHttpException('La propriété demandée n’existe pas.');
        }

        return $this->render('membre/index.html.twig', [
            'membres' => $membreRepository->findAll(),
            'propriete' => $propriete,
            'proprietes' => $proprietes,
        ]);
    }
}
