<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Hotel
{
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM hotels';
        if ($onlyActive) {
            $sql .= ' WHERE active = 1';
        }
        $sql .= ' ORDER BY name ASC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM hotels WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO hotels (name, stars, destination, address, phone, default_meal_plan, default_check_in, default_check_out, image_path, highlights, active)
             VALUES (:name, :stars, :destination, :address, :phone, :meal, :check_in, :check_out, :image, :highlights, :active)'
        );
        $stmt->execute([
            'name'        => $data['name'],
            'stars'       => $data['stars'] ?? 5,
            'destination' => $data['destination'] ?: null,
            'address'     => $data['address'] ?: null,
            'phone'       => $data['phone'] ?: null,
            'meal'        => $data['default_meal_plan'] ?: null,
            'check_in'    => $data['default_check_in'] ?: '15:00 hrs',
            'check_out'   => $data['default_check_out'] ?: '12:00 hrs',
            'image'       => $data['image_path'] ?: null,
            'highlights'  => $data['highlights'] ?: null,
            'active'      => $data['active'] ?? 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE hotels SET name=:name, stars=:stars, destination=:destination, address=:address, phone=:phone,
             default_meal_plan=:meal, default_check_in=:check_in, default_check_out=:check_out,
             image_path=:image, highlights=:highlights, active=:active WHERE id=:id'
        );
        $stmt->execute([
            'id'          => $id,
            'name'        => $data['name'],
            'stars'       => $data['stars'] ?? 5,
            'destination' => $data['destination'] ?: null,
            'address'     => $data['address'] ?: null,
            'phone'       => $data['phone'] ?: null,
            'meal'        => $data['default_meal_plan'] ?: null,
            'check_in'    => $data['default_check_in'] ?: '15:00 hrs',
            'check_out'   => $data['default_check_out'] ?: '12:00 hrs',
            'image'       => $data['image_path'] ?: null,
            'highlights'  => $data['highlights'] ?: null,
            'active'      => $data['active'] ?? 1,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM hotels WHERE id = ?');
        $stmt->execute([$id]);
    }
}
