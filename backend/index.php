<?php
// Point d'entrée unique de l'API My Cinema

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/Response.php';
require_once __DIR__ . '/models/Movie.php';
require_once __DIR__ . '/models/Room.php';
require_once __DIR__ . '/models/Screening.php';
require_once __DIR__ . '/controllers/MovieController.php';
require_once __DIR__ . '/controllers/RoomController.php';
require_once __DIR__ . '/controllers/ScreeningController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$database = new Database();
$pdo = $database->getConnection();

if (!$pdo) {
    Response::error('Erreur de connexion à la base de données.', 500);
}

// Récupération de l'URI et de la méthode HTTP
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/backend/index.php', '', $uri);
$uri = rtrim($uri, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int) $_GET['id'] : null;

try {
    switch (true) {
        // --- Films ---
        case $uri === '/api/movies' && $method === 'GET':
            (new MovieController())->index($pdo);
            break;
        case $uri === '/api/movies' && $method === 'POST':
            (new MovieController())->store($pdo);
            break;
        case $uri === '/api/movies' && $method === 'PUT' && $id !== null:
            (new MovieController())->update($pdo, $id);
            break;
        case $uri === '/api/movies' && $method === 'DELETE' && $id !== null:
            (new MovieController())->destroy($pdo, $id);
            break;

        // --- Salles ---
        case $uri === '/api/rooms' && $method === 'GET':
            (new RoomController())->index($pdo);
            break;
        case $uri === '/api/rooms' && $method === 'POST':
            (new RoomController())->store($pdo);
            break;
        case $uri === '/api/rooms' && $method === 'PUT' && $id !== null:
            (new RoomController())->update($pdo, $id);
            break;
        case $uri === '/api/rooms' && $method === 'DELETE' && $id !== null:
            (new RoomController())->destroy($pdo, $id);
            break;

        // --- Séances ---
        case $uri === '/api/screenings' && $method === 'GET':
            (new ScreeningController())->index($pdo);
            break;
        case $uri === '/api/screenings' && $method === 'POST':
            (new ScreeningController())->store($pdo);
            break;
        case $uri === '/api/screenings' && $method === 'PUT' && $id !== null:
            (new ScreeningController())->update($pdo, $id);
            break;
        case $uri === '/api/screenings' && $method === 'DELETE' && $id !== null:
            (new ScreeningController())->destroy($pdo, $id);
            break;

        default:
            Response::error('Route non trouvée : ' . $uri, 404);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    Response::error('Erreur interne du serveur.', 500);
}
