<?php

namespace App\Controller;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    // Afficher la liste des articles
    #[Route('/article', name: 'app_article', methods: ['GET'])]
    public function index(ArticleRepository $articleRepository): Response
    {
        return $this->render('article/index.html.twig', [
            'articles' => $articleRepository->findAll(),
        ]);
    }

    // Créer un article avec des données prédéfinies
    #[Route('/article/nouveau', name: 'app_article_new', methods: ['GET'])]
    public function new(EntityManagerInterface $entityManager): Response
    {
        $article = new Article();

        $article->setTitre('Le développement web avec Symfony');
        $article->setCategorie('Informatique');
        $article->setDate(new \DateTime());
        $article->setAuteur('Jean Dupont');
        $article->setPrix(25.50);
        $article->setResume('Un article pour découvrir le framework Symfony.');
        $article->setCommentaire('Un excellent article pour les développeurs.');

        $entityManager->persist($article);
        $entityManager->flush();

        return $this->redirectToRoute('app_article');
    }

    // Créer un article à partir d'un formulaire
    #[Route('/enregistrement2', name: 'article_enregistrement2', methods: ['GET', 'POST'])]
    public function new2(Request $request, EntityManagerInterface $manager): Response
    {
        $article = new Article();

        $form = $this->createFormBuilder($article)
            ->add('titre')
            ->add('categorie')
            ->add('date')
            ->add('auteur')
            ->add('prix')
            ->add('resume')
            ->add('commentaire')
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->persist($article);
            $manager->flush();

            return $this->redirectToRoute('app_article');
        }

        return $this->render('article/nouveau.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Afficher un article à partir de son identifiant
    #[Route('/article/{id}', name: 'article_affichage', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Article $article): Response
    {
        return $this->render('article/affichage.html.twig', [
            'article' => $article,
        ]);
    }
}
