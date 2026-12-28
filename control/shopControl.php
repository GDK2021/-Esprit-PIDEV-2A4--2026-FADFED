<?php
declare(strict_types=1);
/** Actions: shop_state, shop_buy (POST), map_select (POST). */
require_once __DIR__ . '/gardenControl.php';

class ShopController extends GardenController
{
    private function payload(int $user, string $message = ''): array
    {
        $wallet = new wallet($this->db);
        $map = $this->findUserMap($user);
        return ['success' => true, 'message' => $message, 'balance' => $wallet->balance($user),
            'items' => $wallet->items($user), 'current_map' => $map?->getIdMap(),
            'default_map' => $this->findActiveMap()?->getIdMap()];
    }

    private function buy(int $user): never
    {
        $this->requirePost();
        $idItem = $this->postId('id_item');
        $request = $this->post('request_id'); // one per click: a resent request is not charged twice
        if (!preg_match('/^[a-f0-9]{32}$/', $request)) {
            self::fail(422, 'Requête invalide.');
        }
        $wallet = new wallet($this->db);
        $this->db->beginTransaction();
        $this->db->prepare('SELECT id_user FROM user WHERE id_user = ? FOR UPDATE')->execute([$user]);
        $item = null;
        foreach ($wallet->items($user) as $row) {
            if ((int) $row['id_item'] === $idItem && (int) $row['actif'] === 1) {
                $item = $row;
            }
        }
        if ($item === null) {
            $this->abort(404, 'Article indisponible.');
        }
        if ($item['kind'] === 'map' && ((int) $item['quantite'] > 0
                || (int) $item['id_map'] === $this->findActiveMap()?->getIdMap())) {
            $this->abort(409, 'Vous avez déjà accès à ce terrain.');
        }
        if ($this->post('prix') !== (string) $item['prix']) {
            $this->abort(409, 'Le prix a changé. Rechargez la page.');
        }
        $missing = (int) $item['prix'] - $wallet->balance($user);
        if ($missing > 0) {
            $this->abort(409, "Il vous manque {$missing} pièces.");
        }
        $wallet->move($user, -(int) $item['prix'], 'achat', 'achat:' . $request, self::today(), $idItem);
        $this->db->prepare('INSERT INTO user_inventory (id_user, id_item, quantite) VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE quantite = quantite + 1')->execute([$user, $idItem]);
        $this->db->commit();
        self::json(201, $this->payload($user, $item['nom'] . ' ajouté à votre collection.'));
    }

    private function selectMap(int $user): never
    {
        $this->requirePost();
        $idMap = $this->postId('id_map');
        $owned = $this->db->prepare('SELECT 1 FROM garden_map g
            LEFT JOIN shop_item i ON i.id_map = g.id_map
            LEFT JOIN user_inventory v ON v.id_item = i.id_item AND v.id_user = ?
            WHERE g.id_map = ? AND (g.is_active = 1 OR v.quantite > 0)');
        $owned->execute([$user, $idMap]);
        if ($owned->fetchColumn() === false) {
            self::fail(403, 'Ce terrain n’est pas débloqué.');
        }
        $this->db->prepare('INSERT INTO wallet (id_user, id_map_choisie) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE id_map_choisie = VALUES(id_map_choisie)')->execute([$user,
            $idMap === $this->findActiveMap()?->getIdMap() ? null : $idMap]); // null = follow the default map
        self::json(200, $this->payload($user, 'Terrain sélectionné.'));
    }

    public function handle(string $action): never
    {
        $user = $this->userId();
        try {
            match ($action) {
                'shop_state' => self::json(200, $this->payload($user)),
                'shop_buy' => $this->buy($user),
                'map_select' => $this->selectMap($user),
                default => self::fail(404, 'Action introuvable.'),
            };
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23000') {
                self::fail(409, 'Cet achat a déjà été enregistré.');
            }
            $this->serverError($e, 'Erreur de la boutique.');
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $action = $_GET['action'] ?? '';
    (new ShopController())->handle(is_string($action) ? $action : '');
}
