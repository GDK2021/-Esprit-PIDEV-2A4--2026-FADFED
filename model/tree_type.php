<?php

/** Un type d'arbre plantable (géré par l'administrateur). Aucune logique ici : voir GardenController. */
class tree_type
{
    // ------------------------------------------------------------
    // ATTRIBUTES
    // ------------------------------------------------------------
    private int $id_type = 0;
    private string $code = '';
    private string $nom = '';
    private string $icone = '🌳';
    private ?string $image = null;
    private ?string $description = null;
    private string $rarete = 'commun';
    private ?string $tag_bienetre = null;
    private bool $actif = true;

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getIdType(): int
    {
        return $this->id_type;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getIcone(): string
    {
        return $this->icone;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getRarete(): string
    {
        return $this->rarete;
    }

    public function getTagBienetre(): ?string
    {
        return $this->tag_bienetre;
    }

    public function getActif(): bool
    {
        return $this->actif;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setIdType(int $id_type): void
    {
        $this->id_type = $id_type;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function setIcone(string $icone): void
    {
        $this->icone = $icone;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setRarete(string $rarete): void
    {
        $this->rarete = $rarete;
    }

    public function setTagBienetre(?string $tag_bienetre): void
    {
        $this->tag_bienetre = $tag_bienetre;
    }

    public function setActif(bool $actif): void
    {
        $this->actif = $actif;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY (SQL ROW) TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $item = new self();
        $item->setIdType((int) ($row['id_type'] ?? 0));
        $item->setCode((string) ($row['code'] ?? ''));
        $item->setNom((string) ($row['nom'] ?? ''));
        $item->setIcone((string) ($row['icone'] ?? '🌳'));
        $item->setImage(!isset($row['image']) ? null : (string) $row['image']);
        $item->setDescription(!isset($row['description']) ? null : (string) $row['description']);
        $item->setRarete((string) ($row['rarete'] ?? 'commun'));
        $item->setTagBienetre(!isset($row['tag_bienetre']) ? null : (string) $row['tag_bienetre']);
        $item->setActif((bool) ($row['actif'] ?? true));
        return $item;
    }
}
