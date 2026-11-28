<?php

namespace App\Entity;

use App\Repository\MembreRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MembreRepository::class)]
class Membre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(length: 255)]
    private ?string $fontion = null;

    #[ORM\Column(length: 255)]
    private ?string $dateemploi = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getFontion(): ?string
    {
        return $this->fontion;
    }

    public function setFontion(string $fontion): static
    {
        $this->fontion = $fontion;

        return $this;
    }

    public function getFonction(): ?string
    {
        return $this->fontion;
    }

    public function setFonction(string $fonction): static
    {
        $this->fontion = $fonction;

        return $this;
    }

    public function getDateemploi(): ?string
    {
        return $this->dateemploi;
    }

    public function setDateemploi(string $dateemploi): static
    {
        $this->dateemploi = $dateemploi;

        return $this;
    }
}
