<?php

/** Une case occupée du jardin (plateau 8x8). Les types d'arbres sont dans la table tree_type (admin). */
class map
{
    public const TAILLE = 8;

    public function __construct(
        public int $id_case,
        public int $id_user,
        public int $ligne,
        public int $colonne,
        public string $arbre,
        public string $date_plantation
    ) {
    }

    public static function positionValide(int $ligne, int $colonne): bool
    {
        return $ligne >= 1 && $ligne <= self::TAILLE && $colonne >= 1 && $colonne <= self::TAILLE;
    }
}
