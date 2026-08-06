<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Reservation;

Auth::require();

$id = (int) ($_GET['id'] ?? 0);
$reservation = $id ? Reservation::find($id) : null;

if (!$reservation) {
    flash_set('error', 'La reserva solicitada no existe.');
    redirect('reservations/list.php');
}

if (!Auth::isAdmin() && (int) $reservation['created_by'] !== Auth::id()) {
    http_response_code(403);
    echo 'No tienes permiso para ver esta reserva.';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    Auth::verifyCsrf();
    Reservation::updateStatus($id, (string) $_POST['status']);
    flash_set('success', 'Estado actualizado.');
    redirect('reservations/view.php?id=' . $id);
}

$pageTitle = 'Reserva ' . $reservation['folio'];
$pageSubtitle = e($reservation['client_name']) . ' · ' . e($reservation['destination']);
$activeNav = 'reservations';
$topbarActions = '
    <a href="' . url('reservations/pdf.php?id=' . $id) . '" class="btn btn-accent" target="_blank">📄 Descargar PDF</a>
    <a href="' . url('reservations/word.php?id=' . $id) . '" class="btn btn-outline">📝 Descargar Word</a>
    <a href="' . url('reservations/form.php?id=' . $id) . '" class="btn btn-outline">✏️ Editar</a>
';
require __DIR__ . '/../../app/Views/header.php';
?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Resumen</h2>
            <span class="badge badge-<?= e($reservation['status']) ?>"><?= e(ucfirst($reservation['status'])) ?></span>
        </div>
        <table>
            <tr><th>Folio</th><td><?= e($reservation['folio']) ?></td></tr>
            <tr><th>Cliente</th><td><?= e($reservation['client_name']) ?></td></tr>
            <tr><th>Correo</th><td><?= e($reservation['client_email'] ?: '—') ?></td></tr>
            <tr><th>Telefono</th><td><?= e($reservation['client_phone'] ?: '—') ?></td></tr>
            <tr><th>Pasajeros</th><td><?= (int) $reservation['passengers_count'] ?></td></tr>
            <tr><th>Destino</th><td><?= e($reservation['destination']) ?></td></tr>
            <tr><th>Salida</th><td><?= format_date_es($reservation['start_date']) ?></td></tr>
            <tr><th>Retorno</th><td><?= format_date_es($reservation['end_date']) ?></td></tr>
            <tr><th>Agente</th><td><?= e($reservation['agent_name'] ?? '—') ?></td></tr>
            <tr><th>Monto</th><td><?= format_money($reservation['total_amount'] !== null ? (float) $reservation['total_amount'] : null, $reservation['currency']) ?></td></tr>
            <tr><th>Pago</th><td><span class="badge badge-<?= e($reservation['payment_status']) ?>"><?= e(ucfirst($reservation['payment_status'])) ?></span></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Cambiar estado</h2>
        <form method="post">
            <?= Auth::csrfField() ?>
            <div class="field">
                <label>Estado de la reserva</label>
                <select name="status">
                    <?php foreach (['borrador' => 'Borrador', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= $reservation['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-outline">Actualizar estado</button>
        </form>

        <?php if (!empty($reservation['internal_notes'])): ?>
            <h3 style="margin-top:22px;">Notas internas</h3>
            <p style="white-space:pre-line;color:var(--muted);"><?= e($reservation['internal_notes']) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= url('reservations/delete.php') ?>" style="margin-top:22px;" onsubmit="return confirm('¿Eliminar esta reserva de forma permanente?');">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">🗑️ Eliminar reserva</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Vista previa de la confirmacion</h2>
    </div>
    <div class="confirmation-frame">
        <iframe src="<?= url('reservations/preview.php?id=' . $id) ?>"></iframe>
    </div>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
