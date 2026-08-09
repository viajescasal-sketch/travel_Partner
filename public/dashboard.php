<?php

declare(strict_types=1);

require __DIR__ . '/../app/Config/config.php';

use App\Core\Auth;
use App\Models\Reservation;

Auth::require();

$scopeId = Auth::isAdmin() ? null : Auth::id();
$stats = Reservation::stats($scopeId);

$recent = Reservation::paginate(
    Auth::isAdmin() ? [] : ['created_by' => Auth::id()],
    1,
    8
);

$pageTitle = 'Panel general';
$pageSubtitle = 'Hola ' . Auth::name() . ', esto es lo que esta pasando con tus reservas.';
$activeNav = 'dashboard';
$topbarActions = '<a href="' . url('reservations/form.php') . '" class="btn btn-accent">➕ Nueva reserva</a>';
require __DIR__ . '/../app/Views/header.php';
?>

<div class="stat-cards">
    <div class="stat-card">
        <div class="value"><?= (int) $stats['total'] ?></div>
        <div class="label">Reservas totales<?= Auth::isAdmin() ? '' : ' (tuyas)' ?></div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int) $stats['confirmadas'] ?></div>
        <div class="label">Confirmadas</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= (int) $stats['borradores'] ?></div>
        <div class="label">En borrador</div>
    </div>
    <div class="stat-card">
        <div class="value"><?= format_money((float) ($stats['monto_confirmado'] ?? 0)) ?></div>
        <div class="label">Monto confirmado</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Reservas recientes</h2>
        <a href="<?= url('reservations/list.php') ?>" class="btn btn-outline btn-sm">Ver todas</a>
    </div>

    <?php if (empty($recent['items'])): ?>
        <div class="empty-state">
            <div class="ico">🧳</div>
            <p>Aun no tienes reservas registradas.</p>
            <a href="<?= url('reservations/form.php') ?>" class="btn btn-accent">Crear la primera reserva</a>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Cliente</th>
                    <th>Destino</th>
                    <th>Salida</th>
                    <th>Estado</th>
                    <th>Agente</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent['items'] as $r): ?>
                <tr>
                    <td><strong><?= e($r['folio']) ?></strong></td>
                    <td><?= e($r['client_name']) ?></td>
                    <td><?= e($r['destination']) ?></td>
                    <td><?= format_date_es($r['start_date']) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td><?= e($r['agent_name'] ?? '—') ?></td>
                    <td class="table-actions">
                        <a class="btn btn-outline btn-sm" href="<?= url('reservations/view.php?id=' . $r['id']) ?>">Ver</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../app/Views/footer.php'; ?>
