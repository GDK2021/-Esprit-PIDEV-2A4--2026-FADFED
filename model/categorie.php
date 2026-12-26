<?php

class categorie
{
    private int $id_categorie = 0;
    private string $nom_categorie = '';
    private string $description = '';

    public function __construct()
    {
    }

    public function getIdCategorie(): int { return $this->id_categorie; }
    public function getNomCategorie(): string { return $this->nom_categorie; }
    public function getDescription(): string { return $this->description; }

    public function setIdCategorie(int $id_categorie): void { $this->id_categorie = $id_categorie; }
    public function setNomCategorie(string $nom_categorie): void { $this->nom_categorie = $nom_categorie; }
    public function setDescription(string $description): void { $this->description = $description; }
    public static function fromArray(array $row): self
    {
        $categorie = new self();
        $categorie->setIdCategorie((int) ($row['id_categorie'] ?? 0));
        $categorie->setNomCategorie((string) ($row['nom_categorie'] ?? ''));
        $categorie->setDescription((string) ($row['description'] ?? ''));
        return $categorie;
    }
}
