<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns an uploaded picture into three WebP files before anything is stored:
 *   projects/{id}.webp      1600x1000  (wide cards on retina screens)
 *   projects/{id}-md.webp    960x600   (wide cards, and small cards on retina screens)
 *   projects/{id}-sm.webp    640x400   (small cards)
 * All are cover-cropped to 16:10 so the grid never jumps (the frontend knows the
 * exact ratio and reserves the space, which keeps layout shift at zero). A picture smaller
 * than a size is never blown up: that file is just the cropped picture at its own size.
 * Only the main path is saved in the database; the others are derived from it.
 */
class ProjectImages
{
    public const FULL = [1600, 1000];

    public const MEDIUM = [960, 600];

    public const SMALL = [640, 400];

    /** The picture link previews show (JPEG: every platform reads it). */
    public const OG = [1200, 750];

    /** A diagram keeps its own shape; only its width is capped. */
    private const DIAGRAM_WIDTH = 2000;

    private const QUALITY = 80;

    /** @return string the stored path of the main image */
    public function store(UploadedFile $file): string
    {
        $source = $this->open($file);

        try {
            $id = 'projects/'.Str::uuid();
            $disk = Storage::disk('public');

            $disk->put("{$id}.webp", $this->encode($source, ...self::FULL));
            $disk->put("{$id}-md.webp", $this->encode($source, ...self::MEDIUM));
            $disk->put("{$id}-sm.webp", $this->encode($source, ...self::SMALL));
        } finally {
            imagedestroy($source);
        }

        return "{$id}.webp";
    }

    /**
     * A diagram picture: never cropped.
     *
     * @return array{image: string, width: int, height: int}
     */
    public function storeDiagram(UploadedFile $file): array
    {
        $source = $this->open($file);

        try {
            $w = min(imagesx($source), self::DIAGRAM_WIDTH);
            $h = max(1, (int) round(imagesy($source) * $w / imagesx($source)));

            $canvas = imagecreatetruecolor($w, $h);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));

            ob_start();
            imagewebp($canvas, null, 90); // text inside diagrams has to stay crisp
            $path = 'diagrams/'.Str::uuid().'.webp';
            Storage::disk('public')->put($path, (string) ob_get_clean());
            imagedestroy($canvas);
        } finally {
            imagedestroy($source);
        }

        return ['image' => $path, 'width' => $w, 'height' => $h];
    }

    /** URL of the link-preview JPEG; made from the cover the first time it is asked for. */
    public function ogUrl(string $path): ?string
    {
        $disk = Storage::disk('public');
        $og = self::ogPath($path);

        if (! $disk->exists($og)) {
            $source = $disk->exists($path) ? @imagecreatefromstring((string) $disk->get($path)) : false;

            if (! $source) {
                return null;
            }

            [$w, $h] = self::OG;
            $canvas = imagecreatetruecolor($w, $h);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));
            ob_start();
            imagejpeg($canvas, null, 85);
            $disk->put($og, (string) ob_get_clean());
            imagedestroy($canvas);
            imagedestroy($source);
        }

        return $disk->url($og);
    }

    public static function ogPath(string $path): string
    {
        return preg_replace('/\.webp$/', '', $path).'-og.jpg';
    }

    /** Removes the main file and its smaller siblings. */
    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('public')->delete([$path, self::mediumPath($path), self::smallPath($path), self::ogPath($path)]);
    }

    public static function mediumPath(string $path): string
    {
        return preg_replace('/\.webp$/', '', $path).'-md.webp';
    }

    public static function smallPath(string $path): string
    {
        return preg_replace('/\.webp$/', '', $path).'-sm.webp';
    }

    private function open(UploadedFile $file): GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image) {
            throw new RuntimeException('Unreadable image.');
        }

        // phones store rotation in EXIF; bake it in so the picture isn't sideways
        if (function_exists('exif_read_data') && in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            $rotation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$rotation] ?? 0;

            if ($angle && ($rotated = imagerotate($image, $angle, 0))) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        return $image;
    }

    /** Cover-crops to w x h (centered) and returns WebP bytes. */
    private function encode(GdImage $source, int $w, int $h): string
    {
        $sw = imagesx($source);
        $sh = imagesy($source);

        $scale = max($w / $sw, $h / $sh);

        if ($scale > 1) { // the picture is smaller than this size: keep its own resolution instead of stretching it
            $w = (int) floor($w / $scale);
            $h = (int) floor($h / $scale);
            $scale = 1.0;
        }

        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);
        $cx = (int) floor(($sw - $cw) / 2);
        $cy = (int) floor(($sh - $ch) / 2);

        $canvas = imagecreatetruecolor($w, $h);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, $cx, $cy, $w, $h, $cw, $ch);

        ob_start();
        imagewebp($canvas, null, self::QUALITY);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);

        return $bytes;
    }
}
