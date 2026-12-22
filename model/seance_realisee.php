<?php

/**
 * Modèle : UNE séance réalisée (table seance_realisee).
 * Attributs privés + getters/setters + fromArray(). Aucune requête SQL ici.
 * (L'attribut kg_pates_offerts n'existe pas dans cette table.)
 */
class seance_realisee
{
    public const RESSENTIS = ['tres_bien', 'bien', 'neutre', 'pas_bien'];
    public const STRESS_MIN = 1;
    public const STRESS_MAX = 10;

    // ATTRIBUTES
    private int $id_seance = 0;
    private string $date_seance = '';
    private int $duree_reelle_minutes = 0;
    private int $stress_avant = 1;
    private int $stress_apres = 1;
    private string $ressenti = 'neutre';
    private ?string $commentaire = null;
    private int $id_exercice = 0;
    private int $id_user = 0;

    public function __construct()
    {
    }

    // GETTERS
    public function getIdSeance(): int { return $this->id_seance; }
    public function getDateSeance(): string { return $this->date_seance; }
    public function getDureeReelleMinutes(): int { return $this->duree_reelle_minutes; }
    public function getStressAvant(): int { return $this->stress_avant; }
    public function getStressApres(): int { return $this->stress_apres; }
    public function getRessenti(): string { return $this->ressenti; }
    public function getCommentaire(): ?string { return $this->commentaire; }
    public function getIdExercice(): int { return $this->id_exercice; }
    public function getIdUser(): int { return $this->id_user; }

    // SETTERS
    public function setIdSeance(int $id_seance): void { $this->id_seance = $id_seance; }
    public function setDateSeance(string $date_seance): void { $this->date_seance = $date_seance; }
    public function setDureeReelleMinutes(int $duree_reelle_minutes): void { $this->duree_reelle_minutes = $duree_reelle_minutes; }
    public function setStressAvant(int $stress_avant): void { $this->stress_avant = $stress_avant; }
    public function setStressApres(int $stress_apres): void { $this->stress_apres = $stress_apres; }
    public function setRessenti(string $ressenti): void { $this->ressenti = $ressenti; }
    public function setCommentaire(?string $commentaire): void { $this->commentaire = $commentaire; }
    public function setIdExercice(int $id_exercice): void { $this->id_exercice = $id_exercice; }
    public function setIdUser(int $id_user): void { $this->id_user = $id_user; }

    // CONVERT ARRAY TO OBJECT
    public static function fromArray(array $row): self
    {
        $seance = new self();
        $seance->setIdSeance((int) ($row['id_seance'] ?? 0));
        $seance->setDateSeance((string) ($row['date_seance'] ?? ''));
        $seance->setDureeReelleMinutes((int) ($row['duree_reelle_minutes'] ?? 0));
        $seance->setStressAvant((int) ($row['stress_avant'] ?? 1));
        $seance->setStressApres((int) ($row['stress_apres'] ?? 1));
        $seance->setRessenti((string) ($row['ressenti'] ?? 'neutre'));
        $seance->setCommentaire(isset($row['commentaire']) && $row['commentaire'] !== '' ? (string) $row['commentaire'] : null);
        $seance->setIdExercice((int) ($row['id_exercice'] ?? 0));
        $seance->setIdUser((int) ($row['id_user'] ?? 0));
        return $seance;
    }

    /** Représentation envoyée au navigateur (JSON). */
    public function toArray(): array
    {
        return [
            'id_seance' => $this->id_seance,
            'date_seance' => $this->date_seance,
            'duree_reelle_minutes' => $this->duree_reelle_minutes,
            'stress_avant' => $this->stress_avant,
            'stress_apres' => $this->stress_apres,
            'ressenti' => $this->ressenti,
            'commentaire' => $this->commentaire,
            'id_exercice' => $this->id_exercice,
        ];
    }
}
