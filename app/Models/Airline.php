<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Airline
{
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM airlines';
        if ($onlyActive) {
            $sql .= ' WHERE active = 1';
        }
        $sql .= ' ORDER BY name ASC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM airlines WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO airlines (name, phone, logo_path, active) VALUES (:name, :phone, :logo, :active)'
        );
        $stmt->execute([
            'name'   => $data['name'],
            'phone'  => $data['phone'] ?: null,
            'logo'   => $data['logo_path'] ?: null,
            'active' => $data['active'] ?? 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE airlines SET name=:name, phone=:phone, logo_path=:logo, active=:active WHERE id=:id'
        );
        $stmt->execute([
            'id'     => $id,
            'name'   => $data['name'],
            'phone'  => $data['phone'] ?: null,
            'logo'   => $data['logo_path'] ?: null,
            'active' => $data['active'] ?? 1,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM airlines WHERE id = ?');
        $stmt->execute([$id]);
    }
}
