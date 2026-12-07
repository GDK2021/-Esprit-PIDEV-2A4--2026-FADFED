<?php

/** Une entrée du suivi personnel (humeur, sommeil, eau, note). */
class suivi_perso
{
    public function __construct(
        public int $id_suivi,
        public int $id_user,
        public string $date_suivi,
        public int $humeur,
        public ?float $heures_sommeil = null,
        public ?int $eau_verres = null,
        public ?string $note = null,
        public ?int $id_case = null
    ) {
    }
}
