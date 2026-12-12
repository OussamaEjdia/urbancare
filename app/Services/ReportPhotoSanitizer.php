<?php

namespace App\Services;

use GdImage;

class ReportPhotoSanitizer
{
    public const MAX_INPUT_BYTES = 20 * 1024 * 1024;

    private const MAX_PIXELS = 20_000_000;

    private const MAX_OUTPUT_EDGE = 2000;

    public function toJpeg(string $bytes): ?string
    {
        if (strlen($bytes) > self::MAX_INPUT_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            return null;
        }

        $scale = min(1, self::MAX_OUTPUT_EDGE / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $output = imagecreatetruecolor($width, $height);
        imagefill($output, 0, 0, 0xFFFFFF);
        imagecopyresampled($output, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        unset($source);

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $output = $this->orientJpeg($output, $bytes);
        }

        $stream = fopen('php://temp', 'w+b');
        try {
            if (! imagejpeg($output, $stream, 85)) {
                return null;
            }

            rewind($stream);
            $jpeg = stream_get_contents($stream);

            return $jpeg ?: null;
        } finally {
            fclose($stream);
        }
    }

    private function orientJpeg(GdImage $image, string $bytes): GdImage
    {
        $stream = fopen('php://temp', 'w+b');
        try {
            fwrite($stream, $bytes);
            rewind($stream);
            $orientation = (int) (@exif_read_data($stream)['Orientation'] ?? 1);
        } finally {
            fclose($stream);
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }

        $degrees = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $degrees === 0 ? $image : (imagerotate($image, $degrees, 0xFFFFFF) ?: $image);
    }
}
