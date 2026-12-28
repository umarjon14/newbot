<?php
require_once __DIR__ . '/config.php';

function fitText($text, $font, $size, $maxWidth) {
    $text = trim($text);
    if ($text === '') return array('');
    $words = preg_split('/\s+/u', $text);
    $lines = array();
    $line = '';
    foreach ($words as $word) {
        $test = $line === '' ? $word : $line . ' ' . $word;
        $box = imagettfbbox($size, 0, $font, $test);
        $width = abs($box[2] - $box[0]);
        if ($width > $maxWidth && $line !== '') {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $test;
        }
    }
    if ($line !== '') $lines[] = $line;
    return $lines;
}

function drawLines($im, $text, $x, $y, $font, $size, $color, $maxWidth, $lineGap = 1.35, $maxLines = 5) {
    $lines = fitText($text, $font, $size, $maxWidth);
    $lines = array_slice($lines, 0, $maxLines);
    foreach ($lines as $line) {
        imagettftext($im, $size, 0, $x, $y, $color, $font, $line);
        $y += (int)($size * $lineGap);
    }
    return $y;
}

function createPoster($data, $outputPath) {
    if (!extension_loaded('gd') || !function_exists('imagettftext')) {
        throw new Exception('Hostingda GD va FreeType yoqilmagan. PHP sozlamalarini tekshiring.');
    }
    $source = @imagecreatefromstring(file_get_contents($data['image']));
    if (!$source) throw new Exception('Rasm formati o‘qilmadi.');

    $W = 1280; $H = 720;
    $im = imagecreatetruecolor($W, $H);
    imagealphablending($im, true);
    $bg = imagecolorallocate($im, 222, 243, 250);
    imagefill($im, 0, 0, $bg);

    // Original rasm o‘ng tomonda cover usulida joylashadi.
    $sw = imagesx($source); $sh = imagesy($source);
    $targetX = 480; $targetW = 800; $targetH = 720;
    $scale = max($targetW / $sw, $targetH / $sh);
    $rw = (int)ceil($sw * $scale); $rh = (int)ceil($sh * $scale);
    $tmp = imagecreatetruecolor($rw, $rh);
    imagecopyresampled($tmp, $source, 0, 0, 0, 0, $rw, $rh, $sw, $sh);
    $cropX = max(0, (int)(($rw - $targetW) / 2));
    $cropY = max(0, (int)(($rh - $targetH) / 2));
    imagecopy($im, $tmp, $targetX, 0, $cropX, $cropY, $targetW, $targetH);

    // Chapdagi och rangli matn paneli.
    $panel = imagecolorallocate($im, 225, 245, 252);
    imagefilledrectangle($im, 0, 0, 565, 719, $panel);
    $navy = imagecolorallocate($im, 24, 52, 77);
    $pink = imagecolorallocate($im, 194, 76, 111);
    $white = imagecolorallocate($im, 255, 255, 255);
    $muted = imagecolorallocate($im, 65, 86, 103);

    $title = trim($data['title']);
    $subtitle = trim($data['subtitle']);
    $description = trim($data['description']);
    $genres = trim($data['genres']);
    $year = trim($data['year']);

    imagettftext($im, 22, 0, 54, 62, $navy, FONT_BOLD, 'ANIME POSTER');
    drawLines($im, $title, 54, 170, FONT_BOLD, 57, $navy, 470, 1.15, 2);
    if ($subtitle !== '') drawLines($im, $subtitle, 54, 285, FONT_REGULAR, 27, $pink, 465, 1.2, 2);

    // Meta badges.
    $badgeY = 350;
    $badgeText = strtoupper($year !== '' ? $year : 'ANIME');
    imagefilledrectangle($im, 54, $badgeY - 27, 190, $badgeY + 9, $navy);
    imagettftext($im, 15, 0, 72, $badgeY - 2, $white, FONT_BOLD, $badgeText);

    // Description panel.
    imagefilledrectangle($im, 40, 385, 525, 625, $white);
    drawLines($im, $description, 60, 425, FONT_REGULAR, 18, $muted, 440, 1.55, 7);

    if ($genres !== '') {
        $genreLine = strtoupper($genres);
        drawLines($im, $genreLine, 54, 675, FONT_BOLD, 14, $navy, 470, 1.2, 1);
    }

    imagepng($im, $outputPath, 6);
    imagedestroy($source); imagedestroy($tmp); imagedestroy($im);
    return $outputPath;
}
