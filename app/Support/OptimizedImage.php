<?php

declare(strict_types=1);

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Enregistre les images du back-office en WebP, réduites à une largeur
 * raisonnable : une photo de 2 Mo sortie d'un téléphone devient un fichier
 * de 100 à 300 Ko, sans différence visible à l'écran.
 *
 * Si la conversion est impossible (format exotique, mémoire insuffisante,
 * GD sans WebP), le fichier d'origine est conservé tel quel : un envoi ne
 * doit jamais échouer à cause de l'optimisation.
 */
final class OptimizedImage
{
    public const MAX_WIDTH = 1920;

    private const QUALITY = 82;

    /** Au-delà, décoder l'image en mémoire risque de dépasser la limite PHP. */
    private const MAX_PIXELS = 40_000_000;

    private const DISK = 'public';

    /**
     * Remplace `$file->store($dir, 'public')` : renvoie le chemin enregistré.
     */
    public static function store(UploadedFile $file, string $dir, int $maxWidth = self::MAX_WIDTH): string
    {
        $webp = self::encode((string) $file->getRealPath(), $maxWidth);

        if ($webp === null) {
            return $file->store($dir, self::DISK);
        }

        $path = trim($dir, '/').'/'.Str::random(40).'.webp';
        Storage::disk(self::DISK)->put($path, $webp);

        return $path;
    }

    /**
     * Convertit une image déjà enregistrée sur le disque public. Renvoie le
     * nouveau chemin, ou null si elle est déjà optimisée ou non convertible.
     * Le fichier d'origine n'est pas supprimé.
     */
    public static function convertStored(string $path, int $maxWidth = self::MAX_WIDTH): ?string
    {
        $disk = Storage::disk(self::DISK);

        if (str_ends_with(strtolower($path), '.webp') || ! $disk->exists($path)) {
            return null;
        }

        $webp = self::encode($disk->path($path), $maxWidth);

        if ($webp === null) {
            return null;
        }

        $newPath = preg_replace('/\.[^.\/]+$/', '', $path).'.webp';
        $disk->put($newPath, $webp);

        return $newPath;
    }

    /**
     * Contenu WebP de l'image, ou null si la conversion est impossible.
     */
    public static function encode(string $sourcePath, int $maxWidth = self::MAX_WIDTH): ?string
    {
        if (! function_exists('imagewebp') || ! is_file($sourcePath)) {
            return null;
        }

        try {
            $info = @getimagesize($sourcePath);

            if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
                return null;
            }

            $image = self::load($sourcePath, $info[2]);

            if ($image === null) {
                return null;
            }

            $image = self::resize(self::orient($image, $sourcePath, $info[2]), $maxWidth);

            ob_start();
            $ok = imagewebp($image, null, self::QUALITY);
            $data = (string) ob_get_clean();
            imagedestroy($image);

            return $ok && $data !== '' ? $data : null;
        } catch (Throwable $e) {
            Log::warning('Image non convertie en WebP : '.$e->getMessage(), ['source' => basename($sourcePath)]);

            return null;
        }
    }

    private static function load(string $path, int $type): ?GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image instanceof GdImage) {
            return null;
        }

        // Les PNG à palette ne savent pas garder la transparence en WebP.
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    /**
     * Les photos de téléphone sont souvent enregistrées couchées, avec une
     * consigne de rotation dans les métadonnées EXIF que WebP ne garde pas.
     */
    private static function orient(GdImage $image, string $path, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private static function resize(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= $maxWidth) {
            return $image;
        }

        $newHeight = (int) round($height * $maxWidth / $width);
        $resized = imagecreatetruecolor($maxWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }
}
