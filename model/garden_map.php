<?php

/** Une map (terrain) du jardin. cases_bloquees = JSON brut ; son interprétation est dans GardenController. */
class garden_map
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id_map = 0;
    private string $nom = '';
    private string $theme = 'prairie';
    private int $lignes = 8;
    private int $colonnes = 8;
    private ?string $cases_bloquees = null;
    private bool $is_active = false;

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getIdMap(): int
    {
        return $this->id_map;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function getLignes(): int
    {
        return $this->lignes;
    }

    public function getColonnes(): int
    {
        return $this->colonnes;
    }

    public function getCasesBloquees(): ?string
    {
        return $this->cases_bloquees;
    }

    public function getIsActive(): bool
    {
        return $this->is_active;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setIdMap(int $id_map): void
    {
        $this->id_map = $id_map;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function setTheme(string $theme): void
    {
        $this->theme = $theme;
    }

    public function setLignes(int $lignes): void
    {
        $this->lignes = $lignes;
    }

    public function setColonnes(int $colonnes): void
    {
        $this->colonnes = $colonnes;
    }

    public function setCasesBloquees(?string $cases_bloquees): void
    {
        $this->cases_bloquees = $cases_bloquees;
    }

    public function setIsActive(bool $is_active): void
    {
        $this->is_active = $is_active;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (SQL ROW) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setIdMap((int) ($row['id_map'] ?? 0));
        $item->setNom((string) ($row['nom'] ?? ''));
        $item->setTheme((string) ($row['theme'] ?? 'prairie'));
        $item->setLignes((int) ($row['lignes'] ?? 8));
        $item->setColonnes((int) ($row['colonnes'] ?? 8));
        $item->setCasesBloquees(!isset($row['cases_bloquees']) ? null : (string) $row['cases_bloquees']);
        $item->setIsActive((bool) ($row['is_active'] ?? false));
        return $item;
    }
}
