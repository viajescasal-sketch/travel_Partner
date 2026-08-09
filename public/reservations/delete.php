<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Reservation;

Auth::require();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('reservations/list.php');
}

Auth::verifyCsrf();

$id = (int) ($_POST['id'] ?? 0);
$reservation = $id ? Reservation::find($id) : null;

if (!$reservation) {
    flash_set('error', 'La reserva no existe.');
    redirect('reservations/list.php');
}

if (!Auth::isAdmin() && (int) $reservation['created_by'] !== Auth::id()) {
    http_response_code(403);
    echo 'No tienes permiso para eliminar esta reserva.';
    exit;
}

Reservation::delete($id);
flash_set('success', 'Reserva eliminada.');
redirect('reservations/list.php');
