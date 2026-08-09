<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Core\Uploader;
use App\Models\Airline;

Auth::requireAdmin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$airline = $id ? Airline::find($id) : null;
if ($id && !$airline) {
    flash_set('error', 'La aerolinea no existe.');
    redirect('admin/airlines.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $data = $_POST;
    $data['active'] = isset($_POST['active']) ? 1 : 0;

    if (empty(trim((string) ($data['name'] ?? '')))) {
        $errors[] = 'El nombre de la aerolinea es obligatorio.';
    }

    if (empty($errors)) {
        try {
            $uploaded = Uploader::handle('logo', 'aerolineas');
            if ($uploaded) {
                $data['logo_path'] = $uploaded;
            } elseif ($airline) {
                $data['logo_path'] = $airline['logo_path'];
            }
        } catch (\RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        if ($airline) {
            Airline::update((int) $airline['id'], $data);
            flash_set('success', 'Aerolinea actualizada.');
        } else {
            Airline::create($data);
            flash_set('success', 'Aerolinea agregada al catalogo.');
        }
        redirect('admin/airlines.php');
    } else {
        $airline = array_merge($airline ?? [], $data);
    }
}

$pageTitle = $airline ? 'Editar aerolinea' : 'Nueva aerolinea';
$activeNav = 'airlines';
require __DIR__ . '/../../app/Views/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card" style="max-width:560px;">
    <form method="post" enctype="multipart/form-data">
        <?= Auth::csrfField() ?>
        <div class="field"><label>Nombre *</label><input type="text" name="name" required value="<?= e($airline['name'] ?? '') ?>"></div>
        <div class="field"><label>Telefono</label><input type="text" name="phone" value="<?= e($airline['phone'] ?? '') ?>"></div>
        <div class="field">
            <label>Logo</label>
            <input type="file" name="logo" accept="image/*">
            <?php if (!empty($airline['logo_path'])): ?>
                <div style="margin-top:8px;"><img src="<?= e($airline['logo_path']) ?>" style="max-width:140px;border-radius:8px;"></div>
            <?php endif; ?>
        </div>
        <div class="checkbox-row" style="margin-bottom:16px;">
            <input type="checkbox" id="active" name="active" <?= ($airline['active'] ?? 1) ? 'checked' : '' ?>>
            <label for="active">Aerolinea activa (disponible al crear reservas)</label>
        </div>
        <button type="submit" class="btn btn-accent">💾 Guardar</button>
        <a href="<?= url('admin/airlines.php') ?>" class="btn btn-outline">Cancelar</a>
    </form>
</div>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
