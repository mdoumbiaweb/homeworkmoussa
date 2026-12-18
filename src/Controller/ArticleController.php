<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Utilisateur;
use App\Repository\ArticleRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

#[Route('/articles')]
final class ArticleController extends AbstractController
{
    // 1 - Afficher la liste des articles
    #[Route(name: 'article_index', methods: ['GET'])]
    public function index(Request $request, ArticleRepository $articleRepository): Response
    {
        return $this->afficherListe($request, $articleRepository, false);
    }

    #[Route('/prix-superieur-10', name: 'article_prix_superieur_10', methods: ['GET'])]
    public function articlesPrixSuperieur10(Request $request, ArticleRepository $articleRepository): Response
    {
        return $this->afficherListe($request, $articleRepository, true);
    }

    #[Route('/categorie/{id}', name: 'article_par_categorie', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function articlesParCategorie(
        Categorie $categorie,
        Request $request,
        ArticleRepository $articleRepository
    ): Response {
        return $this->afficherListe($request, $articleRepository, false, $categorie);
    }

    private function afficherListe(
        Request $request,
        ArticleRepository $articleRepository,
        bool $filtrerPrix,
        ?Categorie $categorie = null
    ): Response {
        $parametres = $request->query->all();
        $tri = $parametres['tri'] ?? 'categorie';
        $ordre = $parametres['ordre'] ?? 'ASC';

        if (!in_array($tri, ['titre', 'prix', 'datePublication', 'categorie', 'auteur', 'commentaires'], true) ||
            !in_array($ordre, ['ASC', 'DESC'], true)) {
            throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Paramètres de tri invalides.');
        }

        return $this->render('article/index.html.twig', [
            'articles' => $categorie
                ? $articleRepository->findByCategorie($categorie, $tri, $ordre)
                : $articleRepository->findSortedBy($tri, $ordre),
            'filtrerPrix' => $filtrerPrix,
            'tri' => $tri,
            'ordre' => $ordre,
            'categorie' => $categorie,
        ]);
    }

    // 2 - Créer un article sans formulaire
    #[Route('/creation', name: 'article_enregistrement', methods: ['GET'])]
    public function nouveau(
        EntityManagerInterface $manager,
        UtilisateurRepository $utilisateurRepository,
        CategorieRepository $categorieRepository
    ): Response {

        $article = new Article();

        // Récupérer un utilisateur existant dans la base de données
        $auteur = $utilisateurRepository->findFirst();

        if (!$auteur) {
            throw $this->createNotFoundException(
                'Aucun utilisateur n’est enregistré dans la base de données.'
            );
        }

        $categorie = $categorieRepository->findFirst();

        if (!$categorie) {
            throw $this->createNotFoundException(
                'Aucune catégorie n’est enregistrée dans la base de données.'
            );
        }

        $article->setTitre('Le développement web avec Symfony');
        $article->setCategorie($categorie);
        $article->setDatePublication(new \DateTimeImmutable());
        $article->setAuteur($auteur);
        $article->setPrix('25.50');
        $article->setResume('Un article pour découvrir Symfony.');
        $article->setImage('article.jpg');
        $article->setCommentaire('Un excellent article.');

        $manager->persist($article);
        $manager->flush();

        return $this->redirectToRoute('article_affichage', ['id' => $article->getId()]);
    }

    // 3 - Créer un article avec un formulaire
    #[Route('/creation2', name: 'article_enregistrement2', methods: ['GET', 'POST'])]
    public function creattion(
        Request $request,
        EntityManagerInterface $manager
    ): Response {

        // Créer une nouvelle instance de l'entité Article
        $article = new Article();

        // Construire le formulaire
        $form = $this->createFormBuilder($article)

            ->add('titre')

            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'titre',
                'placeholder' => 'Choisir une catégorie',
            ])

            ->add('datePublication', DateType::class, [
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])

            ->add('auteur', EntityType::class, [
                'class' => Utilisateur::class,
                'choice_label' => function (Utilisateur $utilisateur) {
                    if (method_exists($utilisateur, 'getPrenom') &&
                        method_exists($utilisateur, 'getNoms')) {
                        return $utilisateur->getPrenom() . ' ' . $utilisateur->getNoms();
                    }

                    if (method_exists($utilisateur, 'getNom')) {
                        return $utilisateur->getNom();
                    }

                    return 'Utilisateur #' . $utilisateur->getId();
                },
                'placeholder' => 'Choisir un auteur',
                'required' => false,
            ])

            ->add('prix')

            ->add('resume')

            ->add('image')

            ->add('commentaire')

            ->getForm();

        // Traiter les données envoyées par le formulaire
        $form->handleRequest($request);

        // Vérifier que le formulaire a été envoyé et qu'il est valide
        if ($form->isSubmitted() && $form->isValid()) {

            // Préparer l'enregistrement de l'article
            $manager->persist($article);

            // Enregistrer l'article dans la base de données
            $manager->flush();

            // Rediriger vers la liste des articles
            return $this->redirectToRoute(
                'article_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Afficher le formulaire
        return $this->render('article/NOUVEAU.HTML.twig', [
            'article' => $article,
            'form' => $form->createView(),
        ]);
    }

    // 4 - Afficher les détails d'un article
    #[Route('/{id}', name: 'article_affichage', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Article $article, Request $request, EntityManagerInterface $manager): Response
    {
        $commentaire = new Commentaire();
        $formulaireCommentaire = $this->createFormBuilder($commentaire)
            ->add('auteur', TextType::class, [
                'empty_data' => '',
                'constraints' => [new NotBlank(), new Length(max: 255)],
            ])
            ->add('CONTENU', TextareaType::class, [
                'label' => 'Contenu',
                'empty_data' => '',
                'constraints' => [new NotBlank()],
            ])
            ->getForm();

        $formulaireCommentaire->handleRequest($request);

        if ($formulaireCommentaire->isSubmitted() && $formulaireCommentaire->isValid()) {
            $commentaire->setArticle($article);
            $commentaire->setDATE(new \DateTimeImmutable());
            $manager->persist($commentaire);
            $manager->flush();

            return $this->redirectToRoute('article_affichage', ['id' => $article->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('article/AFFICHAGE.html.twig', [
            'article' => $article,
            'formulaireCommentaire' => $formulaireCommentaire->createView(),
        ]);
    }
}