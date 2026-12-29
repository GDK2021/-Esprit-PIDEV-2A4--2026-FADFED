<?php
declare(strict_types=1);

/**
 * Tableau de bord bien-être, constats, alerte humeur basse et préférence de rappel.
 * Actions : dashboard&days=7|30, reminder_save (POST).
 */
require_once __DIR__ . '/gardenControl.php';

class WellbeingController extends GardenController
{
    private const MIN_GROUP = 3;      // jours minimum dans chaque groupe pour un constat
    private const MIN_GAP = 0.3;      // écart d'humeur minimum
    private const LOW_MOOD = 2;
    private const LOW_DAYS = 3;

    public static function day(int $offset): string
    {
        return (new DateTimeImmutable(self::today()))->modify("{$offset} days")->format('Y-m-d');
    }

    /** @return list<array<string,mixed>> */
    public function entries(int $userId, string $from, string $to): array
    {
        $st = $this->db->prepare(
            'SELECT date_suivi, humeur, heures_sommeil, eau_verres, note, temperature, meteo_code
             FROM suivi_perso WHERE id_user = :id AND date_suivi BETWEEN :f AND :t ORDER BY date_suivi'
        );
        $st->execute([':id' => $userId, ':f' => $from, ':t' => $to]);
        return array_map(static function (array $r): array {
            foreach (['humeur', 'heures_sommeil', 'eau_verres', 'temperature', 'meteo_code'] as $k) {
                $r[$k] = $r[$k] === null ? null : (float) $r[$k];
            }
            return $r;
        }, $st->fetchAll());
    }

    private static function avg(array $rows, string $key): ?float
    {
        $v = array_filter(array_column($rows, $key), static fn ($x) => $x !== null);
        return $v === [] ? null : round(array_sum($v) / count($v), 1);
    }

    public static function averages(array $rows): array
    {
        return ['count' => count($rows), 'humeur' => self::avg($rows, 'humeur'),
            'heures_sommeil' => self::avg($rows, 'heures_sommeil'), 'eau_verres' => self::avg($rows, 'eau_verres')];
    }

    /** Associations observées (pas des causes). @return list<string> */
    public static function insights(array $rows): array
    {
        $rules = [
            ['heures_sommeil', static fn ($v) => $v >= 7, 'après au moins 7 h de sommeil', 'après moins de 7 h'],
            ['eau_verres', static fn ($v) => $v >= 6, 'avec au moins 6 verres d’eau', 'avec moins de 6 verres'],
            ['temperature', static fn ($v) => $v >= 25, 'les jours à 25 °C ou plus', 'les jours plus frais'],
            ['meteo_code', static fn ($v) => $v >= 51, 'les jours de pluie ou d’orage', 'les jours sans pluie'],
        ];
        $out = [];
        foreach ($rules as [$key, $test, $yesLabel, $noLabel]) {
            $known = array_filter($rows, static fn ($r) => $r[$key] !== null);
            $yes = array_filter($known, static fn ($r) => $test($r[$key]));
            $no = array_filter($known, static fn ($r) => !$test($r[$key]));
            if (count($yes) < self::MIN_GROUP || count($no) < self::MIN_GROUP) {
                continue;
            }
            $a = self::avg($yes, 'humeur');
            $b = self::avg($no, 'humeur');
            if (abs($a - $b) >= self::MIN_GAP) {
                $out[] = sprintf('Votre humeur est en moyenne de %.1f/5 %s, contre %.1f/5 %s.', $a, $yesLabel, $b, $noLabel);
            }
        }
        return $out;
    }

    /** Vrai si les 3 dernières entrées de la semaine écoulée sont toutes basses. */
    public static function lowMood(array $rows, string $since): bool
    {
        $last = array_slice(array_filter($rows, static fn ($r) => $r['date_suivi'] >= $since), -self::LOW_DAYS);
        return count($last) === self::LOW_DAYS && max(array_column($last, 'humeur')) <= self::LOW_MOOD;
    }

    // Daily mood average on the app's 1-5 scale
    private const GOOD_FROM = 3.5;   // green
    private const MEDIUM_FROM = 2.5; // orange; below is red

    private function calendar(): never
    {
        $userId = $this->userId();
        $month = $_GET['month'] ?? '';
        if (!is_string($month) || !preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $month)) {
            self::fail(422, 'Mois invalide.');
        }
        // only patients earn the daily streak (see navbar.php)
        $streak = null;
        $wallet = new wallet($this->db);
        try {
            if ((verified_authenticated_user()['role'] ?? '') === 'patient') {
                $streak = $wallet->streakProgress($userId, self::today());
            }
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement de la série.');
        }
        // future months are reachable only up to the next free tree
        $maxMonth = substr($streak['target'] ?? self::today(), 0, 7);
        if ($month > $maxMonth) {
            self::fail(422, 'Mois invalide.');
        }
        $first = new DateTimeImmutable($month . '-01');
        $range = [$first->format('Y-m-d'), $first->format('Y-m-t')];
        try {
            $st = $this->db->prepare('SELECT date_ref, SUM(montant) FROM coin_transaction
                WHERE id_user = ? AND type IN (\'checkin\', \'serie\') AND date_ref BETWEEN ? AND ? GROUP BY date_ref');
            $st->execute([$userId, ...$range]);
            $coins = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            $days = [];
            foreach ($this->entries($userId, ...$range) as $e) {
                $days[$e['date_suivi']]['entries'][] = $e;
            }
            foreach ($days as $date => &$day) {
                $avg = self::avg($day['entries'], 'humeur');
                $day['average'] = $avg;
                $day['level'] = $avg >= self::GOOD_FROM ? 'good' : ($avg >= self::MEDIUM_FROM ? 'medium' : 'low');
                $day['coins'] = (int) ($coins[$date] ?? 0);
            }
            unset($day);
            self::json(200, ['success' => true, 'month' => $month, 'today' => self::today(), 'days' => (object) $days,
                'streak' => $streak, 'max_month' => $maxMonth,
                'streak_days' => (object) ($streak === null ? [] : $wallet->streakDays($userId, ...$range))]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement du calendrier.');
        }
    }

    private function dashboard(): never
    {
        $userId = $this->userId();
        $days = ($_GET['days'] ?? '') === '30' ? 30 : 7;
        try {
            $history = $this->entries($userId, self::day(-89), self::today());
            $from = self::day(1 - $days);
            $current = array_values(array_filter($history, static fn ($r) => $r['date_suivi'] >= $from));
            $previous = $this->entries($userId, self::day(1 - 2 * $days), self::day(-$days));
            $st = $this->db->prepare('SELECT rappel_email FROM user WHERE id_user = :id');
            $st->execute([':id' => $userId]);
            self::json(200, [
                'success' => true, 'from' => $from, 'days' => $days,
                'entries' => array_map(static function (array $r): array { unset($r['note']); return $r; }, $current),
                'current' => self::averages($current),
                'previous' => self::averages($previous),
                'insights' => self::insights($history),
                'alert' => self::lowMood($history, self::day(-6)),
                'reminder' => (bool) $st->fetchColumn(),
            ]);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors du chargement du tableau de bord.');
        }
    }

    private function reminderSave(): never
    {
        $userId = $this->userId();
        $this->requirePost();
        $on = $this->post('rappel_email') === '1';
        try {
            $this->db->prepare('UPDATE user SET rappel_email = :v WHERE id_user = :id')
                ->execute([':v' => (int) $on, ':id' => $userId]);
            self::json(200, ['success' => true, 'message' => $on ? 'Rappels activés.' : 'Rappels désactivés.']);
        } catch (PDOException $e) {
            $this->serverError($e, 'Erreur lors de l’enregistrement.');
        }
    }

    public function handle(string $action): never
    {
        match ($action) {
            'dashboard' => $this->dashboard(),
            'calendar' => $this->calendar(),
            'reminder_save' => $this->reminderSave(),
            default => self::fail(404, 'Action introuvable.'),
        };
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $action = $_GET['action'] ?? '';
    (new WellbeingController())->handle(is_string($action) ? $action : '');
}
