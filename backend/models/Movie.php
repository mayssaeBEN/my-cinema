<?php

class Movie {
    public static function getAll(PDO $pdo, int $limit = 10, int $offset = 0): array {
        $stmt = $pdo->prepare('SELECT * FROM movies ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function count(PDO $pdo): int {
        return (int) $pdo->query('SELECT COUNT(*) FROM movies')->fetchColumn();
    }

    public static function find(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $movie = $stmt->fetch(PDO::FETCH_ASSOC);
        return $movie ?: null;
    }

    public static function create(PDO $pdo, array $data): int {
        $query = 'INSERT INTO movies (title, description, duration, release_year, genre, director)
                   VALUES (:title, :description, :duration, :release_year, :genre, :director)';
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'title'        => trim($data['title']),
            'description'  => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'duration'     => (int) $data['duration'],
            'release_year' => (int) $data['release_year'],
            'genre'        => $data['genre'] ?? null,
            'director'     => $data['director'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(PDO $pdo, int $id, array $data): bool {
        $query = 'UPDATE movies SET
                    title = :title,
                    description = :description,
                    duration = :duration,
                    release_year = :release_year,
                    genre = :genre,
                    director = :director
                  WHERE id = :id';
        $stmt = $pdo->prepare($query);
        return $stmt->execute([
            'title'        => trim($data['title']),
            'description'  => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'duration'     => (int) $data['duration'],
            'release_year' => (int) $data['release_year'],
            'genre'        => $data['genre'] ?? null,
            'director'     => $data['director'] ?? null,
            'id'           => $id,
        ]);
    }

    // Suppression interdite si des séances sont encore rattachées au film.
    public static function delete(PDO $pdo, int $id): bool {
        $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM screenings WHERE movie_id = :id');
        $checkStmt->execute(['id' => $id]);
        if ($checkStmt->fetchColumn() > 0) {
            return false;
        }

        $stmt = $pdo->prepare('DELETE FROM movies WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
