<?php

class commentaire
{
    private int $id_commentaire;
    private int $id_publication;
    private int $id_user;
    private string $contenu;
    private string $date_commentaire;
    private int $signale;

    public function __construct(
        int $id_commentaire,
        int $id_publication,
        int $id_user,
        string $contenu,
        string $date_commentaire = '',
        int $signale = 0
    ) {
        $this->id_commentaire = $id_commentaire;
        $this->id_publication = $id_publication;
        $this->id_user = $id_user;
        $this->contenu = $contenu;
        $this->date_commentaire = $date_commentaire;
        $this->signale = $signale;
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
