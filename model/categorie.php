<?php

/**
 * Modèle : UNE catégorie d'exercices (table categorie).
 * Attributs privés + getters/setters + fromArray(). Aucune requête SQL ici.
 */
class categorie
{
    public const NOM_MIN = 3;
    public const NOM_MAX = 50;
    public const DESCRIPTION_MIN = 10;
    public const DESCRIPTION_MAX = 255;

    // ATTRIBUTES
    private int $id_categorie = 0;
    private string $nom_categorie = '';
    private string $description = '';

    public function __construct()
    {
    }

    // GETTERS
    public function getIdCategorie(): int { return $this->id_categorie; }
    public function getNomCategorie(): string { return $this->nom_categorie; }
    public function getDescription(): string { return $this->description; }

    // SETTERS
    public function setIdCategorie(int $id_categorie): void { $this->id_categorie = $id_categorie; }
    public function setNomCategorie(string $nom_categorie): void { $this->nom_categorie = $nom_categorie; }
    public function setDescription(string $description): void { $this->description = $description; }

    // CONVERT ARRAY TO OBJECT
    public static function fromArray(array $row): self
    {
        $categorie = new self();
        $categorie->setIdCategorie((int) ($row['id_categorie'] ?? 0));
        $categorie->setNomCategorie((string) ($row['nom_categorie'] ?? ''));
        $categorie->setDescription((string) ($row['description'] ?? ''));
        return $categorie;
    }

    /** Représentation envoyée au navigateur (JSON). */
    public function toArray(): array
    {
        return [
            'id_categorie' => $this->id_categorie,
            'nom_categorie' => $this->nom_categorie,
            'description' => $this->description,
        ];
    }
}
