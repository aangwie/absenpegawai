<?php

/**
 * Generator ikon launcher & splash "Medianet" (huruf M putih, latar merah gelap).
 * Jalankan: php scripts/generate-android-icons.php
 */
$res = __DIR__.'/../android-app/android/app/src/main/res';

$font = 'C:/Windows/Fonts/arialbd.ttf';

if (! is_file($font)) {
    fwrite(STDERR, "Font tidak ditemukan: {$font}\n");
    exit(1);
}

/** Warna merah gelap gradien (atas -> bawah). */
function brandGradient(int $height): array
{
    $top = [185, 28, 28];     // #B91C1C red-700
    $bottom = [127, 29, 29];  // #7F1D1D red-900
    $rows = [];

    for ($y = 0; $y < $height; $y++) {
        $t = $height <= 1 ? 0 : $y / ($height - 1);
        $rows[$y] = [
            (int) round($top[0] + ($bottom[0] - $top[0]) * $t),
            (int) round($top[1] + ($bottom[1] - $top[1]) * $t),
            (int) round($top[2] + ($bottom[2] - $top[2]) * $t),
        ];
    }

    return $rows;
}

/**
 * Gambar persegi membulat dengan gradien merah gelap.
 */
function drawRoundedBackground($image, int $size, float $radiusRatio = 0.22): void
{
    $gradient = brandGradient($size);
    $radius = (int) round($size * $radiusRatio);

    for ($y = 0; $y < $size; $y++) {
        [$r, $g, $b] = $gradient[$y];
        $color = imagecolorallocate($image, $r, $g, $b);

        $inset = 0;

        if ($y < $radius) {
            $dy = $radius - $y;
            $inset = $radius - (int) round(sqrt(max(0, $radius * $radius - $dy * $dy)));
        } elseif ($y >= $size - $radius) {
            $dy = $y - ($size - $radius - 1);
            $inset = $radius - (int) round(sqrt(max(0, $radius * $radius - $dy * $dy)));
        }

        if ($inset <= 0) {
            imageline($image, 0, $y, $size - 1, $y, $color);
        } else {
            imageline($image, $inset, $y, $size - 1 - $inset, $y, $color);
        }
    }
}

/**
 * Tulis huruf M putih di tengah kanvas.
 */
function drawLetterM($image, int $size, string $font): void
{
    $white = imagecolorallocate($image, 255, 255, 255);

    // Cari ukuran font terbaik agar huruf memenuhi ~54% lebar kanvas.
    $targetWidth = $size * 0.54;
    $fontSize = $size * 0.9;

    for ($i = 0; $i < 60; $i++) {
        $box = imagettfbbox($fontSize, 0, $font, 'M');
        $width = abs($box[2] - $box[0]);

        if ($width <= $targetWidth) {
            break;
        }

        $fontSize *= 0.95;
    }

    $box = imagettfbbox($fontSize, 0, $font, 'M');

    // box[0]/box[7] = kiri-atas, box[2]/box[1] = kanan-bawah (relatif baseline).
    $width = abs($box[2] - $box[0]);
    $height = abs($box[1] - $box[7]);

    // Posisi baseline agar glyph tepat di tengah kanvas.
    $x = (int) round(($size - $width) / 2 - $box[0]);
    $y = (int) round(($size - $height) / 2 - $box[7]);

    imagettftext($image, $fontSize, 0, $x, $y, $white, $font, 'M');
}

/**
 * Render pada resolusi 4x lalu turunkan agar tepi halus (antialias).
 */
function renderIcon(string $path, int $size, string $font, bool $withBackground): void
{
    $scale = 4;
    $big = $size * $scale;

    $canvas = imagecreatetruecolor($big, $big);
    imagesavealpha($canvas, true);
    imagealphablending($canvas, false);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefilledrectangle($canvas, 0, 0, $big, $big, $transparent);
    imagealphablending($canvas, true);

    if ($withBackground) {
        drawRoundedBackground($canvas, $big);
    }

    drawLetterM($canvas, $big, $font);

    $final = imagecreatetruecolor($size, $size);
    imagesavealpha($final, true);
    imagealphablending($final, false);
    imagefilledrectangle(
        $final,
        0,
        0,
        $size,
        $size,
        imagecolorallocatealpha($final, 0, 0, 0, 127)
    );
    imagealphablending($final, true);

    imagecopyresampled($final, $canvas, 0, 0, 0, 0, $size, $size, $big, $big);

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }

    imagepng($final, $path);

    imagedestroy($canvas);
    imagedestroy($final);
}

// Ikon launcher: 48/72/96/144/192 px.
$launcherSizes = [
    'mipmap-mdpi' => 48,
    'mipmap-hdpi' => 72,
    'mipmap-xhdpi' => 96,
    'mipmap-xxhdpi' => 144,
    'mipmap-xxxhdpi' => 192,
];

foreach ($launcherSizes as $folder => $size) {
    renderIcon("{$res}/{$folder}/ic_launcher.png", $size, $font, true);
    renderIcon("{$res}/{$folder}/ic_launcher_round.png", $size, $font, true);
    echo "launcher {$folder} ({$size}px)\n";
}

// Logo splash: huruf M putih transparan (latar merah gelap dari launch_background).
$splashSizes = [
    'drawable-mdpi' => 96,
    'drawable-hdpi' => 144,
    'drawable-xhdpi' => 192,
    'drawable-xxhdpi' => 288,
    'drawable-xxxhdpi' => 384,
];

foreach ($splashSizes as $folder => $size) {
    renderIcon("{$res}/{$folder}/splash_logo.png", $size, $font, false);
    echo "splash {$folder} ({$size}px)\n";
}

echo "Selesai.\n";
