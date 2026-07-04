<?php
require_once __DIR__ . '/../models/Movie.php';
require_once __DIR__ . '/../utils/Response.php';

class MovieController {
    public function index(PDO $pdo): void {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $limit  = max(1, min(100, (int) ($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        Response::json([
            'data'  => Movie::getAll($pdo, $limit, $offset),
            'page'  => $page,
            'limit' => $limit,
            'total' => Movie::count($pdo),
        ]);
    }

    public function store(PDO $pdo): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $error = $this->validate($data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        $id = Movie::create($pdo, $data);
        Response::json(['success' => true, 'id' => $id], 201);
    }

    public function update(PDO $pdo, int $id): void {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        if (!Movie::find($pdo, $id)) {
            Response::error('Film introuvable.', 404);
        }

        $error = $this->validate($data);
        if ($error !== null) {
            Response::error($error, 422);
        }

        Movie::update($pdo, $id, $data);
        Response::json(['success' => true]);
    }

    public function destroy(PDO $pdo, int $id): void {
        if (!Movie::find($pdo, $id)) {
            Response::error('Film introuvable.', 404);
        }

        if (!Movie::delete($pdo, $id)) {
            Response::error('Impossible de supprimer ce film : des séances y sont encore associées.', 409);
        }

        Response::json(['success' => true]);
    }

    private function validate(array $data): ?string {
        if (trim((string) ($data['title'] ?? '')) === '') {
            return 'Le titre est requis.';
        }
        if (!isset($data['duration']) || !is_numeric($data['duration']) || (int) $data['duration'] <= 0) {
            return 'La durée doit être un entier positif (en minutes).';
        }
        if (!isset($data['release_year']) || !is_numeric($data['release_year'])
            || (int) $data['release_year'] < 1888 || (int) $data['release_year'] > (int) date('Y') + 1) {
            return "L'année de sortie est invalide.";
        }
        return null;
    }
}
