<?php
require_once __DIR__ . '/../models/Room.php';
require_once __DIR__ . '/../utils/Response.php';

class RoomController {
    public function index(PDO $pdo): void {
        Response::json(Room::getAll($pdo));
    }

    public function store(PDO $pdo): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $error = $this->validate($data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        $id = Room::create($pdo, $data);
        Response::json(['success' => true, 'id' => $id], 201);
    }

    public function update(PDO $pdo, int $id): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        if (!Room::find($pdo, $id)) {
            Response::error('Salle introuvable.', 404);
        }

        $error = $this->validate($data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        Room::update($pdo, $id, $data);
        Response::json(['success' => true]);
    }

    public function destroy(PDO $pdo, int $id): void {
        if (!Room::find($pdo, $id)) {
            Response::error('Salle introuvable.', 404);
        }

        $softDeleted = Room::delete($pdo, $id);
        Response::json([
            'success'     => true,
            'softDeleted' => $softDeleted,
            'message'     => $softDeleted
                ? 'Des séances sont associées à cette salle : elle a été désactivée (soft delete).'
                : 'La salle a été supprimée définitivement.',
        ]);
    }

    private function validate(array $data): ?string {
        if (trim((string) ($data['name'] ?? '')) === '') {
            return 'Le nom de la salle est requis.';
        }
        if (!isset($data['capacity']) || !is_numeric($data['capacity']) || (int) $data['capacity'] <= 0) {
            return 'La capacité doit être un entier positif.';
        }
        return null;
    }
}
