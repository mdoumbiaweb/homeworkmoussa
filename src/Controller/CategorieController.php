<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
#[Route('/categories')]
final class CategorieController extends AbstractController
{
    #[Route('', name: 'categorie_affichage', methods: ['GET'])]
    public function affichage(CategorieRepository $categorieRepository): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['titre' => 'ASC']),
        ]);
    }

    #[Route('/ajouter', name: 'categorie_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request, EntityManagerInterface $manager): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($categorie);
            $manager->flush();

            return $this->redirectToRoute('categorie_affichage', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Ajouter une catégorie',
        ]);
    }

    #[Route('/{id}/editer', name: 'categorie_editer', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function editer(Categorie $categorie, Request $request, EntityManagerInterface $manager): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->flush();

            return $this->redirectToRoute('categorie_affichage', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/formulaire.html.twig', [
            'form' => $form,
            'titre' => 'Modifier une catégorie',
        ]);
    }
}
