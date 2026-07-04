<?php

class Screening {
    public static function getAll(PDO $pdo): array {
        $query = 'SELECT s.*, m.title AS movie_title, m.duration AS movie_duration, r.name AS room_name
                   FROM screenings s
                   JOIN movies m ON s.movie_id = m.id
                   JOIN rooms r ON s.room_id = r.id
                   ORDER BY s.start_time ASC';
        return $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare('SELECT * FROM screenings WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $screening = $stmt->fetch(PDO::FETCH_ASSOC);
        return $screening ?: null;
    }

    // Vérifie qu'aucune séance existante dans la même salle ne chevauche le créneau [start_time, start_time + durée du film].
    public static function isRoomAvailable(PDO $pdo, int $room_id, string $start_time, int $movie_id, ?int $excludeId = null): bool {
        $durationStmt = $pdo->prepare('SELECT duration FROM movies WHERE id = :id');
        $durationStmt->execute(['id' => $movie_id]);
        $duration = (int) $durationStmt->fetchColumn();

        $end_time = date('Y-m-d H:i:s', strtotime($start_time) + $duration * 60);

        $query = 'SELECT COUNT(*) FROM screenings s
                   JOIN movies m ON s.movie_id = m.id
                   WHERE s.room_id = :room_id
                   AND :new_start < DATE_ADD(s.start_time, INTERVAL m.duration MINUTE)
                   AND :new_end > s.start_time';
        $params = [
            'room_id'   => $room_id,
            'new_start' => $start_time,
            'new_end'   => $end_time,
        ];

        if ($excludeId !== null) {
            $query .= ' AND s.id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() === 0;
    }

    public static function create(PDO $pdo, array $data): int {
        $query = 'INSERT INTO screenings (movie_id, room_id, start_time) VALUES (:movie_id, :room_id, :start_time)';
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'movie_id'   => (int) $data['movie_id'],
            'room_id'    => (int) $data['room_id'],
            'start_time' => date('Y-m-d H:i:s', strtotime($data['start_time'])),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(PDO $pdo, int $id, array $data): bool {
        $query = 'UPDATE screenings SET movie_id = :movie_id, room_id = :room_id, start_time = :start_time WHERE id = :id';
        $stmt = $pdo->prepare($query);
        return $stmt->execute([
            'movie_id'   => (int) $data['movie_id'],
            'room_id'    => (int) $data['room_id'],
            'start_time' => date('Y-m-d H:i:s', strtotime($data['start_time'])),
            'id'         => $id,
        ]);
    }

    public static function delete(PDO $pdo, int $id): bool {
        $stmt = $pdo->prepare('DELETE FROM screenings WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
