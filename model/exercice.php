<?php

/**
 * Modèle : UN exercice guidé (table exercice). Il appartient à UNE catégorie (id_categorie).
 * Attributs privés + getters/setters + fromArray(). Aucune requête SQL ici.
 */
class exercice
{
    public const NIVEAUX = ['debutant', 'intermediaire', 'avance'];
    public const DUREE_MIN = 1;
    public const DUREE_MAX = 60;

    // ATTRIBUTES
    private int $id_exercice = 0;
    private string $titre_exercice = '';
    private int $id_categorie = 0;
    private string $niveau = 'debutant';
    private int $duree_minutes = 1;
    private string $description = '';
    private string $etapes = '';
    private ?string $url_audio = null;
    private bool $est_actif = true;
    private ?int $id_auteur = null;

    public function __construct()
    {
    }

    // GETTERS
    public function getIdExercice(): int { return $this->id_exercice; }
    public function getTitreExercice(): string { return $this->titre_exercice; }
    public function getIdCategorie(): int { return $this->id_categorie; }
    public function getNiveau(): string { return $this->niveau; }
    public function getDureeMinutes(): int { return $this->duree_minutes; }
    public function getDescription(): string { return $this->description; }
    public function getEtapes(): string { return $this->etapes; }
    public function getUrlAudio(): ?string { return $this->url_audio; }
    public function getEstActif(): bool { return $this->est_actif; }
    public function getIdAuteur(): ?int { return $this->id_auteur; }

    // SETTERS
    public function setIdExercice(int $id_exercice): void { $this->id_exercice = $id_exercice; }
    public function setTitreExercice(string $titre_exercice): void { $this->titre_exercice = $titre_exercice; }
    public function setIdCategorie(int $id_categorie): void { $this->id_categorie = $id_categorie; }
    public function setNiveau(string $niveau): void { $this->niveau = $niveau; }
    public function setDureeMinutes(int $duree_minutes): void { $this->duree_minutes = $duree_minutes; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setEtapes(string $etapes): void { $this->etapes = $etapes; }
    public function setUrlAudio(?string $url_audio): void { $this->url_audio = $url_audio; }
    public function setEstActif(bool $est_actif): void { $this->est_actif = $est_actif; }
    public function setIdAuteur(?int $id_auteur): void { $this->id_auteur = $id_auteur; }

    // CONVERT ARRAY TO OBJECT
    public static function fromArray(array $row): self
    {
        $exercice = new self();
        $exercice->setIdExercice((int) ($row['id_exercice'] ?? 0));
        $exercice->setTitreExercice((string) ($row['titre_exercice'] ?? ''));
        $exercice->setIdCategorie((int) ($row['id_categorie'] ?? 0));
        $exercice->setNiveau((string) ($row['niveau'] ?? 'debutant'));
        $exercice->setDureeMinutes((int) ($row['duree_minutes'] ?? 1));
        $exercice->setDescription((string) ($row['description'] ?? ''));
        $exercice->setEtapes((string) ($row['etapes'] ?? ''));
        $exercice->setUrlAudio(isset($row['url_audio']) && $row['url_audio'] !== '' ? (string) $row['url_audio'] : null);
        $exercice->setEstActif((bool) ($row['est_actif'] ?? true));
        $exercice->setIdAuteur(isset($row['id_auteur']) ? (int) $row['id_auteur'] : null);
        return $exercice;
    }

    /** Représentation envoyée au navigateur (JSON). */
    public function toArray(): array
    {
        return [
            'id_exercice' => $this->id_exercice,
            'titre_exercice' => $this->titre_exercice,
            'id_categorie' => $this->id_categorie,
            'niveau' => $this->niveau,
            'duree_minutes' => $this->duree_minutes,
            'description' => $this->description,
            'etapes' => $this->etapes === '' ? [] : array_values(array_filter(
                array_map('trim', preg_split('/\R/u', $this->etapes) ?: []),
                static fn(string $line): bool => $line !== ''
            )),
            'url_audio' => $this->url_audio,
            'est_actif' => $this->est_actif,
            'id_auteur' => $this->id_auteur,
        ];
    }
}
