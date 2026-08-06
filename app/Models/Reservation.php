<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Reservation
{
    /** Campos editables desde el formulario (whitelist para inserts/updates). */
    private const FIELDS = [
        'client_name', 'client_email', 'client_phone', 'passengers_count', 'destination',
        'start_date', 'end_date', 'status',
        'airline_id', 'airline_name', 'booking_reference',
        'flight_out_number', 'flight_out_route', 'flight_out_date', 'flight_out_departure', 'flight_out_arrival',
        'flight_ret_number', 'flight_ret_route', 'flight_ret_date', 'flight_ret_departure', 'flight_ret_arrival',
        'baggage_info',
        'hotel_id', 'hotel_name_override', 'hotel_stars_override', 'room_type',
        'check_in_date', 'check_in_time', 'check_out_date', 'check_out_time', 'meal_plan', 'hotel_highlights',
        'transfer_in_origin', 'transfer_in_destination', 'transfer_in_date', 'transfer_in_time', 'transfer_in_operator', 'transfer_in_contact',
        'transfer_out_origin', 'transfer_out_destination', 'transfer_out_date', 'transfer_out_time', 'transfer_out_operator', 'transfer_out_contact',
        'svc_flight', 'svc_hotel', 'svc_transfers', 'svc_activities', 'svc_insurance', 'svc_travel_partner',
        'insurance_provider', 'insurance_phone', 'insurance_policy',
        'important_notes', 'internal_notes',
        'total_amount', 'currency', 'payment_status',
    ];

    public static function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(client_name LIKE :search OR folio LIKE :search OR destination LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['created_by'])) {
            $where[] = 'created_by = :created_by';
            $params['created_by'] = $filters['created_by'];
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $pdo = Database::connection();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM reservations {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT r.*, u.name AS agent_name
                FROM reservations r
                LEFT JOIN users u ON u.id = r.created_by
                {$whereSql}
                ORDER BY r.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(":{$k}", $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => $totalPages,
        ];
    }

    public static function stats(?int $createdBy = null): array
    {
        $pdo = Database::connection();
        $where = $createdBy ? 'WHERE created_by = ' . (int) $createdBy : '';
        $row = $pdo->query("SELECT
                COUNT(*) AS total,
                SUM(status = 'confirmada') AS confirmadas,
                SUM(status = 'borrador') AS borradores,
                SUM(status = 'cancelada') AS canceladas,
                SUM(CASE WHEN status = 'confirmada' THEN total_amount ELSE 0 END) AS monto_confirmado
            FROM reservations {$where}")->fetch();

        return $row ?: ['total' => 0, 'confirmadas' => 0, 'borradores' => 0, 'canceladas' => 0, 'monto_confirmado' => 0];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT r.*, u.name AS agent_name, u.email AS agent_email, u.phone AS agent_phone
             FROM reservations r
             LEFT JOIN users u ON u.id = r.created_by
             WHERE r.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['activities'] = self::activities($id);
        return $row;
    }

    public static function activities(int $reservationId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM reservation_activities WHERE reservation_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$reservationId]);
        return $stmt->fetchAll();
    }

    private static function filterFields(array $data): array
    {
        $clean = [];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $clean[$field] = $data[$field] === '' ? null : $data[$field];
            }
        }
        return $clean;
    }

    public static function create(array $data, int $createdBy): int
    {
        $pdo = Database::connection();
        $folio = generate_folio($pdo);
        $clean = self::filterFields($data);
        $clean['folio'] = $folio;
        $clean['created_by'] = $createdBy;

        $columns = array_keys($clean);
        $placeholders = array_map(fn ($c) => ':' . $c, $columns);

        $sql = 'INSERT INTO reservations (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($clean);
        $id = (int) $pdo->lastInsertId();

        self::syncActivities($id, $data['activities'] ?? []);

        return $id;
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::connection();
        $clean = self::filterFields($data);

        $sets = array_map(fn ($c) => "{$c} = :{$c}", array_keys($clean));
        $clean['id'] = $id;

        $sql = 'UPDATE reservations SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($clean);

        self::syncActivities($id, $data['activities'] ?? []);
    }

    private static function syncActivities(int $reservationId, array $activities): void
    {
        $pdo = Database::connection();
        $del = $pdo->prepare('DELETE FROM reservation_activities WHERE reservation_id = ?');
        $del->execute([$reservationId]);

        $stmt = $pdo->prepare(
            'INSERT INTO reservation_activities (reservation_id, name, activity_date, activity_time, notes, sort_order)
             VALUES (:res, :name, :date, :time, :notes, :sort)'
        );

        $order = 0;
        foreach ($activities as $activity) {
            $name = trim((string) ($activity['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $stmt->execute([
                'res'   => $reservationId,
                'name'  => $name,
                'date'  => $activity['date'] ?: null,
                'time'  => $activity['time'] ?: null,
                'notes' => $activity['notes'] ?: null,
                'sort'  => $order++,
            ]);
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        $stmt = Database::connection()->prepare('UPDATE reservations SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM reservations WHERE id = ?');
        $stmt->execute([$id]);
    }
}
