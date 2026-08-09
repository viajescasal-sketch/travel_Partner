<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Manejo simple y seguro de subida de imagenes (logo, fotos de hotel,
 * logos de aerolinea). Guarda los archivos en public/assets/uploads.
 */
final class Uploader
{
    private const ALLOWED = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    private const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * @return string|null Ruta web (ej. /assets/uploads/hoteles/xxx.jpg) o null si no se subio archivo.
     * @throws \RuntimeException si el archivo no es valido.
     */
    public static function handle(string $fieldName, string $subdir): ?string
    {
        if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES[$fieldName];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Ocurrio un error al subir el archivo.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('La imagen supera el tamano maximo permitido (5 MB).');
        }

        $ext = strtolower((string) pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$ext])) {
            throw new \RuntimeException('Formato de imagen no permitido. Usa JPG, PNG, WEBP o GIF.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if ($mime !== self::ALLOWED[$ext] && !($ext === 'jpg' && $mime === 'image/jpeg')) {
            throw new \RuntimeException('El contenido del archivo no coincide con una imagen valida.');
        }

        $targetDir = UPLOADS_DIR . '/' . trim($subdir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $targetDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new \RuntimeException('No fue posible guardar la imagen en el servidor.');
        }

        return UPLOADS_URL . '/' . trim($subdir, '/') . '/' . $filename;
    }
}
