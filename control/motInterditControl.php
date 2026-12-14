<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';

// Mots interdits : liste gérée par l'admin, détection et masquage
class MotInterditC
{
    private ?string $pattern = null;

    public function displayMots(): array
    {
        try {
            return getPDO()->query('SELECT id_mot, mot FROM mot_interdit ORDER BY mot')->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('displayMots : ' . $e->getMessage());
            return [];
        }
    }

    public function motExiste(string $mot): bool
    {
        $query = getPDO()->prepare('SELECT COUNT(*) FROM mot_interdit WHERE mot = :mot');
        $query->execute([':mot' => $mot]);
        return (int) $query->fetchColumn() > 0;
    }

    public function addMot(string $mot): bool
    {
        try {
            $query = getPDO()->prepare('INSERT INTO mot_interdit (mot) VALUES (:mot)');
            $this->pattern = null;
            return $query->execute([':mot' => $mot]);
        } catch (PDOException $e) {
            error_log('addMot : ' . $e->getMessage());
            return false;
        }
    }

    public function deleteMot(int $id): bool
    {
        try {
            $query = getPDO()->prepare('DELETE FROM mot_interdit WHERE id_mot = :id');
            $this->pattern = null;
            return $query->execute([':id' => $id]) && $query->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('deleteMot : ' . $e->getMessage());
            return false;
        }
    }

    // Expression régulière : mot entier, sans tenir compte des majuscules,
    // avec les pluriels / féminins simples (idiot, idiots, idiote, idiotes)
    private function pattern(): ?string
    {
        if ($this->pattern === null) {
            $mots = array_column($this->displayMots(), 'mot');
            if ($mots === []) {
                return null;
            }
            usort($mots, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $alternatives = implode('|', array_map(fn ($m) => preg_quote($m, '/'), $mots));
            $this->pattern = '/(?<![\p{L}\p{N}])(?:' . $alternatives . ')(?:e|s|es|x)?(?![\p{L}\p{N}])/iu';
        }
        return $this->pattern;
    }

    // Liste des mots interdits trouvés dans le texte (sans doublons)
    public function detecter(string $texte): array
    {
        $pattern = $this->pattern();
        if ($pattern === null || !preg_match_all($pattern, $texte, $matches)) {
            return [];
        }
        return array_values(array_unique(array_map('mb_strtolower', $matches[0])));
    }

    // Remplace chaque mot interdit par autant d'étoiles que de lettres
    public function masquer(string $texte): string
    {
        $pattern = $this->pattern();
        if ($pattern === null) {
            return $texte;
        }
        return preg_replace_callback($pattern, fn ($m) => str_repeat('*', mb_strlen($m[0])), $texte) ?? $texte;
    }
}
