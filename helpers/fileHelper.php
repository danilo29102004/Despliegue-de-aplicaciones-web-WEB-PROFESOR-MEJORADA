<?php

class fileHelper
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    public static function folder(): string
    {
        return getenv('UPLOAD_DIR') ?: __DIR__ . '/../public/uploads';
    }

    /**
     * Guarda una imagen subida y devuelve su nombre nuevo. Si no vale, lanza un error con el motivo.
     * El nombre y la extensión los pone el servidor, así que nadie puede colar un archivo .php.
     */
    public static function uploadImage(array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidArgumentException('La imagen pesa demasiado: el máximo son 2 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('La imagen no ha llegado bien. Prueba a subirla otra vez.');
        }

        $info = @getimagesize($file['tmp_name']);
        $extension = $info ? (self::TYPES[$info[2]] ?? null) : null;
        if ($extension === null) {
            throw new InvalidArgumentException('El archivo tiene que ser una imagen JPG, PNG o WebP.');
        }

        $name = bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], self::folder() . '/' . $name)) {
            throw new RuntimeException('No se pudo guardar la imagen en ' . self::folder());
        }

        return $name;
    }

    /** Solo borra imágenes subidas desde el panel; las del catálogo de ejemplo no se tocan. */
    public static function deleteImage(string $name): void
    {
        if (preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name) && is_file(self::folder() . '/' . $name)) {
            unlink(self::folder() . '/' . $name);
        }
    }
}
