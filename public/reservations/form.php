<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Models\Airline;
use App\Models\Hotel;
use App\Models\Reservation;

Auth::require();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$reservation = null;

if ($id) {
    $reservation = Reservation::find($id);
    if (!$reservation) {
        flash_set('error', 'La reserva solicitada no existe.');
        redirect('reservations/list.php');
    }
    if (!Auth::isAdmin() && (int) $reservation['created_by'] !== Auth::id()) {
        http_response_code(403);
        echo 'No tienes permiso para editar esta reserva.';
        exit;
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $data = $_POST;

    // Checkboxes ausentes = 0
    foreach (['svc_flight', 'svc_hotel', 'svc_transfers', 'svc_activities', 'svc_insurance', 'svc_travel_partner'] as $flag) {
        $data[$flag] = isset($_POST[$flag]) ? 1 : 0;
    }

    // Normaliza selects vacios a null
    foreach (['airline_id', 'hotel_id'] as $fk) {
        if (empty($data[$fk])) {
            $data[$fk] = null;
        }
    }

    if (empty(trim((string) ($data['client_name'] ?? '')))) {
        $errors[] = 'El nombre del cliente es obligatorio.';
    }
    if (empty(trim((string) ($data['destination'] ?? '')))) {
        $errors[] = 'El destino es obligatorio.';
    }
    if (empty((int) ($data['passengers_count'] ?? 0))) {
        $data['passengers_count'] = 1;
    }

    // Actividades (arrays paralelos desde el formulario)
    $activities = [];
    $actNames = $_POST['activity_name'] ?? [];
    foreach ($actNames as $i => $name) {
        $activities[] = [
            'name'  => $name,
            'date'  => $_POST['activity_date'][$i] ?? null,
            'time'  => $_POST['activity_time'][$i] ?? null,
            'notes' => $_POST['activity_notes'][$i] ?? null,
        ];
    }
    $data['activities'] = $activities;

    if (empty($errors)) {
        if ($reservation) {
            Reservation::update((int) $reservation['id'], $data);
            flash_set('success', 'Reserva actualizada correctamente.');
            redirect('reservations/view.php?id=' . $reservation['id']);
        } else {
            $newId = Reservation::create($data, Auth::id());
            flash_set('success', 'Reserva creada correctamente. Folio generado.');
            redirect('reservations/view.php?id=' . $newId);
        }
    } else {
        $reservation = array_merge($reservation ?? [], $data);
        $reservation['activities'] = $activities;
    }
}

$hotels = Hotel::all(true);
$airlines = Airline::all(true);

function fv(?array $r, string $key, string $default = ''): string
{
    return e((string) ($r[$key] ?? $default));
}
function fchecked(?array $r, string $key, bool $defaultOn = false): string
{
    if ($r === null) {
        return $defaultOn ? 'checked' : '';
    }
    return !empty($r[$key]) ? 'checked' : '';
}

$pageTitle = $reservation ? 'Editar reserva ' . ($reservation['folio'] ?? '') : 'Nueva reserva';
$activeNav = 'new';
require __DIR__ . '/../../app/Views/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" action="<?= url('reservations/form.php' . ($id ? '?id=' . $id : '')) ?>">
    <?= Auth::csrfField() ?>

    <div class="card">
        <h2>Datos del cliente y viaje</h2>
        <div class="grid grid-3">
            <div class="field">
                <label>Nombre del titular *</label>
                <input type="text" name="client_name" required value="<?= fv($reservation, 'client_name') ?>">
            </div>
            <div class="field">
                <label>Correo del cliente</label>
                <input type="email" name="client_email" value="<?= fv($reservation, 'client_email') ?>">
            </div>
            <div class="field">
                <label>Telefono del cliente</label>
                <input type="tel" name="client_phone" value="<?= fv($reservation, 'client_phone') ?>">
            </div>
            <div class="field">
                <label>Pasajeros *</label>
                <input type="number" min="1" name="passengers_count" required value="<?= fv($reservation, 'passengers_count', '1') ?>">
            </div>
            <div class="field">
                <label>Destino *</label>
                <input type="text" name="destination" required placeholder="Cancun, Quintana Roo" value="<?= fv($reservation, 'destination') ?>">
            </div>
            <div class="field">
                <label>Estado de la reserva</label>
                <select name="status">
                    <?php foreach (['borrador' => 'Borrador', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($reservation['status'] ?? 'borrador') === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Fecha de salida</label>
                <input type="date" name="start_date" value="<?= fv($reservation, 'start_date') ?>">
            </div>
            <div class="field">
                <label>Fecha de retorno</label>
                <input type="date" name="end_date" value="<?= fv($reservation, 'end_date') ?>">
            </div>
            <div class="field">
                <label>Monto total</label>
                <input type="number" step="0.01" name="total_amount" value="<?= fv($reservation, 'total_amount') ?>">
            </div>
            <div class="field">
                <label>Moneda</label>
                <select name="currency">
                    <?php foreach (['MXN', 'USD'] as $cur): ?>
                        <option value="<?= $cur ?>" <?= ($reservation['currency'] ?? 'MXN') === $cur ? 'selected' : '' ?>><?= $cur ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Estado de pago</label>
                <select name="payment_status">
                    <?php foreach (['pendiente' => 'Pendiente', 'parcial' => 'Parcial', 'pagado' => 'Pagado'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($reservation['payment_status'] ?? 'pendiente') === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Servicios incluidos</h2>
        <div class="grid grid-3">
            <div class="checkbox-row"><input type="checkbox" id="svc_flight" name="svc_flight" <?= fchecked($reservation, 'svc_flight', true) ?>><label for="svc_flight">✈️ Vuelo</label></div>
            <div class="checkbox-row"><input type="checkbox" id="svc_hotel" name="svc_hotel" <?= fchecked($reservation, 'svc_hotel', true) ?>><label for="svc_hotel">🏨 Hotel</label></div>
            <div class="checkbox-row"><input type="checkbox" id="svc_transfers" name="svc_transfers" <?= fchecked($reservation, 'svc_transfers', true) ?>><label for="svc_transfers">🚐 Traslados</label></div>
            <div class="checkbox-row"><input type="checkbox" id="svc_activities" name="svc_activities" <?= fchecked($reservation, 'svc_activities') ?>><label for="svc_activities">🎫 Actividades y tours</label></div>
            <div class="checkbox-row"><input type="checkbox" id="svc_insurance" name="svc_insurance" <?= fchecked($reservation, 'svc_insurance') ?>><label for="svc_insurance">🛡️ Seguro de viaje</label></div>
            <div class="checkbox-row"><input type="checkbox" id="svc_travel_partner" name="svc_travel_partner" <?= fchecked($reservation, 'svc_travel_partner', true) ?>><label for="svc_travel_partner">🙋 Travel Partner 24/7</label></div>
        </div>
    </div>

    <fieldset>
        <legend>✈️ Vuelo</legend>
        <div class="grid grid-3">
            <div class="field">
                <label>Aerolinea (catalogo)</label>
                <select name="airline_id">
                    <option value="">— Sin seleccionar —</option>
                    <?php foreach ($airlines as $a): ?>
                        <option value="<?= $a['id'] ?>" <?= (string) ($reservation['airline_id'] ?? '') === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Aerolinea (nombre libre)</label>
                <input type="text" name="airline_name" placeholder="Ej. Volaris" value="<?= fv($reservation, 'airline_name') ?>">
            </div>
            <div class="field">
                <label>No. de reserva / booking</label>
                <input type="text" name="booking_reference" value="<?= fv($reservation, 'booking_reference') ?>">
            </div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label>Vuelo de ida — numero</label><input type="text" name="flight_out_number" value="<?= fv($reservation, 'flight_out_number') ?>"></div>
            <div class="field"><label>Vuelo de ida — ruta</label><input type="text" name="flight_out_route" placeholder="CDMX → CUN" value="<?= fv($reservation, 'flight_out_route') ?>"></div>
            <div class="field"><label>Vuelo de ida — fecha</label><input type="date" name="flight_out_date" value="<?= fv($reservation, 'flight_out_date') ?>"></div>
            <div class="field"><label>Salida (hora)</label><input type="time" name="flight_out_departure" value="<?= fv($reservation, 'flight_out_departure') ?>"></div>
            <div class="field"><label>Llegada (hora)</label><input type="time" name="flight_out_arrival" value="<?= fv($reservation, 'flight_out_arrival') ?>"></div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label>Vuelo de regreso — numero</label><input type="text" name="flight_ret_number" value="<?= fv($reservation, 'flight_ret_number') ?>"></div>
            <div class="field"><label>Vuelo de regreso — ruta</label><input type="text" name="flight_ret_route" placeholder="CUN → CDMX" value="<?= fv($reservation, 'flight_ret_route') ?>"></div>
            <div class="field"><label>Vuelo de regreso — fecha</label><input type="date" name="flight_ret_date" value="<?= fv($reservation, 'flight_ret_date') ?>"></div>
            <div class="field"><label>Salida (hora)</label><input type="time" name="flight_ret_departure" value="<?= fv($reservation, 'flight_ret_departure') ?>"></div>
            <div class="field"><label>Llegada (hora)</label><input type="time" name="flight_ret_arrival" value="<?= fv($reservation, 'flight_ret_arrival') ?>"></div>
        </div>
        <div class="field">
            <label>Equipaje permitido</label>
            <textarea name="baggage_info" placeholder="1 maleta documentada 25kg&#10;1 maleta de mano 10kg&#10;1 articulo personal"><?= fv($reservation, 'baggage_info') ?></textarea>
            <small class="hint">Un concepto por linea.</small>
        </div>
    </fieldset>

    <fieldset>
        <legend>🏨 Hotel</legend>
        <div class="grid grid-3">
            <div class="field">
                <label>Hotel (catalogo)</label>
                <select name="hotel_id" id="hotel_id">
                    <option value="">— Sin seleccionar —</option>
                    <?php foreach ($hotels as $h): ?>
                        <option value="<?= $h['id'] ?>" data-stars="<?= (int) $h['stars'] ?>" data-meal="<?= e($h['default_meal_plan']) ?>" data-checkin="<?= e($h['default_check_in']) ?>" data-checkout="<?= e($h['default_check_out']) ?>" data-highlights="<?= e($h['highlights']) ?>"
                            <?= (string) ($reservation['hotel_id'] ?? '') === (string) $h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Hotel (nombre libre / override)</label>
                <input type="text" name="hotel_name_override" value="<?= fv($reservation, 'hotel_name_override') ?>">
            </div>
            <div class="field">
                <label>Estrellas</label>
                <input type="number" min="1" max="5" name="hotel_stars_override" id="hotel_stars_override" value="<?= fv($reservation, 'hotel_stars_override') ?>">
            </div>
            <div class="field"><label>Tipo de habitacion</label><input type="text" name="room_type" value="<?= fv($reservation, 'room_type') ?>"></div>
            <div class="field"><label>Plan alimenticio</label><input type="text" name="meal_plan" id="meal_plan" value="<?= fv($reservation, 'meal_plan') ?>"></div>
        </div>
        <div class="grid grid-4">
            <div class="field"><label>Check-in (fecha)</label><input type="date" name="check_in_date" value="<?= fv($reservation, 'check_in_date') ?>"></div>
            <div class="field"><label>Check-in (hora)</label><input type="text" name="check_in_time" id="check_in_time" placeholder="15:00 hrs" value="<?= fv($reservation, 'check_in_time') ?>"></div>
            <div class="field"><label>Check-out (fecha)</label><input type="date" name="check_out_date" value="<?= fv($reservation, 'check_out_date') ?>"></div>
            <div class="field"><label>Check-out (hora)</label><input type="text" name="check_out_time" id="check_out_time" placeholder="12:00 hrs" value="<?= fv($reservation, 'check_out_time') ?>"></div>
        </div>
        <div class="field">
            <label>Datos destacables del hotel</label>
            <textarea name="hotel_highlights" id="hotel_highlights"><?= fv($reservation, 'hotel_highlights') ?></textarea>
            <small class="hint">Un dato por linea, ej. "Ubicado frente al mar Caribe".</small>
        </div>
    </fieldset>

    <fieldset>
        <legend>🚐 Traslados</legend>
        <div class="grid grid-2">
            <div>
                <h3 style="margin-top:0;font-size:.95rem;color:var(--primary-dark);">Traslado de ida</h3>
                <div class="field"><label>Origen</label><input type="text" name="transfer_in_origin" value="<?= fv($reservation, 'transfer_in_origin') ?>"></div>
                <div class="field"><label>Destino</label><input type="text" name="transfer_in_destination" value="<?= fv($reservation, 'transfer_in_destination') ?>"></div>
                <div class="grid grid-2">
                    <div class="field"><label>Fecha</label><input type="date" name="transfer_in_date" value="<?= fv($reservation, 'transfer_in_date') ?>"></div>
                    <div class="field"><label>Horario estimado</label><input type="text" name="transfer_in_time" placeholder="11:15 hrs" value="<?= fv($reservation, 'transfer_in_time') ?>"></div>
                </div>
                <div class="field"><label>Operador</label><input type="text" name="transfer_in_operator" value="<?= fv($reservation, 'transfer_in_operator') ?>"></div>
                <div class="field"><label>Contacto</label><input type="text" name="transfer_in_contact" value="<?= fv($reservation, 'transfer_in_contact') ?>"></div>
            </div>
            <div>
                <h3 style="margin-top:0;font-size:.95rem;color:var(--primary-dark);">Traslado de regreso</h3>
                <div class="field"><label>Origen</label><input type="text" name="transfer_out_origin" value="<?= fv($reservation, 'transfer_out_origin') ?>"></div>
                <div class="field"><label>Destino</label><input type="text" name="transfer_out_destination" value="<?= fv($reservation, 'transfer_out_destination') ?>"></div>
                <div class="grid grid-2">
                    <div class="field"><label>Fecha</label><input type="date" name="transfer_out_date" value="<?= fv($reservation, 'transfer_out_date') ?>"></div>
                    <div class="field"><label>Horario estimado</label><input type="text" name="transfer_out_time" placeholder="14:30 hrs" value="<?= fv($reservation, 'transfer_out_time') ?>"></div>
                </div>
                <div class="field"><label>Operador</label><input type="text" name="transfer_out_operator" value="<?= fv($reservation, 'transfer_out_operator') ?>"></div>
                <div class="field"><label>Contacto</label><input type="text" name="transfer_out_contact" value="<?= fv($reservation, 'transfer_out_contact') ?>"></div>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>🎫 Actividades y tours</legend>
        <div id="activities-wrap">
            <?php
            $activityRows = $reservation['activities'] ?? [];
            if (empty($activityRows)) {
                $activityRows = [['name' => '', 'activity_date' => '', 'activity_time' => '', 'notes' => '']];
            }
            foreach ($activityRows as $act):
                $actDate = $act['activity_date'] ?? $act['date'] ?? '';
                $actTime = $act['activity_time'] ?? $act['time'] ?? '';
            ?>
            <div class="grid grid-4 activity-row">
                <div class="field"><label>Actividad</label><input type="text" name="activity_name[]" value="<?= e($act['name'] ?? '') ?>"></div>
                <div class="field"><label>Fecha</label><input type="date" name="activity_date[]" value="<?= e($actDate) ?>"></div>
                <div class="field"><label>Hora</label><input type="text" name="activity_time[]" value="<?= e($actTime) ?>"></div>
                <div class="field"><label>Notas</label><input type="text" name="activity_notes[]" value="<?= e($act['notes'] ?? '') ?>"></div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-outline btn-sm" id="add-activity">➕ Agregar actividad</button>
    </fieldset>

    <fieldset>
        <legend>🛡️ Seguro de viaje</legend>
        <div class="grid grid-3">
            <div class="field"><label>Aseguradora</label><input type="text" name="insurance_provider" value="<?= fv($reservation, 'insurance_provider') ?>"></div>
            <div class="field"><label>Telefono de asistencia</label><input type="text" name="insurance_phone" value="<?= fv($reservation, 'insurance_phone') ?>"></div>
            <div class="field"><label>No. de poliza</label><input type="text" name="insurance_policy" value="<?= fv($reservation, 'insurance_policy') ?>"></div>
        </div>
    </fieldset>

    <div class="card">
        <h2>Notas</h2>
        <div class="field">
            <label>Consideraciones importantes (visibles en el PDF)</label>
            <textarea name="important_notes" placeholder="Ej. Cuota de saneamiento ambiental de Quintana Roo..."><?= fv($reservation, 'important_notes') ?></textarea>
        </div>
        <div class="field">
            <label>Notas internas (solo CRM, no se muestran al cliente)</label>
            <textarea name="internal_notes"><?= fv($reservation, 'internal_notes') ?></textarea>
        </div>
    </div>

    <button type="submit" class="btn btn-accent">💾 Guardar reserva</button>
    <a href="<?= url('reservations/list.php') ?>" class="btn btn-outline">Cancelar</a>
</form>

<script>
document.getElementById('add-activity').addEventListener('click', function () {
    const wrap = document.getElementById('activities-wrap');
    const row = wrap.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(i => i.value = '');
    wrap.appendChild(row);
});

const hotelSelect = document.getElementById('hotel_id');
if (hotelSelect) {
    hotelSelect.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt.value) return;
        document.getElementById('hotel_stars_override').value = opt.dataset.stars || '';
        document.getElementById('meal_plan').value = opt.dataset.meal || '';
        document.getElementById('check_in_time').value = opt.dataset.checkin || '';
        document.getElementById('check_out_time').value = opt.dataset.checkout || '';
        document.getElementById('hotel_highlights').value = opt.dataset.highlights || '';
    });
}
</script>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
