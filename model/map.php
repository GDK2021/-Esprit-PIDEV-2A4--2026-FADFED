<?php

/** Un arbre vivant du jardin d'un utilisateur, sur une map donnée. */
class map
{
    public function __construct(
        public int $id_case,
        public int $id_user,
        public int $id_map,
        public ?int $id_type,
        public int $ligne,
        public int $colonne,
        public string $arbre,
        public string $date_plantation
    ) {
    }
}
