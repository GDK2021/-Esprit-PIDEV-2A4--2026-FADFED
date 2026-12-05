<?php

/** Un arbre vivant du jardin d'un patient, sur une map donnée (une ligne = une case occupée). */
class map
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id_case = 0;
    private int $id_user = 0;
    private int $id_map = 0;
    private ?int $id_type = null;
    private int $ligne = 0;
    private int $colonne = 0;
    private string $arbre = '';
    private string $date_plantation = '';

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getIdCase(): int
    {
        return $this->id_case;
    }

    public function getIdUser(): int
    {
        return $this->id_user;
    }

    public function getIdMap(): int
    {
        return $this->id_map;
    }

    public function getIdType(): ?int
    {
        return $this->id_type;
    }

    public function getLigne(): int
    {
        return $this->ligne;
    }

    public function getColonne(): int
    {
        return $this->colonne;
    }

    public function getArbre(): string
    {
        return $this->arbre;
    }

    public function getDatePlantation(): string
    {
        return $this->date_plantation;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setIdCase(int $id_case): void
    {
        $this->id_case = $id_case;
    }

    public function setIdUser(int $id_user): void
    {
        $this->id_user = $id_user;
    }

    public function setIdMap(int $id_map): void
    {
        $this->id_map = $id_map;
    }

    public function setIdType(?int $id_type): void
    {
        $this->id_type = $id_type;
    }

    public function setLigne(int $ligne): void
    {
        $this->ligne = $ligne;
    }

    public function setColonne(int $colonne): void
    {
        $this->colonne = $colonne;
    }

    public function setArbre(string $arbre): void
    {
        $this->arbre = $arbre;
    }

    public function setDatePlantation(string $date_plantation): void
    {
        $this->date_plantation = $date_plantation;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (SQL ROW) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setIdCase((int) ($row['id_case'] ?? 0));
        $item->setIdUser((int) ($row['id_user'] ?? 0));
        $item->setIdMap((int) ($row['id_map'] ?? 0));
        $item->setIdType(isset($row['id_type']) ? (int) $row['id_type'] : null);
        $item->setLigne((int) ($row['ligne'] ?? 0));
        $item->setColonne((int) ($row['colonne'] ?? 0));
        $item->setArbre((string) ($row['arbre'] ?? ''));
        $item->setDatePlantation((string) ($row['date_plantation'] ?? ''));
        return $item;
    }
}
