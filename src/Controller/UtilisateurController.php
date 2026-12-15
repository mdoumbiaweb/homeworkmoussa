<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UtilisateurController extends AbstractController
{
    // Afficher la liste des utilisateurs
    #[Route('/utilisateur', name: 'app_utilisateur', methods: ['GET'])]
    public function index(UtilisateurRepository $utilisateurRepository): Response
    {
        // Récupérer tous les utilisateurs
        $utilisateurs = $utilisateurRepository->findBy([], [
            'noms' => 'ASC',
            'prenom' => 'ASC',
        ]);

        // Transmettre les utilisateurs à la vue Twig
        return $this->render('utilisateur/index.html.twig', [
            'utilisateurs' => $utilisateurs,
        ]);
    }

    #[Route('/utilisateur/creation', name: 'utilisateur_creation', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $manager): Response
    {
        $utilisateur = new Utilisateur();
        $form = $this->createFormBuilder($utilisateur)
            ->add('noms')
            ->add('prenom')
            ->add('adresse')
            ->add('dateNaissance', DateType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('genre')
            ->add('telephone')
            ->add('email')
            ->add('login')
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($utilisateur);
            $manager->flush();

            return $this->redirectToRoute('app_utilisateur', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('utilisateur/nouveau.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/utilisateur/{id}', name: 'utilisateur_affichage', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Utilisateur $utilisateur): Response
    {
        return $this->render('utilisateur/affichage.html.twig', [
            'utilisateur' => $utilisateur,
        ]);
    }
}
