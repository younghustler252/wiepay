<?php

// Tidies up shop pictures as they arrive: turned the right way up, brought down
// to a sensible size, saved as WebP and stripped of camera details such as GPS
// position. It cannot add detail a poor photo never had, so a product picture
// that is too small is refused rather than stretched.

function Image_rules(string $folder)
{
        $config = load_config('uploads');

        $rules = [
            'products' => ['longest' => 1600, 'smallest' => (int) ($config['min_product_image'] ?? 600)],
            'categories' => ['longest' => 1200, 'smallest' => 0],
            'banners' => ['longest' => 2000, 'smallest' => 0],
        ];

        return $rules[$folder] ?? null;
    }

// Returns the file as it now stands. Anything not covered by the rules (KYC
// paperwork, animated formats, a server without WebP) is left as uploaded.
function Image_optimize(string $path, string $mimeType, string $folder)
{
        $unchanged = ['path' => $path, 'mime_type' => $mimeType, 'size' => (int) filesize($path)];
        $rules = Image_rules($folder);

        if ($rules === null || $mimeType == 'image/gif' || !function_exists('imagewebp')){
            return $unchanged;
        }

        [$width, $height] = getimagesize($path);

        if (max($width, $height) < $rules['smallest']){
            throw new Exception(
                "That photo is too small to look sharp ({$width} x {$height})."
                . " Upload one at least {$rules['smallest']} pixels on its longer side."
            );
        }

        // Checked before decoding: the pixels, not the file size, are what fill memory.
        if ($width * $height > 25000000){
            throw new Exception("That photo has too many pixels. Keep it under 25 megapixels.");
        }

        ini_set('memory_limit', '384M');

        $image = imagecreatefromstring(file_get_contents($path));
        if ($image === false){
            throw new Exception("That image could not be read");
        }

        imagepalettetotruecolor($image);
        $image = Image_upright($image, $path, $mimeType);
        $image = Image_shrink($image, $rules['longest'], $mimeType == 'image/jpeg');

        imagealphablending($image, false);
        imagesavealpha($image, true);

        $target = preg_replace('/\.[a-z]+$/', '.webp', $path);

        if (!imagewebp($image, $target, 82)){
            throw new Exception("That image could not be processed");
        }

        if ($target !== $path){
            unlink($path);
        }

        chmod($target, 0644);
        clearstatcache(true, $target);

        return ['path' => $target, 'mime_type' => 'image/webp', 'size' => (int) filesize($target)];
    }

// Phones record which way up they were held instead of turning the pixels.
function Image_upright($image, string $path, string $mimeType)
{
        if ($mimeType != 'image/jpeg' || !function_exists('exif_read_data')){
            return $image;
        }

        $exif = @exif_read_data($path);
        $turns = [3 => 180, 6 => -90, 8 => 90];
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return isset($turns[$orientation]) ? imagerotate($image, $turns[$orientation], 0) : $image;
    }

// Only ever downwards. A light sharpen puts back the edge that resizing softens.
function Image_shrink($image, int $longest, bool $sharpen)
{
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $longest){
            return $image;
        }

        $scale = $longest / max($width, $height);
        $small = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $image, 0, 0, 0, 0, imagesx($small), imagesy($small), $width, $height);

        if ($sharpen){
            imageconvolution($small, [[-1, -1, -1], [-1, 24, -1], [-1, -1, -1]], 16, 0);
        }

        return $small;
    }
