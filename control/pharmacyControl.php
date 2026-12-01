<?php
declare(strict_types=1);

require_once __DIR__ . '/userControl.php';

function pharmacyJsonResponse(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function pharmacyRequireRole(array $roles): array
{
    $user = current_authenticated_user();
    if ($user === null) {
        pharmacyJsonResponse(401, ['success' => false, 'message' => 'Connectez-vous pour continuer.']);
    }
    if (!in_array($user['role'], $roles, true)) {
        pharmacyJsonResponse(403, ['success' => false, 'message' => 'Vous n’avez pas accès à cette fonctionnalité.']);
    }
    return $user;
}

function pharmacyRequireCsrf(): void
{
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        pharmacyJsonResponse(403, ['success' => false, 'message' => 'Votre session a expiré. Rechargez la page.']);
    }
}

function pharmacyProfile(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT p.id_pharmacie, p.nom, p.adresse, p.telephone, p.latitude, p.longitude, p.statut
         FROM pharmacien ph
         JOIN pharmacie p ON p.id_pharmacie = ph.id_pharmacie
         WHERE ph.id_user = :user'
    );
    $statement->execute([':user' => $userId]);
    $pharmacy = $statement->fetch();
    if ($pharmacy === false) {
        pharmacyJsonResponse(404, ['success' => false, 'message' => 'Aucune pharmacie n’est associée à ce compte.']);
    }
    return $pharmacy;
}

function pharmacyRequireApproved(PDO $pdo, int $userId): array
{
    $pharmacy = pharmacyProfile($pdo, $userId);
    if ($pharmacy['statut'] !== 'approved') {
        pharmacyJsonResponse(403, [
            'success' => false,
            'message' => 'La pharmacie doit être approuvée par un administrateur avant la gestion du stock.',
        ]);
    }
    return $pharmacy;
}

function pharmacyExpireReservations(PDO $pdo): void
{
    $expired = $pdo->query(
        "SELECT id_reservation
         FROM reservation
         WHERE statut = 'reserved' AND expire_le <= NOW()
         FOR UPDATE"
    )->fetchAll(PDO::FETCH_COLUMN);
    if ($expired === []) {
        return;
    }

    $lines = $pdo->prepare(
        'SELECT id_pharmacie, id_medicament, quantite
         FROM reservation_ligne
         WHERE id_reservation = :reservation'
    );
    $restore = $pdo->prepare(
        'UPDATE stock SET quantite = quantite + :quantity
         WHERE id_pharmacie = :pharmacy AND id_medicament = :medicine'
    );
    $markExpired = $pdo->prepare(
        "UPDATE reservation SET statut = 'expired'
         WHERE id_reservation = :reservation AND statut = 'reserved'"
    );

    foreach ($expired as $reservationId) {
        $lines->execute([':reservation' => $reservationId]);
        foreach ($lines->fetchAll() as $line) {
            $restore->execute([
                ':quantity' => $line['quantite'],
                ':pharmacy' => $line['id_pharmacie'],
                ':medicine' => $line['id_medicament'],
            ]);
        }
        $markExpired->execute([':reservation' => $reservationId]);
    }
}

function pharmacyParseItems(): array
{
    $rawItems = $_POST['items'] ?? '';
    if (!is_string($rawItems)) {
        pharmacyJsonResponse(422, ['success' => false, 'message' => 'La liste de médicaments est invalide.']);
    }
    $decoded = json_decode($rawItems, true);
    if (!is_array($decoded) || $decoded === [] || count($decoded) > 10) {
        pharmacyJsonResponse(422, ['success' => false, 'message' => 'Sélectionnez entre 1 et 10 médicaments.']);
    }

    $items = [];
    foreach ($decoded as $item) {
        if (!is_array($item)
            || !isset($item['id'], $item['quantity'])
            || !is_int($item['id'])
            || !is_int($item['quantity'])
            || $item['id'] < 1
            || $item['quantity'] < 1
            || $item['quantity'] > 99
            || isset($items[$item['id']])) {
            pharmacyJsonResponse(422, ['success' => false, 'message' => 'Chaque médicament doit avoir un identifiant et une quantité valides.']);
        }
        $items[$item['id']] = $item['quantity'];
    }
    ksort($items);
    return $items;
}

function pharmacyPostString(string $name): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        pharmacyJsonResponse(422, ['success' => false, 'message' => 'Un champ de formulaire est invalide.']);
    }
    return trim($value);
}

function pharmacyOrigin(): ?array
{
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    if ($latitude === '' && $longitude === '') {
        return null;
    }
    if (!is_string($latitude)
        || !is_string($longitude)
        || !is_numeric($latitude)
        || !is_numeric($longitude)
        || (float) $latitude < -90
        || (float) $latitude > 90
        || (float) $longitude < -180
        || (float) $longitude > 180) {
        pharmacyJsonResponse(422, ['success' => false, 'message' => 'La position indiquée est invalide.']);
    }
    return [(float) $latitude, (float) $longitude];
}

function pharmacyDistance(?array $origin, array $pharmacy): float
{
    if ($origin === null || $pharmacy['latitude'] === null || $pharmacy['longitude'] === null) {
        return PHP_FLOAT_MAX;
    }
    $latitude = deg2rad((float) $pharmacy['latitude'] - $origin[0]);
    $longitude = deg2rad((float) $pharmacy['longitude'] - $origin[1]);
    $a = sin($latitude / 2) ** 2
        + cos(deg2rad($origin[0])) * cos(deg2rad((float) $pharmacy['latitude']))
        * sin($longitude / 2) ** 2;
    return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function pharmacyLoadCandidates(PDO $pdo, array $items, bool $lockRows = false): array
{
    $placeholders = implode(',', array_fill(0, count($items), '?'));
    $sql =
        "SELECT p.id_pharmacie, p.nom, p.adresse, p.telephone, p.latitude, p.longitude,
                s.id_medicament, s.quantite
         FROM pharmacie p
         JOIN stock s ON s.id_pharmacie = p.id_pharmacie
         WHERE p.statut = 'approved'
           AND s.quantite > 0
           AND s.id_medicament IN ($placeholders)
         ORDER BY p.id_pharmacie, s.id_medicament";
    if ($lockRows) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute(array_keys($items));
    $candidates = [];
    foreach ($statement->fetchAll() as $row) {
        $id = (int) $row['id_pharmacie'];
        if (!isset($candidates[$id])) {
            $candidates[$id] = [
                'id_pharmacie' => $id,
                'nom' => $row['nom'],
                'adresse' => $row['adresse'],
                'telephone' => $row['telephone'],
                'latitude' => $row['latitude'] === null ? null : (float) $row['latitude'],
                'longitude' => $row['longitude'] === null ? null : (float) $row['longitude'],
                'stock' => [],
            ];
        }
        $candidates[$id]['stock'][(int) $row['id_medicament']] = (int) $row['quantite'];
    }
    return array_values($candidates);
}

function pharmacyFindPlan(PDO $pdo, array $items, ?array $origin, bool $lockRows = false): ?array
{
    return pharmacySelectPlan($items, pharmacyLoadCandidates($pdo, $items, $lockRows), $origin);
}

function pharmacySelectPlan(array $items, array $candidates, ?array $origin): ?array
{
    foreach ($candidates as &$candidate) {
        $candidate['distance'] = pharmacyDistance($origin, $candidate);
    }
    unset($candidate);
    usort($candidates, static function (array $left, array $right): int {
        return ($left['distance'] <=> $right['distance'])
            ?: strcasecmp($left['nom'], $right['nom'])
            ?: ($left['id_pharmacie'] <=> $right['id_pharmacie']);
    });

    $greedy = [];
    $remaining = $items;
    $available = $candidates;
    while (array_filter($remaining, static fn (int $quantity): bool => $quantity > 0) !== []) {
        $bestIndex = null;
        $bestCoverage = 0;
        foreach ($available as $index => $candidate) {
            $coverage = 0;
            foreach ($remaining as $medicineId => $quantity) {
                $coverage += min($quantity, $candidate['stock'][$medicineId] ?? 0);
            }
            if ($coverage > $bestCoverage) {
                $bestCoverage = $coverage;
                $bestIndex = $index;
            }
        }
        if ($bestIndex === null) {
            return null;
        }
        $selected = $available[$bestIndex];
        $greedy[] = $selected;
        foreach ($remaining as $medicineId => $quantity) {
            $remaining[$medicineId] = max(0, $quantity - ($selected['stock'][$medicineId] ?? 0));
        }
        array_splice($available, $bestIndex, 1);
    }

    $searchForLimit = static function (int $limit) use ($items, $candidates): ?array {
        $visited = [];
        $search = null;
        $search = static function (array $selected, array $covered) use (
            &$search,
            &$visited,
            $items,
            $candidates,
            $limit
        ): ?array {
            $deficits = [];
            foreach ($items as $medicineId => $requested) {
                if (($covered[$medicineId] ?? 0) < $requested) {
                    $deficits[$medicineId] = $requested - ($covered[$medicineId] ?? 0);
                }
            }
            if ($deficits === []) {
                return array_values($selected);
            }
            if (count($selected) >= $limit) {
                return null;
            }

            $selectedIds = array_keys($selected);
            sort($selectedIds);
            $stateKey = implode(',', $selectedIds);
            if (isset($visited[$stateKey])) {
                return null;
            }
            $visited[$stateKey] = true;

            $chosenMedicine = null;
            $chosenOptions = null;
            $minimumAdditional = 0;
            $slots = $limit - count($selected);
            foreach ($deficits as $medicineId => $deficit) {
                $options = [];
                $availableQuantities = [];
                foreach ($candidates as $index => $candidate) {
                    if (isset($selected[$index])) {
                        continue;
                    }
                    $quantity = $candidate['stock'][$medicineId] ?? 0;
                    if ($quantity > 0) {
                        $options[] = $index;
                        $availableQuantities[] = $quantity;
                    }
                }
                rsort($availableQuantities);
                $possibleQuantity = $covered[$medicineId] ?? 0;
                $providersNeeded = 0;
                foreach ($availableQuantities as $quantity) {
                    if ($providersNeeded >= $slots) {
                        break;
                    }
                    $possibleQuantity += $quantity;
                    $providersNeeded++;
                    if ($possibleQuantity >= $items[$medicineId]) {
                        break;
                    }
                }
                if ($possibleQuantity < $items[$medicineId]) {
                    return null;
                }
                $minimumAdditional = max($minimumAdditional, $providersNeeded);
                if ($chosenOptions === null || count($options) < count($chosenOptions)) {
                    $chosenMedicine = $medicineId;
                    $chosenOptions = $options;
                }
            }
            $maximumMedicineCoverage = 0;
            foreach ($candidates as $index => $candidate) {
                if (isset($selected[$index])) {
                    continue;
                }
                $coverage = 0;
                foreach ($deficits as $medicineId => $_) {
                    if (($candidate['stock'][$medicineId] ?? 0) > 0) {
                        $coverage++;
                    }
                }
                $maximumMedicineCoverage = max($maximumMedicineCoverage, $coverage);
            }
            if ($maximumMedicineCoverage === 0) {
                return null;
            }
            $minimumAdditional = max(
                $minimumAdditional,
                (int) ceil(count($deficits) / $maximumMedicineCoverage)
            );
            if ($minimumAdditional > $slots) {
                return null;
            }
            if ($chosenMedicine === null || $chosenOptions === []) {
                return null;
            }

            foreach ($chosenOptions as $index) {
                $nextSelected = $selected;
                $nextSelected[$index] = $candidates[$index];
                $nextCovered = $covered;
                foreach ($items as $medicineId => $quantity) {
                    $nextCovered[$medicineId] = ($nextCovered[$medicineId] ?? 0)
                        + ($candidates[$index]['stock'][$medicineId] ?? 0);
                }
                $result = $search($nextSelected, $nextCovered);
                if ($result !== null) {
                    return $result;
                }
            }
            return null;
        };

        return $search([], []);
    };

    $selected = null;
    for ($limit = 1; $limit <= count($greedy); $limit++) {
        $selected = $searchForLimit($limit);
        if ($selected !== null) {
            break;
        }
    }
    if ($selected === null) {
        return null;
    }

    usort($selected, static function (array $left, array $right): int {
        return ($left['distance'] <=> $right['distance'])
            ?: strcasecmp($left['nom'], $right['nom']);
    });

    $allocations = [];
    foreach ($items as $medicineId => $requested) {
        $remainingQuantity = $requested;
        foreach ($selected as $candidate) {
            $quantity = min($remainingQuantity, $candidate['stock'][$medicineId] ?? 0);
            if ($quantity > 0) {
                $allocations[$candidate['id_pharmacie']][$medicineId] = $quantity;
                $remainingQuantity -= $quantity;
            }
        }
        if ($remainingQuantity > 0) {
            return null;
        }
    }

    $pharmacies = [];
    foreach ($selected as $candidate) {
        if (isset($allocations[$candidate['id_pharmacie']])) {
            $candidate['medicaments'] = $allocations[$candidate['id_pharmacie']];
            unset($candidate['stock'], $candidate['distance']);
            $pharmacies[] = $candidate;
        }
    }
    return ['pharmacies' => $pharmacies, 'allocations' => $allocations];
}

function pharmacyOrderRoute(array $pharmacies, ?array $origin): array
{
    $remaining = $pharmacies;
    $ordered = [];
    $current = $origin;
    while ($remaining !== []) {
        $bestIndex = 0;
        $bestDistance = PHP_FLOAT_MAX;
        foreach ($remaining as $index => $pharmacy) {
            $distance = pharmacyDistance($current, $pharmacy);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $bestIndex = $index;
            }
        }
        $next = $remaining[$bestIndex];
        $ordered[] = $next;
        if ($next['latitude'] !== null && $next['longitude'] !== null) {
            $current = [(float) $next['latitude'], (float) $next['longitude']];
        }
        array_splice($remaining, $bestIndex, 1);
    }

    return $ordered;
}

function pharmacyMapsUrl(array $pharmacies, ?array $origin): string
{
    $ordered = pharmacyOrderRoute($pharmacies, $origin);
    $addresses = array_map(static fn (array $pharmacy): string => $pharmacy['adresse'], $ordered);
    $destination = array_pop($addresses);
    $query = [
        'api' => '1',
        'destination' => $destination,
        'travelmode' => 'driving',
    ];
    if ($origin !== null) {
        $query['origin'] = $origin[0] . ',' . $origin[1];
    }
    if ($addresses !== []) {
        $query['waypoints'] = implode('|', $addresses);
    }
    return 'https://www.google.com/maps/dir/?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function pharmacyStockResponse(PDO $pdo, int $pharmacyId): array
{
    $statement = $pdo->prepare(
        'SELECT m.id_medicament, m.nom, m.dosage, m.forme, s.quantite, s.derniere_maj
         FROM stock s
         JOIN medicament m ON m.id_medicament = s.id_medicament
         WHERE s.id_pharmacie = :pharmacy
         ORDER BY m.nom, m.dosage, m.forme'
    );
    $statement->execute([':pharmacy' => $pharmacyId]);
    return $statement->fetchAll();
}

function pharmacyDispatch(): never
{
    $action = $_GET['action'] ?? '';
    if (!is_string($action)) {
        pharmacyJsonResponse(400, ['success' => false, 'message' => 'Action invalide.']);
    }
    $pdo = getPDO();

    try {
        if ($action === 'catalog' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $pdo->beginTransaction();
            pharmacyExpireReservations($pdo);
            $pdo->commit();
            $medicines = $pdo->query(
                "SELECT m.id_medicament, m.nom, m.dosage, m.forme,
                        SUM(s.quantite) AS quantite_totale
                 FROM medicament m
                 JOIN stock s ON s.id_medicament = m.id_medicament
                 JOIN pharmacie p ON p.id_pharmacie = s.id_pharmacie
                 WHERE p.statut = 'approved' AND s.quantite > 0
                 GROUP BY m.id_medicament, m.nom, m.dosage, m.forme
                 ORDER BY m.nom, m.dosage, m.forme"
            )->fetchAll();
            pharmacyJsonResponse(200, ['success' => true, 'medicaments' => $medicines]);
        }

        if ($action === 'pharmacy' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $user = pharmacyRequireRole(['pharmacien']);
            pharmacyJsonResponse(200, ['success' => true, 'pharmacie' => pharmacyProfile($pdo, $user['id'])]);
        }

        if ($action === 'stock' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $user = pharmacyRequireRole(['pharmacien']);
            $pdo->beginTransaction();
            pharmacyExpireReservations($pdo);
            $pharmacy = pharmacyRequireApproved($pdo, $user['id']);
            $stock = pharmacyStockResponse($pdo, (int) $pharmacy['id_pharmacie']);
            $pdo->commit();
            pharmacyJsonResponse(200, ['success' => true, 'stock' => $stock]);
        }

        if (in_array($action, ['stock-add', 'stock-update'], true) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $user = pharmacyRequireRole(['pharmacien']);
            pharmacyRequireCsrf();
            $pharmacy = pharmacyRequireApproved($pdo, $user['id']);
            $quantity = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 0 || $quantity > 1000000) {
                pharmacyJsonResponse(422, ['success' => false, 'message' => 'La quantité doit être comprise entre 0 et 1 000 000.']);
            }

            if ($action === 'stock-add') {
                $name = pharmacyPostString('nom');
                $dosage = pharmacyPostString('dosage');
                $form = pharmacyPostString('forme');
                if ($name === '' || strlen($name) > 120 || strlen($dosage) > 60 || strlen($form) > 60) {
                    pharmacyJsonResponse(422, ['success' => false, 'message' => 'Nom, dosage ou forme du médicament invalide.']);
                }
                $pdo->beginTransaction();
                $medicineStatement = $pdo->prepare(
                    'INSERT INTO medicament (nom, dosage, forme)
                     VALUES (:nom, :dosage, :forme)
                     ON DUPLICATE KEY UPDATE id_medicament = LAST_INSERT_ID(id_medicament)'
                );
                $medicineStatement->execute([':nom' => $name, ':dosage' => $dosage, ':forme' => $form]);
                $medicineId = (int) $pdo->lastInsertId();
                $stockStatement = $pdo->prepare(
                    'INSERT INTO stock (id_pharmacie, id_medicament, quantite)
                     VALUES (:pharmacy, :medicine, :quantity)
                     ON DUPLICATE KEY UPDATE quantite = quantite + VALUES(quantite)'
                );
                $stockStatement->execute([
                    ':pharmacy' => $pharmacy['id_pharmacie'],
                    ':medicine' => $medicineId,
                    ':quantity' => $quantity,
                ]);
                $pdo->commit();
            } else {
                $medicineId = filter_var($_POST['id_medicament'] ?? null, FILTER_VALIDATE_INT);
                if ($medicineId === false || $medicineId < 1) {
                    pharmacyJsonResponse(422, ['success' => false, 'message' => 'Médicament invalide.']);
                }
                $statement = $pdo->prepare(
                    'UPDATE stock SET quantite = :quantity
                     WHERE id_pharmacie = :pharmacy AND id_medicament = :medicine'
                );
                $statement->execute([
                    ':quantity' => $quantity,
                    ':pharmacy' => $pharmacy['id_pharmacie'],
                    ':medicine' => $medicineId,
                ]);
                if ($statement->rowCount() === 0) {
                    $check = $pdo->prepare(
                        'SELECT 1 FROM stock WHERE id_pharmacie = :pharmacy AND id_medicament = :medicine'
                    );
                    $check->execute([
                        ':pharmacy' => $pharmacy['id_pharmacie'],
                        ':medicine' => $medicineId,
                    ]);
                    if ($check->fetchColumn() === false) {
                        pharmacyJsonResponse(404, ['success' => false, 'message' => 'Ce médicament n’est pas dans votre stock.']);
                    }
                }
            }
            pharmacyJsonResponse(200, ['success' => true, 'message' => 'Stock mis à jour.']);
        }

        if ($action === 'search' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            pharmacyRequireRole(['patient', 'pro']);
            pharmacyRequireCsrf();
            $items = pharmacyParseItems();
            $origin = pharmacyOrigin();
            $pdo->beginTransaction();
            pharmacyExpireReservations($pdo);
            $pdo->commit();
            $plan = pharmacyFindPlan($pdo, $items, $origin);
            pharmacyJsonResponse(200, [
                'success' => true,
                'plan' => $plan,
                'message' => $plan === null
                    ? 'Aucune combinaison de pharmacies ne dispose des quantités demandées.'
                    : 'Disponibilités trouvées. Confirmez la réservation pour bloquer le stock.',
            ]);
        }

        if ($action === 'reserve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $user = pharmacyRequireRole(['patient', 'pro']);
            pharmacyRequireCsrf();
            $items = pharmacyParseItems();
            $origin = pharmacyOrigin();
            $pdo->beginTransaction();
            pharmacyExpireReservations($pdo);
            $plan = pharmacyFindPlan($pdo, $items, $origin, true);
            if ($plan === null) {
                $pdo->rollBack();
                pharmacyJsonResponse(409, ['success' => false, 'message' => 'Le stock vient de changer. Aucune pharmacie ne peut honorer cette demande.']);
            }

            $reservationStatement = $pdo->prepare(
                "INSERT INTO reservation (id_user, statut, expire_le)
                 VALUES (:user, 'reserved', DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
            );
            $reservationStatement->execute([':user' => $user['id']]);
            $reservationId = (int) $pdo->lastInsertId();
            $lineStatement = $pdo->prepare(
                'INSERT INTO reservation_ligne
                    (id_reservation, id_pharmacie, id_medicament, quantite)
                 VALUES (:reservation, :pharmacy, :medicine, :quantity)'
            );
            $stockStatement = $pdo->prepare(
                'UPDATE stock SET quantite = quantite - :quantity
                 WHERE id_pharmacie = :pharmacy AND id_medicament = :medicine
                   AND quantite >= :quantity'
            );
            foreach ($plan['allocations'] as $pharmacyId => $medicines) {
                foreach ($medicines as $medicineId => $quantity) {
                    $stockStatement->execute([
                        ':quantity' => $quantity,
                        ':pharmacy' => $pharmacyId,
                        ':medicine' => $medicineId,
                    ]);
                    if ($stockStatement->rowCount() !== 1) {
                        throw new RuntimeException('Le stock a changé pendant la réservation.');
                    }
                    $lineStatement->execute([
                        ':reservation' => $reservationId,
                        ':pharmacy' => $pharmacyId,
                        ':medicine' => $medicineId,
                        ':quantity' => $quantity,
                    ]);
                }
            }
            $pdo->commit();
            $orderedPharmacies = pharmacyOrderRoute($plan['pharmacies'], $origin);
            pharmacyJsonResponse(201, [
                'success' => true,
                'message' => 'Réservation confirmée pour 30 minutes.',
                'reservation' => $reservationId,
                'pharmacies' => $orderedPharmacies,
                'maps_url' => pharmacyMapsUrl($orderedPharmacies, $origin),
            ]);
        }

        if ($action === 'pending-pharmacies' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            requireAdmin();
            $pharmacies = $pdo->query(
                "SELECT p.id_pharmacie, p.nom, p.adresse, p.telephone, p.date_creation,
                        u.id_user, u.nom AS pharmacien_nom, u.prenom AS pharmacien_prenom, u.email
                 FROM pharmacie p
                 JOIN user u ON u.id_user = p.proprietaire_id
                 WHERE p.statut = 'pending'
                 ORDER BY p.date_creation, p.id_pharmacie"
            )->fetchAll();
            pharmacyJsonResponse(200, ['success' => true, 'pharmacies' => $pharmacies]);
        }

        if (in_array($action, ['approve-pharmacy', 'reject-pharmacy'], true)
            && $_SERVER['REQUEST_METHOD'] === 'POST') {
            requireAdmin();
            pharmacyRequireCsrf();
            $pharmacyId = filter_var($_POST['id_pharmacie'] ?? null, FILTER_VALIDATE_INT);
            if ($pharmacyId === false || $pharmacyId < 1) {
                pharmacyJsonResponse(422, ['success' => false, 'message' => 'Pharmacie invalide.']);
            }
            $status = $action === 'approve-pharmacy' ? 'approved' : 'rejected';
            $statement = $pdo->prepare(
                "UPDATE pharmacie SET statut = :status
                 WHERE id_pharmacie = :id AND statut = 'pending'"
            );
            $statement->execute([':status' => $status, ':id' => $pharmacyId]);
            if ($statement->rowCount() === 0) {
                pharmacyJsonResponse(404, ['success' => false, 'message' => 'Demande introuvable ou déjà traitée.']);
            }
            pharmacyJsonResponse(200, [
                'success' => true,
                'message' => $status === 'approved' ? 'Pharmacie approuvée.' : 'Demande refusée.',
            ]);
        }

        pharmacyJsonResponse(404, ['success' => false, 'message' => 'Action introuvable.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        serverError($e, 'Erreur serveur lors du traitement de la demande.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        pharmacyJsonResponse(500, ['success' => false, 'message' => 'La demande n’a pas pu être traitée.']);
    }
}

if (PHP_SAPI !== 'cli') {
    pharmacyDispatch();
}
