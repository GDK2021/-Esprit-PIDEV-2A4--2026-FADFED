<?php

/** Une map (terrain) du jardin, gérée par l'administrateur. */
class garden_map
{
    public const THEMES = [
        'prairie'    => 'Prairie',
        'foret'      => 'Forêt',
        'oasis'      => 'Oasis',
        'jardin_zen' => 'Jardin zen',
        'automne'    => 'Automne',
    ];
    public const MIN_TAILLE = 3;
    public const MAX_TAILLE = 14;
    public const MIN_CASES_LIBRES = 6;

    /** @param list<array{0:int,1:int}> $cases_bloquees */
    public function __construct(
        public int $id_map,
        public string $nom,
        public string $theme,
        public int $lignes,
        public int $colonnes,
        public array $cases_bloquees = [],
        public bool $is_active = false
    ) {
    }

    /** @return list<array{0:int,1:int}> cases bloquées valides, sans doublon, triées */
    public static function parseBloquees(?string $json, int $lignes, int $colonnes): array
    {
        $data = ($json === null || $json === '') ? [] : json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $seen = [];
        foreach ($data as $pair) {
            if (is_array($pair) && count($pair) === 2 && is_int($pair[0]) && is_int($pair[1])
                && $pair[0] >= 1 && $pair[0] <= $lignes && $pair[1] >= 1 && $pair[1] <= $colonnes) {
                $seen[$pair[0] . '-' . $pair[1]] = [$pair[0], $pair[1]];
            }
        }
        $cells = array_values($seen);
        usort($cells, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        return $cells;
    }

    /** @param list<array{0:int,1:int}> $bloquees */
    public static function positionValide(int $ligne, int $colonne, int $lignes, int $colonnes, array $bloquees): bool
    {
        if ($ligne < 1 || $ligne > $lignes || $colonne < 1 || $colonne > $colonnes) {
            return false;
        }
        foreach ($bloquees as $b) {
            if ($b[0] === $ligne && $b[1] === $colonne) {
                return false;
            }
        }
        return true;
    }
}
