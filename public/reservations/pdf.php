<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Reservation;
use App\Services\PdfGenerator;

Auth::require();

$id = (int) ($_GET['id'] ?? 0);
$reservation = $id ? Reservation::find($id) : null;

if (!$reservation) {
    http_response_code(404);
    echo 'Reserva no encontrada.';
    exit;
}

if (!Auth::isAdmin() && (int) $reservation['created_by'] !== Auth::id()) {
    http_response_code(403);
    echo 'No tienes permiso para descargar esta reserva.';
    exit;
}

PdfGenerator::stream($reservation, true);
