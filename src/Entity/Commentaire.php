<?php

namespace App\Entity;

use App\Repository\CommentaireRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommentaireRepository::class)]
class Commentaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'hauteur', length: 255)]
    private ?string $auteur = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $DATE = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $CONTENU = null;

    #[ORM\ManyToOne(inversedBy: 'commentaires')]
    #[ORM\JoinColumn(name: 'aticle_id', nullable: false)]
    private ?Article $article = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): ?string
    {
        return $this->auteur;
    }

    public function setAuteur(string $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getDATE(): ?\DateTimeImmutable
    {
        return $this->DATE;
    }

    public function setDATE(\DateTimeImmutable $DATE): static
    {
        $this->DATE = $DATE;

        return $this;
    }

    public function getCONTENU(): ?string
    {
        return $this->CONTENU;
    }

    public function setCONTENU(string $CONTENU): static
    {
        $this->CONTENU = $CONTENU;

        return $this;
    }

    public function getArticle(): ?Article
    {
        return $this->article;
    }

    public function setArticle(?Article $article): static
    {
        if ($this->article === $article) {
            return $this;
        }

        $ancienArticle = $this->article;
        $this->article = $article;
        if ($ancienArticle !== null) {
            $ancienArticle->removeCommentaire($this);
        }
        if ($article !== null) {
            $article->addCommentaire($this);
        }

        return $this;
    }
}
