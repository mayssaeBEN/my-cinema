<?php

class Room {
    public static function getAll(PDO $pdo): array {
        $stmt = $pdo->query('SELECT * FROM rooms WHERE active = 1 ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(PDO $pdo, int $id): ?array {
        $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = :id AND active = 1');
        $stmt->execute(['id' => $id]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        return $room ?: null;
    }

    public static function create(PDO $pdo, array $data): int {
        $query = 'INSERT INTO rooms (name, capacity, type, active) VALUES (:name, :capacity, :type, 1)';
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'name'     => trim($data['name']),
            'capacity' => (int) $data['capacity'],
            'type'     => $data['type'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(PDO $pdo, int $id, array $data): bool {
        $query = 'UPDATE rooms SET name = :name, capacity = :capacity, type = :type WHERE id = :id';
        $stmt = $pdo->prepare($query);
        return $stmt->execute([
            'name'     => trim($data['name']),
            'capacity' => (int) $data['capacity'],
            'type'     => $data['type'] ?? null,
            'id'       => $id,
        ]);
    }

    public static function hasScreenings(PDO $pdo, int $id): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM screenings WHERE room_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Soft delete : on désactive la salle plutôt que de la supprimer si elle a un historique de séances.
    public static function softDelete(PDO $pdo, int $id): bool {
        $stmt = $pdo->prepare('UPDATE rooms SET active = 0 WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    // Supprime la salle si elle n'a aucune séance liée, sinon la désactive (soft delete).
    public static function delete(PDO $pdo, int $id): bool {
        if (self::hasScreenings($pdo, $id)) {
            self::softDelete($pdo, $id);
            return true;
        }

        $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return false;
    }
}
