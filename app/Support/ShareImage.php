<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Image montrée par WhatsApp, Facebook et les autres quand on partage un lien.
 *
 * Les photos du site sont en WebP, de tailles variées : certaines messageries
 * les ignorent, et les trop lourdes aussi. On en tire une fois pour toutes un
 * JPEG léger au format attendu, rangé dans « partage/ ».
 */
final class ShareImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const DIR = 'partage';

    private const QUALITY = 80;

    private const MAX_PIXELS = 40_000_000;

    /** Part du surplus retirée en haut : les visages sont plutôt dans le haut des photos. */
    private const TOP_RATIO = 0.25;

    /** Adresse de l'image de partage, ou null si la photo est absente ou illisible. */
    public static function url(?string $path): ?string
    {
        $disk = Storage::disk('public');

        if (blank($path) || ! $disk->exists($path)) {
            return null;
        }

        $share = self::DIR.'/'.sha1($path).'.jpg';

        if (! $disk->exists($share)) {
            $jpeg = self::encode($disk->path($path));

            if ($jpeg === null || ! $disk->put($share, $jpeg)) {
                return null;
            }
        }

        return url($disk->url($share));
    }

    private static function encode(string $source): ?string
    {
        try {
            $info = @getimagesize($source);

            if ($info === false || $info[0] * $info[1] > self::MAX_PIXELS) {
                return null;
            }

            $image = @imagecreatefromstring((string) file_get_contents($source));

            if ($image === false) {
                return null;
            }

            [$width, $height] = [imagesx($image), imagesy($image)];
            $scale = min($width / self::WIDTH, $height / self::HEIGHT);
            $cropWidth = (int) round(self::WIDTH * $scale);
            $cropHeight = (int) round(self::HEIGHT * $scale);

            $share = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
            imagefill($share, 0, 0, (int) imagecolorallocate($share, 255, 255, 255));
            imagecopyresampled(
                $share, $image, 0, 0,
                intdiv($width - $cropWidth, 2), (int) round(($height - $cropHeight) * self::TOP_RATIO),
                self::WIDTH, self::HEIGHT, $cropWidth, $cropHeight,
            );

            ob_start();
            imageinterlace($share, true);
            $ok = imagejpeg($share, null, self::QUALITY);
            $data = (string) ob_get_clean();

            return $ok && $data !== '' ? $data : null;
        } catch (Throwable $e) {
            Log::warning('Image de partage non créée : '.$e->getMessage(), ['source' => basename($source)]);

            return null;
        }
    }
}
