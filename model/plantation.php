<?php

/** Une plantation du journal (1 par patient et par jour, conservée même si l'arbre est retiré). */
class plantation
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id_plantation = 0;
    private int $id_user = 0;
    private ?int $id_map = null;
    private ?int $id_type = null;
    private string $arbre = '';
    private int $ligne = 0;
    private int $colonne = 0;
    private string $date_plantation = '';

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getIdPlantation(): int
    {
        return $this->id_plantation;
    }

    public function getIdUser(): int
    {
        return $this->id_user;
    }

    public function getIdMap(): ?int
    {
        return $this->id_map;
    }

    public function getIdType(): ?int
    {
        return $this->id_type;
    }

    public function getArbre(): string
    {
        return $this->arbre;
    }

    public function getLigne(): int
    {
        return $this->ligne;
    }

    public function getColonne(): int
    {
        return $this->colonne;
    }

    public function getDatePlantation(): string
    {
        return $this->date_plantation;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setIdPlantation(int $id_plantation): void
    {
        $this->id_plantation = $id_plantation;
    }

    public function setIdUser(int $id_user): void
    {
        $this->id_user = $id_user;
    }

    public function setIdMap(?int $id_map): void
    {
        $this->id_map = $id_map;
    }

    public function setIdType(?int $id_type): void
    {
        $this->id_type = $id_type;
    }

    public function setArbre(string $arbre): void
    {
        $this->arbre = $arbre;
    }

    public function setLigne(int $ligne): void
    {
        $this->ligne = $ligne;
    }

    public function setColonne(int $colonne): void
    {
        $this->colonne = $colonne;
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
        $item->setIdPlantation((int) ($row['id_plantation'] ?? 0));
        $item->setIdUser((int) ($row['id_user'] ?? 0));
        $item->setIdMap(isset($row['id_map']) ? (int) $row['id_map'] : null);
        $item->setIdType(isset($row['id_type']) ? (int) $row['id_type'] : null);
        $item->setArbre((string) ($row['arbre'] ?? ''));
        $item->setLigne((int) ($row['ligne'] ?? 0));
        $item->setColonne((int) ($row['colonne'] ?? 0));
        $item->setDatePlantation((string) ($row['date_plantation'] ?? ''));
        return $item;
    }
}
