<?php

/**
 * One-off generator for the PWA icons (requires the GD extension).
 *
 * Usage: php scripts/generate-pwa-icons.php
 */
function makeIcon(int $size, bool $rounded, float $clockScale, string $path): void
{
    $master = 1024;
    $img = imagecreatetruecolor($master, $master);
    imagealphablending($img, false);
    imagesavealpha($img, true);
    $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagefill($img, 0, 0, $transparent);
    imagealphablending($img, true);

    $top = [79, 70, 229];      // #4f46e5
    $bottom = [49, 46, 129];   // #312e81
    $radius = $rounded ? 210 : 0;

    for ($y = 0; $y < $master; $y++) {
        $t = $y / ($master - 1);
        $color = imagecolorallocate(
            $img,
            (int) round($top[0] + ($bottom[0] - $top[0]) * $t),
            (int) round($top[1] + ($bottom[1] - $top[1]) * $t),
            (int) round($top[2] + ($bottom[2] - $top[2]) * $t)
        );

        $inset = 0;

        if ($rounded) {
            if ($y < $radius) {
                $dy = $radius - $y;
                $inset = (int) round($radius - sqrt(max(0, $radius * $radius - $dy * $dy)));
            } elseif ($y > $master - $radius) {
                $dy = $y - ($master - $radius);
                $inset = (int) round($radius - sqrt(max(0, $radius * $radius - $dy * $dy)));
            }
        }

        imageline($img, $inset, $y, $master - 1 - $inset, $y, $color);
    }

    // Decorative circles.
    $glow = imagecolorallocatealpha($img, 255, 255, 255, 105);
    imagefilledellipse($img, 880, 140, 360, 360, $glow);
    $soft = imagecolorallocatealpha($img, 129, 140, 248, 95);
    imagefilledellipse($img, 130, 900, 460, 460, $soft);

    // Clock face.
    $white = imagecolorallocate($img, 255, 255, 255);
    $centerX = $master / 2;
    $centerY = $master / 2;
    $clockRadius = (int) round($master * $clockScale);

    imageantialias($img, true);
    imagesetthickness($img, (int) round($clockRadius * 0.20));
    imageellipse($img, (int) $centerX, (int) $centerY, $clockRadius * 2, $clockRadius * 2, $white);

    imagesetthickness($img, (int) round($clockRadius * 0.22));
    imageline($img, (int) $centerX, (int) $centerY, (int) ($centerX - $clockRadius * 0.45), (int) ($centerY - $clockRadius * 0.45), $white);
    imageline($img, (int) $centerX, (int) $centerY, (int) ($centerX + $clockRadius * 0.36), (int) ($centerY - $clockRadius * 0.56), $white);
    imagefilledellipse($img, (int) $centerX, (int) $centerY, (int) round($clockRadius * 0.26), (int) round($clockRadius * 0.26), $white);

    $target = imagecreatetruecolor($size, $size);
    imagealphablending($target, false);
    imagesavealpha($target, true);
    imagefill($target, 0, 0, $transparent);
    imagecopyresampled($target, $img, 0, 0, 0, 0, $size, $size, $master, $master);

    imagepng($target, $path);
    imagedestroy($target);
    imagedestroy($img);
}

$directory = __DIR__.'/../public/icons';

if (! is_dir($directory)) {
    mkdir($directory, 0775, true);
}

makeIcon(192, true, 0.30, $directory.'/icon-192.png');
makeIcon(512, true, 0.30, $directory.'/icon-512.png');
makeIcon(512, false, 0.24, $directory.'/maskable-512.png');
makeIcon(180, false, 0.30, $directory.'/apple-touch-icon.png');

echo "Icons generated in public/icons\n";
