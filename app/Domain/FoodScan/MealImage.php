<?php

declare(strict_types=1);

namespace App\Domain\FoodScan;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class MealImage
{
    public static function normalize(UploadedFile $file): string
    {
        $path = $file->getPathname();
        $dimensions = @getimagesize($path);
        if (! extension_loaded('gd') || ! $dimensions || ! in_array($dimensions[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $dimensions[0] * $dimensions[1] > 20_000_000) {
            throw ValidationException::withMessages(['image' => 'Chọn ảnh JPEG, PNG hoặc WebP hợp lệ, tối đa 20 megapixel.']);
        }
        $image = @imagecreatefromstring(file_get_contents($path));
        if (! $image) {
            throw ValidationException::withMessages(['image' => 'Không đọc được ảnh này.']);
        }
        if ($dimensions[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($path)['Orientation'] ?? 1;
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            $angle = match ($orientation) {
                3 => 180, 5, 6 => -90, 7, 8 => 90, default => 0
            };
            if ($angle !== 0) {
                $image = imagerotate($image, $angle, 0) ?: $image;
            }
        }
        $ratio = min(1, 1280 / max(imagesx($image), imagesy($image)));
        $resized = imagecreatetruecolor(max(1, (int) round(imagesx($image) * $ratio)), max(1, (int) round(imagesy($image) * $ratio)));
        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), imagesx($image), imagesy($image));
        ob_start();
        imagejpeg($resized, null, 82);

        return base64_encode(ob_get_clean());
    }
}
