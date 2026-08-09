<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Core\Uploader;
use App\Models\Hotel;

Auth::requireAdmin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$hotel = $id ? Hotel::find($id) : null;
if ($id && !$hotel) {
    flash_set('error', 'El hotel no existe.');
    redirect('admin/hotels.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $data = $_POST;
    $data['active'] = isset($_POST['active']) ? 1 : 0;

    if (empty(trim((string) ($data['name'] ?? '')))) {
        $errors[] = 'El nombre del hotel es obligatorio.';
    }

    if (empty($errors)) {
        try {
            $uploaded = Uploader::handle('image', 'hoteles');
            if ($uploaded) {
                $data['image_path'] = $uploaded;
            } elseif ($hotel) {
                $data['image_path'] = $hotel['image_path'];
            }
        } catch (\RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        if ($hotel) {
            Hotel::update((int) $hotel['id'], $data);
            flash_set('success', 'Hotel actualizado.');
        } else {
            Hotel::create($data);
            flash_set('success', 'Hotel agregado al catalogo.');
        }
        redirect('admin/hotels.php');
    } else {
        $hotel = array_merge($hotel ?? [], $data);
    }
}

$pageTitle = $hotel ? 'Editar hotel' : 'Nuevo hotel';
$activeNav = 'hotels';
require __DIR__ . '/../../app/Views/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card" style="max-width:720px;">
    <form method="post" enctype="multipart/form-data">
        <?= Auth::csrfField() ?>
        <div class="grid grid-2">
            <div class="field"><label>Nombre del hotel *</label><input type="text" name="name" required value="<?= e($hotel['name'] ?? '') ?>"></div>
            <div class="field"><label>Estrellas</label>
                <select name="stars">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <option value="<?= $s ?>" <?= (int) ($hotel['stars'] ?? 5) === $s ? 'selected' : '' ?>><?= str_repeat('★', $s) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="field"><label>Destino</label><input type="text" name="destination" value="<?= e($hotel['destination'] ?? '') ?>"></div>
            <div class="field"><label>Telefono</label><input type="text" name="phone" value="<?= e($hotel['phone'] ?? '') ?>"></div>
            <div class="field"><label>Check-in por defecto</label><input type="text" name="default_check_in" value="<?= e($hotel['default_check_in'] ?? '15:00 hrs') ?>"></div>
            <div class="field"><label>Check-out por defecto</label><input type="text" name="default_check_out" value="<?= e($hotel['default_check_out'] ?? '12:00 hrs') ?>"></div>
            <div class="field"><label>Plan alimenticio por defecto</label><input type="text" name="default_meal_plan" value="<?= e($hotel['default_meal_plan'] ?? '') ?>"></div>
        </div>
        <div class="field"><label>Direccion</label><input type="text" name="address" value="<?= e($hotel['address'] ?? '') ?>"></div>
        <div class="field">
            <label>Datos destacables (uno por linea)</label>
            <textarea name="highlights"><?= e($hotel['highlights'] ?? '') ?></textarea>
        </div>
        <div class="field">
            <label>Foto del hotel</label>
            <input type="file" name="image" accept="image/*">
            <?php if (!empty($hotel['image_path'])): ?>
                <div style="margin-top:8px;"><img src="<?= e($hotel['image_path']) ?>" style="max-width:220px;border-radius:8px;"></div>
            <?php endif; ?>
        </div>
        <div class="checkbox-row" style="margin-bottom:16px;">
            <input type="checkbox" id="active" name="active" <?= ($hotel['active'] ?? 1) ? 'checked' : '' ?>>
            <label for="active">Hotel activo (disponible al crear reservas)</label>
        </div>
        <button type="submit" class="btn btn-accent">💾 Guardar</button>
        <a href="<?= url('admin/hotels.php') ?>" class="btn btn-outline">Cancelar</a>
    </form>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
