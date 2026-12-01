<?php

class publication
{
    private int $id_publication;
    private int $id_user;
    private string $titre;
    private string $contenu;
    private string $date_publication;
    private string $date_modification;

    public function __construct(
        int $id_publication,
        int $id_user,
        string $titre,
        string $contenu,
        string $date_publication = '',
        string $date_modification = ''
    ) {
        $this->id_publication = $id_publication;
        $this->id_user = $id_user;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->date_publication = $date_publication;
        $this->date_modification = $date_modification;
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
