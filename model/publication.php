<?php

class publication
{
    // Catégories possibles : clé enregistrée en base => libellé affiché
    public const CATEGORIES = [
        'stress'     => 'Stress',
        'sommeil'    => 'Sommeil',
        'motivation' => 'Motivation',
        'relation'   => 'Relation',
        'estime_soi' => 'Estime de soi',
        'autre'      => 'Autre',
    ];

    private int $id_publication;
    private int $id_user;
    private string $titre;
    private string $contenu;
    private string $date_publication;
    private string $date_modification;
    private int $signale;
    private string $categorie;

    public function __construct(
        int $id_publication,
        int $id_user,
        string $titre,
        string $contenu,
        string $date_publication = '',
        string $date_modification = '',
        int $signale = 0,
        string $categorie = 'autre'
    ) {
        $this->id_publication = $id_publication;
        $this->id_user = $id_user;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->date_publication = $date_publication;
        $this->date_modification = $date_modification;
        $this->signale = $signale;
        $this->categorie = $categorie;
    }

    public function __get($prop)
    {
        return $this->$prop;
    }

    public function __set($prop, $value)
    {
        $this->$prop = $value;
    }
}
