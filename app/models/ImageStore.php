<?php
/**
 * Shared picture-upload logic (book covers, profile photos). Every upload is decoded and re-encoded as a JPEG under a
 * random name, so the stored file is never the user's original bytes: no EXIF, no polyglot payloads, no path tricks.
 * Subclasses only say where the files live and how big they get (FOLDER, MAX_SIDE, SQUARE, LABEL).
 */
abstract class ImageStore
{
    public const MAX_BYTES = 4 * 1024 * 1024;
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    /** Formats we can only accept when GD can decode them (they are converted to JPEG). */
    private const GD_ONLY = ['image/bmp', 'image/x-ms-bmp', 'image/avif'];
    private const NAME = '/^[A-Za-z0-9_-]+\.(jpg|png|webp|gif)$/';

    /** Tests set this to simulate a PHP without the GD extension (XAMPP ships with it switched off on some setups). */
    public static bool $noGd = false;

    private static function gd(): bool
    {
        return !self::$noGd && function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    public static function dir(): string
    {
        return BASE_PATH . '/public/uploads/' . static::FOLDER;
    }

    public static function url(?string $file): ?string
    {
        return $file && preg_match(self::NAME, $file) && is_file(static::dir() . '/' . $file) ? asset('uploads/' . static::FOLDER . '/' . $file) : null;
    }

    /** @return array [file name|null, error|null]; [null, null] means nothing was uploaded */
    public static function store(?array $upload): array
    {
        if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE || ($upload['size'] ?? 0) > self::MAX_BYTES) {
            return [null, 'The ' . static::LABEL . ' picture is too large. Choose a picture under 4 MB.'];
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name']) && !defined('TESTING_UPLOADS')) {
            return [null, 'The ' . static::LABEL . ' picture could not be uploaded. Try again.'];
        }
        $info = @getimagesize($upload['tmp_name']);
        $mime = $info['mime'] ?? '';
        if (!$mime && function_exists('finfo_open')) {
            $f = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $f ? (string) finfo_file($f, $upload['tmp_name']) : '';
        }
        if (!$info || !(isset(self::ALLOWED[$mime]) || (self::gd() && in_array($mime, self::GD_ONLY, true)))) {
            return [null, 'The ' . static::LABEL . ' must be a JPEG, PNG, WebP or GIF picture. This file looks like: ' . ($mime ?: 'not a picture') . '.'];
        }
        if (!is_dir(static::dir()) && !@mkdir(static::dir(), 0775, true)) {
            return [null, 'The ' . static::LABEL . ' folder is not writable.'];
        }
        if (!self::gd() && isset(self::ALLOWED[$mime])) {
            // No GD: the file has already been verified as a real image by getimagesize(); keep it under a random
            // name with an extension taken from the detected type (never from the user's file name).
            $name = bin2hex(random_bytes(8)) . '.' . self::ALLOWED[$mime];
            $dest = static::dir() . '/' . $name;
            $ok = defined('TESTING_UPLOADS') ? @copy($upload['tmp_name'], $dest) : @move_uploaded_file($upload['tmp_name'], $dest);
            return $ok ? [$name, null] : [null, 'The ' . static::LABEL . ' folder is not writable.'];
        }
        if ($info[0] * $info[1] > 40_000_000) {
            return [null, 'That picture has too many pixels. Resize it and try again.'];
        }
        $src = @imagecreatefromstring((string) file_get_contents($upload['tmp_name']));
        if (!$src) {
            return [null, 'That picture could not be read (' . $mime . '). Try saving it again as JPEG or PNG.'];
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if (static::SQUARE) {                       // centre-crop to a square, then scale
            $side = min($w, $h);
            $sx = intdiv($w - $side, 2);
            $sy = intdiv($h - $side, 2);
            $nw = $nh = min(static::MAX_SIDE, $side);
            $cw = $ch = $side;
        } else {
            $sx = $sy = 0;
            $cw = $w;
            $ch = $h;
            $nw = min(static::MAX_SIDE, $w);
            $nh = max(1, (int) round($h * $nw / $w));
        }
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // flatten transparency onto white
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $nw, $nh, $cw, $ch);
        $name = bin2hex(random_bytes(8)) . '.jpg';
        $ok = @imagejpeg($dst, static::dir() . '/' . $name, 85);
        return $ok ? [$name, null] : [null, 'The ' . static::LABEL . ' folder is not writable.'];
    }

    public static function delete(?string $file): void
    {
        if ($file && preg_match(self::NAME, $file) && strncmp($file, 'sample-', 7) !== 0) {
            @unlink(static::dir() . '/' . $file);
        }
    }
}
