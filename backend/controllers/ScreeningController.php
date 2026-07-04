<?php
require_once __DIR__ . '/../models/Screening.php';
require_once __DIR__ . '/../models/Movie.php';
require_once __DIR__ . '/../models/Room.php';
require_once __DIR__ . '/../utils/Response.php';

class ScreeningController {
    public function index(PDO $pdo): void {
        Response::json(Screening::getAll($pdo));
    }

    public function store(PDO $pdo): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $error = $this->validate($pdo, $data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        if (!Screening::isRoomAvailable($pdo, (int) $data['room_id'], $data['start_time'], (int) $data['movie_id'])) {
            Response::error('Créneau indisponible : la salle est déjà occupée sur cette période.', 409);
        }

        $id = Screening::create($pdo, $data);
        Response::json(['success' => true, 'id' => $id], 201);
    }

    public function update(PDO $pdo, int $id): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        if (!Screening::find($pdo, $id)) {
            Response::error('Séance introuvable.', 404);
        }

        $error = $this->validate($pdo, $data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        if (!Screening::isRoomAvailable($pdo, (int) $data['room_id'], $data['start_time'], (int) $data['movie_id'], $id)) {
            Response::error('Créneau indisponible : la salle est déjà occupée sur cette période.', 409);
        }

        Screening::update($pdo, $id, $data);
        Response::json(['success' => true]);
    }

    public function destroy(PDO $pdo, int $id): void {
        if (!Screening::find($pdo, $id)) {
            Response::error('Séance introuvable.', 404);
        }

        Screening::delete($pdo, $id);
        Response::json(['success' => true]);
    }

    private function validate(PDO $pdo, array $data): ?string {
        if (empty($data['movie_id']) || !is_numeric($data['movie_id'])) {
            return 'Le film est requis.';
        }
        if (empty($data['room_id']) || !is_numeric($data['room_id'])) {
            return 'La salle est requise.';
        }
        if (empty($data['start_time']) || strtotime($data['start_time']) === false) {
            return "La date et l'heure de début sont invalides.";
        }
        if (!Movie::find($pdo, (int) $data['movie_id'])) {
            return 'Film introuvable.';
        }
        if (!Room::find($pdo, (int) $data['room_id'])) {
            return 'Salle introuvable.';
        }
        return null;
    }
}
