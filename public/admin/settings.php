<?php

declare(strict_types=1);

require __DIR__ . '/../../app/Config/config.php';

use App\Core\Auth;
use App\Core\Uploader;
use App\Models\Settings;

Auth::requireAdmin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf();

    $fields = [
        'agency_name', 'primary_color', 'secondary_color', 'accent_color',
        'whatsapp_phone', 'emergency_phone', 'website',
        'instagram', 'facebook', 'tiktok', 'youtube',
        'terms_url', 'review_url', 'footer_note', 'policies_text',
    ];

    $data = [];
    foreach ($fields as $f) {
        $data[$f] = trim((string) ($_POST[$f] ?? ''));
    }

    try {
        $logo = Uploader::handle('logo', 'marca');
        if ($logo) {
            $data['logo_path'] = $logo;
        }
        $hero = Uploader::handle('hero_image', 'marca');
        if ($hero) {
            $data['hero_image_path'] = $hero;
        }
    } catch (\RuntimeException $e) {
        $errors[] = $e->getMessage();
    }

    if (empty($errors)) {
        Settings::setMany($data);
        flash_set('success', 'Configuracion actualizada.');
        redirect('admin/settings.php');
    }
}

$s = Settings::all();

$pageTitle = 'Configuracion de la agencia';
$pageSubtitle = 'Estos datos se usan automaticamente en todas las confirmaciones PDF y Word';
$activeNav = 'settings';
require __DIR__ . '/../../app/Views/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <?= Auth::csrfField() ?>

    <div class="card">
        <h2>Identidad</h2>
        <div class="grid grid-2">
            <div class="field"><label>Nombre de la agencia</label><input type="text" name="agency_name" value="<?= e($s['agency_name'] ?? '') ?>"></div>
            <div class="field"><label>Sitio web</label><input type="text" name="website" value="<?= e($s['website'] ?? '') ?>"></div>
        </div>
        <div class="grid grid-2">
            <div class="field">
                <label>Logo</label>
                <input type="file" name="logo" accept="image/*">
                <?php if (!empty($s['logo_path'])): ?><div style="margin-top:8px;"><img src="<?= e($s['logo_path']) ?>" style="max-width:120px;border-radius:8px;"></div><?php endif; ?>
                <small class="hint">Se muestra en el menu, el login y el encabezado del PDF.</small>
            </div>
            <div class="field">
                <label>Foto de portada (opcional)</label>
                <input type="file" name="hero_image" accept="image/*">
                <?php if (!empty($s['hero_image_path'])): ?><div style="margin-top:8px;"><img src="<?= e($s['hero_image_path']) ?>" style="max-width:220px;border-radius:8px;"></div><?php endif; ?>
                <small class="hint">Reservada para usos futuros del branding.</small>
            </div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label>Color primario</label><input type="text" name="primary_color" value="<?= e($s['primary_color'] ?? '#0b4f5c') ?>"></div>
            <div class="field"><label>Color secundario</label><input type="text" name="secondary_color" value="<?= e($s['secondary_color'] ?? '#e7dcc8') ?>"></div>
            <div class="field"><label>Color de acento</label><input type="text" name="accent_color" value="<?= e($s['accent_color'] ?? '#c79a4b') ?>"></div>
        </div>
    </div>

    <div class="card">
        <h2>Contacto y soporte</h2>
        <div class="grid grid-2">
            <div class="field"><label>WhatsApp Travel Partner 24/7</label><input type="text" name="whatsapp_phone" value="<?= e($s['whatsapp_phone'] ?? '') ?>"></div>
            <div class="field"><label>Telefono de emergencias</label><input type="text" name="emergency_phone" value="<?= e($s['emergency_phone'] ?? '') ?>"></div>
        </div>
    </div>

    <div class="card">
        <h2>Redes sociales</h2>
        <div class="grid grid-4">
            <div class="field"><label>Instagram</label><input type="text" name="instagram" value="<?= e($s['instagram'] ?? '') ?>"></div>
            <div class="field"><label>Facebook</label><input type="text" name="facebook" value="<?= e($s['facebook'] ?? '') ?>"></div>
            <div class="field"><label>TikTok</label><input type="text" name="tiktok" value="<?= e($s['tiktok'] ?? '') ?>"></div>
            <div class="field"><label>YouTube</label><input type="text" name="youtube" value="<?= e($s['youtube'] ?? '') ?>"></div>
        </div>
    </div>

    <div class="card">
        <h2>Legal y politicas</h2>
        <div class="field"><label>URL de terminos y condiciones completos</label><input type="url" name="terms_url" value="<?= e($s['terms_url'] ?? '') ?>"></div>
        <div class="field"><label>URL para dejar resena</label><input type="url" name="review_url" value="<?= e($s['review_url'] ?? '') ?>"></div>
        <div class="field">
            <label>Politicas principales (una por linea, se muestran en cada confirmacion)</label>
            <textarea name="policies_text" rows="5"><?= e($s['policies_text'] ?? "Cancelaciones: aplican cargos segun la politica del proveedor.\nModificaciones: sujetas a disponibilidad y cargos adicionales.\nNo Show: en caso de no presentarse, no habra reembolso.\nDocumentacion: es responsabilidad del pasajero contar con documentos vigentes.") ?></textarea>
        </div>
        <div class="field">
            <label>Nota de pie de pagina</label>
            <textarea name="footer_note"><?= e($s['footer_note'] ?? '') ?></textarea>
        </div>
    </div>

    <button type="submit" class="btn btn-accent">💾 Guardar configuracion</button>
</form>

<?php require __DIR__ . '/../../app/Views/footer.php'; ?>
