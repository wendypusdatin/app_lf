<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

class CaptchaService
{
    private const SESSION_KEY = 'filament_login_captcha_code';

    public function generateBase64Image(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 5; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }

        Session::put(self::SESSION_KEY, hash('sha256', strtoupper($code)));

        $baseWidth = 88;
        $baseHeight = 24;
        $image = imagecreatetruecolor($baseWidth, $baseHeight);

        $bgColor = imagecolorallocate($image, 241, 245, 249);
        $textColor = imagecolorallocate($image, 15, 23, 42);
        $noiseColor = imagecolorallocate($image, 148, 163, 184);

        imagefilledrectangle($image, 0, 0, $baseWidth, $baseHeight, $bgColor);

        for ($i = 0; $i < 4; $i++) {
            imageline(
                $image,
                random_int(0, $baseWidth),
                random_int(0, $baseHeight),
                random_int(0, $baseWidth),
                random_int(0, $baseHeight),
                $noiseColor
            );
        }

        for ($i = 0; $i < 40; $i++) {
            imagesetpixel($image, random_int(0, $baseWidth), random_int(0, $baseHeight), $noiseColor);
        }

        $font = 5;
        $charWidth = imagefontwidth($font);
        $charHeight = imagefontheight($font);
        $spacing = 4;
        $totalTextWidth = ($charWidth * strlen($code)) + ($spacing * (strlen($code) - 1));
        $startX = (int) (($baseWidth - $totalTextWidth) / 2);
        $startY = (int) (($baseHeight - $charHeight) / 2);

        for ($i = 0; $i < strlen($code); $i++) {
            $offsetY = random_int(-2, 2);
            imagechar(
                $image,
                $font,
                $startX + ($i * ($charWidth + $spacing)),
                $startY + $offsetY,
                $code[$i],
                $textColor
            );
        }

        // Skala pas untuk 1 layar tanpa scroll (165x44 piksel)
        $scaledImage = imagescale($image, 165, 44, IMG_NEAREST_NEIGHBOUR);
        imagedestroy($image);

        ob_start();
        imagepng($scaledImage);
        $imageData = ob_get_clean();
        imagedestroy($scaledImage);

        return 'data:image/png;base64,' . base64_encode($imageData);
    }

    public function verify(string $input): bool
    {
        $storedHash = Session::get(self::SESSION_KEY);

        // Hapus langsung setelah dicek (Anti-Replay Attack)
        Session::forget(self::SESSION_KEY);

        if (empty($storedHash)) {
            return false;
        }

        $cleanInput = strtoupper(trim(strip_tags($input)));

        return hash_equals($storedHash, hash('sha256', $cleanInput));
    }
}
