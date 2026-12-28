<?php

/** Une entrée du suivi personnel (humeur, sommeil, eau, note). */
class suivi_perso
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id_suivi = 0;
    private int $id_user = 0;
    private string $date_suivi = '';
    private int $humeur = 3;
    private ?float $heures_sommeil = null;
    private ?int $eau_verres = null;
    private ?string $note = null;
    private ?int $id_case = null;

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getIdSuivi(): int
    {
        return $this->id_suivi;
    }

    public function getIdUser(): int
    {
        return $this->id_user;
    }

    public function getDateSuivi(): string
    {
        return $this->date_suivi;
    }

    public function getHumeur(): int
    {
        return $this->humeur;
    }

    public function getHeuresSommeil(): ?float
    {
        return $this->heures_sommeil;
    }

    public function getEauVerres(): ?int
    {
        return $this->eau_verres;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getIdCase(): ?int
    {
        return $this->id_case;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setIdSuivi(int $id_suivi): void
    {
        $this->id_suivi = $id_suivi;
    }

    public function setIdUser(int $id_user): void
    {
        $this->id_user = $id_user;
    }

    public function setDateSuivi(string $date_suivi): void
    {
        $this->date_suivi = $date_suivi;
    }

    public function setHumeur(int $humeur): void
    {
        $this->humeur = $humeur;
    }

    public function setHeuresSommeil(?float $heures_sommeil): void
    {
        $this->heures_sommeil = $heures_sommeil;
    }

    public function setEauVerres(?int $eau_verres): void
    {
        $this->eau_verres = $eau_verres;
    }

    public function setNote(?string $note): void
    {
        $this->note = $note;
    }

    public function setIdCase(?int $id_case): void
    {
        $this->id_case = $id_case;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (SQL ROW) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setIdSuivi((int) ($row['id_suivi'] ?? 0));
        $item->setIdUser((int) ($row['id_user'] ?? 0));
        $item->setDateSuivi((string) ($row['date_suivi'] ?? ''));
        $item->setHumeur((int) ($row['humeur'] ?? 3));
        $item->setHeuresSommeil(!isset($row['heures_sommeil']) ? null : (float) $row['heures_sommeil']);
        $item->setEauVerres(isset($row['eau_verres']) ? (int) $row['eau_verres'] : null);
        $item->setNote(!isset($row['note']) ? null : (string) $row['note']);
        $item->setIdCase(isset($row['id_case']) ? (int) $row['id_case'] : null);
        return $item;
    }
}
