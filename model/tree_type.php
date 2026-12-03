<?php

/** Un type d'arbre plantable, géré par l'administrateur. */
class tree_type
{
    public const RARETES = ['commun' => 'Commun', 'rare' => 'Rare', 'epique' => 'Épique'];
    public const TAGS = [
        'serenite'    => 'Sérénité',
        'sommeil'     => 'Sommeil',
        'hydratation' => 'Hydratation',
        'humeur'      => 'Humeur',
        'energie'     => 'Énergie',
    ];
    public const IMAGE_PATTERN = '~^assets/uploads/trees/tree_\d+_[a-f0-9]{32}\.(?:jpg|png|webp)$~';

    public function __construct(
        public int $id_type,
        public string $code,
        public string $nom,
        public string $icone = '🌳',
        public ?string $image = null,
        public ?string $description = null,
        public string $rarete = 'commun',
        public ?string $tag_bienetre = null,
        public bool $actif = true
    ) {
    }

    /** Chemin d'image sûr (relatif à /view/) ou null. */
    public static function imageSure(mixed $path): ?string
    {
        return is_string($path) && preg_match(self::IMAGE_PATTERN, $path) === 1 ? $path : null;
    }

    public static function slug(string $nom): string
    {
        $nom = mb_strtolower($nom, 'UTF-8');
        $nom = strtr($nom, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i',
            'ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','æ'=>'ae','ÿ'=>'y']);
        return substr(trim((string) preg_replace('/[^a-z0-9]+/', '_', $nom), '_'), 0, 30);
    }
}
